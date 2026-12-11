<?php

namespace App\Support;

/**
 * D301 (owner, 2026-11-26: "go with janun… mantras fully automatic… build everything, group it and make publish
 * scheduled"): the "জেনে রাখুন" section. The SEO and UX reviews of 2026-11-25 chose three parts and these first pages;
 * App\Ai\JanunDesk writes, checks and schedules them (three a week), nothing goes out all at once.
 */
final class JanunPlan
{
    /** slug => [name, kicker, introduction] */
    public const SECTIONS = [
        'bhasha' => ['ভাষার ভাণ্ডার', 'প্রবাদ, বাগধারা, শব্দ ও বানান', 'প্রবাদ, বাগধারা, এক কথায় প্রকাশ, সমার্থক-বিপরীত শব্দ আর শুদ্ধ বানান: অর্থ ও উদাহরণসহ, বাংলা একাডেমির প্রমিত বানানে।'],
        'puja' => ['পুজো-পার্বণ', 'নিয়ম, উপকরণ ও মন্ত্র', 'বাঙালির পুজো-পার্বণ: কবে, কীভাবে, কী লাগে, আর মন্ত্রের মানে সহজ বাংলায়। প্রতিটি মন্ত্র পরিচিত নির্ভরযোগ্য সূত্রের সঙ্গে মিলিয়ে দেওয়া।'],
        'chhora' => ['ছোটদের কবিতা', 'অর্থ ও ইংরেজি অনুবাদসহ', 'রবীন্দ্রনাথ, সুকুমার রায়, সত্যেন্দ্রনাথ দত্তের ছোটদের কবিতা: পুরো কবিতা, কঠিন শব্দের মানে আর হাতপাখার নিজের ইংরেজি অনুবাদ।'],
        'sahityo' => ['সাহিত্যের পাঠ', 'লেখার নিয়ম, ছন্দ, অলংকার ও সাহিত্যের ইতিহাস', 'কবিতা, গল্প, প্রবন্ধ লেখার নিয়ম, ছন্দ, অলংকার আর বাংলা সাহিত্যের ইতিহাস: নতুন লেখক আর ছাত্রছাত্রীদের জন্য, উদাহরণসহ।'],
        'pathshala' => ['পাঠশালা', 'ভাবসম্প্রসারণ, রচনা ও ব্যাকরণ', 'মাধ্যমিক, উচ্চমাধ্যমিক, এসএসসি ও এইচএসসির জন্য: ভাবসম্প্রসারণ, রচনা, পত্র লিখন আর ব্যাকরণ, হাতপাখার নিজের লেখা।'],
    ];

    /**
     * key => [section, kind, slug, title (H1), Google title (≤ 60), what to write]. The order is the publishing order:
     * Saraswati Puja goes early, two months before its late-January searches; exam pages before the exam season.
     */
    public const PAGES = [
        // D407 (owner, 2026-12-11: "whatever people search, they should find Hatpakha"): writing guides and literary terms,
        // chosen from Google's own search suggestions (docs/SEO-GUIDES.md). Writers' guides first, then the exam terms.
        // No "কবিতা কাকে বলে" page: the piece /কবিতা-কী/ already ranks for it (Search Console, 2026-12-11).
        'lekha-pathano' => ['sahityo', 'guide', 'potrikay-lekha-pathanor-niyom', 'পত্রিকায় লেখা পাঠানোর নিয়ম', 'পত্রিকায় লেখা পাঠানোর নিয়ম: কী করবেন, কী করবেন না', 'For new writers in both Bengals who search \'পত্রিকায় লেখা পাঠানোর নিয়ম / ঠিকানা\': choosing a magazine that fits your writing, reading its own rules first, preparing the piece (title, one piece at a time, typed in Unicode Bengali, your own unpublished work), a short covering note, waiting and following up politely, handling a \'no\', simultaneous submissions, copyright and payment (most little magazines and web magazines do not pay; say so honestly, no figures). Do not list other magazines\' addresses or e-mails (they change and cannot be checked). Last section: how a new writer can send such a piece to a magazine; Hatpakha (হাতপাখা) takes writing free of charge only through its website form at hatpakha.com/submit, and an editor reads every piece.'],
        'kobita-lekha' => ['sahityo', 'guide', 'kobita-lekhar-niyom', 'কবিতা লেখার নিয়ম ও কৌশল', 'কবিতা লেখার নিয়ম ও কৌশল: নতুনদের জন্য সহজ পাঠ', 'How to write a poem in Bengali, for beginners: an image instead of a statement, one feeling per poem, rhyme or free verse, the three Bengali metres in one paragraph each (pointing to the ছন্দ pages), line breaks, cutting words, reading aloud, revising, common beginner mistakes (clichés such as চাঁদ-ফুল-প্রেম without a fresh image, forced rhyme, explaining the feeling). Every example line is our own, written for this page; never quote a line of any poet or writer (copyright, and a misquote is worse than none); famous works and writers may be named. Last section: how a new writer can send such a piece to a magazine; Hatpakha (হাতপাখা) takes writing free of charge only through its website form at hatpakha.com/submit, and an editor reads every piece.'],
        'golpo-lekha' => ['sahityo', 'guide', 'golpo-lekhar-niyom', 'গল্প লেখার নিয়ম ও কৌশল', 'গল্প লেখার নিয়ম, কৌশল ও বিষয় ভাবনা (Golpo Lekhar Niyom)', 'How to write a Bengali story: finding a subject (গল্প লেখার বিষয়: from one\'s own day, a person, an overheard line; give 10 short subject prompts of our own), a character who wants something, a beginning that starts late, conflict, dialogue in Bengali (চলিত ভাষা, quotation marks), point of view, an ending that is felt, not explained, revising. Common mistakes. Every example line is our own, written for this page; never quote a line of any poet or writer (copyright, and a misquote is worse than none); famous works and writers may be named. Last section: how a new writer can send such a piece to a magazine; Hatpakha (হাতপাখা) takes writing free of charge only through its website form at hatpakha.com/submit, and an editor reads every piece.'],
        'chhotogolpo-ki' => ['sahityo', 'guide', 'chhotogolpo-kake-bole', 'ছোটগল্প কাকে বলে: বৈশিষ্ট্য ও শ্রেণিবিভাগ', 'ছোটগল্প কাকে বলে, বৈশিষ্ট্য ও শ্রেণিবিভাগ (উদাহরণসহ)', 'For students (Madhyamik, HS, SSC, HSC, college) and readers: definition of ছোটগল্প, its features (one incident, few characters, unity of effect, an ending that leaves something unsaid: Tagore\'s famous lines \'অন্তরে অতৃপ্তি রবে\' may be referred to but not quoted at length), kinds (সামাজিক, প্রেমের, অতিপ্রাকৃত, হাস্যরসাত্মক, রহস্য, ঐতিহাসিক, মনস্তাত্ত্বিক), how it differs from উপন্যাস, and the history in brief: Rabindranath as the first great writer of the Bengali short story, with famous examples named (পোস্টমাস্টার, কাবুলিওয়ালা) and later masters named.'],
        'onugolpo' => ['sahityo', 'guide', 'onugolpo', 'অণুগল্প: কী, বৈশিষ্ট্য ও লেখার নিয়ম', 'অণুগল্প কী? বৈশিষ্ট্য, লেখার নিয়ম ও উদাহরণ', 'অণুগল্প (flash fiction / micro story): what it is, typical length (say ranges are conventions, not rules), features (one moment, a twist or a silence, title that works), how it differs from ছোটগল্প and from a poem, how to write one step by step, and two complete অণুগল্প of our own (under 150 words each) as examples. Last section: how a new writer can send such a piece to a magazine; Hatpakha (হাতপাখা) takes writing free of charge only through its website form at hatpakha.com/submit, and an editor reads every piece.'],
        'chhondo' => ['sahityo', 'guide', 'chhondo-kake-bole', 'ছন্দ কাকে বলে: প্রকার ও উদাহরণ', 'ছন্দ কাকে বলে, কত প্রকার ও কী কী (উদাহরণসহ)', 'For students and new poets: what ছন্দ is in Bengali poetry, the basic terms (অক্ষর/দল, মুক্তদল ও রুদ্ধদল, মাত্রা, পর্ব, যতি, চরণ), the three main kinds (স্বরবৃত্ত, মাত্রাবৃত্ত, অক্ষরবৃত্ত) with how syllables are counted in each, one example line of our own for each with its পর্ব marked by \'|\' and the count shown, and how to tell them apart. Mention that অমিত্রাক্ষর and গদ্যছন্দ exist, in one paragraph. Every example line is our own, written for this page; never quote a line of any poet or writer (copyright, and a misquote is worse than none); famous works and writers may be named.'],
        'olonkar' => ['sahityo', 'guide', 'olonkar-kake-bole', 'অলংকার কাকে বলে: শব্দালংকার ও অর্থালংকার', 'অলংকার কাকে বলে, কত প্রকার ও কী কী (উদাহরণসহ)', 'For students: what অলংকার is, its two kinds (শব্দালংকার, অর্থালংকার), and the common ones with a definition and an example sentence of our own each: অনুপ্রাস, যমক, শ্লেষ, বক্রোক্তি; উপমা (with উপমেয়, উপমান, সাধারণ ধর্ম, তুলনাবাচক শব্দ), রূপক, উৎপ্রেক্ষা, সমাসোক্তি, অতিশয়োক্তি, ব্যতিরেক. How to tell উপমা from রূপক and উৎপ্রেক্ষা. Every example line is our own, written for this page; never quote a line of any poet or writer (copyright, and a misquote is worse than none); famous works and writers may be named.'],
        'chhora-lekha' => ['sahityo', 'guide', 'chhora-lekhar-niyom', 'ছড়া লেখার নিয়ম: ছন্দ আর মিল', 'ছড়া লেখার নিয়ম: ছন্দ, মিল আর মজা (উদাহরণসহ)', 'How to write a ছড়া: স্বরবৃত্ত ছন্দ as its usual metre, counting beats, rhyme at the end of lines, play with sounds, a small story or joke, writing for children; one short complete ছড়া of our own with its beats marked; mistakes (forced rhyme, uneven beats). Name the great ছড়াকার (সুকুমার রায়, অন্নদাশঙ্কর রায় and others) without quoting. Every example line is our own, written for this page; never quote a line of any poet or writer (copyright, and a misquote is worse than none); famous works and writers may be named. Last section: how a new writer can send such a piece to a magazine; Hatpakha (হাতপাখা) takes writing free of charge only through its website form at hatpakha.com/submit, and an editor reads every piece.'],
        'sorobritto' => ['sahityo', 'guide', 'sorobritto-chhondo', 'স্বরবৃত্ত ছন্দ: সংজ্ঞা, বৈশিষ্ট্য ও উদাহরণ', 'স্বরবৃত্ত ছন্দ কাকে বলে: বৈশিষ্ট্য ও উদাহরণ', 'For students: স্বরবৃত্ত ছন্দ (also called দলবৃত্ত, ছড়ার ছন্দ, লৌকিক ছন্দ): definition, how syllables are counted (every দল one মাত্রা), the usual 4-মাত্রার পর্ব, its quick lively beat, features as a list, two example lines of our own with the count shown, how to recognise it in an exam answer. Every example line is our own, written for this page; never quote a line of any poet or writer (copyright, and a misquote is worse than none); famous works and writers may be named.'],
        'matrabritto' => ['sahityo', 'guide', 'matrabritto-chhondo', 'মাত্রাবৃত্ত ছন্দ: সংজ্ঞা, বৈশিষ্ট্য ও উদাহরণ', 'মাত্রাবৃত্ত ছন্দ কাকে বলে: বৈশিষ্ট্য ও উদাহরণ', 'For students: মাত্রাবৃত্ত ছন্দ (also called কলাবৃত্ত, ধ্বনিপ্রধান): definition, counting (মুক্তদল one মাত্রা, রুদ্ধদল two), পর্ব of 4, 5, 6 or 7 মাত্রা, features as a list, two example lines of our own with the count, how it differs from স্বরবৃত্ত and অক্ষরবৃত্ত. Every example line is our own, written for this page; never quote a line of any poet or writer (copyright, and a misquote is worse than none); famous works and writers may be named.'],
        'okkhorbritto' => ['sahityo', 'guide', 'okkhorbritto-chhondo', 'অক্ষরবৃত্ত ছন্দ: সংজ্ঞা, বৈশিষ্ট্য ও উদাহরণ', 'অক্ষরবৃত্ত ছন্দ কাকে বলে: বৈশিষ্ট্য ও উদাহরণ', 'For students: অক্ষরবৃত্ত ছন্দ (also called মিশ্রবৃত্ত, তানপ্রধান): definition, counting (রুদ্ধদল one মাত্রা inside a word, two at its end), পর্ব of 8 or 10, পয়ার and মহাপয়ার, অমিত্রাক্ষর ছন্দ as its form (Michael Madhusudan Dutt named), features as a list, two example lines of our own with the count. Every example line is our own, written for this page; never quote a line of any poet or writer (copyright, and a misquote is worse than none); famous works and writers may be named.'],
        'sonet' => ['sahityo', 'guide', 'sonet-kake-bole', 'সনেট কাকে বলে: গঠন ও বাংলা সনেট', 'সনেট কাকে বলে: গঠন, বৈশিষ্ট্য ও বাংলা সনেট', 'For students: সনেট (চতুর্দশপদী কবিতা): 14 lines, অষ্টক and ষটক, the turn (ভাবের পরিবর্তন), rhyme schemes of the Petrarchan and Shakespearean forms, Michael Madhusudan Dutt as the first Bengali sonnet writer (চতুর্দশপদী কবিতাবলী), other Bengali sonnet writers named. No poem quoted.'],
        'uponnas-ki' => ['sahityo', 'guide', 'uponnas-kake-bole', 'উপন্যাস কাকে বলে: বৈশিষ্ট্য ও শ্রেণিবিভাগ', 'উপন্যাস কাকে বলে: বৈশিষ্ট্য ও শ্রেণিবিভাগ', 'For students: definition of উপন্যাস, its elements (কাহিনি, চরিত্র, সংলাপ, পরিবেশ, জীবনদর্শন), kinds (সামাজিক, ঐতিহাসিক, মনস্তাত্ত্বিক, আঞ্চলিক, রাজনৈতিক, রহস্য, কাব্যধর্মী) with one famous Bengali example each only where certain, how it differs from ছোটগল্প, and the beginning of the Bengali novel (দুর্গেশনন্দিনী by Bankim Chandra as the first successful novel; mention that আলালের ঘরের দুলাল is often called the first) only as widely documented.'],
        'natok-ki' => ['sahityo', 'guide', 'natok-kake-bole', 'নাটক কাকে বলে: বৈশিষ্ট্য ও প্রকার', 'নাটক কাকে বলে, কত প্রকার ও কী কী', 'For students: definition of নাটক, its elements (কাহিনি, চরিত্র, সংলাপ, দ্বন্দ্ব, অঙ্ক ও দৃশ্য, মঞ্চ), kinds (ট্র্যাজেডি, কমেডি, প্রহসন, ঐতিহাসিক, পৌরাণিক, সামাজিক, একাঙ্ক, কাব্যনাট্য) with a line each, and a short history of Bengali drama with widely documented names only.'],
        'probondho-ki' => ['sahityo', 'guide', 'probondho-kake-bole', 'প্রবন্ধ কাকে বলে: বৈশিষ্ট্য ও শ্রেণিবিভাগ', 'প্রবন্ধ কাকে বলে, কত প্রকার ও কী কী', 'For students: definition of প্রবন্ধ, features, kinds (বস্তুনিষ্ঠ / তন্ময় and ব্যক্তিগত / মন্ময়; রম্যরচনা), how it differs from রচনা in school, and famous Bengali প্রবন্ধকার named (Bankim Chandra, Rabindranath, Pramatha Chaudhuri and others).'],
        'probondho-lekha' => ['sahityo', 'guide', 'probondho-lekhar-niyom', 'প্রবন্ধ লেখার নিয়ম', 'প্রবন্ধ লেখার নিয়ম: ভূমিকা থেকে উপসংহার', 'How to write a প্রবন্ধ, for students and new writers: choosing an angle, outline (ভূমিকা, মূল আলোচনা in parts, উপসংহার), paragraphs with one idea each, evidence and examples, quotation only from sources you can name, length for exams and for magazines, revising; a short outline of our own on one subject as an example. Last section: how a new writer can send such a piece to a magazine; Hatpakha (হাতপাখা) takes writing free of charge only through its website form at hatpakha.com/submit, and an editor reads every piece.'],
        'uponnas-lekha' => ['sahityo', 'guide', 'uponnas-lekhar-niyom', 'উপন্যাস লেখার নিয়ম ও কৌশল', 'উপন্যাস লেখার নিয়ম ও কৌশল: শুরু থেকে শেষ', 'How to write a Bengali novel, for new writers: the idea and the question that drives it, planning or discovering, characters who change, structure in parts or chapters, keeping a daily habit, the middle that sags, endings, revising, and publishing a novel chapter by chapter as a ধারাবাহিক (Hatpakha takes serials through its form: say it plainly once). Last section: how a new writer can send such a piece to a magazine; Hatpakha (হাতপাখা) takes writing free of charge only through its website form at hatpakha.com/submit, and an editor reads every piece.'],
        'haiku' => ['sahityo', 'guide', 'haiku-kobita', 'হাইকু কবিতা: কী, নিয়ম ও উদাহরণ', 'হাইকু কবিতা কী: নিয়ম, বৈশিষ্ট্য ও বাংলা উদাহরণ', 'হাইকু: the Japanese form, three lines in 5-7-5 syllables in Japanese, a season word (কিগো), a cut, a single moment of nature; Basho named as its great master (no translation quoted); Rabindranath\'s visit to Japan and the Bengali interest in haiku only if widely documented; how Bengali poets adapt the count; how to write one; three haiku of our own in Bengali. Every example line is our own, written for this page; never quote a line of any poet or writer (copyright, and a misquote is worse than none); famous works and writers may be named.'],
        'sahityo-ki' => ['sahityo', 'guide', 'sahityo-kake-bole', 'সাহিত্য কাকে বলে: সংজ্ঞা ও প্রকার', 'সাহিত্য কাকে বলে, কত প্রকার ও কী কী', 'For students: what সাহিত্য means (the word\'s root সহিত, as widely explained), definitions in simple words, the main kinds (কাব্য/পদ্য, গদ্য: গল্প, উপন্যাস, নাটক, প্রবন্ধ, জীবনী, ভ্রমণকাহিনি), শিশুসাহিত্য and লোকসাহিত্য in a line each, and why literature matters.'],
        'jug-bibhag' => ['sahityo', 'guide', 'bangla-sahityer-jug-bibhag', 'বাংলা সাহিত্যের যুগ বিভাগ', 'বাংলা সাহিত্যের যুগ বিভাগ: প্রাচীন, মধ্য ও আধুনিক যুগ', 'For students: the three periods of Bengali literature (প্রাচীন যুগ, মধ্যযুগ, আধুনিক যুগ) with the commonly given year ranges (say that scholars differ), the main works and writers of each (চর্যাপদ; শ্রীকৃষ্ণকীর্তন, মঙ্গলকাব্য, বৈষ্ণব পদাবলী, অনুবাদ সাহিত্য; ফোর্ট উইলিয়াম কলেজ, ঈশ্বর গুপ্ত, মধুসূদন, বঙ্কিম, রবীন্দ্রনাথ…), the অন্ধকার যুগ debate in one paragraph.'],
        'charyapad' => ['sahityo', 'guide', 'charyapad', 'চর্যাপদ: আবিষ্কার, কবি, ভাষা ও বিষয়', 'চর্যাপদ: কে, কবে, কোথা থেকে আবিষ্কার করেন; কবি ও ভাষা', 'For students: what চর্যাপদ is (the oldest known Bengali literature, Buddhist সহজিয়া songs), its discovery by Haraprasad Shastri in the Nepal royal library in 1907 and publication in 1916 (as widely documented), the number of poets and padas commonly given, famous poets named (লুইপা, কাহ্নপা, ভুসুকুপা…), সন্ধ্যাভাষা, its language debate, what it shows of the society. Quote no pada.'],
        'mongolkabyo' => ['sahityo', 'guide', 'mongolkabyo', 'মঙ্গলকাব্য: কয়টি ও কী কী, বৈশিষ্ট্য', 'মঙ্গলকাব্য কয়টি ও কী কী: বৈশিষ্ট্য ও প্রধান কবি', 'For students: what মঙ্গলকাব্য is, why \'মঙ্গল\', its parts (বন্দনা, গ্রন্থোৎপত্তির কারণ, দেবখণ্ড, নরখণ্ড), the main kinds (মনসামঙ্গল, চণ্ডীমঙ্গল, ধর্মমঙ্গল, অন্নদামঙ্গল and others) with their main poets (মুকুন্দরাম চক্রবর্তী, ভারতচন্দ্র রায়গুণাকর, বিজয় গুপ্ত, কেতকাদাস ক্ষেমানন্দ…) only as widely documented, and features as a list.'],
        'little-mag' => ['sahityo', 'guide', 'little-magazine', 'লিটল ম্যাগাজিন: কী, ইতিহাস ও আন্দোলন', 'লিটল ম্যাগাজিন কী: বাংলা লিটল ম্যাগাজিনের ইতিহাস ও আন্দোলন', 'What a little magazine is (non-commercial, small, often short-lived, a place for new and experimental writing), its history in Bengali (সবুজপত্র, কল্লোল, কবিতা, পরিচয়, কৃত্তিবাস, and the হাংরি movement named only as widely documented), the little magazine movement and its fairs (লিটল ম্যাগাজিন মেলা in Kolkata), the libraries that keep them (the Kolkata Little Magazine Library and Research Centre, only if widely documented), and how web magazines carry on the tradition today.'],
        'goyenda' => ['sahityo', 'guide', 'bangla-goyenda-choritro', 'বাংলা সাহিত্যের গোয়েন্দা চরিত্র', 'বাংলা সাহিত্যের বিখ্যাত গোয়েন্দা চরিত্র ও তাঁদের স্রষ্টা', 'The famous detectives of Bengali literature with their creators, one short paragraph each, facts only as widely documented: ব্যোমকেশ বক্সী (শরদিন্দু বন্দ্যোপাধ্যায়), ফেলুদা (সত্যজিৎ রায়), কিরীটী রায় (নীহাররঞ্জন গুপ্ত), কাকাবাবু (সুনীল গঙ্গোপাধ্যায়, an adventurer), মিতিন মাসি (সুচিত্রা ভট্টাচার্য), শবর দাশগুপ্ত (শীর্ষেন্দু মুখোপাধ্যায়), জয়ন্ত-মানিক (হেমেন্দ্রকুমার রায়), দীপক চ্যাটার্জি, প্রদোষ… only those certain; then the history of Bengali detective fiction in brief (প্রিয়নাথ মুখোপাধ্যায়ের দারোগার দপ্তর as early crime writing, as widely documented). Last section: Hatpakha\'s own detective series পাকড়াশীর প্রুফ, one line, and that new crime stories may be sent through hatpakha.com/submit.'],
        'lekha-prokash' => ['sahityo', 'guide', 'nijer-lekha-prokash', 'নিজের লেখা প্রকাশ করবেন কীভাবে', 'কবিতা, গল্প বা বই প্রকাশ করতে চান? নিজের লেখা প্রকাশের পথ', 'For people who search \'কবিতা প্রকাশ করতে চাই / বই প্রকাশ করতে চাই\': the honest paths: (1) magazines and web magazines (free, an editor reads, how to choose), (2) your own blog or social media (fast, but no editor and hard to be found), (3) a book: traditional publisher, paying a publisher (say plainly to read the contract and to be careful of anyone who asks for large fees with promises), print-on-demand self publishing, ISBN in India and Bangladesh in one paragraph each (only widely documented facts, no prices). Copyright stays with the writer. How to build a body of published work before a book. Last section: how a new writer can send such a piece to a magazine; Hatpakha (হাতপাখা) takes writing free of charge only through its website form at hatpakha.com/submit, and an editor reads every piece.'],
        // The publishing order (D301, D302): children's poems placed between the other pages.
        'probad' => ['bhasha', 'list', 'probad', 'বাংলা প্রবাদ-প্রবচন ও তার অর্থ', 'বাংলা প্রবাদ-প্রবচন ও অর্থ: উদাহরণসহ ১০০টি প্রবাদ', '100 well-known Bengali proverbs (প্রবাদ-প্রবচন): each with its meaning in simple Bengali and one example sentence of our own.'],
        'saraswati-mantra' => ['puja', 'guide', 'saraswati-puja-mantra', 'সরস্বতী পুজোর মন্ত্র, পুষ্পাঞ্জলি ও নিয়ম', 'সরস্বতী পুজোর পুষ্পাঞ্জলি মন্ত্র ও প্রণাম মন্ত্র: অর্থসহ', 'Saraswati Puja (বসন্ত পঞ্চমী): when it falls (by the Bengali calendar; no Gregorian date claimed), what is needed, the steps at home and in schools, the pushpanjali and pranam mantras with word meanings.'],
        'bhabsomprosaron-niyom' => ['pathshala', 'study', 'bhabsomprosaron-lekhar-niyom', 'ভাবসম্প্রসারণ লেখার নিয়ম (নমুনাসহ)', 'ভাবসম্প্রসারণ লেখার নিয়ম: কীভাবে লিখবে, নমুনাসহ', 'How to write a ভাবসম্প্রসারণ for school exams in both Bengals: structure (মূলভাব, সম্প্রসারিত ভাব, মন্তব্য), length, common mistakes, with one short sample of our own.'],
        'bagdhara' => ['bhasha', 'list', 'bagdhara', 'বাগধারা ও তার অর্থ, বাক্যে প্রয়োগসহ', 'বাগধারা ও তার অর্থ: বাক্যে প্রয়োগসহ ১০০টি বাগধারা', '100 well-known Bengali বাগধারা (idioms): meaning and one example sentence of our own each.'],
        'lokkhi-mantra' => ['puja', 'guide', 'lokkhi-puja-mantra', 'লক্ষ্মী পুজোর মন্ত্র, প্রণাম ও পুষ্পাঞ্জলি (অর্থসহ)', 'লক্ষ্মী পুজোর প্রণাম মন্ত্র ও পুষ্পাঞ্জলি মন্ত্র: অর্থসহ', 'The Lakshmi Puja mantras (pranam, pushpanjali, dhyan if widely documented) with word meanings, and a short note on the weekly Thursday (বৃহস্পতিবার) puja. Do not cover the Kojagori puja here: it has its own page.'],
        'ek-kothay' => ['bhasha', 'list', 'ek-kothay-prokash', 'এক কথায় প্রকাশ', 'এক কথায় প্রকাশ: ১০০টি উদাহরণ, অর্থসহ', '100 common এক কথায় প্রকাশ (one-word substitutions) used in exams: the phrase and the one word, with a short example sentence of our own.'],
        'porishrom' => ['pathshala', 'study', 'porishrom-soubhagyer-prosuti', 'পরিশ্রম সৌভাগ্যের প্রসূতি: ভাবসম্প্রসারণ', 'পরিশ্রম সৌভাগ্যের প্রসূতি: ভাবসম্প্রসারণ (মূলভাব সহ)', 'The ভাবসম্প্রসারণ of "পরিশ্রম সৌভাগ্যের প্রসূতি", our own writing.'],
        'chhoto-nodi' => ['chhora', 'poem', 'amader-chhoto-nodi', 'আমাদের ছোটো নদী: রবীন্দ্রনাথ ঠাকুর', 'আমাদের ছোটো নদী: রবীন্দ্রনাথ ঠাকুর-এর কবিতা, অর্থ ও ইংরেজি অনুবাদ', 'Rabindranath Tagore, "আমাদের ছোটো নদী চলে বাঁকে বাঁকে". The complete poem, the hard words, and our own English translation.'],
        'somarthok' => ['bhasha', 'list', 'somarthok-shobdo', 'সমার্থক শব্দ', 'সমার্থক শব্দ: ১০০টি শব্দ ও তার সমার্থক শব্দ', '100 common Bengali words each with 3-5 synonyms (সমার্থক শব্দ) and one example sentence of our own.'],
        'ekushey' => ['pathshala', 'study', 'ekushe-february', 'একুশে ফেব্রুয়ারি: ভাষা আন্দোলনের কথা', 'একুশে ফেব্রুয়ারি ও ভাষা আন্দোলন: ছোটদের জন্য সহজ কথায়', 'The Language Movement and 21 February (শহিদ দিবস, আন্তর্জাতিক মাতৃভাষা দিবস) told simply for school children, in Bangladesh, India and abroad: only well-documented facts and names; headings ভূমিকা … উপসংহার.'],
        'durga-anjali' => ['puja', 'guide', 'durga-puja-anjali-mantra', 'দুর্গাপুজোর অঞ্জলি মন্ত্র (অর্থসহ)', 'দুর্গাপুজোর অঞ্জলি মন্ত্র ও প্রণাম মন্ত্র: অর্থসহ', 'Durga Puja pushpanjali (অঞ্জলি) mantras and pranam mantra with word meanings, how anjali is given, and when (by the Bengali calendar; no Gregorian dates).'],
        'abol-tabol' => ['chhora', 'poem', 'abol-tabol', 'আবোল তাবোল: সুকুমার রায়', 'আবোল তাবোল: সুকুমার রায়-এর কবিতা, অর্থ ও ইংরেজি অনুবাদ', 'Sukumar Ray, the title poem of আবোল তাবোল ("আয় রে ভোলা খেয়াল-খোলা"). The complete poem, the hard words, and our own English translation.'],
        'biporit' => ['bhasha', 'list', 'biporit-shobdo', 'বিপরীত শব্দ', 'বিপরীত শব্দ: ১০০টি শব্দ ও তার বিপরীত শব্দ', '100 common Bengali words with their opposites (বিপরীত শব্দ), one example sentence of our own each.'],
        'kirtiman' => ['pathshala', 'study', 'kirtimaner-mrittu-nei', 'কীর্তিমানের মৃত্যু নেই: ভাবসম্প্রসারণ', 'কীর্তিমানের মৃত্যু নেই: ভাবসম্প্রসারণ (মূলভাব সহ)', 'The ভাবসম্প্রসারণ of "কীর্তিমানের মৃত্যু নেই", our own writing.'],
        'banan-bhul' => ['bhasha', 'list', 'banan-bhul', 'সাধারণ বানান ভুল ও শুদ্ধ বানান', 'সাধারণ বাংলা বানান ভুল ও শুদ্ধ বানান: ১০০টি', '100 Bengali words commonly misspelt: the wrong form, the correct form (Bangla Academy প্রমিত বানান) and a one-line reason.'],
        'birpurush' => ['chhora', 'poem', 'birpurush', 'বীরপুরুষ: রবীন্দ্রনাথ ঠাকুর', 'বীরপুরুষ: রবীন্দ্রনাথ ঠাকুর-এর কবিতা, অর্থ ও ইংরেজি অনুবাদ', 'Rabindranath Tagore, "বীরপুরুষ" ("মনে করো, যেন বিদেশ ঘুরে"). The complete poem, the hard words, and our own English translation.'],
        'kali-pranam' => ['puja', 'guide', 'kali-puja-pranam-mantra', 'কালীপুজোর প্রণাম মন্ত্র ও নিয়ম', 'কালীপুজোর প্রণাম মন্ত্র: অর্থসহ, পুজোর নিয়ম', 'Kali Puja: when (by the Bengali calendar), the pranam mantra with meaning, what is needed and the main steps of a home puja.'],
        'rochona-noboborsho' => ['pathshala', 'study', 'rochona-bangla-noboborsho', 'রচনা: বাংলা নববর্ষ', 'রচনা: বাংলা নববর্ষ — ছাত্রছাত্রীদের জন্য', 'A school essay (রচনা) on বাংলা নববর্ষ, with headings (ভূমিকা … উপসংহার), our own writing, for both Bengals.'],
        'i-kar' => ['bhasha', 'guide', 'i-kar-ii-kar', 'ই-কার না ঈ-কার: বানানের নিয়ম', 'ই-কার না ঈ-কার: বাংলা বানানের সহজ নিয়ম', 'Bangla Academy rules for ি and ী in Bengali spelling (tatsama and non-tatsama words), with many examples.'],
        'babu-ram' => ['chhora', 'poem', 'baburam-sapure', 'বাবুরাম সাপুড়ে: সুকুমার রায়', 'বাবুরাম সাপুড়ে: সুকুমার রায়-এর কবিতা, অর্থ ও ইংরেজি অনুবাদ', 'Sukumar Ray, "বাবুরাম সাপুড়ে". The complete poem, the hard words, and our own English translation.'],
        'bhaiphonta' => ['puja', 'guide', 'bhaiphonta-mantra-niyom', 'ভাইফোঁটার মন্ত্র ও নিয়ম', 'ভাইফোঁটার মন্ত্র ও নিয়ম: কীভাবে ফোঁটা দেবেন', 'Bhai Phonta: when (by the Bengali calendar), what is needed, how the phonta is given, the well-known phonta rhyme/mantra with meaning.'],
        'rochona-borsha' => ['pathshala', 'study', 'rochona-borshakal', 'রচনা: বর্ষাকাল', 'রচনা: বর্ষাকাল — ছাত্রছাত্রীদের জন্য', 'A school essay (রচনা) on বর্ষাকাল with headings, our own writing.'],
        'notto' => ['bhasha', 'guide', 'notto-sotto-bidhan', 'ণত্ব ও ষত্ব বিধান', 'ণত্ব বিধান ও ষত্ব বিধান: নিয়ম ও উদাহরণ', 'The ণত্ব and ষত্ব rules of Bengali spelling, with examples and exceptions.'],
        'palkir-gaan' => ['chhora', 'poem', 'palkir-gaan', 'পালকির গান: সত্যেন্দ্রনাথ দত্ত', 'পালকির গান: সত্যেন্দ্রনাথ দত্ত-এর কবিতা, অর্থ ও ইংরেজি অনুবাদ', 'Satyendranath Dutta, "পালকির গান" ("পালকি চলে"). The complete poem, the hard words, and our own English translation.'],
        'jamai' => ['puja', 'guide', 'jamai-shoshthi', 'জামাইষষ্ঠী: নিয়ম ও তাৎপর্য', 'জামাইষষ্ঠী: কবে, কেন, কীভাবে পালন করা হয়', 'Jamai Shashthi: when (by the Bengali calendar), its meaning, the customs, food; no mantra unless widely documented.'],
        'ki-kii' => ['bhasha', 'guide', 'ki-na-kii', '"কি" না "কী": কখন কোনটি', '"কি" না "কী": কখন কোনটি লিখবেন, উদাহরণসহ', 'When to write কি and when কী (Bangla Academy rule), with many examples.'],
        'nobanno' => ['puja', 'guide', 'nobanno', 'নবান্ন উৎসব: কী, কবে, কীভাবে', 'নবান্ন উৎসব: কী, কবে, কীভাবে পালন করা হয়', 'Nabanna, the harvest festival of Bengal: when (অগ্রহায়ণ), the customs, food, its place in Bengali literature (no long quotes).'],
        'talgachh' => ['chhora', 'poem', 'talgachh', 'তালগাছ: রবীন্দ্রনাথ ঠাকুর', 'তালগাছ: রবীন্দ্রনাথ ঠাকুর-এর কবিতা, অর্থ ও ইংরেজি অনুবাদ', 'Rabindranath Tagore, "তালগাছ" ("তালগাছ এক পায়ে দাঁড়িয়ে"). The complete poem, the hard words, and our own English translation.'],
        'probad-english' => ['bhasha', 'list', 'probad-english', 'বাংলা প্রবাদের ইংরেজি প্রতিরূপ', 'বাংলা প্রবাদের ইংরেজি প্রতিরূপ: ৬০টি প্রবাদ', '60 Bengali proverbs with a close English proverb equivalent and the meaning in Bengali.'],
        'kojagori' => ['puja', 'guide', 'kojagori-lokkhi-puja-niyom', 'কোজাগরী লক্ষ্মী পুজোর নিয়ম ও উপকরণ', 'কোজাগরী লক্ষ্মী পুজোর নিয়ম, উপকরণ ও ব্রতকথা', 'Kojagori Lakshmi Puja: when (আশ্বিন পূর্ণিমা), the list of things needed, the steps at home, the vrat katha in brief, mantras only if checked.'],
        'boishakh' => ['puja', 'guide', 'poila-boishakh', 'পয়লা বৈশাখ: বাংলা নববর্ষ', 'পয়লা বৈশাখ: বাংলা নববর্ষ কী, কবে, কীভাবে পালন করা হয়', 'Pohela/Poila Boishakh, the Bengali New Year, for families at home and abroad: why the day can differ (Bangladesh keeps a fixed day by its revised calendar; West Bengal follows the panjika), হালখাতা, মঙ্গল শোভাযাত্রা, food, songs. Inclusive of Bengalis of every faith. No mantra.'],
        'khichuri' => ['chhora', 'poem', 'khichuri', 'খিচুড়ি: সুকুমার রায়', 'খিচুড়ি: সুকুমার রায়-এর কবিতা, অর্থ ও ইংরেজি অনুবাদ', 'Sukumar Ray, "খিচুড়ি" ("হাঁস ছিল, সজারু, (ব্যাকরণ মানি না)"). The complete poem, the hard words, and our own English translation.'],
        'mas-ritu' => ['bhasha', 'guide', 'bangla-mas-o-ritu', 'বাংলা বারো মাস ও ছয় ঋতু', 'বাংলা বারো মাসের নাম ও ছয় ঋতু: সহজ তালিকা', 'The twelve Bengali months in order (বৈশাখ … চৈত্র), the six seasons and which months belong to each, the seven days of the week in Bengali, with the rough English months beside them (say that the exact start differs between Bangladesh and West Bengal).'],
        'somboddhon' => ['bhasha', 'list', 'attiyo-sombodhon', 'আত্মীয়দের বাংলা সম্বোধন', 'আত্মীয়দের বাংলা নাম: দাদু, ঠাকুমা, নানা, দাদি… কে কোন সম্পর্ক', 'Family relation words in Bengali (বাবার দিক, মায়ের দিক, শ্বশুরবাড়ি), each with who exactly it means (in Bengali, e.g. "মায়ের বাবা"); give both West Bengal and Bangladesh usage where they differ (দাদু/নানা, ঠাকুমা/দাদি, পিসি/ফুপু, মাসি/খালা, জল/পানি is not a relation: leave it out). At least 50 entries; example sentence of our own.'],
        'bornomala' => ['pathshala', 'guide', 'bangla-bornomala', 'বাংলা বর্ণমালা: স্বরবর্ণ ও ব্যঞ্জনবর্ণ', 'বাংলা বর্ণমালা: স্বরবর্ণ, ব্যঞ্জনবর্ণ, কার-চিহ্ন ও ফলা', 'The Bengali alphabet for children and parents (also families abroad): all স্বরবর্ণ and ব্যঞ্জনবর্ণ in order, the কার signs with examples (ক কা কি কী…), ফলা, and tips for parents teaching a child to read at home; one easy word for each letter.'],
        'adorsho-chhele' => ['chhora', 'poem', 'adorsho-chhele', 'আদর্শ ছেলে: কুসুমকুমারী দাশ', 'আদর্শ ছেলে: কুসুমকুমারী দাশ-এর কবিতা, অর্থ ও ইংরেজি অনুবাদ', 'Kusumkumari Das, "আদর্শ ছেলে" ("আমাদের দেশে হবে সেই ছেলে কবে"). The complete poem, the hard words, and our own English translation.'],
        'juktakkhor' => ['bhasha', 'list', 'juktakkhor', 'বাংলা যুক্তাক্ষর: কোন অক্ষরে কী মিলে', 'বাংলা যুক্তাক্ষর তালিকা: কোন বর্ণ মিলে, উদাহরণসহ', 'Common Bengali conjunct letters (যুক্তবর্ণ): term = the conjunct (e.g. ক্ষ), meaning = which letters join (ক + ষ) and how it sounds, example = two common words using it. At least 60, most common first.'],
        'sondhi' => ['pathshala', 'guide', 'sondhi-bicched', 'সন্ধি ও সন্ধি বিচ্ছেদ', 'সন্ধি বিচ্ছেদ: স্বরসন্ধি, ব্যঞ্জনসন্ধি, বিসর্গসন্ধি, উদাহরণসহ', 'Bengali grammar: সন্ধি (স্বরসন্ধি, ব্যঞ্জনসন্ধি, বিসর্গসন্ধি, নিপাতনে সিদ্ধ), each rule with many common exam examples (word = parts); as in standard school grammar books of both Bengals.'],
        'shiboratri' => ['puja', 'guide', 'shibratri-brot-niyom', 'শিবরাত্রি: ব্রতের নিয়ম ও মন্ত্র', 'শিবরাত্রি ব্রতের নিয়ম, চার প্রহরের পুজো ও প্রণাম মন্ত্র', 'Shivaratri: when (ফাল্গুন কৃষ্ণা চতুর্দশী), the fast, the four prahar puja at home, what is needed, the pranam mantra with meaning (only if checked).'],
        'lukochuri' => ['chhora', 'poem', 'lukochuri', 'লুকোচুরি: রবীন্দ্রনাথ ঠাকুর', 'লুকোচুরি: রবীন্দ্রনাথ ঠাকুর-এর কবিতা, অর্থ ও ইংরেজি অনুবাদ', 'Rabindranath Tagore, "লুকোচুরি" ("আমি যদি দুষ্টুমি করে চাঁপার গাছে চাঁপা হয়ে ফুটি"). The complete poem, the hard words, and our own English translation.'],
        'somas' => ['pathshala', 'guide', 'somas', 'সমাস: প্রকারভেদ ও ব্যাসবাক্য', 'সমাস কাকে বলে, কত প্রকার: ব্যাসবাক্যসহ উদাহরণ', 'Bengali grammar: সমাস, its kinds (দ্বন্দ্ব, কর্মধারয়, তৎপুরুষ, বহুব্রীহি, দ্বিগু, অব্যয়ীভাব, others as taught), each with ব্যাসবাক্য examples used in exams.'],
        'potro' => ['pathshala', 'study', 'potro-likhon', 'পত্র লিখন: চিঠি ও আবেদনপত্র লেখার নিয়ম', 'পত্র লিখন: ব্যক্তিগত চিঠি ও আবেদনপত্র লেখার নিয়ম, নমুনাসহ', 'How to write letters for school exams: the parts of a personal letter and of a formal application (আবেদনপত্র: প্রধান শিক্ষকের কাছে ছুটির আবেদন), with one sample of each of our own writing; mention that addresses and dates follow the student\'s own.'],
        'dol' => ['puja', 'guide', 'dol-jatra', 'দোলযাত্রা: কবে, কেন, কীভাবে', 'দোলযাত্রা ও দোল পূর্ণিমা: তাৎপর্য, নিয়ম ও শান্তিনিকেতনের বসন্তোৎসব', 'Dol Jatra (ফাল্গুনী পূর্ণিমা): its meaning, ন্যাড়াপোড়া, the customs at home, Sri Chaitanya\'s birth on this day, Santiniketan\'s বসন্তোৎসব; inclusive, festive. Mantra only if checked.'],
        'katukutu' => ['chhora', 'poem', 'katukutu-buro', 'কাতুকুতু বুড়ো: সুকুমার রায়', 'কাতুকুতু বুড়ো: সুকুমার রায়-এর কবিতা, অর্থ ও ইংরেজি অনুবাদ', 'Sukumar Ray, "কাতুকুতু বুড়ো". The complete poem, the hard words, and our own English translation.'],
        'karok' => ['pathshala', 'guide', 'karok-bibhokti', 'কারক ও বিভক্তি', 'কারক ও বিভক্তি: ছয় প্রকার কারক, উদাহরণসহ', 'Bengali grammar: কারক (কর্তা, কর্ম, করণ, নিমিত্ত/সম্প্রদান, অপাদান, অধিকরণ) and বিভক্তি, how to find each, with exam examples; mention where Bangladesh and West Bengal textbooks name them differently.'],
        'bhab-songroho' => ['pathshala', 'study', 'bhabsomprosaron-songroho', 'ভাবসম্প্রসারণ সংগ্রহ: পরীক্ষার জনপ্রিয় লাইন', 'ভাবসম্প্রসারণ সংগ্রহ: পরীক্ষায় বারবার আসা ১২টি লাইন', 'Twelve lines often set for ভাবসম্প্রসারণ in school exams (not the two that have their own pages: পরিশ্রম সৌভাগ্যের প্রসূতি, কীর্তিমানের মৃত্যু নেই). Each line is one section: heading = the line (and its poet only if certain), paragraphs = মূলভাব then সম্প্রসারিত ভাব, our own writing.'],
        'lingo' => ['pathshala', 'guide', 'lingo-poriborton', 'লিঙ্গ পরিবর্তন ও পদ পরিবর্তন', 'লিঙ্গ পরিবর্তন ও পদ পরিবর্তন: নিয়ম ও তালিকা', 'Bengali grammar: লিঙ্গ (kinds and the rules of changing gender, with a long list of pairs) and পদ পরিবর্তন (বিশেষ্য ↔ বিশেষণ, with a long list), as taught in schools.'],
        'durer-palla' => ['chhora', 'poem', 'durer-palla', 'দূরের পাল্লা: সত্যেন্দ্রনাথ দত্ত', 'দূরের পাল্লা: সত্যেন্দ্রনাথ দত্ত-এর কবিতা, অর্থ ও ইংরেজি অনুবাদ', 'Satyendranath Dutta, "দূরের পাল্লা" ("ছিপখান তিন-দাঁড়"). The complete poem, the hard words, and our own English translation.'],
        'rochona-shit' => ['pathshala', 'study', 'rochona-shitkal', 'রচনা: শীতকাল', 'রচনা: শীতকাল — ছাত্রছাত্রীদের জন্য', 'A school essay (রচনা) on শীতকাল with headings (ভূমিকা … উপসংহার), our own writing.'],
        'bishwokarma' => ['puja', 'guide', 'bishwokarma-puja', 'বিশ্বকর্মা পুজো: নিয়ম ও মন্ত্র', 'বিশ্বকর্মা পুজোর নিয়ম, ঘুড়ি ওড়ানো ও প্রণাম মন্ত্র', 'Vishwakarma Puja (ভাদ্র সংক্রান্তি): its meaning, the puja in workshops and homes, kite flying, the pranam mantra with meaning (only if checked).'],
        'sotpatro' => ['chhora', 'poem', 'sotpatro', 'সৎপাত্র: সুকুমার রায়', 'সৎপাত্র: সুকুমার রায়-এর কবিতা, অর্থ ও ইংরেজি অনুবাদ', 'Sukumar Ray, "সৎপাত্র" ("শুনতে পেলাম পোস্তা গিয়ে"). The complete poem, the hard words, and our own English translation.'],
        'ramgorur' => ['chhora', 'poem', 'ramgorurer-chhana', 'রামগরুড়ের ছানা: সুকুমার রায়', 'রামগরুড়ের ছানা: সুকুমার রায়-এর কবিতা, অর্থ ও ইংরেজি অনুবাদ', 'Sukumar Ray, "রামগরুড়ের ছানা". The complete poem, the hard words, and our own English translation.'],
        // D383 (AdSense plan, SEO review): two school essays searched before their days
        'rochona-saraswati' => ['pathshala', 'study', 'rochona-saraswati-puja', 'রচনা: সরস্বতী পুজো', 'রচনা: সরস্বতী পুজো — ছাত্রছাত্রীদের জন্য', 'A school essay (রচনা) on সরস্বতী পুজো as it is kept in schools and homes, with headings (ভূমিকা … উপসংহার), our own writing; no date (that is on the festival page).'],
        'rochona-projatontro' => ['pathshala', 'study', 'rochona-projatontro-dibos', 'রচনা: প্রজাতন্ত্র দিবস', 'রচনা: প্রজাতন্ত্র দিবস (২৬ জানুয়ারি) — ছাত্রছাত্রীদের জন্য', 'A school essay (রচনা) on India\'s Republic Day, 26 January: why the day is kept (the Constitution came into force on 26 January 1950), how schools keep it, with headings (ভূমিকা … উপসংহার); only well-documented facts, our own writing.'],
    ];

    /**
     * D383 (AdSense plan): pages people search for before a day of the year (month-day). A page whose day is less than
     * SEASON_DAYS away is written first, nearest day first, so it is live while the searches rise (Ekushey counts from
     * early February: school essays are searched weeks before the day); the rest keep the order
     * above. Exam pages count from mid-February (Madhyamik and SSC); the exact exam dates do not matter for the order.
     */
    public const DUE = [
        'rochona-shit' => '01-10', 'rochona-projatontro' => '01-26', 'saraswati-mantra' => '01-25', 'rochona-saraswati' => '01-25',
        'ekushey' => '02-05', 'shiboratri' => '02-20', 'dol' => '03-10', 'boishakh' => '04-14', 'rochona-noboborsho' => '04-14',
        'porishrom' => '02-15', 'kirtiman' => '02-15', 'bhab-songroho' => '02-15', 'bhabsomprosaron-niyom' => '02-15',
        'chhondo' => '02-15', 'sorobritto' => '02-15', 'matrabritto' => '02-15', 'okkhorbritto' => '02-15', 'olonkar' => '02-15',   // D407
        'somarthok' => '02-15', 'biporit' => '02-15', 'ek-kothay' => '02-15', 'somas' => '02-15', 'karok' => '02-15', 'sondhi' => '02-15', 'potro' => '02-15',
    ];

    public const SEASON_DAYS = 90;   // three pages a week: about 18 seasonal pages need six weeks

    /** @return list<string> the plan's keys in writing order on this day (seasonal pages due soon first) */
    public static function order(?\Carbon\CarbonInterface $now = null): array
    {
        $now = ($now ?? now())->copy()->startOfDay();
        $keys = array_keys(self::PAGES);
        $soon = [];
        foreach (self::DUE as $key => $md) {
            if (! isset(self::PAGES[$key])) {
                continue;
            }
            $day = \Illuminate\Support\Carbon::parse($now->year.'-'.$md);
            if ($day->lt($now)) {
                $day->addYear();
            }
            $left = (int) $now->diffInDays($day);
            if ($left <= self::SEASON_DAYS) {
                $soon[$key] = $left;
            }
        }
        asort($soon);

        return array_values(array_unique([...array_keys($soon), ...$keys]));
    }

    /** D302: poets whose work may be printed in full: out of copyright in India and Bangladesh (60 years after death). */
    public const POETS = ['রবীন্দ্রনাথ ঠাকুর' => 1941, 'সুকুমার রায়' => 1923, 'সত্যেন্দ্রনাথ দত্ত' => 1922, 'কুসুমকুমারী দাশ' => 1948];

    /** Pages on the same subject link to each other first (SEO review): any two keys in one group. */
    public const RELATED = [
        ['i-kar', 'ki-kii', 'notto', 'banan-bhul', 'juktakkhor'],
        ['probad', 'bagdhara', 'probad-english'],
        ['somarthok', 'biporit', 'ek-kothay'],
        ['lokkhi-mantra', 'kojagori'],
        ['saraswati-mantra', 'durga-anjali', 'kali-pranam', 'bhaiphonta'],
        ['boishakh', 'rochona-noboborsho', 'mas-ritu'],
        ['bhabsomprosaron-niyom', 'porishrom', 'kirtiman', 'bhab-songroho'],
        ['rochona-borsha', 'rochona-shit', 'rochona-noboborsho', 'potro', 'rochona-saraswati', 'rochona-projatontro'],
        ['sondhi', 'somas', 'karok', 'lingo'],
        ['bornomala', 'juktakkhor', 'somboddhon'],
        ['nobanno', 'jamai', 'dol', 'bishwokarma', 'shiboratri'],
        ['chhoto-nodi', 'birpurush', 'talgachh', 'lukochuri'],
        ['abol-tabol', 'babu-ram', 'khichuri', 'katukutu', 'sotpatro', 'ramgorur'],
        ['palkir-gaan', 'durer-palla', 'adorsho-chhele'],
        // D407
        ['lekha-pathano', 'lekha-prokash', 'kobita-lekha', 'golpo-lekha', 'onugolpo', 'uponnas-lekha'],
        ['chhondo', 'sorobritto', 'matrabritto', 'okkhorbritto', 'chhora-lekha', 'haiku', 'sonet'],
        ['olonkar', 'kobita-lekha'],
        ['chhotogolpo-ki', 'onugolpo', 'golpo-lekha', 'uponnas-ki', 'natok-ki', 'probondho-ki', 'sahityo-ki'],
        ['probondho-ki', 'probondho-lekha'],
        ['jug-bibhag', 'charyapad', 'mongolkabyo'],
        ['little-mag', 'lekha-pathano', 'goyenda'],
    ];

    /** @return list<string> the keys related to this one */
    public static function related(string $key): array
    {
        return collect(self::RELATED)->filter(fn ($g) => in_array($key, $g, true))->flatten()->reject(fn ($k) => $k === $key)->unique()->values()->all();
    }

    /** A Google description of at most $max characters, cut between words (SEO review). */
    public static function clip(string $text, int $max = 155): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $cut = mb_substr($text, 0, $max - 1);
        $sp = mb_strrpos($cut, ' ');

        return rtrim($sp > $max / 2 ? mb_substr($cut, 0, $sp) : $cut, ' ,;:—-').'…';
    }

    /** Published three a week: Monday, Wednesday and Friday at 10am (India). */
    public const DAYS = [1, 3, 5];
}
