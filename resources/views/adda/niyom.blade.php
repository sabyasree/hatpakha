{{-- D453: the rules of হাতপাখা আড্ডা and how to object to a post, in plain words. --}}
@php use App\Support\Url; @endphp
<x-layouts.app :seo="$seo">
    <section class="mx-auto max-w-[720px] px-4 pb-16 pt-5 text-lg leading-relaxed sm:px-5">
        <nav aria-label="অবস্থান"><a href="{{ Url::to('/adda') }}" class="inline-flex min-h-12 items-center font-bold text-sky-night hover:text-red">← হাতপাখা আড্ডা</a></nav>
        <h1 class="font-display text-4xl font-extrabold leading-tight" style="font-stretch: 80%">আড্ডার নিয়ম</h1>
        <p class="mt-2">হাতপাখা আড্ডা সবার পড়ার জন্য খোলা। তাই কয়েকটা সহজ নিয়ম আছে, যাতে ঘরটা সবার জন্য ভালো থাকে।</p>

        <h2 class="mt-8 font-display text-2xl font-extrabold">কে লিখতে পারেন</h2>
        <ul class="mt-2 list-disc space-y-1 ps-6">
            <li>পড়তে পারেন সবাই। লিখতে সাইন ইন করতে হয়, আর ই-মেল ঠিকানা নিশ্চিত থাকতে হয়।</li>
            <li>লিখতে হলে বয়স ১৮ বা তার বেশি হতে হবে। প্রথমবার লেখার সময় একবার জিজ্ঞেস করি।</li>
            <li>শুধু লেখা: ছবি, ফাইল বা লিংক দেওয়া যায় না। একটি কথা ৬০০ অক্ষর পর্যন্ত।</li>
        </ul>

        <h2 class="mt-8 font-display text-2xl font-extrabold">কী লিখবেন, কী লিখবেন না</h2>
        <ul class="mt-2 list-disc space-y-1 ps-6">
            <li>ভদ্র ভাষায় লিখুন। মতের অমিল হতেই পারে, কাউকে আঘাত করে নয়।</li>
            <li>নিজের কথা লিখুন। অন্যের কবিতা, গান বা লেখা তুলে দেবেন না।</li>
            <li>কোনো মানুষের ঠিকানা, ফোন নম্বর বা ব্যক্তিগত খবর লিখবেন না; নিজেরও নয়।</li>
            <li>কোনো ধর্ম, জাত, ভাষা, দেশ বা মানুষের দলকে ছোট করে কিছু নয়।</li>
            <li>রাজনৈতিক প্রচার, বিজ্ঞাপন, কিছু বিক্রি বা টাকা চাওয়া এখানে নয়।</li>
            <li>অশ্লীল বা হিংসার কথা নয়। চিকিৎসা, আইন বা টাকার পরামর্শ এখানে দেবেন না।</li>
        </ul>

        <h2 class="mt-8 font-display text-2xl font-extrabold">প্রতিটি কথা কীভাবে দেখে নেওয়া হয়</h2>
        <ul class="mt-2 list-disc space-y-1 ps-6">
            <li>আপনি পাঠানোর পরে কথাটা আগে পড়ে দেখা হয়; এ কাজে এআই-এর সাহায্য নেওয়া হয়। পরিষ্কার ভালো হলে সঙ্গে সঙ্গে ওঠে।</li>
            <li>সন্দেহ থাকলে, বা লিংক, ফোন নম্বর কিংবা ই-মেল ঠিকানা থাকলে, সম্পাদক নিজে দেখে তারপর ছাড়েন। তাই কখনও একটু দেরি হয়।</li>
            <li>কারও কথা বদলানো হয় না: পুরোটা ওঠে, নয়তো ওঠে না।</li>
            <li>“ডেস্ক · স্বয়ংক্রিয়” লেখা কথাগুলো হাতপাখার ডেস্কের, কোনো মানুষের নয়।</li>
            <li>নিজের কথা যে কোনো সময় মুছে ফেলতে পারেন। নিয়ম বারবার ভাঙলে সম্পাদক লেখার সুযোগ বন্ধ করতে পারেন।</li>
        </ul>

        <h2 id="apotti" class="mt-8 scroll-mt-24 font-display text-2xl font-extrabold">কোনো কথায় আপত্তি থাকলে</h2>
        <ul class="mt-2 list-disc space-y-1 ps-6">
            <li>সাইন ইন করা থাকলে কথাটির নিচে “আপত্তি আছে? সম্পাদককে জানান” টিপুন। দু’জন জানালে কথাটি সম্পাদক না দেখা পর্যন্ত আড়ালে থাকে।</li>
            <li>সাইন ইন না করে জানাতে চাইলে, বা কথাটি আপনার নিজের সম্পর্কে হলে, যোগাযোগের পাতা থেকে সম্পাদককে লিখুন। কোন কথা, তার ঠিকানা (লিংক) আর আপত্তির কারণ লিখবেন।</li>
            <li>সম্পাদক প্রতিটি আপত্তি নিজে দেখেন, আর যত তাড়াতাড়ি সম্ভব ব্যবস্থা নেন।</li>
        </ul>
        <a href="{{ Url::to('/contact-us') }}" class="mt-4 flex min-h-12 w-full items-center justify-center rounded-full bg-navy px-6 font-bold text-white sm:w-fit">সম্পাদককে লিখুন</a>
    </section>
</x-layouts.app>
