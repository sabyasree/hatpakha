<?php

use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegacyController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

/*
| URL policy: docs/SEO.md §1. Old WordPress URLs must keep working — never change a
| public pattern without adding a 301 and a test in tests/Feature/SeoUrlTest.php.
*/

Route::get('/', HomeController::class)->name('home');

// Crawlers
Route::get('/robots.txt', [SitemapController::class, 'robots']);
Route::get('/llms.txt', [SitemapController::class, 'llms']);   // D126
Route::get('/indexnow.txt', fn () => response(\App\Support\IndexNow::key())->header('Content-Type', 'text/plain; charset=UTF-8'));   // D312

// D127/D128: Hatpakha as an app, and phone notifications (with or without an account)
// D175: পাঠকের কলম, the weekly reader theme
Route::get('/kolom', [\App\Http\Controllers\KolomController::class, 'index'])->name('kolom');
Route::post('/kolom', [\App\Http\Controllers\KolomController::class, 'store'])->middleware('throttle:6,1');
Route::get('/kolom/{slug}', [\App\Http\Controllers\KolomController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('kolom.show');
Route::get('/kolom/{slug}/{entry}', [\App\Http\Controllers\KolomController::class, 'entry'])->where('slug', '[a-z0-9-]+')->whereNumber('entry')->name('kolom.entry');   // D453: one picked entry, to share
// D184: a member's invite link: remembers who invited (a cookie, 30 days) and goes to the home page
Route::get('/bondhu/{code}', fn (string $code) => redirect(url('/').'/?utm_source=bondhu&utm_medium=referral&utm_campaign=invite')
    ->withCookie(cookie(\App\Support\Invites::COOKIE, preg_match('/^[a-z0-9]{8}$/', $code) ? $code : '', 60 * 24 * 30)))->middleware('throttle:60,1')->name('invite');
// D174, D177: the daily games and their leaderboard
Route::get('/khela', [\App\Http\Controllers\GameController::class, 'word'])->name('game');
Route::get('/khela/dhadha', [\App\Http\Controllers\GameController::class, 'riddle'])->name('game.riddle');
Route::get('/khela/dhadha/uttor', [\App\Http\Controllers\GameController::class, 'riddleAnswers'])->name('game.riddle.answers');   // 2026-12-02: "ধাঁধা উত্তর সহ"
Route::get('/khela/dhadha/{level}', [\App\Http\Controllers\GameController::class, 'riddle'])->whereIn('level', ['kothin'])->name('game.riddle.hard');   // D243
Route::get('/khela/probad', [\App\Http\Controllers\GameController::class, 'proverb'])->name('game.probad');   // D243
Route::get('/khela/aaj', [\App\Http\Controllers\GameController::class, 'hub'])->name('game.hub');   // D243
Route::get('/aaj', \App\Http\Controllers\MorningController::class)->name('morning');   // D441: today's Hatpakha on one page
Route::get('/poribar', \App\Http\Controllers\FamilyController::class)->name('family');   // D443: for the whole house
Route::get('/khela/shobdojobdo', [\App\Http\Controllers\GameController::class, 'crossword'])->name('game.cross');
Route::get('/khela/shobdojobdo/{level}', [\App\Http\Controllers\GameController::class, 'crossword'])->whereIn('level', ['sohoj', 'kothin'])->name('game.cross.level');   // D201
Route::get('/khela/board', [\App\Http\Controllers\GameController::class, 'board'])->name('game.board');
// D328: four more games and two ways to play with others
Route::get('/khela/banan', [\App\Http\Controllers\GameController::class, 'choice'])->defaults('game', 'banan')->name('game.banan');
Route::get('/khela/ek-shobde', [\App\Http\Controllers\GameController::class, 'choice'])->defaults('game', 'ekshobde')->name('game.ekshobde');
Route::get('/khela/akshorjal', [\App\Http\Controllers\GameController::class, 'jal'])->name('game.jal');
Route::get('/khela/quiz', [\App\Http\Controllers\GameController::class, 'quiz'])->name('game.quiz');
Route::get('/khela/lorai', [\App\Http\Controllers\GameController::class, 'lorai'])->name('game.lorai');
Route::get('/khela/lorai/{code}', [\App\Http\Controllers\GameController::class, 'lorai'])->where('code', '[a-z0-9]{8}')->name('game.lorai.show');
Route::post('/khela/lorai', [\App\Http\Controllers\GameController::class, 'loraiStore'])->middleware('throttle:6,1')->name('game.lorai.store');
Route::post('/khela/lorai/{code}', [\App\Http\Controllers\GameController::class, 'loraiStore'])->where('code', '[a-z0-9]{8}')->middleware('throttle:10,1')->name('game.lorai.answer');
Route::post('/khela/lorai/{code}/own', [\App\Http\Controllers\GameController::class, 'loraiOwn'])->where('code', '[a-z0-9]{8}')->middleware('throttle:6,1')->name('game.lorai.own');
Route::get('/khela/purono', [\App\Http\Controllers\GameController::class, 'practiceIndex'])->name('game.practice');   // D330
Route::get('/khela/purono/{game}/{date}', [\App\Http\Controllers\GameController::class, 'practice'])->where(['game' => 'shobdo|dhadha|shobdojobdo|probad|banan|ek-shobde|akshorjal', 'date' => '\d{4}-\d{2}-\d{2}'])->name('game.practice.day');
Route::post('/khela/adda', [\App\Http\Controllers\GameController::class, 'talk'])->middleware(['auth', 'throttle:6,10'])->name('game.talk');   // D331
Route::post('/khela/dhadha/pathan', [\App\Http\Controllers\GameController::class, 'sendRiddle'])->middleware(['auth', 'throttle:5,60'])->name('game.riddle.send');
Route::post('/khela/region', [\App\Http\Controllers\GameController::class, 'region'])->middleware(['auth', 'throttle:10,1'])->name('game.region');
Route::get('/khela/dol', [\App\Http\Controllers\GameController::class, 'teams'])->name('game.teams');
Route::post('/khela/dol', [\App\Http\Controllers\GameController::class, 'teamStore'])->middleware(['auth', 'throttle:5,1'])->name('game.teams.store');
Route::post('/khela/dol/leave', [\App\Http\Controllers\GameController::class, 'teamLeave'])->middleware('auth')->name('game.teams.leave');
Route::get('/khela/dol/{code}', [\App\Http\Controllers\GameController::class, 'team'])->where('code', '[a-z0-9]{7}')->name('game.team');
Route::post('/khela/dol/{code}/join', [\App\Http\Controllers\GameController::class, 'teamJoin'])->where('code', '[a-z0-9]{7}')->middleware(['auth', 'throttle:10,1'])->name('game.team.join');
Route::post('/khela/report', [\App\Http\Controllers\GameController::class, 'report'])->middleware('throttle:10,1')->name('game.report');   // D179
Route::post('/khela/score', [\App\Http\Controllers\GameController::class, 'score'])->middleware(['auth', 'throttle:20,1'])->name('game.score');
// D494: the খেলাঘর. The start and the score of a round (signed-in players; guests are counted as totals, bootstrap/app.php),
// a winner's own page, and LAST of every /khela/… address: a new game's page. A slug that is not a ready game is 404.
Route::post('/khela/arcade/start', [\App\Http\Controllers\ArcadeController::class, 'start'])->middleware(['auth', 'throttle:40,1'])->name('arcade.start');
Route::post('/khela/arcade/score', [\App\Http\Controllers\ArcadeController::class, 'score'])->middleware(['auth', 'throttle:40,1'])->name('arcade.score');
Route::post('/khela/arcade/stamp', [\App\Http\Controllers\ArcadeController::class, 'stamp'])->middleware(['auth', 'throttle:12,1'])->name('arcade.stamp');   // D495: the day's three tasks done
Route::post('/khela/arcade/welcomed', [\App\Http\Controllers\ArcadeController::class, 'welcomed'])->middleware(['auth', 'throttle:12,1'])->name('arcade.welcomed');
Route::post('/khela/arcade/report', [\App\Http\Controllers\ArcadeController::class, 'report'])->middleware('throttle:6,1')->name('arcade.report');   // D495: a wrong word or question
Route::get('/khela/arcade/place', [\App\Http\Controllers\ArcadeController::class, 'place'])->middleware('throttle:30,1')->name('arcade.place');
Route::get('/khela/'.\App\Support\ArcadeDaily::MIX, [\App\Http\Controllers\ArcadeController::class, 'mix'])->name('arcade.mix');
Route::get('/khela/bijoyi/{token}', [\App\Http\Controllers\ArcadeController::class, 'winner'])->where('token', '[tg][a-z0-9_\-]{1,110}')->name('arcade.winner');   // D495
Route::post('/khela/bijoyi/{token}/picture', [\App\Http\Controllers\ArcadeController::class, 'winnerPicture'])->where('token', '[tg][a-z0-9_\-]{1,110}')->middleware(['auth', 'throttle:6,1'])->name('arcade.winner.picture');
Route::get('/khela/{slug}', [\App\Http\Controllers\ArcadeController::class, 'play'])->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('arcade.play');
Route::get('/app', [\App\Http\Controllers\AppController::class, 'page'])->name('app');
// D169: বাংলা / English for the sign-in pages, account and menus. Back to the same page (on-site paths only).
Route::get('/language/{lang}', function (\Illuminate\Http\Request $request, string $lang) {
    $back = (string) $request->query('back', '/');
    if (! str_starts_with($back, '/') || str_starts_with($back, '//') || str_contains($back, '\\')) {
        $back = '/';
    }
    $request->user()?->forceFill(['site_locale' => $lang === 'en' ? 'en' : null])->save();

    return redirect($back)->withCookie(cookie()->forever(\App\Http\Middleware\SiteLocale::COOKIE, $lang))->header('X-Robots-Tag', 'noindex, nofollow');
})->whereIn('lang', ['bn', 'en'])->middleware('throttle:30,1')->name('language');

Route::post('/push', [\App\Http\Controllers\AppController::class, 'subscribe'])->middleware('throttle:20,1');
Route::post('/push/off', [\App\Http\Controllers\AppController::class, 'unsubscribe'])->middleware('throttle:20,1');
Route::post('/push/state', [\App\Http\Controllers\AppController::class, 'state'])->middleware('throttle:60,1');
Route::post('/push/test', [\App\Http\Controllers\AppController::class, 'test'])->middleware('throttle:5,1');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/sitemap-{type}.xml', [SitemapController::class, 'show'])->where('type', 'posts-\d+|sections|authors|issues|pages');

// Feeds (trailing slash is enforced by middleware; Laravel matches with or without it)
Route::get('/feed', [FeedController::class, 'site']);
Route::get('/category/{slug}/feed', [FeedController::class, 'section']);
Route::get('/author/{slug}/feed', [FeedController::class, 'author']);

// Archives
Route::get('/category/{slug}', [ArchiveController::class, 'section'])->name('section');
Route::get('/author/{slug}', [ArchiveController::class, 'author'])->name('author');
Route::get('/tag/{slug}', [ArchiveController::class, 'tag'])->name('tag');
Route::get('/archive', [ArchiveController::class, 'archiveIndex'])->name('archive');
Route::get('/notun-lekha', [ArchiveController::class, 'latest'])->name('latest');   // D382: the last five days, from the home page's আজকের লেখা
Route::get('/janun', [\App\Http\Controllers\JanunController::class, 'index'])->name('janun');   // D301: জেনে রাখুন
Route::get('/janun/bangla-calendar', [\App\Http\Controllers\BanglaCalendarController::class, 'index'])->name('calendar');   // D303
Route::get('/janun/bangla-calendar/{year}', [\App\Http\Controllers\BanglaCalendarController::class, 'year'])->where('year', '1[45]\d\d');
Route::get('/janun/bangla-calendar/{year}/{slug}', [\App\Http\Controllers\BanglaCalendarController::class, 'month'])->where('year', '1[45]\d\d')->where('slug', '[a-z]+');
// D317/D321: বাংলা শিখি. Fixed words first, then the reference pages, then units and lessons.
Route::get('/festivals', [\App\Http\Controllers\FestivalEnglishController::class, 'index']);   // D359: Bengali festivals in English
Route::get('/festivals/usa', [\App\Http\Controllers\FestivalEnglishController::class, 'usa']);   // US readers plan, item 2: festivals in US time zones
Route::get('/festivals/puja-time', [\App\Http\Controllers\FestivalEnglishController::class, 'times']);   // US readers plan, item 2: English twin of /janun/puja/pujor-somoy/
Route::get('/festivals/{festival}', [\App\Http\Controllers\FestivalEnglishController::class, 'show'])->where('festival', '('.implode('|', array_column(\App\Support\FestivalPlan::PAGES, 0)).')-20\d\d');
Route::get('/print/{slug}', [\App\Http\Controllers\PiecePrintController::class, 'show'])->where('slug', '[^/]+')->name('piece.print');   // D362: a piece as an A4 sheet to save as PDF
Route::get('/bangla-typing', [\App\Http\Controllers\ToolsController::class, 'typing'])->name('typing');   // D360 (D376: shares the tool pages' steps and questions)
Route::controller(\App\Http\Controllers\ToolsController::class)->group(function () {   // D376: বাংলা টুলস, a page per tool
    Route::get('/tools', 'index')->name('tools');
    Route::get('/bijoy-converter', 'bijoy')->name('tools.bijoy');
    Route::get('/bangla-number-to-words', 'numbers')->name('tools.numbers');
    Route::get('/bangla-word-counter', 'counter')->name('tools.counter');
    Route::get('/bangla-date-converter', 'date')->name('tools.date');
    Route::get('/bangla-age-calculator', 'age')->name('tools.age');   // D377
    Route::get('/bangla-typing-test', 'typingTest')->name('tools.typing-test');
    Route::get('/bangla-text-on-photo', 'photo')->name('tools.photo');
    Route::get('/bangla-text-fixer', 'fixer')->name('tools.fixer');   // D378
    Route::get('/bangla-handwriting-sheet', 'sheet')->name('tools.sheet');
    Route::get('/unicode-to-bijoy', 'unicodeToBijoy')->name('tools.unicode-bijoy');   // D380
    Route::get('/bangla-calendar-pdf', 'calendarPdf')->name('tools.calendar-pdf');
    Route::get('/photo-signature-resizer', 'resizer')->name('tools.resizer');
    Route::get('/land-measurement-converter', 'land')->name('tools.land');
    Route::get('/gpa-calculator', 'gpa')->name('tools.gpa');
    Route::get('/bangla-invitation-card', 'invitation')->name('tools.invitation');
    Route::get('/bangla-application-letter', 'application')->name('tools.application');   // D432: দরখাস্ত ও চিঠি
    Route::get('/bangla-application-letter/{purpose}', 'application')->whereIn('purpose', \App\Support\Dorkhasto::slugs());
});
// D393: free printables and calculators in English, for the USA: direct addresses, one hub (App\Support\Printables)
Route::controller(\App\Http\Controllers\PrintablesController::class)->group(function () {
    $years = implode('|', \App\Support\Printables::YEARS);
    Route::get('/free-printables', 'hub')->name('printables');
    Route::get('/printable-calendar', 'calendar')->name('printables.calendar');
    Route::get('/printable-calendar-{year}', 'calendar')->where('year', $years);
    Route::get('/federal-holidays', 'holidaysNow');
    Route::get('/federal-holidays-{year}', 'holidays')->where('year', $years);
    Route::get('/high-school-gpa-calculator', 'highSchoolGpa');
    Route::get('/college-gpa-calculator', 'collegeGpa');
    Route::get('/final-grade-calculator', 'finalGrade');
    Route::get('/name-tracing-worksheet', 'nameTracing');
    Route::get('/passport-photo-2x2', 'passportPhoto');
    Route::get('/bingo-card-generator', 'bingo');
    Route::get('/word-search-maker', 'wordSearch');
    Route::get('/classic-poems-and-stories', 'classics');
    foreach (\App\Support\Printables::monthPages() as [$y, $m, $monthSlug]) {   // D452: /january-2027-calendar/ and the rest
        Route::get('/'.$monthSlug, 'month')->defaults('year', $y)->defaults('month', $m);
    }
    foreach (\App\Support\Printables::OWN_WORDS as $own) {   // D432: one fixed address each, like the classics below
        Route::get('/'.$own, 'page')->defaults('slug', $own);
    }
    foreach (array_keys(\App\Support\Classics::LIST) as $classic) {   // one fixed address each: a '/{slug}' here would replace the pieces' own route
        Route::get('/'.$classic, 'classic')->defaults('slug', $classic);
    }
});
// First Lines: the English daily game of opening lines (App\Support\FirstLines). Its small POST is in bootstrap/app.php (no session).
Route::controller(\App\Http\Controllers\FirstLinesController::class)->group(function () {
    Route::get('/first-lines', 'today')->name('first-lines');
    Route::get('/first-lines/{number}', 'past')->where('number', '[0-9]+');
    Route::get('/first-lines/{number}/data', 'data')->where('number', '[0-9]+');
});
// Free printable activity packs in English (App\Support\ActivityPacks): one fixed address per occasion and a hub
Route::get('/'.\App\Support\ActivityPacks::HUB, [\App\Http\Controllers\ActivityPacksController::class, 'hub'])->name('packs');
foreach (\App\Support\ActivityPacks::slugs() as $pack) {   // one fixed address each: a '/{slug}' here would replace the pieces' own route
    Route::get('/'.$pack, [\App\Http\Controllers\ActivityPacksController::class, 'show'])->defaults('slug', $pack);
}
// Printable maths worksheets and teachers' forms in English (App\Support\KidsLearning): one fixed address each
foreach (\App\Support\KidsLearning::slugs() as $learnSheet) {
    Route::get('/'.$learnSheet, [\App\Http\Controllers\KidsLearningController::class, 'show'])->defaults('slug', $learnSheet);
}
// Dot-to-dot printables and India's two national-day drawing kits (App\Support\DotsAndDays): one fixed address each
foreach (\App\Support\DotsAndDays::slugs() as $dotsPage) {
    Route::get('/'.$dotsPage, [\App\Http\Controllers\DotsAndDaysController::class, 'show'])->defaults('slug', $dotsPage);
}
// The print-and-play pages for children in English (App\Support\KidsPlay, D483): dice mats, mini-book, clip cards and the rest
foreach (\App\Support\KidsPlay::slugs() as $playSheet) {
    Route::get('/'.$playSheet, [\App\Http\Controllers\KidsPlayController::class, 'show'])->defaults('slug', $playSheet);
}
// The stand-alone puzzle pages in English (App\Support\PuzzlePages): mazes, color by number, the word scramble maker
foreach (\App\Support\PuzzlePages::SLUGS as $puzzle) {
    Route::get('/'.$puzzle, [\App\Http\Controllers\PuzzlePagesController::class, 'show'])->defaults('slug', $puzzle);
}
// The printable makers for parents and teachers (App\Support\ChartMakers): charts, certificates, signs, name tags, labels
foreach (\App\Support\ChartMakers::slugs() as $chart) {   // one fixed address each, before the pieces' own '/{slug}'
    Route::get('/'.$chart, [\App\Http\Controllers\ChartMakersController::class, 'show'])->defaults('slug', $chart);
}
// Illustrated coloring pages in English (App\Support\ColoringPages): the hub, a category, a picture. Approved pictures only.
Route::controller(\App\Http\Controllers\ColoringPagesController::class)->prefix('/'.\App\Support\ColoringPages::HUB)->group(function () {
    Route::get('/', 'hub')->name('coloring');
    Route::get('/{category}', 'category')->where('category', '[a-z0-9-]+')->name('coloring.category');
    // D469: the whole category at once, for a subscriber of the printables list (?k= from the mail). Before the picture's
    // own address, so no picture can ever be called "all".
    Route::get('/{category}/all', [\App\Http\Controllers\PrintablesListController::class, 'pack'])->where('category', '[a-z0-9-]+')->middleware('throttle:60,1')->name('coloring.pack');
    Route::get('/{category}/{slug}', 'show')->where(['category' => '[a-z0-9-]+', 'slug' => '[a-z0-9-]+'])->name('coloring.picture');
});
// Tracing and script practice sheets (App\Support\TracingSheets): alphabet, numbers, pre-writing, cutting, Hindi, Bengali; a page per letter and per number 1-10
foreach (array_keys(\App\Support\TracingSheets::KIND) as $traceSet) {   // one fixed address each: a '/{slug}' here would replace the pieces' own route
    Route::get('/'.$traceSet, [\App\Http\Controllers\TracingSheetsController::class, 'show'])->defaults('slug', $traceSet);
}
foreach (\App\Support\TracingSheets::letters() as $traceLetter) {
    Route::get('/'.\App\Support\TracingSheets::letterSlug($traceLetter), [\App\Http\Controllers\TracingSheetsController::class, 'letter'])->defaults('letter', $traceLetter);
}
foreach (range(1, 10) as $traceNumber) {
    Route::get('/'.\App\Support\TracingSheets::numberSlug($traceNumber), [\App\Http\Controllers\TracingSheetsController::class, 'number'])->defaults('number', $traceNumber);
}
// The children's section (App\Support\KidsHub): the landing page /kids/ and its hubs by age, class and kind. A hub with too few real items answers 404.
Route::get('/'.\App\Support\KidsHub::HOME, [\App\Http\Controllers\KidsHubController::class, 'home'])->name('kids');
foreach (array_keys(\App\Support\KidsHub::HUBS) as $kidsHub) {   // one fixed address each, before the pieces' own '/{slug}'
    Route::get('/'.$kidsHub, [\App\Http\Controllers\KidsHubController::class, 'hub'])->defaults('slug', $kidsHub);
}
// Gitanjali study pages, in English: Tagore's own 1912 text (App\Support\Gitanjali). '/tagore' is reserved from pieces.
Route::get('/tagore/gitanjali', [\App\Http\Controllers\TagoreController::class, 'index'])->name('gitanjali');
Route::get('/tagore/gitanjali/{slug}', [\App\Http\Controllers\TagoreController::class, 'show'])->whereIn('slug', \App\Support\Gitanjali::slugs())->name('gitanjali.poem');
Route::get('/your-name-in-bengali', [\App\Http\Controllers\YourNameController::class, 'show'])->name('your-name');   // D359
Route::prefix('/janun/learn-bengali')->controller(\App\Http\Controllers\LearnController::class)->group(function () {
    Route::get('/', 'index');
    Route::get('/start', 'map');
    Route::get('/parents', 'parents');
    Route::get('/worksheets', 'worksheets');
    Route::get('/english', 'english');   // D322
    Route::get('/numbers', 'numbers');   // D359: 1 to 100, in English
    Route::get('/phrases', 'phrases');   // D359: everyday phrases, in English
    Route::get('/words', 'words');   // Bengali words by topic, in English
    Route::get('/words/{topic}', 'wordTopic')->whereIn('topic', array_keys(\App\Support\BengaliWords::TOPICS));
    Route::get('/alphabet-chart', 'alphabetChart');   // US readers plan, item 1: English printables
    Route::get('/flashcards', 'flashcards');
    Route::get('/certificate', 'certificate');
    Route::get('/pdf/{file}', 'pdf')->where('file', '[a-z0-9-]{3,60}');
    Route::get('/charts/{chart}/print', 'chart')->whereIn('chart', ['alphabet', 'alphabet-tracing', 'kar', 'juktakkhor', 'alphabet-english', 'flashcards']);
    Route::get('/{lesson}', 'show')->whereIn('lesson', \App\Http\Controllers\LearnController::LESSONS);
    Route::get('/{unit}', 'unit')->whereIn('unit', array_keys(\App\Support\LearnCourse::data()['units']));
    Route::get('/{unit}/print', 'teacher')->whereIn('unit', array_keys(\App\Support\LearnCourse::data()['units']));
    Route::get('/{unit}/{n}', 'lesson')->whereIn('unit', array_keys(\App\Support\LearnCourse::data()['units']))->whereNumber('n');
    Route::get('/{unit}/{n}/print', 'sheet')->whereIn('unit', array_keys(\App\Support\LearnCourse::data()['units']))->whereNumber('n');
});
Route::get('/janun/names', [\App\Http\Controllers\NameController::class, 'index']);   // D316
Route::get('/janun/names/{page}', [\App\Http\Controllers\NameController::class, 'show'])->where('page', '(boy|girl)-names-[a-z]{1,3}');
// US readers plan, item 3: the checked names in English, by the English first letter (App\Support\NameEnglish)
Route::get('/bengali-baby-names', [\App\Http\Controllers\NameEnglishController::class, 'index']);
Route::get('/bengali-baby-names/{page}', [\App\Http\Controllers\NameEnglishController::class, 'show'])->where('page', '(boy|girl)-names-[a-z]');
Route::get('/janun/greetings', [\App\Http\Controllers\GreetingController::class, 'index']);   // D315
Route::get('/janun/greetings/{slug}', [\App\Http\Controllers\GreetingController::class, 'show'])->whereIn('slug', array_keys(\App\Support\GreetingPlan::OCCASIONS));
Route::get('/janun/holidays/{year}', [\App\Http\Controllers\HolidayController::class, 'year'])->where('year', '20\d\d');   // D314
Route::get('/janun/holidays/{list}', [\App\Http\Controllers\HolidayController::class, 'show'])->where('list', '(west-bengal|bangladesh)-20\d\d');   // D314
Route::get('/janun/puja/{page}', [\App\Http\Controllers\LunarDaysController::class, 'show'])->where('page', '(purnima|amavasya|ekadashi)-20\d\d');   // D313
Route::get('/janun/puja/{year}', [\App\Http\Controllers\FestivalPageController::class, 'year'])->where('year', '20\d\d');   // D308: a year's festivals
Route::get('/janun/puja/{festival}', [\App\Http\Controllers\FestivalPageController::class, 'show'])->where('festival', '('.implode('|', array_column(\App\Support\FestivalPlan::PAGES, 0)).')-20\d\d');   // D308
Route::get('/janun/puja/pujor-somoy', [\App\Http\Controllers\JanunController::class, 'times'])->name('janun.times');   // D302: tithi times in any time zone
Route::get('/janun/puja/{slug}/chhapun', [\App\Http\Controllers\JanunController::class, 'booklet'])->where('slug', '[a-z0-9-]+');   // D302: printable puja booklet
Route::get('/janun/{section}', [\App\Http\Controllers\JanunController::class, 'section'])->whereIn('section', array_keys(\App\Support\JanunPlan::SECTIONS));
Route::get('/janun/{section}/{slug}', [\App\Http\Controllers\JanunController::class, 'page'])->whereIn('section', array_keys(\App\Support\JanunPlan::SECTIONS))->where('slug', '[a-z0-9-]+');
Route::get('/bishoy', [\App\Http\Controllers\TopicController::class, 'index'])->name('topics');   // D293: topic pages
Route::get('/bishoy/{slug}', [\App\Http\Controllers\TopicController::class, 'show'])->whereIn('slug', array_keys(\App\Support\Topics::LIST))->name('topic');
Route::get('/lekhok', \App\Http\Controllers\WritersController::class)->name('writers');   // A2: every writer, অ to হ
Route::get('/tak/{slug}', [\App\Http\Controllers\ShelfController::class, 'show'])->whereIn('slug', array_keys(\App\Http\Controllers\ShelfController::SHELVES))->name('shelf');   // C4: shelves
Route::get('/archive/{year}', [ArchiveController::class, 'archiveYear'])->where('year', '(19|20)\d\d')->name('archive.year');
// Owner (2026-11-12): /sonkha/ is the page of all the issues, by year.
Route::get('/sonkha', [ArchiveController::class, 'issues'])->name('issues');
Route::get('/sonkha/{slug}', [ArchiveController::class, 'issue'])->where('slug', \App\Models\Issue::SLUG)->name('issue');
Route::get('/sonkha/{slug}/boi', [ArchiveController::class, 'issueBook'])->where('slug', \App\Models\Issue::SLUG)->name('issue.book');   // D68: book view, noindex
// Owner (2026-11-12, later): readers read the issue on the site only; no e-book download for now (the EPUB stays in /desk).
Route::get('/post-preview/{post}', [\App\Http\Controllers\PostController::class, 'preview'])->middleware('auth')->name('post.preview');   // D251: desk preview before publishing
Route::get('/issue-preview/{issue}', [ArchiveController::class, 'issuePreview'])->middleware('auth')->name('issue.preview');   // desk preview before publishing (2026-11-12)
Route::get('/issue-print/{issue}', [ArchiveController::class, 'issuePrint'])->middleware('auth')->name('issue.print');   // D68, D402: the printer's A5 book (editors only)

Route::get('/certificate-print/{certificate}', [CertificateController::class, 'printFile'])->whereNumber('certificate')->middleware('auth')->name('certificate.print');   // D531: a certificate's print file (editors only)
// Certificate verification (public, read-only)
Route::get('/certificate/{code}', CertificateController::class)->where('code', '[A-Z0-9]{6,16}')->name('certificate');

// Old WordPress attack surface → 410 Gone (docs/SECURITY.md §5)
Route::any('/{path}', [LegacyController::class, 'gone'])
    ->where('path', 'wp-login\.php|xmlrpc\.php|wp-admin(/.*)?|wp-includes(/.*)?|wp-content/plugins(/.*)?|wp-content/themes(/.*)?');
// D291: an old uploaded PDF opens only when a live piece links to it; anything else (others' books) is gone.
Route::get('/wp-content/uploads/{path}', [LegacyController::class, 'uploadedPdf'])->where('path', '.+\.(?i:pdf)');
// Owner (2026-11-12): old WordPress API addresses (/wp-json/…) were being read: an old piece's address goes to that piece,
// everything else to the home page (301). Anything but a read is still refused.
Route::any('/wp-json/{rest?}', [LegacyController::class, 'wpJson'])->where('rest', '.*');

// Old AMP URLs → canonical post
Route::get('/{slug}/amp', [LegacyController::class, 'amp'])->where('slug', '[^/]+');

// Other old WordPress URL shapes (Phase 2 URL audit, docs/SEO.md §1) → 301 to the closest page
// The English home page (App\Support\EnglishHome; owner 2026-12-22). Until then /english/ led to /category/english/ (D375b); 'english' is reserved from pieces (Post).
Route::get('/english', [\App\Http\Controllers\EnglishHomeController::class, 'show'])->name('english.home');
// D487: "What is on Hatpakha": the six doors in English on one page; 'explore' is reserved from pieces (Post).
Route::get('/explore', \App\Http\Controllers\ExploreController::class)->name('explore');
// D488: "About these printables": who makes the English printables and how they may be used; reserved from pieces (Post).
Route::get(\App\Support\KidsDoor::TERMS, \App\Http\Controllers\PrintableTermsController::class)->name('printables.terms');
// D455: the English page of a Bengali tool (App\Support\ToolsEnglish): the same tool, the words in English
Route::get('/{tool}/en', fn (string $tool) => \App\Support\ToolPage::draw(\App\Support\ToolsEnglish::method($tool), \App\Support\ToolsEnglish::variant($tool)))
    ->whereIn('tool', \App\Support\ToolsEnglish::SLUGS ?: ['-']);
// D455: a page under a tool for one occasion, unit pair or exam (App\Support\ToolLandings)
foreach (\App\Support\ToolLandings::families() as $landingTool => $landingFamily) {
    Route::get('/'.$landingTool.'/{page}', fn (string $page) => \App\Support\ToolPage::draw($landingFamily['method'], \App\Support\ToolLandings::variant($landingTool, $page)))
        ->whereIn('page', array_keys($landingFamily['pages']));
}
Route::get('/bangla-biodata', fn () => redirect(\App\Support\Url::to('/tools'), 301));   // D381: the biodata maker was removed by the owner
Route::get('/comments/feed', fn () => redirect(\App\Support\Url::to('/feed'), 301));
Route::get('/page/{n}', fn () => redirect(url('/').'/', 301))->where('n', '\d+');
Route::get('/{type}/{slug}/page/{n}', [LegacyController::class, 'paged'])->where(['type' => 'category|tag|author', 'n' => '\d+']);
// Search Console 404s (2026-11-12): an old child category's later pages keep their page number.
Route::get('/category/{parent}/{child}/page/{n}', fn (string $parent, string $child, int $n) => redirect(\App\Support\Url::to('/category/'.\App\Support\Slug::encode(\App\Support\Slug::normalize($child)).'/page/'.$n), 301))
    ->where(['parent' => '[^/]+', 'child' => '[^/]+', 'n' => '[0-9]+']);
Route::get('/category/{parent}/{child}', [LegacyController::class, 'nestedCategory'])->where(['parent' => '[^/]+', 'child' => '(?!feed$)[^/]+']);
Route::get('/sitemap.html', fn () => redirect(url('/').'/', 301));
// D97: themed collections (সংকলন)
// D108: serial stories
Route::get('/pashe-thakun', [\App\Http\Controllers\FeelingsController::class, 'support']);   // D237
// Writer features (2026-11-24): the calls page and a writer's printable portfolio (noindex)
Route::get('/lekhar-dak', [\App\Http\Controllers\WriterPagesController::class, 'calls'])->name('calls');
// D453: হাতপাখা আড্ডা, the open room (everyone reads, signed-in readers write). D420: লেখকের আড্ডা, the writers-only room,
// is a door inside it (members only; everyone else sees the door; never indexed). A talk of either room is /adda/{id}/.
Route::get('/adda', [\App\Http\Controllers\OpenAddaController::class, 'index'])->name('adda');
Route::get('/adda/lekhok', [\App\Http\Controllers\AddaController::class, 'index'])->name('adda.writers');
Route::get('/adda/niyom', [\App\Http\Controllers\OpenAddaController::class, 'rules'])->name('adda.rules');
Route::get('/adda/{post}', [\App\Http\Controllers\AddaController::class, 'show'])->whereNumber('post')->name('adda.show');
Route::middleware(['auth', \App\Http\Middleware\EnsureEmailVerified::class])->group(function () {
    Route::post('/adda', [\App\Http\Controllers\OpenAddaController::class, 'store'])->middleware('throttle:10,10')->name('adda.open.store');
    Route::post('/adda/lekhok', [\App\Http\Controllers\AddaController::class, 'store'])->middleware('throttle:10,10')->name('adda.store');
    Route::post('/adda/{post}/uttor', [\App\Http\Controllers\AddaController::class, 'reply'])->whereNumber('post')->middleware('throttle:30,10')->name('adda.reply');
    Route::post('/adda/{post}/muchhun', [\App\Http\Controllers\AddaController::class, 'destroy'])->whereNumber('post')->middleware('throttle:20,10')->name('adda.destroy');
    Route::post('/adda/{post}/janan', [\App\Http\Controllers\AddaController::class, 'report'])->whereNumber('post')->middleware('throttle:10,10')->name('adda.report');
    Route::post('/adda/{post}/bhalo', [\App\Http\Controllers\OpenAddaController::class, 'like'])->whereNumber('post')->middleware('throttle:60,10')->name('adda.like');
    Route::post('/kolom/bhalo/{entry}', [\App\Http\Controllers\OpenAddaController::class, 'likeEntry'])->whereNumber('entry')->middleware('throttle:60,10')->name('kolom.like');
    Route::post('/account/adda-mail', [\App\Http\Controllers\AccountController::class, 'addaMail']);
});
Route::get('/hatpakhay-ki-ache', [\App\Http\Controllers\WriterPagesController::class, 'features'])->name('features');   // what Hatpakha offers (2026-11-29)
Route::get('/golpo-kobita-likhun', [\App\Http\Controllers\WriterPagesController::class, 'write'])->name('write');   // search: "golpo lekhar website" (2026-11-28)
Route::get('/lekhoker-pata', [\App\Http\Controllers\WriterPagesController::class, 'ghorGuide'])->defaults('lang', 'bn')->name('ghor.guide');   // D422: what a writer's own page is, in Bengali
Route::get('/author-profile', [\App\Http\Controllers\WriterPagesController::class, 'ghorGuide'])->defaults('lang', 'en')->name('ghor.guide.en');   // D422: the same in English
Route::get('/lekhok-porichiti/{slug}', [\App\Http\Controllers\WriterPagesController::class, 'profile'])->where('slug', '[^/]+')->middleware('throttle:30,1')->name('author.porichiti');
Route::get('/lekhok-porichiti/{slug}/card', [\App\Http\Controllers\WriterPagesController::class, 'card'])->where('slug', '[^/]+')->middleware('throttle:30,1')->name('author.card');   // ভিজিটিং কার্ড (D337)
// লেখকের ঘর (D337): the short address writers print and say aloud; always a 301 to the writer page (the canonical one)
Route::get('/@{slug}', [\App\Http\Controllers\WriterPagesController::class, 'short'])->where('slug', '[^/]+')->middleware('throttle:30,1')->name('author.short');
// Part D: a reader's one-tap thanks to the writer (fixed choices, no free text), the promise to writers, the wall of honour
Route::post('/dhonyobad/{post}', [\App\Http\Controllers\ComeBackController::class, 'thanks'])->whereNumber('post')->middleware('throttle:20,1')->name('thanks');
Route::get('/protisruti', [\App\Http\Controllers\ComeBackController::class, 'promise'])->name('promise');
Route::get('/lekhok/somman', [\App\Http\Controllers\ComeBackController::class, 'wall'])->name('wall');
// Part D: a guest follows a serial by e-mail (404 unless the owner's switch is on); confirmed by a signed link
Route::post('/dharabahik/{serial}/mail', [\App\Http\Controllers\ComeBackController::class, 'serialAsk'])->whereNumber('serial')->middleware('throttle:5,1')->name('serial.mail');
Route::get('/newsletter/confirm/d/{follow}', [\App\Http\Controllers\ComeBackController::class, 'serialConfirm'])->whereNumber('follow')->middleware(['signed', 'throttle:20,1'])->name('serial.mail.confirm');
Route::post('/feel/{post}', [\App\Http\Controllers\FeelingsController::class, 'later'])->whereNumber('post')->middleware('throttle:20,1');   // D241
Route::get('/pathoker-pochhondo', [\App\Http\Controllers\FeelingsController::class, 'index']);   // D232
Route::get('/chhobi/{post}', [\App\Http\Controllers\FeelingsController::class, 'card'])->whereNumber('post');   // D252: a piece's picture card
Route::get('/l/{post}/{via}', \App\Http\Controllers\ShareLinkController::class)->whereNumber('post')->whereIn('via', ['w', 'f', 'i', 'l'])->middleware('throttle:60,1')->name('share.link');   // D374: a writer's counted share link
Route::get('/dharabahik', [\App\Http\Controllers\SerialController::class, 'index']);
foreach (\App\Support\Genres::reservedSlugs() as $genre) {   // D435: genre pages, one fixed address each (a '/{slug}' here would replace the pieces' own route)
    Route::get('/'.$genre, \App\Http\Controllers\GenreController::class)->defaults('slug', $genre);
}
Route::get('/dharabahik/{slug}', [\App\Http\Controllers\SerialController::class, 'show'])->where('slug', '[a-z0-9-]+');
Route::post('/dharabahik/{serial}/follow', [\App\Http\Controllers\SerialController::class, 'follow'])->middleware(['auth', 'throttle:20,1'])->name('serial.follow');
Route::post('/dharabahik/{serial}/guess', [\App\Http\Controllers\SerialController::class, 'guess'])->whereNumber('serial')->middleware(['auth', 'throttle:20,1']);   // D213
Route::get('/sonkolon', [\App\Http\Controllers\CollectionController::class, 'index']);
Route::get('/sonkolon/{slug}', [\App\Http\Controllers\CollectionController::class, 'show'])->where('slug', '[a-z0-9-]+');
Route::get('/sonkolon/{slug}/boi', [\App\Http\Controllers\CollectionController::class, 'book'])->name('collection.book');   // বর্ষসেরা as a magazine (2026-11-12)
Route::get('/janun-preview/{page}', [\App\Http\Controllers\JanunController::class, 'preview'])->middleware('auth')->name('janun.preview');   // 2026-12-01: the owner reads a held জেনে রাখুন page
Route::get('/collection-preview/{collection}', [\App\Http\Controllers\CollectionController::class, 'bookPreview'])->middleware('auth')->name('collection.preview');

// Old member-profile pages (Ultimate Member plugin: /user/{login}/?profiletab=…) → the writer's page (D93).
// The profile slug was the WordPress login, which is also the writer page's slug; the old site account → desk byline.
Route::get('/user/{slug?}', function (?string $slug = null) {
    $slug = \App\Support\Slug::normalize(str_replace('.', '-', strtolower((string) $slug)));
    $author = $slug === '' ? null : (\App\Models\Author::where('slug', $slug)->first()
        ?? ($slug === 'hatpakha' ? \App\Models\Author::where('slug', 'hatpakha-desk')->first() : null));

    return redirect($author && $author->posts()->published()->exists() ? $author->url() : url('/').'/', 301);
})->where('slug', '[^/]+');
Route::get('/{y}/{m?}/{d?}', [LegacyController::class, 'dateArchive'])->where(['y' => '(19|20)\d\d', 'm' => '\d{1,2}', 'd' => '\d{1,2}']);
Route::get('/{slug}/feed', [LegacyController::class, 'toPost'])->where('slug', '(?!(desk|livewire|filament|storage|build)$)[^/]+');

// Accounts (Phase 3a). Throttles: AppServiceProvider. All pages noindex.
Route::middleware('guest')->group(function () {
    Route::get('/login', [\App\Http\Controllers\Auth\AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [\App\Http\Controllers\Auth\AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/login/google', [\App\Http\Controllers\Auth\AuthController::class, 'google'])->middleware('throttle:20,1')->name('login.google');   // D235
    Route::get('/login/google/callback', [\App\Http\Controllers\Auth\AuthController::class, 'googleCallback'])->middleware('throttle:20,1');
    Route::get('/login/google/agree', [\App\Http\Controllers\Auth\AuthController::class, 'showGoogleAgree']);   // D399: a new Google account ticks the box first
    Route::post('/login/google/agree', [\App\Http\Controllers\Auth\AuthController::class, 'googleAgree'])->middleware('throttle:20,1');
    Route::get('/register', [\App\Http\Controllers\Auth\AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [\App\Http\Controllers\Auth\AuthController::class, 'register'])->middleware('throttle:register');
    Route::get('/forgot-password', [\App\Http\Controllers\Auth\AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\Auth\AuthController::class, 'sendResetLink'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/reset-password/{token}', [\App\Http\Controllers\Auth\AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\Auth\AuthController::class, 'reset'])->middleware('throttle:password-reset')->name('password.update');
});
// D59: after sign-up, the link in the e-mail verifies the address and signs the writer in.
Route::get('/register/check-email', [\App\Http\Controllers\Auth\AuthController::class, 'checkEmail'])->name('register.check');
Route::get('/login/2fa', [\App\Http\Controllers\Auth\AuthController::class, 'showTwoFactor'])->middleware('guest')->name('login.2fa');
Route::post('/login/2fa', [\App\Http\Controllers\Auth\AuthController::class, 'twoFactor'])->middleware(['guest', 'throttle:6,1']);
Route::get('/email/verify/{id}/{hash}', [\App\Http\Controllers\Auth\VerifyEmailController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
Route::middleware('auth')->group(function () {
    Route::post('/logout', [\App\Http\Controllers\Auth\AuthController::class, 'logout'])->name('logout');
    Route::get('/email/verify', [\App\Http\Controllers\Auth\VerifyEmailController::class, 'notice'])->name('verification.notice');
    Route::post('/email/verification-notification', [\App\Http\Controllers\Auth\VerifyEmailController::class, 'resend'])->middleware('throttle:6,1')->name('verification.send');
});
Route::middleware(['auth', \App\Http\Middleware\EnsureEmailVerified::class])->group(function () {
    Route::get('/account', [\App\Http\Controllers\AccountController::class, 'index'])->name('account');
    Route::get('/account/writings', [\App\Http\Controllers\AccountController::class, 'writings'])->name('account.writings');
    Route::get('/account/reading', [\App\Http\Controllers\AccountController::class, 'reading'])->name('account.reading');
    // Part D: a person's own year and week, private pages with a picture card to share
    Route::get('/account/bochhor', [\App\Http\Controllers\ComeBackController::class, 'year'])->name('account.year');
    Route::get('/account/soptaho', [\App\Http\Controllers\ComeBackController::class, 'week'])->name('account.week');
    // D168: reviewers (যাচাইকারী) read assigned pieces and give feedback
    Route::get('/account/review', [\App\Http\Controllers\ReviewController::class, 'index'])->name('account.reviews');
    Route::get('/account/review/{review}', [\App\Http\Controllers\ReviewController::class, 'show'])->whereNumber('review')->name('account.review');
    Route::post('/account/review/{review}', [\App\Http\Controllers\ReviewController::class, 'submit'])->whereNumber('review')->middleware('throttle:10,1');
    Route::post('/account/review/{review}/after-ai', [\App\Http\Controllers\ReviewController::class, 'afterAi'])->whereNumber('review')->middleware('throttle:10,1');
    Route::get('/account/stats', [\App\Http\Controllers\AccountController::class, 'stats'])->name('account.stats');   // "আমার পাঠক"
    Route::get('/account/comments', [\App\Http\Controllers\AccountController::class, 'comments'])->name('account.comments');   // D253: মতামত ও উত্তর
    Route::get('/account/settings', [\App\Http\Controllers\AccountController::class, 'settings'])->name('account.settings');
    Route::post('/view-as/stop', function (\Illuminate\Http\Request $request) {
        $request->session()->forget('view_as');

        return redirect('/desk');
    })->name('view-as.stop');
    Route::get('/account/profile', [\App\Http\Controllers\AccountController::class, 'profile'])->name('account.profile');
    Route::post('/account/name', [\App\Http\Controllers\AccountController::class, 'updateName']);
    Route::post('/account/profile', [\App\Http\Controllers\AccountController::class, 'updateProfile'])->middleware('throttle:10,1');
    Route::post('/account/pins', [\App\Http\Controllers\AccountController::class, 'updatePins'])->middleware('throttle:10,1');   // নির্বাচিত লেখা (2026-11-24)
    // লেখকের ঘর (D337): the writer's line, look and calendar; their books and pieces published elsewhere
    Route::post('/account/home', [\App\Http\Controllers\WriterHomeController::class, 'update'])->middleware('throttle:10,1');
    Route::get('/account/home/lines/{post}', [\App\Http\Controllers\WriterHomeController::class, 'lines'])->whereNumber('post')->middleware('throttle:60,1');
    Route::post('/account/books', [\App\Http\Controllers\WriterHomeController::class, 'book'])->middleware('throttle:10,1');
    Route::post('/account/books/{book}', [\App\Http\Controllers\WriterHomeController::class, 'book'])->whereNumber('book')->middleware('throttle:10,1');
    Route::post('/account/books/{book}/delete', [\App\Http\Controllers\WriterHomeController::class, 'deleteBook'])->whereNumber('book')->middleware('throttle:10,1');
    Route::post('/account/elsewhere', [\App\Http\Controllers\WriterHomeController::class, 'elsewhere'])->middleware('throttle:10,1');
    Route::post('/account/elsewhere/{item}', [\App\Http\Controllers\WriterHomeController::class, 'elsewhere'])->whereNumber('item')->middleware('throttle:10,1');
    Route::post('/account/elsewhere/{item}/delete', [\App\Http\Controllers\WriterHomeController::class, 'deleteElsewhere'])->whereNumber('item')->middleware('throttle:10,1');
    Route::post('/account/audio/{post}', [\App\Http\Controllers\AccountController::class, 'audio'])->whereNumber('post')->middleware('throttle:10,1');
    Route::post('/account/change/{post}', [\App\Http\Controllers\AccountController::class, 'requestChange'])->whereNumber('post')->middleware('throttle:10,1');   // D94
    Route::post('/certificate/{code}/picture', [CertificateController::class, 'picture'])->where('code', '[A-Z0-9]{6,16}')->middleware('throttle:10,1');   // the certificate's own share picture (2026-11-26)
    Route::post('/account/certificate/{post}', [\App\Http\Controllers\AccountController::class, 'requestCertificate'])->whereNumber('post')->middleware('throttle:10,1');
    Route::post('/account/newsletter', [\App\Http\Controllers\AccountController::class, 'updateNewsletter']);
    // D166: "আমার পড়া": how far a signed-in reader read a piece (only while their switch is on), the switch, and clearing it.
    Route::post('/reading/{post}', [\App\Http\Controllers\AccountController::class, 'readingProgress'])->whereNumber('post')->middleware('throttle:reading')->name('reading.progress');
    Route::post('/account/reading-history', [\App\Http\Controllers\AccountController::class, 'readingHistorySwitch']);
    Route::post('/account/board', [\App\Http\Controllers\AccountController::class, 'boardSwitch']);   // D177
    Route::post('/account/reading-history/clear', [\App\Http\Controllers\AccountController::class, 'readingHistoryClear'])->middleware('throttle:5,1');
    Route::post('/account/password', [\App\Http\Controllers\AccountController::class, 'updatePassword'])->middleware('throttle:5,1');
    Route::post('/account/2fa/start', [\App\Http\Controllers\AccountController::class, 'twoFactorStart'])->middleware('throttle:10,1');
    Route::post('/account/2fa/confirm', [\App\Http\Controllers\AccountController::class, 'twoFactorConfirm'])->middleware('throttle:6,1');
    Route::post('/account/2fa/disable', [\App\Http\Controllers\AccountController::class, 'twoFactorDisable'])->middleware('throttle:5,1');
});

// A fresh form token for pages served from the shared cache (D65). Never cached.
Route::get('/csrf-token', fn () => response()->json(['token' => csrf_token()])->header('Cache-Control', 'no-store, private'))
    ->middleware('throttle:60,1')->name('csrf');

// D438: a writer says how sending a piece went (signed link in the receipt e-mail; saved only on the button).
Route::get('/lekhok-mot/{user}', [\App\Http\Controllers\SignalController::class, 'writer'])->whereNumber('user')->middleware('throttle:30,1')->name('writer.feedback');
Route::post('/lekhok-mot/{user}', [\App\Http\Controllers\SignalController::class, 'writerSave'])->whereNumber('user')->middleware('throttle:10,1');

// Site search (D64): results are noindex.
Route::get('/search', \App\Http\Controllers\SearchController::class)->middleware('throttle:40,1')->name('search');
// Reader features (D64): likes, reading list, following writers.
Route::middleware(['auth', \App\Http\Middleware\EnsureEmailVerified::class, 'throttle:60,1'])->group(function () {
    Route::post('/like/{post}', [\App\Http\Controllers\ReaderController::class, 'like'])->whereNumber('post')->name('like');
    Route::post('/save/{post}', [\App\Http\Controllers\ReaderController::class, 'save'])->whereNumber('post')->name('save');
    Route::post('/follow/{author}', [\App\Http\Controllers\ReaderController::class, 'follow'])->whereNumber('author')->name('follow');
});

// ---- C6 (research 2026-11): saved lines. A signed-in reader keeps a line from a piece; removes it from their library. ----
Route::middleware(['auth', \App\Http\Middleware\EnsureEmailVerified::class])->group(function () {
    Route::post('/line/{post}', [\App\Http\Controllers\SavedLineController::class, 'store'])->whereNumber('post')->middleware('throttle:20,1')->name('lines.store');
    Route::post('/account/lines/{line}/remove', [\App\Http\Controllers\SavedLineController::class, 'destroy'])->whereNumber('line')->middleware('throttle:30,1')->name('lines.destroy');
});
// ---- end C6 ----

// D108: one-click stop for a serial's new-episode e-mails, no sign-in needed.
Route::match(['get', 'post'], '/newsletter/unsubscribe/s/{serial}/{user}', function (\App\Models\Serial $serial, \App\Models\User $user) {
    \Illuminate\Support\Facades\DB::table('serial_follows')->where(['serial_id' => $serial->id, 'user_id' => $user->id])->delete();

    return response()->view('newsletter-message', ['seo' => new \App\Seo\Seo(title: 'খবর বন্ধ হয়েছে', noindex: true),
        'title' => 'খবর বন্ধ হয়েছে', 'text' => '"'.$serial->title.'"-এর নতুন পর্বের ই-মেল আর পাঠানো হবে না।']);
})->middleware(['signed', 'throttle:20,1'])->name('serial.unfollow');

// One-click unfollow from the e-mail (D64), no sign-in needed.
Route::match(['get', 'post'], '/newsletter/unsubscribe/f/{author}/{user}', function (\App\Models\Author $author, \App\Models\User $user) {
    \Illuminate\Support\Facades\DB::table('follows')->where(['author_id' => $author->id, 'user_id' => $user->id])->delete();
    $author->forceFill(['followers_count' => \Illuminate\Support\Facades\DB::table('follows')->where('author_id', $author->id)->count()])->saveQuietly();

    return response()->view('newsletter-message', ['seo' => new \App\Seo\Seo(title: 'অনুসরণ বন্ধ হয়েছে', noindex: true),
        'title' => 'অনুসরণ বন্ধ হয়েছে', 'text' => $author->publicName().'-এর নতুন লেখার ই-মেল আর পাঠানো হবে না।']);
})->middleware(['signed', 'throttle:20,1'])->name('unfollow');

// The submission-page helper chat (D52): guests get public answers, writers their own pieces' status.
Route::post('/chat', [\App\Http\Controllers\ChatController::class, 'ask'])->middleware('throttle:30,1')->name('chat');

// Submissions (Phase 3b): the only way to submit (D29). Writers only see/edit their own pieces.
Route::middleware(['auth', \App\Http\Middleware\EnsureEmailVerified::class])->group(function () {
    Route::get('/submit', [\App\Http\Controllers\SubmissionController::class, 'create'])->name('submit');
    Route::post('/submit', [\App\Http\Controllers\SubmissionController::class, 'store']);
    Route::post('/submit/autosave', [\App\Http\Controllers\SubmissionController::class, 'autosave'])->middleware('throttle:60,1');
    Route::post('/submit/word', [\App\Http\Controllers\SubmissionController::class, 'word'])->middleware('throttle:12,1');   // D237
    Route::post('/submit/preview', [\App\Http\Controllers\SubmissionController::class, 'preview'])->middleware('throttle:60,1');
    Route::get('/submit/{post}', [\App\Http\Controllers\SubmissionController::class, 'edit'])->whereNumber('post');
    Route::post('/submit/{post}', [\App\Http\Controllers\SubmissionController::class, 'update'])->whereNumber('post');
    Route::post('/submit/{post}/withdraw', [\App\Http\Controllers\SubmissionController::class, 'withdraw'])->whereNumber('post')->middleware('throttle:20,1');   // D205
    Route::post('/submit/{post}/delete', [\App\Http\Controllers\SubmissionController::class, 'destroy'])->whereNumber('post')->middleware('throttle:20,1');   // D205
    Route::post('/submit/{post}/confirm', [\App\Http\Controllers\SubmissionController::class, 'confirm'])->whereNumber('post');
    Route::post('/submit/{post}/autosave', [\App\Http\Controllers\SubmissionController::class, 'autosave'])->whereNumber('post')->middleware('throttle:60,1');
});

// /desk language (D45): saved on the user's account, then back to where they were.
Route::get('/desk-language/{locale}', function (\Illuminate\Http\Request $request, string $locale) {
    abort_unless(in_array($locale, ['bn', 'en'], true), 404);
    $request->user()->forceFill(['desk_locale' => $locale])->save();

    return redirect()->back(fallback: url('/desk'));
})->middleware('auth')->name('desk.language');

// Newsletter: one-click unsubscribe from the signed link in every issue (D48). Never emailed again.
// GET (a click) and POST (Gmail/Yahoo's one-click button, RFC 8058; no CSRF token, the signature is the proof).
// Newsletter sign-up with double opt-in (D58).
// D89: contact and advertising forms (instead of an e-mail address)
Route::post('/contact/{kind}', [\App\Http\Controllers\ContactController::class, 'store'])->whereIn('kind', ['contact', 'advertise'])->middleware('throttle:5,1')->name('contact.store');
Route::post('/newsletter/subscribe', [\App\Http\Controllers\NewsletterController::class, 'subscribe'])->middleware('throttle:6,1')->name('newsletter.subscribe');
// D104: a writer answers the apology letter about an old submission (signed link, no sign-in).
Route::get('/lekha-uttor/{author}', [\App\Http\Controllers\RelaunchReplyController::class, 'show'])->middleware(['signed', 'throttle:20,1'])->name('relaunch.reply');
Route::post('/lekha-uttor/{author}', [\App\Http\Controllers\RelaunchReplyController::class, 'store'])->middleware(['signed', 'throttle:10,1'])->name('relaunch.answer');
// D188: a regular writer answers the invitation to the ফিরে আসা সংখ্যা (signed link, no sign-in; the answer is kept on the button press)
Route::get('/amontron/{invite}/{answer}', [\App\Http\Controllers\WriterInviteController::class, 'show'])->where('answer', 'yes|later|no')->middleware(['signed', 'throttle:30,1'])->name('invite.answer');
Route::post('/amontron/{invite}/{answer}', [\App\Http\Controllers\WriterInviteController::class, 'store'])->where('answer', 'yes|later|no')->middleware(['signed', 'throttle:10,1']);
// D469: the parents-and-teachers list for free printables (App\Support\PrintablesList): the form, the library, the unsubscribe link.
Route::post('/printables/list', [\App\Http\Controllers\PrintablesListController::class, 'ask'])->middleware('throttle:6,1')->name('printables.list');
// D471: a tracing or worksheet pack for a subscriber (?k= from the mail): drawn in the browser, printed in one go.
Route::get('/printables/pack/{pack}', [\App\Http\Controllers\PrintablesListController::class, 'sheets'])->where('pack', '[a-z0-9-]+')->middleware('throttle:60,1')->name('printables.pack');
Route::get('/printables/library', [\App\Http\Controllers\PrintablesListController::class, 'library'])->middleware('throttle:60,1')->name('printables.library');
Route::match(['get', 'post'], '/newsletter/unsubscribe/p/{subscriber}', [\App\Http\Controllers\PrintablesListController::class, 'unsubscribe'])
    ->whereNumber('subscriber')->middleware(['signed', 'throttle:20,1'])->name('printables.unsubscribe');
// D117: counted links in sent letters (the target comes from the letter, never from the URL).
Route::get('/chithi/{newsletter}/{delivery}/{link}/{sig}', \App\Http\Controllers\NewsletterClickController::class)
    ->whereNumber(['newsletter', 'delivery'])->where(['link' => 'home|cta|x[0-9]|[0-9]{1,2}', 'sig' => '[a-f0-9]{16}'])->middleware('throttle:60,1');
Route::get('/newsletter/confirm/{subscriber}', [\App\Http\Controllers\NewsletterController::class, 'confirm'])->middleware(['signed', 'throttle:20,1'])->name('newsletter.confirm');
// Part D: one-click stop of the notes behind the owner's switches (signed; mail apps POST it without a form token, RFC 8058)
Route::match(['get', 'post'], '/newsletter/unsubscribe/k/{user}', [\App\Http\Controllers\ComeBackController::class, 'stop'])->whereNumber('user')->middleware(['signed', 'throttle:20,1'])->name('comeback.stop');
Route::match(['get', 'post'], '/newsletter/unsubscribe/d/{follow}', [\App\Http\Controllers\ComeBackController::class, 'serialStop'])->whereNumber('follow')->middleware(['signed', 'throttle:20,1'])->name('serial.mail.stop');
Route::match(['get', 'post'], '/newsletter/unsubscribe/w/{user}', [\App\Http\Controllers\NewsletterController::class, 'unsubscribeWriter'])->middleware(['signed', 'throttle:20,1'])->name('newsletter.unsubscribe.writer');
Route::match(['get', 'post'], '/newsletter/unsubscribe/{subscriber}', function (\App\Models\NewsletterSubscriber $subscriber) {
    $subscriber->forceFill(['status' => 'unsubscribed', 'suppressed' => true])->save();
    \App\Models\AuditLog::record('newsletter.unsubscribed', $subscriber);

    return response()->view('newsletter-unsubscribed', ['seo' => new \App\Seo\Seo(title: 'চিঠি বন্ধ হয়েছে', noindex: true)]);
})->middleware('signed')->name('newsletter.unsubscribe');

// Reader comments (D39): guests and signed-in readers; plain text, moderated until trusted.
Route::post('/comment/{post}', [\App\Http\Controllers\CommentController::class, 'store'])->whereNumber('post')->middleware('throttle:comment')->name('comment.store');

// Posts at the root, exactly like WordPress. Reserved words are excluded.
Route::get('/{slug}', PostController::class)
    ->where('slug', '(?!(desk|livewire|filament|up|storage|build|search|submit|account|login|logout|register|sw\.js|app|push)$)[^/]+')
    ->name('post');

// Old attachment pages /{post}/{attachment}/ → the post (registered after every fixed 2-segment route)
Route::get('/{slug}/{child}', [LegacyController::class, 'toPost'])
    ->where(['slug' => '(?!(desk|livewire|filament|storage|build|fonts|images|up|wp-content|wp-admin|wp-includes|wp-json|category|tag|author|sonkha|certificate|janun|bishoy)$)[^/]+', 'child' => '[^/]+']);

// Anything else: check the redirects table, then 404.
Route::fallback([LegacyController::class, 'fallback']);
