{{-- D473: refunds and cancellation for the three things that take money (monthly support, sponsor bookings, printable
     bundles), in Bengali and in English. Facts only: what the code does. Reading and writing stay free. --}}
<x-layouts.app :seo="$seo">
    <article class="mx-auto max-w-[760px] px-5 pb-14 pt-8">
        <nav aria-label="অবস্থান" class="text-sm text-ink2"><a href="{{ \App\Support\Url::to('/') }}" class="inline-flex min-h-11 items-center hover:text-red">← প্রথম পাতা</a></nav>
        <h1 class="mt-4 font-display text-4xl font-extrabold leading-tight md:text-5xl" style="font-stretch: 85%">টাকা ফেরত ও বাতিলের নিয়ম</h1>
        <p class="mt-2" lang="en"><a href="#english" class="inline-flex min-h-11 items-center font-bold text-sky-night underline underline-offset-4">Read this in English ↓</a></p>
        <div class="prose-bn mt-2">
            <p>হাতপাখা পড়তে, লেখা পাঠাতে আর একটি করে ছাপার পাতা ছাপতে কোনো টাকা লাগে না। নিচের চারটি জিনিসে টাকা নেওয়া হয়, ভারতীয় টাকায়, Razorpay-এর মাধ্যমে (UPI, কার্ড, নেট ব্যাংকিং)। কার্ড বা ব্যাংকের তথ্য হাতপাখার কাছে আসে না।</p>
            <h2>১. প্রতি মাসের সাহায্য</h2>
            <ul>
                <li>এটা স্বেচ্ছায় দেওয়া সাহায্য; এতে কোনো লেখা বাড়তি খোলে না। মাসে ₹{{ \App\Support\Bn::num(\App\Support\AdFree::SUPPORT_MIN) }} বা তার বেশি দিলে, যতদিন চলছে, অ্যাকাউন্টে বিজ্ঞাপন দেখানো হয় না।</li>
                <li>যে দিন খুশি বন্ধ করা যায়: প্রতি মাসের রসিদের ই-মেলে বন্ধ করার লিংক থাকে। বন্ধ করলে পরের মাস থেকে আর টাকা কাটে না।</li>
                <li>যে মাসের টাকা কাটা হয়ে গেছে, তা ফেরত হয় না। ভুল করে দু’বার কাটা হলে বাড়তি টাকা পুরো ফেরত দেওয়া হয়।</li>
            </ul>
            <h2>২. "সৌজন্যে" জায়গা (স্পনসর)</h2>
            <ul>
                <li>টাকা দেওয়ার পরে আপনার লেখা, লিংক আর ছবি আমাদের নিয়মের সঙ্গে মিলিয়ে দেখা হয়। জায়গাটি না দেওয়া হলে পুরো টাকা ফেরত যায়।</li>
                <li>চালু হওয়ার আগে বাতিল করতে চাইলে যোগাযোগের পাতায় লিখুন; পুরো টাকা ফেরত দেওয়া হবে।</li>
                <li>চালু হয়ে যাওয়ার পরে বাকি দিনের টাকা ফেরত হয় না, যদি না আমাদের দিক থেকে সেটি দেখানো বন্ধ থাকে।</li>
            </ul>
            <h2>৩. ছাপার বান্ডল (ডিজিটাল জিনিস)</h2>
            <ul>
                <li>টাকা দেওয়ার পরে নিজের লিংক ই-মেলে যায়। লিংক খোলার পরে টাকা ফেরত হয় না, কারণ পাতাগুলো তখনই পাওয়া হয়ে যায়।</li>
                <li>ব্যতিক্রম: পাতা না খুললে বা ফাইলে গোলমাল থাকলে, আর ভুল করে দু’বার টাকা কাটা হলে, পুরো টাকা ফেরত দেওয়া হয়।</li>
                <li>ডাকে কিছু পাঠানো হয় না; সবই ই-মেলের লিংকে।</li>
            </ul>
            <h2>৪. বিজ্ঞাপন ছাড়া হাতপাখা</h2>
            <ul>
                <li>মাসিক: যে দিন খুশি বন্ধ করা যায় (রসিদের লিংকে বা অ্যাকাউন্টের সেটিংসে)। যে মাসের টাকা দেওয়া আছে, তার শেষ পর্যন্ত বিজ্ঞাপন ছাড়াই থাকে; সেই মাসের টাকা ফেরত হয় না।</li>
                <li>বার্ষিক: একবারের টাকা, নিজে থেকে আর কিছু কাটে না। টাকা দেওয়ার ৭ দিনের মধ্যে চাইলে পুরো টাকা ফেরত দেওয়া হয়, আর বিজ্ঞাপন ফিরে আসে; তার পরে ফেরত হয় না।</li>
                <li>আমাদের দিকের গোলমালে বিজ্ঞাপন দেখা গেলে জানান; ঠিক করে দেব, না পারলে বাকি সময়ের টাকা ফেরত দেব।</li>
            </ul>
            <h2>কীভাবে চাইবেন, কত দিনে পাবেন</h2>
            <p><a href="{{ \App\Support\Url::to('/contact-us') }}">যোগাযোগের পাতায়</a> রসিদ নম্বর আর যে ই-মেলে টাকা দিয়েছিলেন তা লিখে জানান। টাকা যে পথে এসেছিল, সেই পথেই ফেরত যায়; ব্যাংকের হিসেবে দেখা যেতে সাধারণত ৫ থেকে ৭টি কাজের দিন লাগে।</p>
        </div>

        <div lang="en" id="english" class="mt-12 scroll-mt-24 border-t-2 border-rule pt-8">
            <h2 class="font-display text-3xl font-extrabold">Refund and cancellation policy</h2>
            <div class="prose-bn mt-4">
                <p>Reading Hatpakha, sending writing and printing single sheets cost nothing. Money is taken for the four things below, in Indian rupees, through Razorpay (UPI, cards, net banking). Hatpakha never receives card or bank details.</p>
                <h3>1. Monthly support</h3>
                <ul>
                    <li>It is a voluntary contribution and unlocks no reading. From ₹{{ \App\Support\AdFree::SUPPORT_MIN }} a month, your account sees no ads while the support runs.</li>
                    <li>You can cancel any time with the link in every monthly receipt e-mail. No further payment is taken after you cancel.</li>
                    <li>A month already charged is not refunded. A duplicate charge is refunded in full.</li>
                </ul>
                <h3>2. Sponsor bookings</h3>
                <ul>
                    <li>After payment your text, link and picture are checked against our rules. If the booking is declined, the full amount is refunded.</li>
                    <li>To cancel before the booking starts, write to us through the contact page; the full amount is refunded.</li>
                    <li>Once a booking is running, the remaining days are not refunded unless we failed to show it.</li>
                </ul>
                <h3>3. Printable bundles (digital goods)</h3>
                <ul>
                    <li>Your own link is sent by e-mail after payment. Once the link has been opened there is no refund, because the sheets have been delivered.</li>
                    <li>Exceptions: a page or file that does not work, and a duplicate charge, are refunded in full.</li>
                    <li>Nothing is shipped; delivery is by the link in the e-mail.</li>
                </ul>
                <h3>4. Ad-free Hatpakha</h3>
                <ul>
                    <li>Monthly: cancel any time (the link in a receipt, or your account settings). You stay ad-free to the end of the month already paid; that month is not refunded.</li>
                    <li>Yearly: one payment, nothing renews by itself. A full refund on request within 7 days of paying, after which ads return; no refund after that.</li>
                    <li>If ads show because of a fault on our side, tell us; we will fix it or refund the remaining time.</li>
                </ul>
                <h3>How to ask, and how long it takes</h3>
                <p>Write to us through the <a href="{{ \App\Support\Url::to('/contact-us') }}">contact page</a> with the receipt number and the e-mail address used to pay. Refunds go back the way the payment came; banks usually show them in 5 to 7 working days.</p>
            </div>
        </div>
        <p class="mt-8 text-sm text-ink2">{{ \App\Support\Payments::OPERATOR }}</p>
    </article>
</x-layouts.app>
