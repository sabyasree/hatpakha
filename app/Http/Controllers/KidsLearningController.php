<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\KidsHub;
use App\Support\KidsLearning;
use App\Support\Printables;
use App\Support\Url;

/**
 * The printable maths worksheets and teachers' forms in English (App\Support\KidsLearning). The sheets are drawn in the
 * reader's browser; the server sends the page's words and controls. Nothing typed on these pages comes back to the
 * server: there is no form and no POST.
 */
class KidsLearningController extends Controller
{
    public function show(string $slug)
    {
        abort_unless(in_array($slug, KidsLearning::slugs(), true), 404);
        $p = KidsLearning::load($slug);
        $url = KidsLearning::url($slug);
        // the worksheets sit under Kids; the teachers' forms under the teachers' hub, when that hub is a page today
        $teachers = KidsLearning::family($slug) === 'forms' && in_array('teacher-printables', KidsHub::liveHubs(), true);
        $crumbs = [\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()],
            $teachers ? ['Teacher printables', KidsHub::url('teacher-printables')] : ['Kids', KidsHub::url()], [$p['short'], $url]];
        $seo = new Seo(title: $p['title'], description: $p['description'], canonical: $url, usa: true,
            image: \App\Support\KidsPreviews::share($slug) ?? asset('images/og/card-english.jpg'),   // the picture of this page's own sheet, when it has been made
            jsonLd: [JsonLd::breadcrumbs($crumbs), JsonLd::webApp($p['h1'], $url, $p['description'], '', 'en'), JsonLd::faq($p['faq'])]);
        app()->setLocale('en');
        request()->attributes->set('hp.usa-footer', true);
        Ads::allow();
        \App\Support\KidsDoor::mark($seo, 'sheet', $slug, ['type' => KidsLearning::family($slug) === 'forms' ? 'Form' : 'Worksheet', 'name' => $p['h1']]);   // D488: trust line, facts, LearningResource

        return view('learn-sheets.show', ['seo' => $seo, 'crumbs' => $crumbs, 'p' => $p, 'slug' => $slug]);
    }
}
