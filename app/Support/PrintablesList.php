<?php

namespace App\Support;

use App\Models\PrintableSubscriber;
use App\Notifications\PrintablesLink;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL as SignedUrl;
use Illuminate\Support\Str;

/**
 * D469: the parents-and-teachers list for free printables, and the count of prints and downloads.
 *
 * A single sheet is free; its Print or Download button asks for an e-mail address once (D480, needed since D511).
 * A whole set at once (the pack: a category of coloring pages and, D471, a
 * tracing page's whole set, a maths page's sheets across its levels with answer keys, the teachers' forms) is sent by e-mail:
 * the visitor gives an address, one mail carries a link with their own key, and opening that link confirms the address.
 * The list is apart from the magazine's (PrintableSubscriber, never NewsletterSubscriber). Letters to it go only on the
 * owner's click in /desk → চিঠি (audiences pl_all, pl_en, pl_bn); nothing here sends a campaign by itself.
 *
 * The counter keeps totals per page, action and day: no IP, cookie or identifier.
 */
final class PrintablesList
{
    /** What the counter accepts. 'gate_skip' (the box's old "No thanks", D480) is not sent by the page since D511; it stays
     *  here so the old totals stay readable and a browser still running the old script is counted truthfully. */
    public const ACTIONS = ['print', 'download', 'zip', 'pack_ask', 'pack_open', 'join', 'gate', 'gate_join', 'gate_skip'];

    /** Languages a subscriber can be filed under (the page's language); anything else is filed as English. */
    public const LANGS = ['en', 'bn', 'hi'];

    /** The same address gets at most one mail in this many seconds. */
    public const RESEND_SECONDS = 120;

    /** The newsletter audiences that are this list: audience => language (null = everyone). */
    public const AUDIENCES = ['pl_all' => null, 'pl_en' => 'en', 'pl_bn' => 'bn'];

    public static function lang(?string $lang): string
    {
        return in_array($lang, self::LANGS, true) ? $lang : 'en';
    }

    /** Bengali wording for Bengali pages, English for every other language. */
    public static function bn(?string $lang): bool
    {
        return $lang === 'bn';
    }

    /** The sentence shown beside the form, kept with the subscriber as the proof of what was agreed to. */
    public static function consent(string $lang, string $kind = 'pack'): string
    {
        if (self::bn($lang)) {
            return $kind === 'pack'
                ? 'লিংকটি এখনই ই-মেলে যাবে, আর মাসে মোটামুটি দু’বার নতুন ছাপার পাতার খবর। যখন খুশি বন্ধ করা যায়।'
                : 'একটি নিশ্চিত করার লিংক ই-মেলে যাবে; তারপর মাসে মোটামুটি দু’বার নতুন ছাপার পাতার খবর। যখন খুশি বন্ধ করা যায়।';
        }

        return $kind === 'pack'
            ? 'We will e-mail you the link now, and new free printables about twice a month. Unsubscribe any time.'
            : 'We will e-mail you a link to confirm, then new free printables about twice a month. Unsubscribe any time.';
    }

    /**
     * D485: the same one list, asked from a Bengali tool that is not for children (an invitation card, a letter to a bank,
     * a calendar, a handwriting sheet). The box and the card there spoke of parents, teachers, worksheets and coloring
     * pictures. These words say only what the list sends: news of new pages and tools to print, about twice a month. The
     * consent sentence (consent()) and the 18+ stay as they are. A page asks for them with hp.pl-for = 'all'.
     */
    public const FOR_ALL = [
        'p' => 'ছাপার নতুন পাতা আর টুল এলে ই-মেলে খবর পাবেন, মাসে মোটামুটি দু’বার। বিনামূল্যে।',
        // D511: the line of the box before a print, where the address is now needed
        'gate' => 'বিনামূল্যে। এই ব্রাউজারে একবারই ই-মেল চাওয়া হবে। ছাপার নতুন পাতা আর টুল এলে খবর পাবেন, মাসে মোটামুটি দু’বার।',
        'who' => 'শুধু প্রাপ্তবয়স্কদের জন্য (১৮+)',
    ];

    /** Is this page's box for everyone (FOR_ALL), not only parents and teachers? Bengali pages only. */
    public static function forAll(?string $lang): bool
    {
        return self::bn($lang) && request()->attributes->get('hp.pl-for') === 'all';
    }

    /**
     * D480: the box shown before a print or download: its words, by language. The verb follows the button pressed.
     * D511 (owner, 2026-12-26): the address is needed, so there are no "No thanks" words; the line says what it costs
     * (nothing), that it is asked once, and what comes by e-mail. The consent sentence under the form says the rest.
     */
    public static function gateWords(string $lang): array
    {
        return self::bn($lang) ? [
            'h' => ['print' => 'ছাপতে আপনার ই-মেল দিন', 'download' => 'নামাতে আপনার ই-মেল দিন'],
            'p' => 'বিনামূল্যে। এই ব্রাউজারে একবারই ই-মেল চাওয়া হবে। নতুন লেখার পাতা, চার্ট আর রং করার ছবি এলে খবর পাবেন, মাসে মোটামুটি দু’বার।',
            'go' => ['print' => 'যোগ দিয়ে ছাপুন', 'download' => 'যোগ দিয়ে নামান'],
            'close' => 'বন্ধ করুন', 'wait' => 'একটু অপেক্ষা করুন…', 'error' => 'পাঠানো গেল না। আবার চেষ্টা করুন।',
        ] : [
            'h' => ['print' => 'Enter your e-mail to print', 'download' => 'Enter your e-mail to download'],
            'p' => 'Free. We ask for your e-mail once in this browser. About twice a month we send new worksheets, charts and coloring pages.',
            'go' => ['print' => 'E-mail me new sheets, and print', 'download' => 'E-mail me new sheets, and download'],
            'close' => 'Close', 'wait' => 'One moment…', 'error' => 'That did not go through. Please try again.',
        ];
    }

    /**
     * What the page says after the form is sent: the same words whoever asked, with the address as it was typed, so a
     * slip of the finger is seen at once (UX review, 2026-12-23). The form stays under it for another try.
     */
    public static function answer(string $lang, string $email): string
    {
        $email = mb_strtolower(trim($email));

        return self::bn($lang)
            ? 'লিংকটি '.$email.' ঠিকানায় পাঠানো হয়েছে। কয়েক মিনিটে না এলে স্প্যাম ফোল্ডারটি দেখুন। ঠিকানা ভুল? নিচে আবার লিখুন।'
            : 'We sent the link to '.$email.'. Not there in a few minutes? Look in the spam folder. Wrong address? Enter it again below.';
    }

    /** A page address of this site, letter for letter: "/coloring-pages/animals/". Anything else is null. */
    public static function path(?string $raw): ?string
    {
        $raw = (string) $raw;

        return strlen($raw) <= 120 && preg_match('#^/(?:[a-z0-9]+(?:-[a-z0-9]+)*/){0,4}$#', $raw) ? $raw : null;
    }

    /** One more print, download or pack on a page today. Totals only. */
    public static function count(string $action, string $path, ?CarbonInterface $at = null): bool
    {
        if (! in_array($action, self::ACTIONS, true) || self::path($path) === null) {
            return false;
        }
        $count = DB::getQueryGrammar()->wrap('count');
        DB::table('print_counts')->upsert(
            [['day' => ($at ?? now('Asia/Kolkata'))->toDateString(), 'path' => $path, 'action' => $action, 'count' => 1]],
            ['day', 'path', 'action'],
            ['count' => DB::raw($count.' + 1')],
        );

        return true;
    }

    /** The families of packs, in the library's order (D471). */
    public const FAMILIES = ['coloring' => 'Coloring pages', 'tracing' => 'Tracing sheets', 'worksheets' => 'Worksheets and forms', 'puzzles' => 'Puzzles and dot to dot'];

    /** D471: the mazes pack: how many mazes of each size, easiest first (sizes: resources/js/tools/pack.js MAZE_SIZES). */
    public const MAZE_PACK = ['easy' => 4, 'medium' => 4, 'hard' => 4];

    /** D471: the pages whose pack is drawn by the puzzle and dot-to-dot scripts. */
    public const PUZZLE_PACKS = [DotsAndDays::DOTS, PuzzlePages::MAZES, PuzzlePages::COLOR];

    /** A pack's own page: a coloring category's under the category, a tracing or worksheet pack's under /printables/pack/ (D471). */
    public static function packUrl(string $id, ?PrintableSubscriber $s = null): string
    {
        $path = self::sheetPack($id) ? '/printables/pack/'.$id : '/'.ColoringPages::HUB.'/'.$id.'/all';

        return Url::to($path).($s ? '?k='.$s->token : '');
    }

    /** D471: is this the id of a tracing or worksheet pack (not a coloring category)? */
    public static function sheetPack(string $id): bool
    {
        return isset(TracingSheets::KIND[$id]) || isset(KidsLearning::PACKS[$id]) || $id === KidsLearning::FORMS_PACK || in_array($id, self::PUZZLE_PACKS, true);
    }

    /**
     * D471: one pack, whatever its family: a coloring category, a tracing set page, a maths page or the teachers' forms.
     * 'count' is pictures or sheets, 'keys' the answer keys after them, 'page' the page the pack belongs to (where a
     * visitor without a key is sent, and the address the counter files the pack under).
     *
     * @return array{id: string, family: string, name: string, title: string, what: ?string, count: int, keys: int, unit: string, lang: string, page: string}|null
     */
    public static function pack(?string $id): ?array
    {
        if ($id === null || $id === '') {
            return null;
        }
        if ($t = TracingSheets::pack($id)) {
            return ['id' => $id, 'family' => 'tracing', 'keys' => 0, 'unit' => 'sheet', 'page' => TracingSheets::url($id)] + $t;
        }
        if (in_array($id, self::PUZZLE_PACKS, true)) {
            $mazes = array_sum(self::MAZE_PACK);
            $dots = count(DotsAndDays::pictures());
            $colors = count(PuzzlePages::pictures());
            [$name, $title, $what, $n, $keys, $keysWord] = match ($id) {
                DotsAndDays::DOTS => ['Dot to dot', 'Dot to Dot Printables', 'All '.$dots.' connect-the-dots pictures, easy to hard, one to a sheet, then the finished pictures drawn small for checking.', $dots, (int) ceil($dots / 6), 'the finished pictures'],
                PuzzlePages::MAZES => ['Printable mazes', 'Printable Mazes for Kids', $mazes.' different mazes, '.self::MAZE_PACK['easy'].' easy, '.self::MAZE_PACK['medium'].' medium and '.self::MAZE_PACK['hard'].' hard, followed by their solutions. The mazes are new every day.', $mazes, $mazes, 'solutions'],
                PuzzlePages::COLOR => ['Color by number', 'Color by Number Printables', 'All '.$colors.' color-by-number pictures, one to a sheet.', $colors, 0, 'answer keys'],
            };

            return ['id' => $id, 'family' => 'puzzles', 'name' => $name, 'title' => $title, 'what' => $what, 'count' => $n, 'keys' => $keys, 'keysWord' => $keysWord,
                'unit' => 'sheet', 'lang' => 'en', 'page' => Url::to('/'.$id)];
        }
        if (self::sheetPack($id)) {
            $w = KidsLearning::pack($id);
            unset($w['sheets']);

            return ['id' => $id, 'family' => 'worksheets', 'unit' => 'sheet', 'lang' => 'en',
                'page' => $id === KidsLearning::FORMS_PACK ? KidsLearning::url(array_key_first(KidsLearning::FORMS)) : KidsLearning::url($id)] + $w;
        }
        $c = ColoringPages::categories()[$id] ?? null;
        if (! $c) {
            return null;
        }

        return ['id' => $id, 'family' => 'coloring', 'name' => $c['name'], 'title' => $c['title'], 'what' => null, 'count' => (int) (ColoringPages::counts()[$id] ?? 0), 'keys' => 0,
            'unit' => 'picture', 'lang' => 'en', 'page' => ColoringPages::url($id)];
    }

    /**
     * D471: the words of a pack's block on its page, by family: the heading, the sentence under it, the line about
     * single sheets, the one line under the tool ('hint') and what that line says to a visitor who holds a key ('open').
     *
     * @return array{h: string, p: string, note: string, hint: string, open: string}
     */
    public static function askWords(array $pack): array
    {
        $n = $pack['count'];
        if ($pack['family'] === 'coloring') {
            $pics = $n.' '.Str::plural('picture', $n);

            return ['h' => $pack['title'].': get all '.$pics.' in one go',
                'p' => 'One page with every picture: press Print once for the whole set, or download them all as a ZIP file. Tell us where to send the link.',
                'note' => 'Single pictures stay free to print one by one.', 'hint' => 'Want all '.$n.' at once? Get the full pack ↓', 'open' => 'Open the full pack: all '.$pics.' →'];
        }
        if (self::bn($pack['lang'])) {
            $num = Bn::num((string) $n);

            return ['h' => $pack['name'].': সব '.$num.'টি পাতা একসঙ্গে',
                'p' => $pack['what'].' এক পাতায় পুরো সেট: একবার ছাপুন চাপলেই সব পাতা, বা একটি PDF ফাইলে রেখে দিন। লিংকটি কোথায় পাঠাব বলুন।',
                'note' => 'একটি করে পাতা আগের মতোই বিনামূল্যে ছাপা যায়।', 'hint' => 'পুরো সেট চান? সব '.$num.'টি পাতা একসঙ্গে নিন ↓', 'open' => 'পুরো প্যাক খুলুন: '.$num.'টি পাতা →'];
        }
        $sheets = $n.' sheets'.($pack['keys'] ? ' with '.($pack['keysWord'] ?? 'answer keys') : '');

        return ['h' => $pack['name'].': get all '.$sheets.' in one go',
            'p' => $pack['what'].' One page with the whole pack: press Print once, one sheet to a page, or save it as one PDF file. Tell us where to send the link.',
            'note' => 'Single sheets stay free to print one by one.', 'hint' => 'Want the whole set? Get all '.$sheets.' in one go ↓', 'open' => 'Open the full pack: '.$sheets.' →'];
    }

    /** D471: the tracing and worksheet packs there are: id => pack. (The coloring packs: packs().) */
    public static function sheetPacks(): array
    {
        $out = [];
        foreach ([...array_keys(TracingSheets::KIND), ...array_keys(KidsLearning::PACKS), KidsLearning::FORMS_PACK, ...self::PUZZLE_PACKS] as $id) {
            $out[$id] = self::pack($id);
        }

        return $out;
    }

    /** D471: the family a counted page belongs to (the counter files a pack under its page's address), or null. */
    public static function familyOf(string $path): ?string
    {
        $first = explode('/', trim($path, '/'))[0] ?? '';
        if ($first === ColoringPages::HUB) {
            return 'coloring';
        }

        return TracingSheets::packFor($first) ? 'tracing' : (KidsLearning::packFor($first) ? 'worksheets' : (in_array($first, self::PUZZLE_PACKS, true) ? 'puzzles' : null));
    }

    /** D471, /desk: packs asked for and opened in the last $days days, by family: family => [asked, opened]. */
    public static function byFamily(int $days, ?CarbonInterface $now = null): array
    {
        $out = array_fill_keys(array_keys(self::FAMILIES), ['asked' => 0, 'opened' => 0]);
        $rows = DB::table('print_counts')->where('day', '>=', self::since($days, $now))->whereIn('action', ['pack_ask', 'pack_open'])->get(['path', 'action', 'count']);
        foreach ($rows as $r) {
            $family = self::familyOf($r->path);
            if ($family) {
                $out[$family][$r->action === 'pack_ask' ? 'asked' : 'opened'] += (int) $r->count;
            }
        }

        return $out;
    }

    public static function libraryUrl(?PrintableSubscriber $s = null): string
    {
        return Url::to('/printables/library').($s ? '?k='.$s->token : '');
    }

    public static function unsubscribeUrl(int $id): string
    {
        return SignedUrl::signedRoute('printables.unsubscribe', ['subscriber' => $id]);
    }

    /** The subscriber a link's key belongs to, unless they left the list or their mail came back. */
    public static function byToken(mixed $token): ?PrintableSubscriber
    {
        if (! is_string($token) || ! preg_match('/^[A-Za-z0-9]{40}$/', $token)) {
            return null;
        }
        $s = PrintableSubscriber::where('token', $token)->first();

        return $s && $s->active() && hash_equals($s->token, $token) ? $s : null;
    }

    /** A link from the mail was opened: that confirms the address; a pack is counted. */
    public static function opened(PrintableSubscriber $s, bool $pack): void
    {
        $s->forceFill([
            'status' => 'subscribed', 'consented_at' => $s->consented_at ?? now(), 'last_seen_at' => now(),
            'packs_opened' => $s->packs_opened + ($pack ? 1 : 0),
        ])->save();
    }

    /**
     * The form was sent. A new address is filed as unconfirmed; a known one is left as it is. One mail goes with the
     * link (a pack's, or the library's), unless its mail bounced or it was mailed in the last two minutes. An address
     * that had left the list gets the link too, and comes back only by opening it. Returns whether a mail went (the page never says).
     */
    public static function ask(string $email, string $lang, ?string $role, string $kind, ?string $path, ?string $pack = null): bool
    {
        $email = mb_strtolower(trim($email));
        $lang = self::lang($lang);
        $kind = in_array($kind, ['pack', 'gate'], true) ? $kind : 'card';   // D480: 'gate' = the box shown before a print
        $role = in_array($role, PrintableSubscriber::ROLES, true) ? $role : null;
        $s = PrintableSubscriber::where('email', $email)->first();
        if ($s && $s->status === 'bounced') {
            return false;   // the mail came back, or the mail service reported a complaint: never mailed again
        }
        if ($s && $s->last_mail_at && $s->last_mail_at->gt(now()->subSeconds(self::RESEND_SECONDS))) {
            return false;
        }
        if ($s && $s->status === 'unsubscribed') {
            // Someone who left types the address in again (UX review, 2026-12-23): they may come back. The row waits as
            // unconfirmed with a NEW key, so no link from an old mail can bring it back: only opening this mail's link
            // does, and that is the fresh consent. Until then no letter goes to it.
            $s->forceFill(['status' => 'unconfirmed', 'token' => Str::random(40), 'consented_at' => null, 'unsubscribed_at' => null, 'confirm_sent_at' => now(),
                'lang' => $lang, 'source_kind' => $kind, 'source_path' => self::path($path), 'consent_text' => self::consent($lang, $kind)]);
        }
        if (! $s) {
            $s = new PrintableSubscriber(['email' => $email, 'lang' => $lang, 'status' => 'unconfirmed', 'token' => Str::random(40),
                'source_kind' => $kind, 'source_path' => self::path($path), 'consent_text' => self::consent($lang, $kind), 'confirm_sent_at' => now()]);
        }
        $s->role = $s->role ?: $role;
        $s->last_mail_at = now();
        $s->save();
        Notification::route('mail', $email)->notify(new PrintablesLink($s, $pack));

        return true;
    }

    /** The owner's "remove", or the link under a letter: the row stays, and no letter goes to it unless the person signs up again and opens the new link. */
    public static function unsubscribe(PrintableSubscriber $s): void
    {
        if ($s->status !== 'unsubscribed') {
            $s->forceFill(['status' => 'unsubscribed', 'unsubscribed_at' => now()])->save();
        }
    }

    /**
     * A bounce or a spam complaint reported by the mail service: filed as "bounced", which the form never lifts (a
     * person who unsubscribed by the link may come back by the form; an address reported as spam or dead may not).
     */
    public static function suppress(string $email, string $why): void
    {
        PrintableSubscriber::whereRaw('LOWER(email) = ?', [mb_strtolower($email)])->where('status', '!=', 'bounced')
            ->update(['status' => 'bounced', 'unsubscribed_at' => now()]);
    }

    /** Addresses a letter to this list goes to: [email, id], confirmed and still on the list, of the audience's language. */
    public static function recipients(string $audience)
    {
        $lang = self::AUDIENCES[$audience] ?? null;

        return PrintableSubscriber::mailable()->when($lang, fn ($q) => $q->where('lang', $lang))->get(['id', 'email']);
    }

    /** The packs there are: category slug => [title, pictures], only categories shown to readers. */
    public static function packs(): array
    {
        $cats = ColoringPages::categories();
        $out = [];
        foreach (ColoringPages::listed() as $slug => $n) {
            $out[$slug] = ['title' => $cats[$slug]['title'], 'name' => $cats[$slug]['name'], 'count' => $n];
        }

        return $out;
    }

    /** /desk: how many, by language, by parent or teacher, by where they came from. */
    public static function totals(): array
    {
        $by = fn (string $col) => PrintableSubscriber::mailable()->selectRaw($col.' as k, count(*) as n')->groupBy($col)->pluck('n', 'k')->map(fn ($n) => (int) $n)->all();
        $status = PrintableSubscriber::selectRaw('status as k, count(*) as n')->groupBy('status')->pluck('n', 'k')->map(fn ($n) => (int) $n)->all();

        return [
            'confirmed' => $status['subscribed'] ?? 0, 'waiting' => $status['unconfirmed'] ?? 0,
            'unsubscribed' => ($status['unsubscribed'] ?? 0) + ($status['bounced'] ?? 0),
            'lang' => $by('lang'), 'role' => $by('role'), 'source' => $by('source_kind'),
        ];
    }

    /** /desk: the pages printed and downloaded most in the last $days days: [path, prints, downloads, total]. */
    public static function top(int $days, int $limit = 20, ?CarbonInterface $now = null): array
    {
        $rows = DB::table('print_counts')->where('day', '>=', self::since($days, $now))->whereIn('action', ['print', 'download', 'zip'])->get(['path', 'action', 'count']);
        $out = [];
        foreach ($rows as $r) {
            $out[$r->path] ??= ['path' => $r->path, 'print' => 0, 'download' => 0, 'total' => 0];
            $out[$r->path][$r->action === 'print' ? 'print' : 'download'] += (int) $r->count;
            $out[$r->path]['total'] += (int) $r->count;
        }
        usort($out, fn ($a, $b) => [$b['total'], $a['path']] <=> [$a['total'], $b['path']]);

        return array_slice($out, 0, $limit);
    }

    /** /desk: how often an action happened in the last $days days, on every page together. */
    public static function sum(string $action, int $days, ?CarbonInterface $now = null): int
    {
        return (int) DB::table('print_counts')->where('day', '>=', self::since($days, $now))->where('action', $action)->sum('count');
    }

    /** /desk: how often an action happened since the counter began (D511: the old "No thanks" presses, which no longer happen). */
    public static function ever(string $action): int
    {
        return (int) DB::table('print_counts')->where('action', $action)->sum('count');
    }

    private static function since(int $days, ?CarbonInterface $now): string
    {
        return ($now ?? now('Asia/Kolkata'))->copy()->subDays($days - 1)->toDateString();
    }
}
