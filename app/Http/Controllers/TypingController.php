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
            title: 'বাংলা টাইপিং: ইংরেজি অক্ষরে বাংলা লিখুন · Bangla Typing Online',
            description: 'ইংরেজি অক্ষরে লিখুন, সঙ্গে সঙ্গে বাংলা হয়ে যাবে: ami → আমি। কিছু ইনস্টল করতে হয় না, লেখা কোথাও যায় না। কপি করে ফেসবুক, ই-মেল বা ওয়ার্ডে দিন। Free Bangla typing.',
            image: asset('images/og/card-learn.jpg'),
            jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['বাংলা টাইপিং', $url]]),
                ['@type' => 'WebApplication', 'name' => 'বাংলা টাইপিং (Bangla typing)', 'url' => $url, 'applicationCategory' => 'UtilitiesApplication', 'operatingSystem' => 'Any',
                    'inLanguage' => 'bn', 'isAccessibleForFree' => true, 'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'INR']]],
        );
        Ads::allow();

        return view('typing', compact('seo'));
    }
}
