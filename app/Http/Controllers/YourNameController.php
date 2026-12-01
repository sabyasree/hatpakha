<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\LearnCourse;
use App\Support\NameScript;
use App\Support\Url;
use Illuminate\Http\Request;

/**
 * D359 "Your name in Bengali": an English page for anyone in the world. The name is only in the address (?name=),
 * never stored; a page with a name is not indexed (the one indexed page is the tool itself).
 */
class YourNameController extends Controller
{
    public function show(Request $request)
    {
        $name = NameScript::clean($request->query('name'));
        $result = $name !== '' ? NameScript::write($name) : null;
        $url = Url::to('/your-name-in-bengali');
        $seo = new Seo(
            title: $result ? $name.' in Bengali: '.$result['bn'] : 'Your Name in Bengali: See Any Name Written in Bengali Script',
            description: $result ? $name.' written in Bengali script is '.$result['bn'].'. See it letter by letter, share it as a card, and learn to read Bengali free.'
                : 'Type your name and see it written in Bengali script, letter by letter, with how each letter sounds. Share it as a card, then learn to read Bengali free.',
            canonical: $url,
            noindex: $result !== null,
            image: asset('images/og/card-learn.jpg'),
            lang: 'en',
            jsonLd: [JsonLd::breadcrumbs([['Hatpakha', Url::to('/')], ['Learn Bengali', LearnCourse::url('english')], ['Your name in Bengali', $url]]),
                ['@type' => 'WebApplication', 'name' => 'Your name in Bengali', 'url' => $url, 'applicationCategory' => 'EducationalApplication', 'operatingSystem' => 'Any',
                    'inLanguage' => 'en', 'isAccessibleForFree' => true, 'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
                    'description' => 'Write any name in Bengali script, letter by letter.']],
        );
        Ads::allow();

        $popular = collect(NameScript::POPULAR)->mapWithKeys(fn ($n) => [$n => NameScript::NAMES[strtolower($n)]]);

        return view('learn.your-name', compact('name', 'result', 'seo', 'url', 'popular'));
    }
}
