<?php

namespace Tests\Feature;

use App\Ai\Claude;
use App\Models\AiUsage;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * D416: web searches that only find pages (which the server then opens and compares itself) run on the small model;
 * anything that judges stays on the review model. If the small model cannot do it, the review model does it once.
 */
class LookupModelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ai.enabled' => true, 'ai.anthropic.key' => 'k']);
    }

    protected function tearDown(): void
    {
        Claude::$sender = null;
        parent::tearDown();
    }

    private function message(string $json): object
    {
        return (object) [
            'usage' => (object) ['inputTokens' => 1000, 'outputTokens' => 100, 'cacheReadInputTokens' => 0, 'cacheCreationInputTokens' => 0, 'serverToolUse' => (object) ['webSearchRequests' => 2]],
            'content' => [(object) ['type' => 'web_search_tool_result', 'content' => []], (object) ['type' => 'text', 'text' => $json]],
            'stopReason' => 'end_turn',
        ];
    }

    public function test_a_lookup_uses_the_small_model_without_the_fallback_parameter_and_a_judgment_does_not(): void
    {
        $sent = [];
        Claude::$sender = function (array $args) use (&$sent) {
            $sent[] = $args;

            return $this->message('{"pages":[]}');
        };
        [$d, $err] = Claude::search('factcheck', 's', 'u', 4, null, lookup: true);
        $this->assertNull($err);
        $this->assertSame(['pages' => []], $d);
        $this->assertSame(config('ai.anthropic.lookup_model'), $sent[0]['model']);
        $this->assertStringContainsString('haiku', $sent[0]['model']);
        $this->assertArrayNotHasKey('fallbacks', $sent[0]);
        $this->assertSame(1, Claude::$lastSearch['ok']);

        Claude::search('plagiarism', 's', 'u');
        $this->assertSame(config('ai.anthropic.review_model'), $sent[1]['model']);
        $this->assertSame('default', $sent[1]['fallbacks']);

        // the spend log names the model and prices it by that model: the lookup is the cheaper row
        $rows = AiUsage::orderBy('id')->get();
        $this->assertSame([config('ai.anthropic.lookup_model'), config('ai.anthropic.review_model')], $rows->pluck('model')->all());
        $this->assertLessThan((float) $rows[1]->cost_usd, (float) $rows[0]->cost_usd);
    }

    public function test_when_the_small_model_cannot_do_a_lookup_the_review_model_does_it_once_and_it_is_logged(): void
    {
        $models = [];
        Claude::$sender = function (array $args) use (&$models) {
            $models[] = $args['model'];
            if (str_contains($args['model'], 'haiku')) {
                throw new \RuntimeException('tool not supported on this model');
            }

            return $this->message('{"pages":[{"url":"https://example.org/a"}]}');
        };
        [$d, $err] = Claude::search('factcheck', 's', 'u', 4, null, lookup: true);
        $this->assertNull($err);
        $this->assertSame('https://example.org/a', $d['pages'][0]['url']);
        $this->assertSame([config('ai.anthropic.lookup_model'), config('ai.anthropic.review_model')], $models);
        $this->assertSame(1, AuditLog::where('action', 'ai.lookup_fallback')->count());

        // a judgment that fails is not sent anywhere else
        Claude::$sender = fn () => throw new \RuntimeException('down');
        [$d, $err] = Claude::search('plagiarism', 's', 'u');
        $this->assertNull($d);
        $this->assertSame('down', $err);
    }

    public function test_only_the_searches_whose_pages_the_server_opens_itself_are_lookups(): void
    {
        $lookups = [];
        foreach (glob(app_path('Ai/*.php')) as $f) {
            preg_match_all("/Claude::search\('(\w+)',.*?\);\n/s", file_get_contents($f), $m);
            foreach ($m[0] as $i => $call) {
                if (str_contains($call, 'lookup: true')) {
                    $lookups[basename($f, '.php')][] = $m[1][$i];
                }
            }
        }
        ksort($lookups);
        $this->assertSame(['BanglaCalendarDesk' => ['factcheck'], 'FestivalDesk' => ['factcheck'], 'GreetingDesk' => ['factcheck'], 'HolidayDesk' => ['factcheck'], 'JanunDesk' => ['factcheck', 'factcheck']], $lookups);
        $this->assertStringNotContainsString('lookup: true', file_get_contents(app_path('Ai/PlagiarismCheck.php')).file_get_contents(app_path('Ai/CalendarDesk.php')));
    }
}
