{{-- The AI editor's issue proposal, for the owner (D42). Inline styles: /desk has no utility CSS.
     D523 (owner: "after changing or adding pieces, the প্রচ্ছদের details is not changing"): the list and the cover lines
     here are what the issue holds NOW (App\Ai\IssuePlanner::chosen), not the AI editor's first list; what the owner took
     out or put in since is said under it. The AI's own reason stays, marked as its first proposal once the list changed. --}}
@php
    $plan = (array) $issue->ai_plan;
    $now = \App\Ai\IssuePlanner::chosen($issue);
    [$out, $in] = \App\Ai\IssuePlanner::changes($issue);
    $changed = $out->isNotEmpty() || $in->isNotEmpty() || ! empty($plan['changed_at']);
    $lines = \App\Support\IssueCover::of($issue, true)['lines'];
    $names = \App\Support\Lang::t(\App\Filament\Resources\Issues\Schemas\IssueForm::THEMES);
    $deskOk = array_map('intval', (array) ($plan['desk_ok'] ?? []));
@endphp
<div style="line-height:1.8">
    <p style="margin:0 0 .5rem"><strong>{{ __('থিম:') }}</strong> {{ $names[$issue->theme_key] ?? $issue->theme_key }}</p>
    @if (! empty($plan['reason']))<p style="margin:0 0 .75rem">@if ($changed)<strong>{{ __('এআই-এর প্রথম প্রস্তাবের কারণ:') }}</strong> @endif{{ $plan['reason'] }}</p>@endif
    @if ($lines)
        <p style="margin:0 0 .75rem"><strong>{{ __('প্রচ্ছদের লাইন (এখনকার লেখা থেকে):') }}</strong>
            {{ collect($lines)->map(fn ($l) => ($l['serial'] ? 'ধারাবাহিক: ' : '').$l['t'].($l['w'] !== '' ? ' ('.$l['w'].')' : ''))->implode(' · ') }}</p>
    @endif
    <p style="margin:0 0 .25rem;font-weight:700">{{ __('এখন এই সংখ্যায় (পড়ার ক্রমে)') }}: {{ \App\Support\Bn::num((string) $now->count()) }}{{ __('টি লেখা') }}</p>
    <ol style="margin:0;padding-inline-start:1.4rem;list-style:decimal" data-issue-now>
        @foreach ($now as $p)
            <li><a href="{{ \App\Filament\Resources\Posts\PostResource::getUrl('edit', ['record' => $p]) }}" style="text-decoration:underline">{{ $p->title }}</a>
                <span style="opacity:.7">· {{ $p->authors->map->publicName()->implode(', ') }} · {{ $p->section?->name_bn }}@if ($p->authors->contains(fn ($a) => (bool) $a->is_desk)) · {{ __('ডেস্কের লেখা') }}@if ($issue->writersOnly() && ! in_array($p->id, $deskOk, true)) ({{ __('সংখ্যায় দেখানো হয় না') }})@endif @endif</span></li>
        @endforeach
    </ol>
    @if ($out->isNotEmpty() || $in->isNotEmpty())
        <p style="margin:.6rem 0 0" data-issue-changes><strong>{{ __('এআই-এর প্রথম তালিকা থেকে আপনার বদল:') }}</strong>
            @if ($out->isNotEmpty()){{ __('বাদ') }}: {{ $out->pluck('title')->implode(', ') }}.@endif
            @if ($in->isNotEmpty()){{ __('যোগ') }}: {{ $in->pluck('title')->implode(', ') }}.@endif</p>
    @endif
    @if ($issue->editorial)
        <p style="margin:.75rem 0 0"><strong>{{ __('সম্পাদকীয় খসড়া:') }}</strong>
            <a href="{{ \App\Filament\Resources\Posts\PostResource::getUrl('edit', ['record' => $issue->editorial]) }}" style="text-decoration:underline">{{ $issue->editorial->title }}</a>
            ({{ $issue->editorial->status === 'published' ? __('প্রকাশিত') : __('আপনার সম্পাদনা ও অনুমোদনের অপেক্ষায়') }})
            @if ($changed)<br><span style="opacity:.8">{{ __('লেখা বদলেছে: সম্পাদকীয় আগের তালিকা ধরে লেখা। নতুন করে লেখাতে উপরের "নতুন সম্পাদকীয় খসড়া" বোতাম।') }}</span>@endif</p>
    @endif
</div>
