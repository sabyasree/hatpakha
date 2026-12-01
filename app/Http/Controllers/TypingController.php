<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\Url;

/** D360: বাংলা টাইপিং. Everything runs in the reader's browser (resources/js/typing.js); nothing typed reaches the server. */
class TypingController extends Controller
{
    public function show()
    {
        $url = Url::to('/bangla-typing');
        $seo = new Seo(
            title: 'বাংলা টাইপিং ও বিজয় থেকে ইউনিকোড · Bangla Typing, Bijoy to Unicode',
            description: 'ইংরেজি অক্ষরে লিখুন, বাংলা হয়ে যাবে: ami → আমি। বিজয়ের লেখা ইউনিকোডে, ইউনিকোড বিজয়ে। কিছু ইনস্টল করতে হয় না, লেখা কোথাও যায় না। Free Bangla typing and Bijoy to Unicode converter.',
            image: asset('images/og/card-learn.jpg'),
            jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['বাংলা টাইপিং', $url]]),
                ['@type' => 'WebApplication', 'name' => 'বাংলা টাইপিং (Bangla typing)', 'url' => $url, 'applicationCategory' => 'UtilitiesApplication', 'operatingSystem' => 'Any',
                    'inLanguage' => 'bn', 'isAccessibleForFree' => true, 'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'INR']]],
        );
        Ads::allow();

        return view('typing', compact('seo'));
    }
}
