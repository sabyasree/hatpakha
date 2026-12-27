<?php

namespace App\Filament\Support;

/**
 * D512 (owner approved): the desk's own guide, "ডেস্ক সহায়িকা". Everything the page shows comes from this one file:
 * what a person can do by hand, grouped by the job it belongs to, and the reports the desk shows. Each entry names
 * the menu entry it lives under (`menu`, the Bengali menu name as in DeskMenu's tree); DeskHelpTest checks that every
 * name is a real menu entry, so the guide cannot point at something that is not there. Only real features: when a
 * feature is added, changed or removed, change its line here.
 *
 * Text is [Bengali, English]; `auto` is null when the thing never happens by itself; `who` is 'admin' when only an
 * admin can open it (an editor is not shown those lines).
 */
final class DeskHelp
{
    public const FIRST_SCREEN = 'আজকের কাজ';

    /** The jobs, in the order shown: key => [Bengali, English, one line about it]. */
    public const JOBS = [
        'editorial' => ['সম্পাদনার কাজ', 'Editorial work', ['লেখা পড়া, সিদ্ধান্ত, প্রকাশ, সংখ্যা, মন্তব্য ও লেখকদের সঙ্গে কথা।', 'Reading pieces, deciding, publishing, issues, comments and talking to writers.']],
        'marketing' => ['প্রচার ও পাঠক বাড়ানো', 'Marketing and growth', ['চিঠি, সোশ্যাল মিডিয়ার পোস্ট, ফোনে খবর, ছোটদের পাতা, খেলা ও স্পনসর।', 'Letters, social posts, phone notices, the children\'s pages, games and sponsors.']],
        'admin' => ['প্রশাসন ও দেখভাল', 'Admin and upkeep', ['কে ডেস্কে ঢুকতে পারেন, কোন কাজ নিজে থেকে চলে, এআই, ব্যাকআপ ও সাইটের ত্রুটি।', 'Who can open the desk, which jobs run by themselves, the AI, backups and site errors.']],
    ];

    /**
     * @return list<array{job:string,menu:string,who:string,name:array{0:string,1:string},does:array{0:string,1:string},when:array{0:string,1:string},auto:?array{0:string,1:string}}>
     */
    public static function features(): array
    {
        $f = fn (string $job, string $menu, string $who, array $name, array $does, array $when, ?array $auto = null) => compact('job', 'menu', 'who', 'name', 'does', 'when', 'auto');

        return [
            // ── Editorial ──────────────────────────────────────────────────────────────────────────────
            $f('editorial', self::FIRST_SCREEN, 'editor', ['দিনের কাজের তালিকা', 'The day\'s list'],
                ['যা আপনার একটি ক্লিকের অপেক্ষায়, সব এক পাতায়: নতুন লেখা, মন্তব্য, বার্তা, প্রশ্ন। প্রতিটি লাইনের বোতাম ঠিক সেই জিনিসটি খোলে। কিছু গোলমাল থাকলে (ব্যাকআপ নেই, এআই বন্ধ) পাতার একদম উপরে লাল ঘরে বলা থাকে।', 'Everything that waits for one click from you, on one page: new pieces, comments, messages, questions. Each line\'s button opens exactly that thing. If something is wrong (no backup, the AI is off) a red box at the very top says so.'],
                ['রোজ সকালে, উপর থেকে নিচে।', 'Every morning, top to bottom.']),
            $f('editorial', 'লেখা', 'editor', ['মনোনীত, বদল চাই, এবার নয়', 'Approve, Request changes, Not this time'],
                ['একটি জমা লেখার তিন রকম সিদ্ধান্ত। প্রতিটিতে লেখককে যে ই-মেল যাবে তা আগে দেখায়। "মনোনীত" লেখাটির প্রকাশের সময় ঠিক করে; "বদল চাই" লেখককে ফেরত পাঠায়; "এবার নয়" নম্র ভাষায় ফিরিয়ে দেয়।', 'The three decisions on a submitted piece. Each shows the e-mail the writer will get first. "Approve" sets the publishing time; "Request changes" sends it back to the writer; "Not this time" declines kindly.'],
                ['প্রতিটি নতুন লেখার জন্য। লেখাটি খুলে, পাশে এআই রিপোর্ট দেখে।', 'For every new piece: open it and read it with the AI report beside it.'],
                ['এআই যে লেখা নিয়ে নিশ্চিত, তা এক দিন পরে নিজে থেকে মনোনীত হয় (নিজে থেকে চলা কাজ → ভালো লেখা প্রকাশ)। "বদল চাই" আর "এবার নয়" কখনও নিজে থেকে হয় না।', 'A piece the AI is sure of is approved by itself after a day (Jobs that run by themselves → Publishing strong pieces). "Request changes" and "Not this time" never happen by themselves.']),
            $f('editorial', 'লেখা', 'editor', ['সংশোধন বসান', 'Apply corrections'],
                ['বানান, যতিচিহ্ন ও ফাঁকের যে ছোট সংশোধন এআই খুঁজেছে, তার মধ্যে টিক দেওয়াগুলো লেখায় বসায়। শব্দ বদলের প্রস্তাব শুধু দেখায়; লেখকের সম্মতি ছাড়া বসে না।', 'Puts the ticked small fixes the AI found (spelling, punctuation, spacing) into the piece. Suggested word changes are only listed; they go in only with the writer\'s agreement.'],
                ['সিদ্ধান্তের আগে, পরিষ্কার লেখা পড়তে চাইলে।', 'Before deciding, when you want to read a clean text.'],
                ['ছোট সংশোধন নিজে থেকে বসে (নিজে থেকে চলা কাজ → ছোট সংশোধন)।', 'Small fixes go in by themselves (Jobs that run by themselves → Small fixes).']),
            $f('editorial', 'লেখা', 'editor', ['লেখা সম্পাদনা ও "অবস্থা"', 'Editing a piece, and its status'],
                ['শিরোনাম, লেখা, বিভাগ, লেখক, সংখ্যা, গুগলের তথ্য, প্রকাশের সময় বদলানো যায়। "অবস্থা" বদলে লেখা প্রকাশ করলে বা সাইট থেকে সরালে "সংরক্ষণ" আগে জিজ্ঞেস করে।', 'Change the title, text, section, writer, issue, Google details and publishing time. If changing the status would publish the piece or take it off the site, "Save" asks first.'],
                ['ভুল শুধরাতে, বা প্রকাশিত লেখা সরাতে (অবস্থা: আর্কাইভ)।', 'To correct something, or to take a published piece down (status: Archived).']),
            $f('editorial', 'লেখা', 'editor', ['যাচাইয়ে পাঠান', 'Send for review'],
                ['লেখাটি "যাচাইকারী" চিহ্ন দেওয়া একজনকে পড়তে দেয়; তাঁর মত "যাচাইকারীর মতামত" পাতায় আসে।', 'Gives the piece to a person marked "Reviewer"; their opinion arrives on the "Reviewers\' feedback" page.'],
                ['দ্বিতীয় মত চাইলে।', 'When you want a second opinion.']),
            $f('editorial', 'লেখা', 'editor', ['প্রচ্ছদের ছবি', 'Cover picture'],
                ['লেখার প্রচ্ছদ আপলোড করা, এআই-কে দিয়ে আঁকানো, নেওয়া বা বাদ দেওয়া।', 'Upload a cover, have the AI draw one, accept it or drop it.'],
                ['লেখায় ছবি না থাকলে।', 'When a piece has no picture.'],
                ['নতুন লেখার ছবি নিজে থেকে আঁকা হয় (নিজে থেকে চলা কাজ → প্রচ্ছদ ছবি)। পুরনো লেখার ছবি "ছবি অনুমোদন" পাতায় আপনার অপেক্ষায় থাকে।', 'Pictures for new pieces are drawn by themselves (Jobs that run by themselves → Cover picture). Pictures for old pieces wait for you on "Pictures to approve".']),
            $f('editorial', 'প্রকাশের পরিকল্পনা', 'editor', ['সপ্তাহ ও মাসের ক্যালেন্ডার', 'The week and month calendar'],
                ['দিনে চারটি প্রকাশের সময়। ফাঁকা ঘরে অপেক্ষার লেখা বসানো যায়, বসানো লেখার সময় বদলানো যায়।', 'Four publishing slots a day. Put a waiting piece into a free slot, or move a scheduled one.'],
                ['সপ্তাহ সাজাতে।', 'When planning the week.'],
                ['মনোনীত করলে পরের ফাঁকা সময়টি নিজে থেকে বসে।', 'On approval the next free slot is filled in by itself.']),
            $f('editorial', 'সংখ্যা', 'editor', ['সংখ্যা তৈরি, অনুমোদন ও প্রকাশ', 'Making, approving and publishing an issue'],
                ['মাসিক বা বিশেষ সংখ্যা: নাম, প্রচ্ছদের থিম, দিন, সম্পাদকীয়। এআই-এর সাজানো তালিকা থেকে লেখা বাদ দিয়ে অনুমোদন করা যায়; "সংখ্যা প্রকাশ করুন" দিন ঠিক করে প্রকাশ করে। "লেখা বদলান"-এ লেখা বাদ দেওয়া বা যোগ করা যায়: নাম বা লেখকের নাম লিখে সব লেখার মধ্যে খোঁজা যায় (অন্য সংখ্যায় থাকা লেখা ছাড়া); প্রচ্ছদের লাইন ও তালিকা তখনই বদলায়।', 'A monthly or special issue: name, cover theme, date, editorial. Approve the AI\'s line-up after unticking pieces; "Publish the issue" publishes on the day you set. "Change pieces" takes pieces out or puts others in: type a title or a writer\'s name to search all pieces (except those in another issue); the cover lines and lists change at once.'],
                ['মাসের ২০ থেকে ২৫ তারিখে, ও প্রকাশের দিনে।', 'From the 20th to the 25th, and on release day.'],
                ['এআই ২০ তারিখ থেকে পরের মাসের প্রস্তাব বানায়। আপনি দিন ঠিক করে রাখলে ও একটি লেখা বেরিয়ে থাকলে সংখ্যাটি সেই দিন নিজে থেকে প্রকাশ হয়। অনুমোদন কখনও নিজে থেকে হয় না।', 'From the 20th the AI prepares next month\'s proposal. An issue you planned, with its day set and one piece out, is published on that day by itself. Approving never happens by itself.']),
            $f('editorial', 'সম্পাদকীয়', 'editor', ['সম্পাদকীয় লেখা', 'Writing the editorial'],
                ['সংখ্যার সম্পাদকীয় নিজে লেখা, বা এআই-এর খসড়া থেকে শুরু করা। আপনার নামে বেরোয়, তাই আপনি পড়ে ঠিক করে প্রকাশ করেন। সংখ্যার লেখা বদলালে সংখ্যার পাতার "নতুন সম্পাদকীয় খসড়া" বোতামে এখনকার লেখা ধরে নতুন খসড়া লেখানো যায় (অ্যাডমিন): খসড়া থাকলে আগের লেখা ইতিহাসে থাকে, প্রকাশিত সম্পাদকীয়তে হাত পড়ে না।', 'Write the issue\'s editorial yourself, or start from the AI\'s draft. It appears under your name, so you read, edit and publish it. After changing an issue\'s pieces, "New editorial draft" on the issue\'s page has a new draft written from the pieces of now (admin): an earlier draft\'s text stays in its history, and a published editorial is not touched.'],
                ['প্রতিটি সংখ্যার আগে।', 'Before each issue.'],
                ['খসড়া নিজে থেকে তৈরি হয়; প্রকাশ কখনও নিজে থেকে হয় না।', 'The draft is made by itself; publishing never is.']),
            $f('editorial', 'ই-বুক (মাসের পত্রিকা)', 'editor', ['মাসের পত্রিকার তিন ধাপ', 'The monthly magazine in three steps'],
                ['প্রচ্ছদ, সম্পাদকীয়, ই-বুক: কোনটি হয়েছে, কোনটি বাকি। এখান থেকে পাঠকদের ফোনে ও লেখকদের জানানো যায় (অ্যাডমিন)।', 'Cover, editorial, e-book: what is done and what is left. From here readers\' phones and the writers can be told (admin).'],
                ['মাসের ২০ তারিখ থেকে প্রকাশের দিন পর্যন্ত।', 'From the 20th to release day.'],
                ['বাকি ধাপ রোজ নিজে থেকে আবার চেষ্টা হয়। জানানো নিজে থেকে হয় না।', 'Unfinished steps are tried again every day. Telling people is never automatic.']),
            $f('editorial', 'ধারাবাহিক', 'admin', ['ধারাবাহিক শুরু, থামানো, শেষ', 'Starting, pausing and ending a serial'],
                ['এআই-এর প্রস্তাব পড়ে "ধারাবাহিক শুরু করুন", না চাইলে প্রস্তাব বাতিল। চলতি ধারাবাহিক থামানো বা শেষ করা, পর্বের দিন বদলানো।', 'Read the AI\'s proposal and "Start the serial", or decline it. Pause or end a running serial, change its episode day.'],
                ['নতুন প্রস্তাব এলে; গোয়েন্দা ধারাবাহিকের প্রতিটি নতুন কেসের আগে।', 'When a proposal arrives; before each new case of the detective series.'],
                ['ডেস্কের ধারাবাহিকের পরের পর্ব নিজে থেকে লেখা, যাচাই ও প্রকাশ হয়। নতুন ধারাবাহিক শুধু প্রস্তাব হয়; শুরু করেন আপনি। লেখকদের ধারাবাহিক কখনও নিজে থেকে প্রকাশ হয় না।', 'The desk\'s own serials write, check and publish their next episodes by themselves. A new serial is only proposed; you start it. Writers\' serials are never published by themselves.']),
            $f('editorial', 'মন্তব্য', 'editor', ['মন্তব্য প্রকাশ, স্প্যাম, উত্তর', 'Publish, spam or answer a comment'],
                ['অপেক্ষার মন্তব্য প্রকাশ করা বা স্প্যামে রাখা; "উত্তর দিন" পত্রিকার নামে উত্তর প্রকাশ করে ও পাঠককে জানায়।', 'Publish a waiting comment or put it in spam; "Reply" publishes an answer in the magazine\'s name and tells the reader.'],
                ['রোজ।', 'Daily.'],
                ['যে মন্তব্য স্পষ্টই ঠিক, তা নিজে থেকে দেখায় (নিজে থেকে চলা কাজ → পাঠকের মন্তব্য)।', 'Comments that are clearly fine show by themselves (Jobs that run by themselves → Readers\' comments).']),
            $f('editorial', 'পাঠকের বার্তা', 'editor', ['বার্তা পড়া ও উত্তর', 'Reading and answering messages'],
                ['যোগাযোগ, লেখায় বদলের অনুরোধ ও বিজ্ঞাপনের ফর্ম থেকে আসা বার্তা। পড়ে উত্তর লেখা যায়, বা "হয়ে গেছে" / "স্প্যাম" হিসেবে রাখা যায়।', 'Messages from the contact, change-request and advertising forms. Read and answer them, or mark them "done" or "spam".'],
                ['বার্তা এলে।', 'When a message arrives.']),
            $f('editorial', 'লেখকদের প্রশ্ন', 'editor', ['লেখকের প্রশ্নের উত্তর', 'Answering a writer\'s question'],
                ['সাইটের সহায়ক যে প্রশ্নের উত্তর দিতে পারেনি, তার উত্তর ই-মেলে পাঠানো।', 'E-mail an answer to a question the site\'s helper could not answer.'],
                ['প্রশ্ন অপেক্ষায় থাকলে।', 'When a question waits.']),
            $f('editorial', 'আড্ডা', 'editor', ['আড্ডার পোস্ট দেখা ও সুইচ', 'Adda posts and switches'],
                ['আটকে থাকা বা অভিযোগ আসা পোস্ট দেখানো বা সরানো। ডেস্কের নিজের পোস্টের (সকালের লাইন, স্বাগত, উত্তর) সুইচ; বদলানোর আগে জিজ্ঞেস করে।', 'Show or remove held or reported posts. Switches for the desk\'s own posts (morning line, welcome, answers); each asks before it changes.'],
                ['পোস্ট অপেক্ষায় থাকলে।', 'When posts wait.'],
                ['স্পষ্টই ঠিক পোস্ট নিজে থেকে দেখায়; ডেস্কের নিজের পোস্টগুলো সুইচ চালু থাকলে নিজে থেকে যায়।', 'Clearly fine posts show by themselves; the desk\'s own posts go by themselves while their switch is on.']),
            $f('editorial', 'পাঠকের কলম', 'editor', ['সপ্তাহের বাছাই', 'The week\'s picks'],
                ['পাঠকদের পাঠানো ছোট লেখা থেকে বাছাইয়ে নেওয়া, সরানো বা বাদ দেওয়া; "বাছাই প্রকাশ করুন"।', 'Add readers\' short entries to the picks, take them out or leave them out; "Publish the picks".'],
                ['শুক্রবার রাত থেকে শনিবার সকাল।', 'Friday night to Saturday morning.'],
                ['এআই শুক্রবার রাতে দশটি বাছে; শনিবার সকালে বাছাই নিজে থেকে প্রকাশ হয় (এই পাতার সুইচ)।', 'The AI picks ten on Friday night; the picks are published by themselves on Saturday morning (the switch on this page).']),
            $f('editorial', 'লেখক', 'editor', ['লেখকের পাতা ও একজনকে ই-মেল', 'A writer\'s page, and an e-mail to one person'],
                ['লেখকের নাম, পরিচিতি, শহর বদলানো; নতুন অতিথি লেখক যোগ করা। সারির "ই-মেল পাঠান" একজনকে একটি চিঠি পাঠায়, কপি "পাঠানো চিঠি"-তে থাকে।', 'Change a writer\'s name, bio and city; add a guest writer. "Send e-mail" on a row sends one letter to one person; a copy is kept in "Sent letters".'],
                ['নতুন লেখক এলে, বা কাউকে আলাদা করে কিছু বলতে।', 'When a new writer arrives, or to tell one person something.']),
            $f('editorial', 'শংসাপত্র', 'admin', ['শংসাপত্র দেওয়া ও ফিরিয়ে নেওয়া', 'Issuing and withdrawing certificates'],
                ['প্রকাশিত লেখার জন্য লেখককে শংসাপত্র দেওয়া, ই-মেলে পাঠানো, ফিরিয়ে নেওয়া। সই ও নিয়ম এখানেই।', 'Give a writer a certificate for a published piece, e-mail it, withdraw it. The signature and the rules are here too.'],
                ['লেখক চাইলে, বা পুরনো লেখার জন্য।', 'On a writer\'s request, or for older pieces.'],
                ['"নিজে থেকে শংসাপত্র" চালু থাকলে নতুন প্রকাশিত লেখার জন্য নিজে থেকে যায়।', 'With "automatic certificates" on, they go by themselves for newly published pieces.']),
            $f('editorial', 'সম্মানিত লেখক', 'admin', ['লেখককে সম্মান দেওয়া', 'Honouring a writer'],
                ['একজন লেখককে আপনার নিজের কথায় সম্মান দেওয়া; চাইলে অভিনন্দনের ই-মেল যায়।', 'Honour a writer in your own words; a congratulation e-mail can go with it.'],
                ['মাসে একবার, বা বিশেষ উপলক্ষে।', 'Once a month, or on an occasion.'],
                ['মাসের লেখকের প্রস্তাব নিজে থেকে আসে (নিজে থেকে চলা কাজ → ছোট মাসিক কাজ)।', 'The writer of the month is proposed by itself (Jobs that run by themselves → Small monthly jobs).']),
            $f('editorial', 'প্রতিযোগিতা', 'editor', ['প্রতিযোগিতা চালানো', 'Running a contest'],
                ['নতুন প্রতিযোগিতা, নিয়ম, এআই-এর বাছাই তালিকা; বিজয়ী ঠিক করেন অ্যাডমিন।', 'A new contest, its rules, the AI\'s shortlist; an admin sets the winners.'],
                ['প্রতিটি প্রতিযোগিতায়।', 'For each contest.']),

            // ── Marketing ──────────────────────────────────────────────────────────────────────────────
            $f('marketing', 'পাঠকের চিঠি', 'admin', ['চিঠি লেখা, পরীক্ষা ও পাঠানো', 'Writing, testing and sending a letter'],
                ['পাঠক, লেখক বা ছাপার পাতার গ্রাহকদের চিঠি। "আমাকে একটা পাঠান" পরীক্ষার চিঠি পাঠায়। "পাঠান" আগে দেখায় কতজন পাবেন, কোন তালিকা, এই লেখাটির পরীক্ষা হয়েছে কি না।', 'A letter to readers, writers or the printables subscribers. "Send me a test" sends a test letter. "Send" first shows how many will get it, which list, and whether this version was tested.'],
                ['যখন পাঠকদের কিছু জানানোর আছে। আগে নিজেকে পরীক্ষার চিঠি পাঠান।', 'When there is something to tell readers. Send yourself a test first.'],
                ['পাঠকের সাপ্তাহিক চিঠির খসড়া শনিবার নিজে থেকে তৈরি হয় ও বারো ঘণ্টা পরে নিজে থেকে যায় (নিজে থেকে চলা কাজ → পাঠকের চিঠি)। অন্য কোনো চিঠি নিজে থেকে যায় না।', 'The readers\' weekly letter is drafted by itself on Saturday and goes by itself twelve hours later (Jobs that run by themselves → The readers\' letter). No other letter goes by itself.']),
            $f('marketing', 'গ্রাহক তালিকা', 'admin', ['পত্রিকার চিঠির গ্রাহক', 'The magazine\'s subscribers'],
                ['কারা চিঠি পান, কাদের বন্ধ; একজনের চিঠি বন্ধ করা; সন্দেহজনক (বট) অ্যাকাউন্ট দেখা।', 'Who gets letters and who does not; stop letters to one person; review accounts suspected of being bots.'],
                ['কেউ চিঠি বন্ধ করতে বললে।', 'When someone asks to stop the letters.'],
                ['চিঠির নিচের "আর চাই না" লিংক নিজে থেকে কাজ করে।', 'The "unsubscribe" link under each letter works by itself.']),
            $f('marketing', 'মার্কেটিং', 'editor', ['সোশ্যাল মিডিয়ার পোস্ট', 'Social media posts'],
                ['দিনের তৈরি পোস্ট: কপি করা, ফেসবুক / হোয়াটসঅ্যাপ / ইনস্টাগ্রামে শেয়ার, ছবির কার্ড নামানো, "পোস্ট করেছি" বলা। নতুন পোস্ট চাওয়া, সপ্তাহের পরিকল্পনা ও হিসাব।', 'The day\'s ready posts: copy, share on Facebook / WhatsApp / Instagram, download the picture card, mark "I posted it". Ask for a new post; the week\'s plan and numbers.'],
                ['রোজ একবার।', 'Once a day.'],
                ['দিনের পোস্ট রোজ সন্ধ্যায় নিজে থেকে তৈরি হয়; কোনো চ্যানেলের সুইচ চালু থাকলে সেখানে নিজে থেকে পোস্ট হয়।', 'The day\'s posts are prepared every evening by themselves; where a channel\'s switch is on they are posted there by themselves.']),
            $f('marketing', 'ফোনে খবর', 'admin', ['সবার ফোনে একটি ঘোষণা', 'An announcement to every phone'],
                ['যাঁরা ফোনে খবর চালু রেখেছেন তাঁদের একটি ঘোষণা: এখনই বা ঠিক করা সময়ে। আগে নিজের ফোনে দেখে নেওয়া যায়।', 'One announcement to everyone who has phone notices on: now or at a set time. You can try it on your own phone first.'],
                ['নতুন সংখ্যা, প্রতিযোগিতা বা বড় খবরে।', 'For a new issue, a contest or big news.'],
                ['রোজের খবর ও টানা পড়ার মনে-করানো নিজে থেকে যায়।', 'The daily notice and the reading-streak reminder go by themselves.']),
            $f('marketing', 'ই-মেলের নমুনা', 'admin', ['সাইটের নিজের ই-মেলের ভাষা', 'The wording of the site\'s own e-mails'],
                ['সাইট নিজে থেকে যে ই-মেল পাঠায় (স্বাগত, লেখা প্রকাশ, মনে-করানো) তার ভাষা দেখা ও বদলানো; আগের লেখায় ফেরানো যায়।', 'See and change the wording of the e-mails the site sends by itself (welcome, piece published, reminders); the original can be restored.'],
                ['কোনো ই-মেলের ভাষা বদলাতে চাইলে।', 'When you want to reword one of them.']),
            $f('marketing', 'লেখকদের আমন্ত্রণ', 'editor', ['নিয়মিত লেখকদের আমন্ত্রণ', 'Invitations to regular writers'],
                ['যে আমন্ত্রণ যাওয়ার অপেক্ষায়, তা পড়া, বদলানো বা থামানো।', 'Read, change or hold an invitation that is waiting to go.'],
                ['আমন্ত্রণ চলার সময়।', 'While invitations are running.'],
                ['আমন্ত্রণ বারো ঘণ্টা অপেক্ষার পরে নিজে থেকে যায়; পাতার উপরের সুইচে বন্ধ করা যায় (অ্যাডমিন)।', 'An invitation goes by itself after a twelve-hour wait; the switch at the top of the page turns this off (admin).']),
            $f('marketing', 'রং করার ছবি', 'editor', ['রং করার ছবি অনুমোদন', 'Approving coloring pages'],
                ['আঁকা ছবি দেখে প্রকাশ, বাদ বা আবার আঁকানো; পরের ছবিগুলো আঁকতে বলা।', 'Look at the drawn pictures and publish, reject or redraw them; ask for the next ones.'],
                ['ছবি অপেক্ষায় থাকলে।', 'When pictures wait.']),
            $f('marketing', 'ছাপার পাতার গ্রাহক', 'admin', ['অভিভাবক ও শিক্ষকদের তালিকা', 'The parents\' and teachers\' list'],
                ['ছাপার পাতা থেকে যাঁরা ই-মেল দিয়েছেন: কতজন, কোন ভাষায়, কী ছাপা হচ্ছে। নিশ্চিত ঠিকানার CSV নামানো যায়; একটি ঠিকানা সরানো যায়।', 'People who gave an e-mail on the printable pages: how many, in which language, what is printed. Download the confirmed addresses as CSV; remove one address.'],
                ['তালিকা কেমন বাড়ছে দেখতে; এই তালিকায় চিঠি পাঠানোর আগে।', 'To see how the list grows; before sending a letter to this list.']),
            $f('marketing', 'ছোটদের হাতপাখা', 'admin', ['ছোটদের পাতার ছবি ও পাঠ', 'Pictures and readings for the children\'s pages'],
                ['বর্ণমালার ছবি ও পড়ে শোনানোর কণ্ঠ বাছা ও অনুমোদন করা। এআই বন্ধ থাকলে বোতামগুলো "এখন হলো না" বলে।', 'Choose and approve the alphabet pictures and the reading voice. With the AI off the buttons say "not done now".'],
                ['ছোটদের পাতা সাজানোর সময়।', 'When setting up the children\'s pages.']),
            $f('marketing', 'বাংলা শিখি: লেখার ক্রম', 'editor', ['অক্ষর লেখার ক্রম অনুমোদন', 'Approving stroke order'],
                ['প্রতিটি অক্ষর কোন টানে লেখা হয়, তার খসড়া দেখে অনুমোদন করা বা নিজে এঁকে দেওয়া।', 'Look at the draft of how each letter is written, approve it or draw it yourself.'],
                ['ছোটরা দেখার আগে।', 'Before children see them.']),
            $f('marketing', 'জেনে রাখুন', 'admin', ['তথ্যের পাতা', 'Reference pages'],
                ['উৎসব, তিথি, মন্ত্রের পাতা: আটকে থাকা পাতা পড়ে প্রকাশ করা বা বদলানো।', 'Pages on festivals, tithis and mantras: read a held page and publish or change it.'],
                ['কোনো পাতা আপনার অপেক্ষায় থাকলে।', 'When a page waits for you.'],
                ['পাতাগুলো নিজে থেকে লেখা, যাচাই ও প্রকাশ হয়। যে মন্ত্রের পাতায় যাচাই করা মন্ত্র নেই, তা সবসময় আপনার অপেক্ষায় থাকে।', 'The pages are written, checked and published by themselves. A mantra page with no checked mantra always waits for you.']),
            $f('marketing', 'খেলা: কুইজ ও দল', 'editor', ['পত্রিকা-কুইজ ও পাড়ার দল', 'The magazine quiz and teams'],
                ['সপ্তাহের কুইজ পড়া বা বদলানো; খারাপ নামের দল তালিকা থেকে সরানো।', 'Read or change the week\'s quiz; take a team with a bad name off the boards.'],
                ['শুধু চাইলে। এখানে কিছু আপনার অপেক্ষায় থাকে না।', 'Only if you wish. Nothing here waits for you.'],
                ['কুইজ নিজে থেকে লেখা, যাচাই ও প্রকাশ হয়; দলের নাম নিজে থেকে দেখা হয়।', 'The quiz is written, checked and published by itself; team names are screened by themselves.']),
            $f('marketing', 'স্পনসর ও আয়', 'admin', ['স্পনসরের খাতা', 'The sponsor record'],
                ['কে স্পনসর করছেন, কোন জায়গা, কবে থেকে কবে, কত টাকা, টাকা কবে এল। শুধু আপনার খাতা: সাইটে কিছু দেখায় না, কোনো দাম ছাপে না, টাকা নেয় না। বিজ্ঞাপনের বার্তা থেকে "স্পনসরের খাতায় তুলুন" দিয়েও লাইন খোলা যায়।', 'Who sponsors, which place, from when to when, how much, and when the money came. Your own record only: nothing shows on the site, no price is printed, no money is taken. A line can also be opened from an advertising message with "Add to the sponsor record".'],
                ['কেউ খোঁজ নিলে, কথা পাকা হলে, টাকা এলে।', 'When someone enquires, when it is agreed, when the money arrives.']),

            // ── Admin ──────────────────────────────────────────────────────────────────────────────────
            $f('admin', 'ব্যবহারকারী', 'admin', ['অ্যাকাউন্ট ও ভূমিকা', 'Accounts and roles'],
                ['নাম, ই-মেল, ভূমিকা বদলানো। কাউকে সম্পাদক বা অ্যাডমিন করলে "সংরক্ষণ" আগে জিজ্ঞেস করে। "পাসওয়ার্ড লিংক" নতুন পাসওয়ার্ডের লিংক পাঠায়।', 'Change a name, e-mail or role. Making someone an editor or admin makes "Save" ask first. "Password link" e-mails a link to set a new password.'],
                ['নতুন সম্পাদক এলে; কেউ ঢুকতে না পারলে।', 'When a new editor joins; when someone is locked out.']),
            $f('admin', 'ব্যবহারকারী', 'admin', ['২-ধাপ যাচাই নতুন করে চালু করান', 'Reset 2-step sign-in'],
                ['যিনি ফোন হারিয়েছেন বা কোড পাচ্ছেন না, তাঁর ২-ধাপ যাচাই মুছে দেয়; পরের বার ঢোকার সময় তিনি নতুন করে চালু করবেন। পাসওয়ার্ড বদলায় না। খাতায় লেখা থাকে।', 'Clears the 2-step sign-in of someone who lost their phone or gets no code; they set it up again at their next sign-in. The password is not changed. It is logged.'],
                ['ডেস্কের কেউ ২-ধাপ যাচাইয়ে আটকে গেলে। (ব্যবহারকারী → তাঁর পাতা → উপরের বোতাম।)', 'When someone at the desk is stuck at the 2-step check. (Users → their page → the button at the top.)']),
            $f('admin', 'নিজে থেকে চলা কাজ', 'admin', ['কোন কাজ নিজে থেকে চলবে', 'Which jobs run by themselves'],
                ['প্রতিটি নিজে থেকে চলা কাজের সুইচ (ছোট সংশোধন, প্রচ্ছদ, মন্তব্য, পাঠকের চিঠি, ভালো লেখা প্রকাশ ও অন্যগুলো); কী হতে চলেছে ও কী হয়েছে তার তালিকা; একটি লেখা বা চিঠি থামানো।', 'The switch of every job that runs by itself (small fixes, covers, comments, the readers\' letter, publishing strong pieces and the others); what is about to happen and what was done; hold one piece or one letter.'],
                ['কোনো কাজ নিজের হাতে ফিরিয়ে নিতে চাইলে।', 'When you want a job back in your own hands.']),
            $f('admin', 'এআই সেটিং ও খরচ', 'admin', ['এআই থামানো ও খরচ', 'Pausing the AI, and its cost'],
                ['এআই-এর সব কাজ ও খরচ থামানো বা আবার চালু করা; চাবি ঠিক আছে কি না দেখা; এ মাসে কত খরচ হয়েছে।', 'Pause or restart all AI work and spending; check the keys; see what was spent this month.'],
                ['খরচ বা এআই-এর কাজ নিয়ে চিন্তা হলে।', 'When the cost or the AI\'s output worries you.']),
            $f('admin', 'এআই দল', 'admin', ['এআই দলকে কাজ দেওয়া', 'Giving the AI team work'],
                ['নিজের কথায় এআই দলের যে কোনো সদস্যকে কাজ দেওয়া; একজন সদস্যকে থামানো; যে কাজ হয়নি তার কারণ দেখা ও আবার দেওয়া।', 'Give any member of the AI team a job in your own words; pause one member; see why a job failed and give it again.'],
                ['নিয়মের বাইরের কোনো কাজে।', 'For a job outside the routine.'],
                ['দলের নিয়মিত কাজ সময় ধরে নিজে থেকে চলে।', 'The team\'s routine work runs on its own schedule.']),
            $f('admin', self::FIRST_SCREEN, 'admin', ['এখনই ব্যাকআপ নিন', 'Back up now'],
                ['ডেটাবেসের একটি কপি সার্ভারের নিরাপদ ফোল্ডারে রাখে। বোতামটি তখনই দেখায় যখন দু-দিনের মধ্যে কোনো ব্যাকআপ নেই (পাতার উপরের লাল ঘরে)।', 'Keeps a copy of the database in a safe folder on the server. The button shows only when there has been no backup for two days (in the red box at the top).'],
                ['লাল ঘরে "ব্যাকআপ নেই" দেখালে।', 'When the red box says there is no backup.'],
                ['রোজ রাতে ও প্রতিটি নতুন সংস্করণ বসানোর আগে নিজে থেকে ব্যাকআপ হয়।', 'A backup is made by itself every night and before each release.']),
            $f('admin', self::FIRST_SCREEN, 'admin', ['আটকে থাকা কাজ দেখুন', 'See the stuck jobs'],
                ['পেছনের যে কাজ ভুল হয়ে থেমে আছে তার তালিকা; আবার চালানো বা তালিকা মোছা। বোতামটি তখনই দেখায় যখন কিছু আটকে আছে।', 'The list of background jobs that went wrong and stopped; run them again or clear the list. The button shows only when something is stuck.'],
                ['লাল ঘরে "কাজ আটকে গেছে" দেখালে।', 'When the red box says jobs are stuck.']),
            $f('admin', 'সাইটের ত্রুটি', 'admin', ['সাইটের ত্রুটি দেখা', 'Reading site errors'],
                ['সাইট কোথায় কী ভুলে পড়েছে তার তালিকা; পড়ে "দেখেছি" বা "সব দেখেছি"। যিনি সাইট দেখভাল করেন তাঁকে জানাতে কাজে লাগে।', 'The list of what went wrong on the site and where; read it and mark "Seen" or "All seen". Useful for telling whoever looks after the site.'],
                ['মেনুতে সংখ্যা দেখালে।', 'When the menu shows a number.'],
                ['ত্রুটি নিজে থেকে জমা হয়।', 'Errors are collected by themselves.']),
            $f('admin', 'সাইটের পাতা', 'editor', ['সাইটের স্থায়ী পাতা', 'The site\'s fixed pages'],
                ['"আমাদের কথা", নিয়ম, নীতির মতো পাতা লেখা ও বদলানো।', 'Write and change pages such as About, the rules and the policies.'],
                ['এমন কোনো পাতার লেখা বদলাতে হলে।', 'When one of these pages needs changing.']),
            $f('admin', 'পুরনো ঠিকানা', 'admin', ['পুরনো ঠিকানা থেকে নতুন ঠিকানা', 'From an old address to a new one'],
                ['কোনো পুরনো লিংক যাতে হারিয়ে না যায়: পুরনো ঠিকানা কোন নতুন পাতায় যাবে।', 'So that an old link is not lost: which new page an old address goes to.'],
                ['কোনো পুরনো লিংক ভাঙা পেলে।', 'When an old link is found broken.'],
                ['প্রকাশিত লেখার ঠিকানা বদলালে এটি নিজে থেকে যোগ হয়।', 'One is added by itself when a published piece\'s address changes.']),
            $f('admin', 'বিভাগ', 'admin', ['বিভাগ ও সাইটের মেনু', 'Sections and the site\'s menu'],
                ['বিভাগের নাম, ক্রম, রং; কোনটি সাইটের মেনুতে দেখাবে।', 'A section\'s name, order and colour; which ones show in the site\'s menu.'],
                ['খুব কম।', 'Rarely.']),
        ];
    }

    /**
     * The reports: what the desk shows in numbers, and the question each answers.
     *
     * @return list<array{menu:string,who:string,name:array{0:string,1:string},answers:array{0:string,1:string}}>
     */
    public static function reports(): array
    {
        $r = fn (string $menu, string $who, array $name, array $answers) => compact('menu', 'who', 'name', 'answers');

        return [
            $r(self::FIRST_SCREEN, 'editor', ['তিনটি সংখ্যা: আজই, এই সপ্তাহে, জেনে রাখুন', 'Three counts: today, this week, good to know'], ['আমার ক্লিকের অপেক্ষায় কী আছে, জরুরি আগে। মেনুর লাল সংখ্যাগুলো একই জিনিস গোনে।', 'What waits for my click, most urgent first. The red numbers in the menu count the same things.']),
            $r(self::FIRST_SCREEN, 'admin', ['সাত দিনের বৃদ্ধির লাইন', 'The seven-day growth line'], ['সাত দিনে কতজন নতুন সদস্য, দুই তালিকায় কতজন এলেন ও ছাড়লেন।', 'How many new members in seven days, and how many joined and left each list.']),
            $r('সাপ্তাহিক রিপোর্ট', 'admin', ['সাপ্তাহিক রিপোর্ট (সপ্তাহ বা মাস)', 'The weekly report (week or month)'], ['সব ঠিক আছে তো? পড়া ও আগের তুলনা, পাঠক কোথা থেকে আসছেন, সবচেয়ে পড়া লেখা, জমা ও সিদ্ধান্ত, মন্তব্য, চিঠি, ফোনে খবর, পাঠক ফিরছেন কি না, নতুন সদস্য ও গ্রাহক, খেলাঘর, স্পনসর ও আয়, এআই-এর খরচ, ব্যাকআপ ও সাইটের অবস্থা।', 'Is everything fine? Reads against the period before, where readers come from, the most-read pieces, submissions and decisions, comments, letters, phone notices, whether readers come back, new members and subscribers, the arcade, sponsors and income, AI cost, backups and the state of the site.']),
            $r('লেখার হিসাব', 'editor', ['লেখার হিসাব', 'Piece numbers'], ['কোন লেখা কত পড়া হচ্ছে: ৩০ দিনে ও মোট খোলা, পছন্দ, মন্তব্য, সংরক্ষণ, শেষ পর্যন্ত পড়া।', 'Which pieces are read: opened in 30 days and in all, likes, comments, saves, read to the end.']),
            $r('পাঠক কী বলছেন', 'admin', ['পাঠক কী বলছেন', 'What readers tell us'], ['পাঠকেরা কী খুঁজে পাননি, কত দূর পড়েন, কোথায় ছেড়ে যান, কোন পাতা কাজে লেগেছে।', 'What readers searched for and did not find, how far they read, where they leave, which pages helped.']),
            $r('খেলার সেরা তালিকা', 'admin', ['খেলার সেরা তালিকা ও খেলাঘরের হিসাব', 'The games leaderboard and the arcade numbers'], ['কে খেলছেন ও কে এগিয়ে; খেলাঘরের প্রতিটি খেলা আজ, ৭ দিনে ও ৩০ দিনে কতবার শুরু ও শেষ হয়েছে, কতজন স্কোর রেখেছেন।', 'Who plays and who leads; for each arcade game how often it was started and finished today, in 7 days and in 30, and how many kept a score.']),
            $r('খেলা: কুইজ ও দল', 'editor', ['কতজন খেলছেন (৭ দিন)', 'How many are playing (7 days)'], ['শব্দের খেলা, কুইজ ও দ্বৈরথ কতবার খোলা, শুরু, শেষ ও শেয়ার হয়েছে; দল ও তাদের পয়েন্ট।', 'How often the word games, the quiz and duels were opened, started, finished and shared; teams and their points.']),
            $r('স্পনসর ও আয়', 'admin', ['এই মাসে ও এই বছরে আয়', 'Income this month and this year'], ['কত টাকা এসেছে, কত আসার কথা, কতগুলো খোঁজ খোলা আছে।', 'How much has come in, how much is still to come, how many enquiries are open.']),
            $r('পাঠকের চিঠি', 'admin', ['চিঠির ফলাফল', 'How a letter did'], ['কোন চিঠি কতজনকে গেল, কোন লিংকে কত ক্লিক, কেন কিছু যায়নি। চিঠি খোলা হয়েছে কি না মাপা হয় না।', 'How many each letter went to, clicks per link, why some failed. Whether a letter was opened is not measured.']),
            $r('গ্রাহক তালিকা', 'admin', ['পত্রিকার তালিকা কত বড়', 'How big the magazine\'s list is'], ['কতজন চিঠি পাবেন (পাঠক, লেখক), কতজনের বন্ধ, কতজন সন্দেহজনক।', 'How many will get letters (readers, writers), how many are off, how many are suspected bots.']),
            $r('ছাপার পাতার গ্রাহক', 'admin', ['ছাপার পাতার তালিকা ও কী ছাপা হচ্ছে', 'The printables list and what is printed'], ['কতজন নিশ্চিত করেছেন, কোন ভাষায়, অভিভাবক না শিক্ষক; সবচেয়ে বেশি ছাপা পাতা। একমাত্র CSV এখানে।', 'How many confirmed, in which language, parent or teacher; the most printed pages. The desk\'s only CSV export is here.']),
            $r('মার্কেটিং', 'editor', ['পোস্ট কেমন করছে (২৮ দিন)', 'How posts are doing (28 days)'], ['কোন চ্যানেলে কত পোস্ট, কতজন দেখেছেন, পছন্দ, মন্তব্য, শেয়ার; সপ্তাহের পর্যালোচনা।', 'Posts per channel, how many saw them, likes, comments, shares; the weekly review.']),
            $r('ফোনে খবর', 'admin', ['ফোনে খবরের হিসাব', 'Phone notice numbers'], ['কত ফোনে খবর চালু, ৩০ দিনে কত পাঠানো ও কত খোলা হয়েছে।', 'How many phones have notices on, how many were sent and tapped in 30 days.']),
            $r('এআই সেটিং ও খরচ', 'admin', ['এআই-এর খরচ', 'What the AI costs'], ['এ মাসে কত খরচ, কতগুলো রিপোর্ট, গড়ে কত।', 'Spent this month, reports this month, average per report.']),
            $r('নিজে থেকে চলা কাজ', 'admin', ['নিজে থেকে কী হয়েছে', 'What was done automatically'], ['কোন কাজ শেষ কবে চলেছে, কী হতে চলেছে, কোন লেখা আপনার জন্য রাখা হয়েছে ও কেন।', 'When each job last ran, what is about to happen, which pieces were kept for you and why.']),
            $r('কাজের খাতা', 'admin', ['কাজের খাতা', 'The activity log'], ['ডেস্কে কে কখন কী করেছেন (ও সাইট নিজে কী করেছে)।', 'Who did what and when in the desk (and what the site did by itself).']),
            $r('সাইটের ত্রুটি', 'admin', ['সাইটের ত্রুটি', 'Site errors'], ['সাইটে কী ভেঙেছে, কোথায়, কতবার।', 'What broke on the site, where, and how often.']),
        ];
    }
}
