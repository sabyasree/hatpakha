<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\EnglishHome;
use App\Support\EnglishMenu;
use App\Support\Url;

/**
 * /english/: the front door of Hatpakha's English writing (App\Support\EnglishHome). The newest pieces, a block for each
 * kind that has pieces, the way to everything else in English, and an invitation to write. Nothing is invented: a block
 * with no piece is not drawn, and with no English piece at all the page stays out of Google.
 */
class EnglishHomeController extends Controller
{
    public const TITLE = 'Hatpakha in English: Poems, Stories and Essays';

    public const DESCRIPTION = 'Poems, stories and essays in English from Hatpakha (হাতপাখা), an online Bengali literary magazine published since 2012. ISSN 2321-3035. Free to read.';

    public function show()
    {
        $with = ['authors', 'section'];
        $latest = EnglishHome::shown()->with($with)->latest('published_at')->limit(EnglishHome::LATEST)->get();
        $sections = Section::where('is_active', true)->whereIn('slug', array_keys(EnglishHome::KINDS))->get()->keyBy('slug');
        $kinds = [];
        foreach (EnglishHome::KINDS as $slug => [$name, $all]) {
            $section = $sections->get($slug);
            $pieces = $section ? EnglishHome::shown()->where('section_id', $section->id)->with($with)->latest('published_at')->limit(EnglishHome::PER_KIND)->get() : collect();
            if ($pieces->isNotEmpty()) {
                $kinds[$slug] = ['name' => $name, 'all' => $all, 'url' => $section->url(), 'pieces' => $pieces];
            }
        }
        $any = EnglishHome::any();
        $allUrl = Section::where('is_active', true)->where('slug', EnglishHome::ALL)->first()?->url();
        // "Also in English": the pages the English menu already leads to, each only when it opens today
        $more = [];
        foreach (\Illuminate\Support\Arr::except(EnglishMenu::magazine(), ['english']) as $key => $item) {
            $more[] = ['label' => $item['label'], 'href' => $item['href'], 'about' => self::ALSO[$key] ?? null];
            if ($key === 'printables') {
                foreach ($item['links'] as [$label, $href, $slug]) {
                    if ($slug === trim(EnglishMenu::KIDS_HOME, '/')) {
                        $more[] = ['label' => $label, 'href' => $href, 'about' => self::ALSO['kids']];
                    }
                }
            }
        }

        $url = EnglishHome::url();
        $listed = $latest->concat(collect($kinds)->flatMap(fn ($k) => $k['pieces']))->unique('id')->values();
        $seo = new Seo(
            title: self::TITLE, description: self::DESCRIPTION, canonical: $url, lang: 'en', noindex: ! $any,
            jsonLd: [
                JsonLd::breadcrumbs([['Hatpakha', Url::to('/')], ['Hatpakha in English', $url]]),
                JsonLd::listPage('Hatpakha in English', $url, self::DESCRIPTION, $listed->map(fn ($p) => ['name' => $p->title, 'url' => $p->url()])->all(), 'en'),
            ],
        );
        if ($latest->isNotEmpty()) {
            Ads::allow();   // D111: a list with pieces carries ads, an empty page never
        }

        return view('english-home', compact('seo', 'latest', 'kinds', 'more', 'any', 'allUrl'));
    }

    /** One plain line under each "Also in English" tile: what the page is, nothing more. */
    private const ALSO = [
        'gitanjali' => 'Tagore\'s own English poems, with summaries and meanings.',
        'classics' => 'Well-known poems and short stories, with summaries and notes.',
        'learn' => 'How the Bengali script works, explained in English.',
        'name' => 'See your name written in the Bengali script.',
        'tools' => 'Bengali typing, date and number tools, each with a guide in English.',
        'printables' => 'Calendars, bingo cards and more to print.',
        'kids' => 'Tracing sheets, worksheets and charts for children.',
    ];
}
