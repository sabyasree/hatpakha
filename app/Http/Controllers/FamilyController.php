<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\FamilyPack;
use App\Support\Url;

/** D443: /poribar/, Hatpakha for the whole house (App\Support\FamilyPack). Children may be beside the reader: no ads. */
class FamilyController extends Controller
{
    public function __invoke()
    {
        request()->attributes->set('hp.no_ads', true);

        return view('family', FamilyPack::thisWeek() + ['seo' => new Seo(
            title: 'পরিবারের হাতপাখা: সবাই মিলে বাংলা | Bengali for the Whole Family',
            description: 'বাড়ির সবার জন্য বাংলা, এক পাতায়: ছোটদের জন্য সপ্তাহের একটি পাঠ, ছড়া আর গল্প, বড়দের জন্য আজকের লেখা, বাংলা ক্যালেন্ডার। প্রবাসের পরিবার আর বাংলা স্কুলের জন্য বিনামূল্যে ছাপার পাতা।',
            canonical: FamilyPack::url(),
            image: asset('images/og/card-learn.jpg'),
            jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['পরিবারের হাতপাখা', FamilyPack::url()]])],
        )]);
    }
}
