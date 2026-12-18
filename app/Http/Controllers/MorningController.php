<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\Morning;
use App\Support\Url;

/** D441: /aaj/, today's Hatpakha on one page (App\Support\Morning). */
class MorningController extends Controller
{
    public function __invoke()
    {
        Ads::allow();

        return view('morning', Morning::today() + ['seo' => new Seo(
            title: 'আজকের হাতপাখা: আজকের লেখা, ধারাবাহিক, বাংলা তারিখ ও খেলা',
            description: 'আজ হাতপাখায় যা আছে, এক পাতায়: আজকের লেখা, ধারাবাহিকের নতুন পর্ব, আজকের বাংলা তারিখ ও তিথি, রোজকার বাংলা খেলা। রোজ সকালে নতুন।',
            canonical: Morning::url(),
            jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['আজকের হাতপাখা', Morning::url()]])],
        )]);
    }
}
