<?php

namespace App\Support;

/**
 * Part D: "লেখকদের কাছে আমাদের কথা", the promise to writers, as a public page (research: writers leave places for
 * silence, slow answers and unclear rights, and move to places that state these plainly). Every line says only
 * what the site does today; where each comes from is named beside it, so a change of practice changes the line.
 * The reply-time figure is the computed one (WriterJourney::replyDays: the median of the last 90 days, shown only
 * from five decisions); with fewer, no number is shown. The wording is a draft for the owner.
 */
final class WriterPromise
{
    public const PATH = '/protisruti';

    public static function url(): string
    {
        return Url::to(self::PATH);
    }

    /**
     * D490: each promise also carries the question a writer asks, in their words: the page's heading and its FAQ data.
     *
     * @return list<array{0: string, 1: string, 2: string}> the promise in short, what we do, the question it answers
     */
    public static function points(): array
    {
        return [
            // Review::REPLY_TEXT (owner's wording in every place); the tracker step "the editor opened it" (WriterJourney::steps)
            ['উত্তর পাবেন', 'লেখা জমা দিলে '.Review::REPLY_TEXT.' ই-মেলে উত্তর দিই। সম্পাদক লেখাটি খুললে তা আপনার “আমার লেখা” পাতায় দেখা যায়, তাই লেখা কোথায় আছে তা জানতে অপেক্ষা করতে হয় না।', 'লেখা পাঠালে কত দিনে উত্তর পাব?'],
            // Review::reject() and requestChanges() cannot run without a note; declining and asking for changes are never automatic (CLAUDE.md §2)
            ['কারণ জানাই', 'লেখা না নিলে বা বদল চাইলে চিঠিতে তার কারণ লেখা থাকে। এই দুটি সিদ্ধান্ত সব সময় সম্পাদক নিজে নেন।', 'লেখা না নিলে কারণ জানানো হয়?'],
            // D207, the terms: the rights stay with the writer, the permission is not exclusive
            ['লেখা আপনারই থাকে', 'লেখার স্বত্ব আপনার কাছেই থাকে। হাতপাখায় প্রকাশের পর লেখাটি, বা তার অনুবাদ, অন্য কোথাও ছাপতে আমাদের অনুমতি লাগে না।', 'লেখার স্বত্ব কার থাকে?'],
            // D7, D12 and the FAQ on /golpo-kobita-likhun/
            ['কোনো খরচ নেই', 'লেখা পাঠানো, প্রকাশ আর শংসাপত্র, কোনোটিতেই টাকা লাগে না।', 'লেখা পাঠাতে বা প্রকাশে টাকা লাগে?'],
            // CLAUDE.md §2: copy-edits only; a change of words needs the writer's OK (decision_confirm)
            ['আপনার শব্দ বদলাই না', 'বানান, যতিচিহ্ন আর ফাঁক ঠিক করা হয়। কোনো শব্দ বদলাতে হলে আগে আপনার সম্মতি চাওয়া হয়।', 'সম্পাদক কি আমার লেখা বদলান?'],
            // D157 (resubmit unchanged) and WriterJourney::RESUBMIT_AFTER_DAYS
            ['আবার পাঠাতে পারেন', 'বদল চাওয়া হলে, আর আপনার মনে হলে লেখাটি যেমন আছে তেমনই ঠিক, না বদলেই আবার জমা দিন; আমরা আবার পড়ব। লেখা না নেওয়া হলে '.Bn::num((string) WriterJourney::RESUBMIT_AFTER_DAYS).' দিন পরে নতুন করে পাঠানো যায়।', 'লেখা ফেরত এলে আবার পাঠানো যায়?'],
            // D252, D374 and "আমার পাঠক"
            ['প্রকাশের দিন খবর পাবেন', 'লেখা যেদিন প্রকাশ হয়, সেদিন আপনি ই-মেল পান, সঙ্গে বন্ধুদের পাঠানোর ছবি আর লিংক। কতবার পড়া হলো, তা “আমার পাঠক” পাতায় দেখতে পান।', 'লেখা প্রকাশ হলে কীভাবে জানব?'],
        ];
    }
}
