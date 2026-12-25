<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PrintableSubscriber;
use App\Seo\Seo;
use App\Support\ActivityPacks;
use App\Support\ColoringPages;
use App\Support\DotsAndDays;
use App\Support\KidsHub;
use App\Support\KidsLearning;
use App\Support\Printables;
use App\Support\PrintablesList;
use App\Support\PuzzlePages;
use App\Support\TracingSheets;
use App\Support\Turnstile;
use App\Support\Url;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * D469: the parents-and-teachers list for free printables (App\Support\PrintablesList). The form on a coloring
 * category ("get all N pictures in one go") and the small card on other printable pages post here; the answer on the
 * page is the same whether or not the address is known. The pack page and the library open only with the key from
 * the mail, are never indexed and never kept by a shared cache. The counter takes totals only.
 */
class PrintablesListController extends Controller
{
    public function ask(Request $request)
    {
        $text = fn (string $key): ?string => is_string($request->input($key)) ? $request->input($key) : null;   // never an array
        $kind = in_array($request->input('kind'), ['pack', 'gate'], true) ? $request->input('kind') : 'card';
        // D480: the box shown before a print sends the form from the page and reads the answer as JSON: no page change, the print follows
        $json = $kind === 'gate' && $request->expectsJson();
        $lang = PrintablesList::lang($text('lang'));
        $bn = PrintablesList::bn($lang);
        $anchor = $kind === 'pack' ? 'pack' : 'pl-join';
        $v = Validator::make($request->all(), ['email' => ['required', 'email:rfc', 'max:190']],
            $bn ? ['email.required' => 'ই-মেল ঠিকানা দিন।', 'email.email' => 'ই-মেল ঠিকানাটি ঠিক নেই।', 'email.max' => 'ই-মেল ঠিকানাটি ঠিক নেই।']
                : ['email.required' => 'Please enter your e-mail address.', 'email.email' => 'That e-mail address does not look right.', 'email.max' => 'That e-mail address does not look right.']);
        if ($v->fails()) {
            if ($json) {
                return response()->json(['error' => $v->errors()->first('email')], 422);
            }

            return back()->withErrors($v, 'printables')->withInput($request->only('email', 'role'))->withFragment($anchor);
        }
        $done = $json ? response()->json(['ok' => true])
            : back()->with('printables_list', PrintablesList::answer($lang, (string) $v->validated()['email']))->withFragment($anchor);

        // Spam trap: real people never fill the hidden field.
        if (filled($request->input('website'))) {
            return $done;
        }
        if (! Turnstile::passes($request->input('cf-turnstile-response'), $request->ip(), 'newsletter')) {
            if ($json) {
                return response()->json(['error' => $bn ? 'যাচাই হয়নি, আবার চেষ্টা করুন।' : 'The check did not pass. Please try again.'], 422);
            }

            return back()->withErrors(['email' => $bn ? 'যাচাই হয়নি, আবার চেষ্টা করুন।' : 'The check did not pass. Please try again.'], 'printables')
                ->withInput($request->only('email', 'role'))->withFragment($anchor);
        }
        // which pack: a coloring category ("category"), or (D471) a tracing or worksheet pack ("pack"); anything else gets the library's link
        $category = $text('category') !== null && isset(ColoringPages::categories()[$text('category')]) ? $text('category') : null;
        $pack = $text('pack') !== null && PrintablesList::sheetPack($text('pack')) ? $text('pack') : $category;
        $path = PrintablesList::path($text('path'));
        PrintablesList::ask((string) $v->validated()['email'], $lang, $text('role'), $kind, $path, $kind === 'pack' ? $pack : null);
        if ($path !== null) {
            PrintablesList::count(['pack' => 'pack_ask', 'gate' => 'gate_join'][$kind] ?? 'join', $path);
        }

        return $done;
    }

    /** /coloring-pages/{category}/all/?k=…: every picture of a category, to print in one go or download as a ZIP. */
    public function pack(Request $request, string $category)
    {
        $cats = ColoringPages::categories();
        abort_unless(isset($cats[$category]), 404);
        ColoringPages::ensureSynced();
        $pics = ColoringPages::ordered($category);
        abort_if($pics->isEmpty(), 404);
        $s = PrintablesList::byToken($request->query('k'));
        if (! $s) {
            return redirect()->to(ColoringPages::url($category).'#pack')->withHeaders(['Cache-Control' => 'private, no-store']);
        }
        PrintablesList::opened($s, true);
        $request->attributes->set('hp.helpful', true);   // D471: the page ends with "Did this page help?", kept under its address without the key (ReaderSignals::page)
        PrintablesList::count('pack_open', (string) parse_url(ColoringPages::url($category), PHP_URL_PATH));
        $c = $cats[$category];
        $this->english();
        $crumbs = [\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()], ['Kids', KidsHub::url()], ['Coloring pages', ColoringPages::url()], [$c['name'], ColoringPages::url($category)], ['All pictures', PrintablesList::packUrl($category)]];

        return $this->unshared(response()->view('coloring.pack', [
            'seo' => new Seo(title: $c['title'].': the full pack', usa: true, noindex: true, canonical: PrintablesList::packUrl($category),
                description: 'Every picture of '.$c['title'].' on one page, to print in one go or download.'),
            'crumbs' => $crumbs, 'c' => $c, 'category' => $category, 'pics' => $pics, 'token' => $s->token, 'library' => PrintablesList::libraryUrl($s),
        ]));
    }

    /**
     * D471, /printables/pack/{pack}/?k=…: a tracing page's whole set, a maths page's sheets across its levels with their
     * answer keys, or the teachers' forms, drawn in the browser by the page's own script and printed in one go.
     */
    public function sheets(Request $request, string $pack)
    {
        abort_unless(PrintablesList::sheetPack($pack), 404);
        $p = PrintablesList::pack($pack);
        $s = PrintablesList::byToken($request->query('k'));
        if (! $s) {
            return redirect()->to($p['page'].'#pack')->withHeaders(['Cache-Control' => 'private, no-store']);
        }
        PrintablesList::opened($s, true);
        $request->attributes->set('hp.helpful', true);   // D471: the page ends with "Did this page help?", kept under its address without the key (ReaderSignals::page)
        PrintablesList::count('pack_open', (string) parse_url($p['page'], PHP_URL_PATH));
        $bn = $p['lang'] === 'bn';
        if (! $bn) {
            $this->english();
        }
        $seo = new Seo(title: $bn ? $p['name'].': পুরো প্যাক' : $p['name'].': the full pack', usa: ! $bn, lang: $bn ? 'bn' : 'en', noindex: true, canonical: PrintablesList::packUrl($pack),
            description: $bn ? $p['what'] : 'The full pack of '.$p['title'].', to print in one go.');
        $data = ['seo' => $seo, 'pack' => $p, 'token' => $s->token, 'library' => PrintablesList::libraryUrl($s), 'bn' => $bn];
        if ($p['family'] === 'tracing') {
            return $this->unshared(response()->view('printables.pack-trace', $data + [
                'script' => TracingSheets::forScript($pack) + ['pack' => true, 'packLines' => TracingSheets::PACK_LINES],
                'india' => in_array($pack, [TracingSheets::HINDI, TracingSheets::BENGALI_EN, TracingSheets::BENGALI_BN], true),
            ]));
        }
        if ($p['family'] === 'puzzles') {
            $seed = (crc32($pack.'|'.now('Asia/Kolkata')->toDateString()) % 900000) + 1;
            [$tool, $mode, $script] = match ($pack) {
                DotsAndDays::DOTS => ['dots', 'dots', DotsAndDays::forScript(DotsAndDays::load($pack)) + ['pack' => true]],
                PuzzlePages::MAZES => ['puzzle', 'maze-pack', ['shapes' => ActivityPacks::SHAPES, 'seed' => $seed, 'levels' => PrintablesList::MAZE_PACK]],
                PuzzlePages::COLOR => ['puzzle', 'color-pack', array_values(PuzzlePages::pictures())],
            };

            return $this->unshared(response()->view('printables.pack-sheets', $data + ['script' => $script, 'tool' => $tool, 'mode' => $mode, 'pre' => $tool === 'dots' ? 'dt' : 'pz',
                'random' => $pack === PuzzlePages::MAZES]));
        }
        $w = KidsLearning::pack($pack);
        // the numbers are the same all day (India's day, as the counter's), and new the next day
        $seed = (crc32($pack.'|'.now('Asia/Kolkata')->toDateString()) % 900000) + 1;

        return $this->unshared(response()->view('printables.pack-learn', $data + [
            'script' => ['pack' => $w['sheets'], 'seed' => $seed, 'nothing' => 'Nothing to print yet.'],
            'random' => $pack !== KidsLearning::FORMS_PACK,
            'paper' => 'letter',
        ]));
    }

    /** /printables/library/?k=…: every pack, for a subscriber. Without a key: the form that sends the link. */
    public function library(Request $request)
    {
        $s = PrintablesList::byToken($request->query('k'));
        $s && PrintablesList::opened($s, false);
        $request->attributes->set('hp.helpful', true);   // D471
        $bn = $s ? PrintablesList::bn($s->lang) : false;
        if (! $bn) {
            $this->english();
        }
        $packs = PrintablesList::packs();
        $covers = ColoringPages::covers(array_keys($packs));
        // D471: the tracing and worksheet packs, each with the small drawing its own page uses in lists
        $thumbs = array_column(TracingSheets::pages(), 'thumb', 'slug');
        $sheets = ['tracing' => [], 'worksheets' => [], 'puzzles' => []];
        foreach (PrintablesList::sheetPacks() as $id => $pack) {
            $sheets[$pack['family']][$id] = $pack + ['svg' => match (true) {
                isset($thumbs[$id]) => $thumbs[$id],
                $id === DotsAndDays::DOTS => DotsAndDays::thumb('dots'),
                $pack['family'] === 'puzzles' => KidsLearning::thumb($id === PuzzlePages::MAZES ? 'between' : 'grid'),
                default => KidsLearning::thumb($id === KidsLearning::FORMS_PACK ? 'report' : KidsLearning::load($id)['thumb']),
            }];
        }

        return $this->unshared(response()->view('printables.library', [
            'seo' => new Seo(title: $bn ? 'ছাপার পাতার তালিকা' : 'Your free printables library', usa: ! $bn, noindex: true, canonical: PrintablesList::libraryUrl(),
                description: $bn ? 'রং করা, লেখা আর অঙ্কের পাতার সব প্যাক, একসঙ্গে ছাপার জন্য।' : 'Every coloring, tracing and worksheet pack, to print in one go.'),
            'subscriber' => $s, 'bn' => $bn, 'packs' => $packs, 'covers' => $covers, 'sheets' => $sheets, 'badKey' => ! $s && filled($request->query('k')),
        ]));
    }

    /** The link under every mail to this list (GET), and the mail program's one-click button (POST). */
    public function unsubscribe(PrintableSubscriber $subscriber)
    {
        PrintablesList::unsubscribe($subscriber);
        AuditLog::record('printables.unsubscribed', null, ['subscriber' => $subscriber->id]);
        $bn = PrintablesList::bn($subscriber->lang);
        if (! $bn) {
            $this->english();
        }

        return response()->view('printables.unsubscribed', ['bn' => $bn,
            'seo' => new Seo(title: $bn ? 'ই-মেল বন্ধ হয়েছে' : 'You are unsubscribed', usa: ! $bn, noindex: true)]);
    }

    /** The counter's beacon: an action and this site's page address. Nothing about the visitor is kept. */
    public function count(Request $request)
    {
        $origin = $request->headers->get('Origin');
        if ($origin === null || parse_url($origin, PHP_URL_HOST) === $request->getHost()) {
            $a = $request->input('a');
            $p = $request->input('p');
            is_string($a) && is_string($p) && PrintablesList::count($a, $p);
        }

        return response()->noContent();
    }

    private function unshared($response)
    {

        return $response->withHeaders(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex, nofollow']);
    }

    private function english(): void
    {
        app()->setLocale('en');
        request()->attributes->set('hp.usa-footer', true);
    }
}
