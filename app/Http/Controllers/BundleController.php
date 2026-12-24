<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Bundles;
use App\Support\KidsHub;
use App\Support\Payments;
use App\Support\Printables;
use App\Support\Turnstile;
use App\Support\Url;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * D475: paid printable bundles for India. The public page (English), the checkout, and a buyer's own page, which
 * opens only with the key from their mail, is never indexed, never kept by a shared cache and carries no ads.
 */
class BundleController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Bundles::enabled(), 404);
        $bundles = Bundles::onSale();
        abort_if($bundles === [], 404);
        $this->english();
        $request->attributes->set('hp.pay', true);
        $crumbs = [['Hatpakha', Url::to('/')], ['Free Printables', Printables::url()], ['Kids', KidsHub::url()], ['Printable bundles', Bundles::url()]];

        return view('bundles.index', [
            'seo' => new Seo(title: 'Printable Bundles for Nursery to Class 2: Tracing, Maths, Hindi and Bengali', lang: 'en', canonical: Bundles::url(),
                description: 'Low-priced printable bundles for parents and teachers in India: tracing, Hindi varnamala, Bengali alphabet, KG and Class 1 maths, puzzles. Pay by UPI, card or net banking. Every single sheet stays free.',
                jsonLd: [JsonLd::breadcrumbs($crumbs)]),
            'crumbs' => $crumbs, 'bundles' => $bundles,
        ]);
    }

    /** POST /printable-bundles/buy/: the checkout form. Answers with what Razorpay Checkout needs; the price is the server's. */
    public function buy(Request $request)
    {
        abort_unless(Bundles::enabled(), 404);
        $json = fn (array $d, int $status = 200) => response()->json($d, $status)->withHeaders(['Cache-Control' => 'private, no-store']);
        if (filled($request->input('website'))) {
            return $json(['ok' => false, 'message' => 'Please try again.'], 422);
        }
        $v = Validator::make($request->all(), ['email' => ['required', 'string', 'email:rfc', 'max:190'], 'bundle' => ['required', 'string', 'in:'.implode(',', array_keys(Bundles::BUNDLES))]],
            ['email.*' => 'Please enter a correct e-mail address: your link and receipt go there.', 'bundle.*' => 'Please choose a bundle.']);
        if ($v->fails()) {
            return $json(['ok' => false, 'message' => $v->errors()->first()], 422);
        }
        if (! Turnstile::passes($request->input('cf-turnstile-response'), $request->ip(), 'newsletter')) {
            return $json(['ok' => false, 'message' => 'The check did not pass. Please try again.'], 422);
        }
        $d = $v->validated();
        [$p, $error] = Bundles::buy($d['bundle'], $d['email'], $request->boolean('list'));
        if (! $p) {
            return $json(['ok' => false, 'message' => 'We could not start the payment just now. Please try again in a little while.'], 503);
        }

        return $json(['ok' => true, 'checkout' => Payments::checkout($p, Bundles::BUNDLES[$p->item]['name'].' (printable bundle)')]);
    }

    /** /printable-bundles/mine/?k=…: the buyer's own bundles. */
    public function mine(Request $request)
    {
        $this->english();
        $buyer = Bundles::byToken($request->query('k'));
        $bought = [];
        if ($buyer) {
            $buyer->forceFill(['last_seen_at' => now()])->save();
            foreach (Bundles::bought($buyer) as $id) {
                if ($b = Bundles::get($id)) {
                    $bought[$id] = $b;
                }
            }
        }

        return response()->view('bundles.mine', [
            'seo' => new Seo(title: 'Your printable bundles', lang: 'en', noindex: true, canonical: Bundles::url('mine')),
            'buyer' => $buyer, 'bought' => $bought, 'shop' => Bundles::enabled() && Bundles::onSale() !== [],
        ], $buyer ? 200 : 403)->withHeaders(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex, nofollow']);
    }

    /** /printable-bundles/pdf/{bundle}/?k=…: the ready PDF the owner uploaded, only for a buyer of that bundle. */
    public function pdf(Request $request, string $bundle)
    {
        $buyer = Bundles::byToken($request->query('k'));
        abort_unless($buyer && in_array($bundle, Bundles::bought($buyer), true) && Bundles::hasPdf($bundle), 404);

        return response()->download(Bundles::pdfPath($bundle), 'hatpakha-'.$bundle.'.pdf', ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex, nofollow']);
    }

    private function english(): void
    {
        app()->setLocale('en');
        request()->attributes->set('hp.usa-footer', true);
    }
}
