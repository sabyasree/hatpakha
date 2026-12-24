<?php

namespace App\Support;

use App\Models\BundleBuyer;
use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Support\Str;

/**
 * D475: paid printable bundles for parents and teachers in India (Razorpay: UPI, cards, net banking).
 *
 * A bundle is made ONLY of packs the site's own generators already draw (PrintablesList::pack). Nothing free is
 * renamed as paid: every single sheet and every single pack stays free (a pack by e-mail, D469/D471). What the money
 * buys is the convenience: the packs for a class together on the buyer's own page, with a link that stays theirs, no
 * sign-up to the mailing list, and a ready PDF when the owner has uploaded one. Page counts are counted from the
 * generators, never typed in.
 */
final class Bundles
{
    public const HOME = 'printable-bundles';

    /** Prices in rupees, by size. The owner raises a price here. */
    public const PRICES = ['mini' => 29, 'class' => 49, 'big' => 99, 'all' => 149];

    /** Every coloring category (counted from the approved pictures). */
    public const COLORING = '*coloring';

    /** id => name, size, who it is for, one true sentence, and its packs (ids of PrintablesList::pack). */
    public const BUNDLES = [
        'nursery-kg-tracing' => ['name' => 'Nursery to KG tracing', 'size' => 'class', 'for' => 'Nursery, LKG, UKG',
            'what' => 'Capital and small letters, numbers 1 to 20, pre-writing lines and cutting practice.',
            'packs' => ['pre-writing-worksheets', 'alphabet-tracing-worksheets', 'number-tracing-worksheets', 'cutting-practice-worksheets']],
        'hindi-varnamala' => ['name' => 'Hindi varnamala starter', 'size' => 'mini', 'for' => 'Nursery to Class 1',
            'what' => 'Every swar and vyanjan to trace, with pre-writing lines and numbers to begin with.',
            'packs' => ['hindi-varnamala-worksheets', 'pre-writing-worksheets', 'number-tracing-worksheets']],
        'bengali-borno' => ['name' => 'Bengali alphabet starter', 'size' => 'mini', 'for' => 'Nursery to Class 1',
            'what' => 'Every Bengali vowel, consonant and number to trace, with pre-writing lines to begin with.',
            'packs' => ['bengali-alphabet-worksheets', 'pre-writing-worksheets']],
        'kg-maths' => ['name' => 'KG maths', 'size' => 'class', 'for' => 'LKG, UKG',
            'what' => 'Counting, number names, before and after, shapes and the hundred chart, with answer keys.',
            'packs' => ['kindergarten-math-worksheets', 'counting-worksheets', 'number-names-worksheets', 'before-after-between-worksheets', 'shapes-worksheets', 'hundred-chart-printable']],
        'class-1-maths' => ['name' => 'Class 1 and 2 maths', 'size' => 'class', 'for' => 'Class 1, Class 2',
            'what' => 'Addition, subtraction, skip counting, telling time and tables 2 to 20, with answer keys.',
            'packs' => ['addition-worksheets', 'subtraction-worksheets', 'skip-counting-worksheets', 'telling-time-worksheets', 'tables-2-to-20', 'multiplication-chart']],
        'puzzles-and-mazes' => ['name' => 'Puzzles and mazes', 'size' => 'mini', 'for' => 'Ages 4 to 9',
            'what' => 'Dot to dot, mazes with solutions and color by number.',
            'packs' => ['dot-to-dot-printables', 'printable-mazes', 'color-by-number']],
        'coloring-all' => ['name' => 'All coloring pages', 'size' => 'big', 'for' => 'Ages 3 to 9',
            'what' => 'Every coloring category on the site, each to print in one go or download as a ZIP file.',
            'packs' => [self::COLORING]],
        'all-in-one' => ['name' => 'All-in-one', 'size' => 'all', 'for' => 'Nursery to Class 2, parents and teachers',
            'what' => 'Everything in the other bundles, and the teachers’ forms.',
            'packs' => ['*all']],
    ];

    public static function enabled(): bool
    {
        return Razorpay::enabled();
    }

    public static function url(string $path = ''): string
    {
        return Url::to('/'.self::HOME.($path !== '' ? '/'.$path : ''));
    }

    public static function price(string $id): ?int
    {
        return isset(self::BUNDLES[$id]) ? self::PRICES[self::BUNDLES[$id]['size']] * 100 : null;
    }

    public static function off(string $id): bool
    {
        return rescue(fn () => Setting::get('bundle.off.'.$id), null, false) === '1';
    }

    public static function setOff(string $id, bool $off): void
    {
        isset(self::BUNDLES[$id]) && Setting::put('bundle.off.'.$id, $off ? '1' : null);
    }

    /** The pack ids of a bundle, in order, with nothing twice. */
    public static function packIds(string $id): array
    {
        $out = [];
        foreach (self::BUNDLES[$id]['packs'] ?? [] as $pack) {
            if ($pack === '*all') {
                foreach (array_keys(self::BUNDLES) as $other) {
                    $other !== $id && array_push($out, ...self::packIds($other));
                }
                $out[] = KidsLearning::FORMS_PACK;
            } elseif ($pack === self::COLORING) {
                array_push($out, ...array_keys(PrintablesList::packs()));
            } else {
                $out[] = $pack;
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * A bundle with its packs and its true size: 'sheets' is every sheet and answer key the generators draw for it.
     * Null for an unknown bundle or one with nothing in it.
     */
    public static function get(string $id): ?array
    {
        if (! isset(self::BUNDLES[$id])) {
            return null;
        }
        $packs = [];
        $sheets = 0;
        foreach (self::packIds($id) as $packId) {
            $p = PrintablesList::pack($packId);
            if ($p && $p['count'] > 0) {
                $packs[$packId] = $p;
                $sheets += $p['count'] + $p['keys'];
            }
        }
        if (! $packs) {
            return null;
        }

        return ['id' => $id, 'packs' => $packs, 'sheets' => $sheets, 'rupees' => self::PRICES[self::BUNDLES[$id]['size']], 'pdf' => self::hasPdf($id)] + self::BUNDLES[$id];
    }

    /** The bundles on sale: switched on in /desk and not empty. */
    public static function onSale(): array
    {
        $out = [];
        foreach (array_keys(self::BUNDLES) as $id) {
            if (! self::off($id) && ($b = self::get($id))) {
                $out[$id] = $b;
            }
        }

        return $out;
    }

    /** The ready PDF the owner uploaded for a bundle: outside the public folder, streamed only to a buyer's key. */
    public static function pdfPath(string $id): string
    {
        return storage_path('app/private/bundles/'.$id.'.pdf');
    }

    public static function hasPdf(string $id): bool
    {
        return isset(self::BUNDLES[$id]) && is_file(self::pdfPath($id));
    }

    /**
     * The checkout form was sent. @return array{0: ?Payment, 1: ?string}
     */
    public static function buy(string $id, string $email, bool $joinList): array
    {
        $paise = self::price($id);
        if (! self::enabled() || $paise === null || self::off($id) || ! self::get($id)) {
            return [null, 'off'];
        }

        return Payments::create('bundle', $id, $email, $paise, null, null, $joinList ? ['list' => 1] : []);
    }

    /** Called once by Payments::paid(): the buyer gets their own key (one per address) and the mail with the link and the receipt. */
    public static function fulfil(Payment $p): void
    {
        $buyer = self::buyerFor($p->email);
        $b = self::BUNDLES[$p->item] ?? null;
        Payments::mail($p->email, [
            'bn' => false, 'subject' => 'Your printable bundle: '.($b['name'] ?? 'Hatpakha'), 'title' => 'Your bundle is ready',
            'lines' => ['Thank you. The button below opens your own page with "'.($b['name'] ?? 'your bundle').'": every set in it prints in one go, one sheet to a page, on A4 or Letter.',
                'The link is your own. Keep this e-mail and you can open your bundles again any time. Please do not share the link.'],
            'button' => 'Open my bundles', 'url' => self::mineUrl($buyer).'#'.$p->item,
            'receipt' => Payments::receiptRows($p),
        ]);
        // Only if the separate box was ticked: the printables list of D469, with its own confirming mail and consent sentence.
        if (($p->notes['list'] ?? null) && ! \App\Models\PrintableSubscriber::where('email', $p->email)->exists()) {
            rescue(fn () => PrintablesList::ask($p->email, 'en', null, 'card', '/'.self::HOME.'/'), null, true);
        }
    }

    public static function buyerFor(string $email): BundleBuyer
    {
        return BundleBuyer::firstOrCreate(['email' => mb_strtolower(trim($email))], ['token' => Str::random(40)]);
    }

    public static function mineUrl(BundleBuyer $b): string
    {
        return self::url('mine').'?k='.$b->token;
    }

    public static function byToken(mixed $token): ?BundleBuyer
    {
        if (! is_string($token) || ! preg_match('/^[A-Za-z0-9]{40}$/', $token)) {
            return null;
        }
        $b = BundleBuyer::where('token', $token)->first();

        return $b && hash_equals($b->token, $token) ? $b : null;
    }

    /** The bundles a buyer has paid for and not been refunded: ids, newest first. */
    public static function bought(BundleBuyer $b): array
    {
        return Payment::where('kind', 'bundle')->where('email', $b->email)->where('status', 'paid')->latest('paid_at')->pluck('item')
            ->filter(fn ($id) => isset(self::BUNDLES[$id]))->unique()->values()->all();
    }

    /** Does this key open this pack (it is in a bundle the buyer paid for)? Returns the buyer, or null. */
    public static function opens(mixed $token, string $packId): ?BundleBuyer
    {
        $b = self::byToken($token);
        if (! $b) {
            return null;
        }
        foreach (self::bought($b) as $id) {
            if (in_array($packId, self::packIds($id), true)) {
                return $b;
            }
        }

        return null;
    }

    /** A pack's address for a buyer: the same pack page a subscriber gets, opened by the buyer's key. */
    public static function packUrl(string $packId, BundleBuyer $b): string
    {
        return PrintablesList::packUrl($packId).'?b='.$b->token;
    }

    /** /desk: sold and earned per bundle (refunds not counted). */
    public static function sales(): array
    {
        $rows = Payment::where('kind', 'bundle')->where('status', 'paid')->selectRaw('item, count(*) as n, sum(amount_paise) as paise')->groupBy('item')->get()->keyBy('item');
        $out = [];
        foreach (self::BUNDLES as $id => $b) {
            $out[$id] = ['n' => (int) ($rows[$id]->n ?? 0), 'paise' => (int) ($rows[$id]->paise ?? 0)];
        }

        return $out;
    }
}
