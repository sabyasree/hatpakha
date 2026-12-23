<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PrintableSubscriber;
use App\Seo\Seo;
use App\Support\ColoringPages;
use App\Support\KidsHub;
use App\Support\Printables;
use App\Support\PrintablesList;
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
        $kind = $request->input('kind') === 'pack' ? 'pack' : 'card';
        $lang = PrintablesList::lang($text('lang'));
        $bn = PrintablesList::bn($lang);
        $anchor = $kind === 'pack' ? 'pack' : 'pl-join';
        $v = Validator::make($request->all(), ['email' => ['required', 'email:rfc', 'max:190']],
            $bn ? ['email.required' => 'ই-মেল ঠিকানা দিন।', 'email.email' => 'ই-মেল ঠিকানাটি ঠিক নেই।', 'email.max' => 'ই-মেল ঠিকানাটি ঠিক নেই।']
                : ['email.required' => 'Please enter your e-mail address.', 'email.email' => 'That e-mail address does not look right.', 'email.max' => 'That e-mail address does not look right.']);
        if ($v->fails()) {
            return back()->withErrors($v, 'printables')->withInput($request->only('email', 'role'))->withFragment($anchor);
        }
        $done = back()->with('printables_list', PrintablesList::answer($lang, (string) $v->validated()['email']))->withFragment($anchor);

        // Spam trap: real people never fill the hidden field.
        if (filled($request->input('website'))) {
            return $done;
        }
        if (! Turnstile::passes($request->input('cf-turnstile-response'), $request->ip(), 'newsletter')) {
            return back()->withErrors(['email' => $bn ? 'যাচাই হয়নি, আবার চেষ্টা করুন।' : 'The check did not pass. Please try again.'], 'printables')
                ->withInput($request->only('email', 'role'))->withFragment($anchor);
        }
        $category = $text('category') !== null && isset(ColoringPages::categories()[$text('category')]) ? $text('category') : null;
        $path = PrintablesList::path($text('path'));
        PrintablesList::ask((string) $v->validated()['email'], $lang, $text('role'), $kind, $path, $kind === 'pack' ? $category : null);
        if ($path !== null) {
            PrintablesList::count($kind === 'pack' ? 'pack_ask' : 'join', $path);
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
        PrintablesList::count('pack_open', (string) parse_url(ColoringPages::url($category), PHP_URL_PATH));
        $c = $cats[$category];
        $this->english();
        $crumbs = [['Hatpakha', Url::to('/')], ['Free Printables', Printables::url()], ['Kids', KidsHub::url()], ['Coloring pages', ColoringPages::url()], [$c['name'], ColoringPages::url($category)], ['All pictures', PrintablesList::packUrl($category)]];

        return $this->unshared(response()->view('coloring.pack', [
            'seo' => new Seo(title: $c['title'].': the full pack', usa: true, noindex: true, canonical: PrintablesList::packUrl($category),
                description: 'Every picture of '.$c['title'].' on one page, to print in one go or download.'),
            'crumbs' => $crumbs, 'c' => $c, 'category' => $category, 'pics' => $pics, 'token' => $s->token, 'library' => PrintablesList::libraryUrl($s),
        ]));
    }

    /** /printables/library/?k=…: every pack, for a subscriber. Without a key: the form that sends the link. */
    public function library(Request $request)
    {
        $s = PrintablesList::byToken($request->query('k'));
        $s && PrintablesList::opened($s, false);
        $bn = $s ? PrintablesList::bn($s->lang) : false;
        if (! $bn) {
            $this->english();
        }
        $packs = PrintablesList::packs();
        $covers = ColoringPages::covers(array_keys($packs));

        return $this->unshared(response()->view('printables.library', [
            'seo' => new Seo(title: $bn ? 'ছাপার পাতার তালিকা' : 'Your free printables library', usa: ! $bn, noindex: true, canonical: PrintablesList::libraryUrl(),
                description: $bn ? 'রং করার পাতার সব প্যাক, একসঙ্গে ছাপার জন্য।' : 'Every coloring pack, to print in one go or download.'),
            'subscriber' => $s, 'bn' => $bn, 'packs' => $packs, 'covers' => $covers, 'badKey' => ! $s && filled($request->query('k')),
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
