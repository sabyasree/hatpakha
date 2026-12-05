# Paying writers: লেখক সম্মানী (proposal, 2026-12-03)

*Writers have started asking to be paid. This is a plan for how Hatpakha can pay them, step by step, from money it actually earns. It is a proposal: every amount, date and payment method is the owner's decision (CLAUDE.md §3). It builds on `MONETIZATION.md` (tips C2, contests B1, licensing rule 4) and the year-1 earnings estimate there (≈ ₹2.5 lakh conservative, ≈ ₹8.5 lakh base).*

## 1. Rules that never change

1. **Publishing stays free** (D7). A writer never pays to be published, and paying never changes an editorial decision.
2. **We pay only from money already earned.** No promise of a fixed fee before the money exists. A magazine that promises and then can't pay loses writers' trust faster than one that never promised (Hatpakha's own relaunch lesson, STRATEGY §3b).
3. **Rules are public and the same for everyone**, West Bengal, Bangladesh and abroad.
4. **No pay per view or per click.** It rewards clickbait and invites fake reads. Money from reads goes through a capped pool, judged with the bot checks we already use.
5. **The writer keeps the copyright** (MONETIZATION rule 4). Pay never buys the rights; licensing stays opt-in with a share.
6. **Every rupee in and out is shown**, once a quarter, on a public page: what came in, what went to writers.

## 2. Four ways writers get money (in the order they can start)

| # | Way | Who pays | Can start | Notes |
|---|---|---|---|---|
| 1 | **পাঠকের সম্মানী (reader tips)** | Readers, directly to a writer they liked | When the payment gateway is approved | Buttons ₹10 / ₹21 / ₹51 under each piece. Suggest the writer gets **100% at first** (we absorb the ~2% gateway fee) to build goodwill; later 90% (MONETIZATION C2 says 80–90%). The "Path Pronami" habit already exists in Bangladesh (STRATEGY §1). |
| 2 | **Prizes** | Contest entry fees and sponsors | With the first paid or sponsored contest | Prize money is announced only once the sponsor has paid or entries have closed. Already planned at 30% of entry fees (MONETIZATION §4). |
| 3 | **মাসের সম্মান (monthly honours)** | The writers' fund (§3) | When the fund has 3 months of money | Each month: the editor's best piece, the readers' choice (পাঠকের পছন্দ, D231, already chosen by itself) and the best new writer. Fixed amounts, announced in the issue. |
| 4 | **Issue honorarium** | The writers' fund | When the fund is steady for 6 months | A small flat amount for every piece in the monthly issue and in Sharodiya. Same amount for everyone, poem or story. |
| later | Commissioned pieces, book royalties ("Hatpakha Books"), licensing share | The client or buyer | Year 2 | Fixed rates agreed before the work starts. |

## 3. The writers' fund

- A **fixed share of Hatpakha's income** goes to writers every month. Suggested: **25%** of ads, sponsors and paid services (not counting tips, which go straight to the writer, and contest prize money, which is already set aside).
- The fund **carries over**: an unspent month adds to the next.
- Illustration only, using MONETIZATION's year-1 estimates: 25% of ₹2.5 lakh ≈ ₹5,200 a month; 25% of ₹8.5 lakh ≈ ₹17,700 a month. At the low end that pays monthly honours only; at the base, honours plus a small issue honorarium. **Real amounts are set after 3 months of real income.**

## 4. How the money reaches writers

- **India:** UPI or bank transfer. The writer adds UPI ID and PAN in their account (private, admin only, never shown in /desk lists).
- **Bangladesh:** bKash or Nagad needs a Bangladeshi partner or a transfer service; until then, pay through an international transfer service, or hold the amount until a route exists. Tell writers this plainly.
- **Abroad:** PayPal or a transfer service.
- **Once a month**, with a minimum (for example ₹200); smaller amounts carry over.
- Each writer sees their own amounts in "আমার লেখা" (earned, paid, waiting) and gets an e-mail when paid.
- **Tax:** payments to writers in India may need tax deducted at source above a yearly limit, and tips may count as income for the writer. **A chartered accountant must confirm the rules before the first payment.**

## 5. What we tell writers now (before any money exists)

Say it honestly, on the submission rules page and in replies:

> এখন হাতপাখায় লেখা প্রকাশ বিনামূল্যে, আর এখনও আমরা লেখক সম্মানী দিতে পারছি না। আমাদের পরিকল্পনা: পাঠকেরা সরাসরি প্রিয় লেখককে সম্মানী পাঠাতে পারবেন, প্রতিযোগিতায় পুরস্কার থাকবে, আর পত্রিকার আয়ের একটি নির্দিষ্ট অংশ প্রতি মাসে লেখকদের সম্মানে যাবে। শুরু হলেই সবাইকে জানাব, আর কত টাকা এল, কত লেখকদের দেওয়া হলো, তা খোলাখুলি দেখাব।

Until then, what writers already get stays the answer: editing, a verifiable certificate with the ISSN, a writer page, reading numbers, the share kit, and a place in collections and বর্ষসেরা.

## 6. What the site needs (when the owner says go)

1. Payment gateway (already planned; the code is gateway-agnostic, MONETIZATION §6).
2. Tip buttons under pieces, and a "সম্মানী" line in the writer's stats.
3. A payment-details form in the account (UPI/PAN/bKash/PayPal), stored encrypted.
4. /desk: the writers' fund, monthly honours proposed by the AI team, **the owner approves every payout** (money never leaves by itself).
5. A public page "লেখক সম্মানী": the rules above and the quarterly money report.

## 6b. Paying with gift vouchers (Xoxoday) and writer points (owner, 2026-12-03: "main focus to pay the writers, not the readers")

**Why vouchers first:** no bank or UPI details to collect and store, no payout system to build, and the writer chooses the brand. Xoxoday Plum: the owner keeps a prepaid balance; for each writer Hatpakha orders a **reward link** (the writer picks Amazon, Flipkart, Swiggy and others) or a code, and the amount comes off the balance. Start by uploading the monthly list on Xoxoday's own dashboard; connect their API later. *Fees, minimum top-up and whether Bangladesh is covered: ask Xoxoday before signing up.*

**লেখক-পয়েন্ট (writer points), counted each month:**

| What | Points | Cap |
|---|---|---|
| A piece of theirs goes live | 100 | 3 pieces a month |
| The piece is in the monthly issue | +50 | |
| Editor's best piece of the month | +200 | |
| পাঠকের পছন্দ (readers' choice, D231) | +150 | |
| First piece ever on Hatpakha | +50 | |
| Each reader who read the piece to the end (bot-filtered) | 1 | 200 per piece |
| Each different reader who commented | 2 | 50 per piece |
| Each reader who came through the writer's own share link (D374) | 1 | 100 per piece |

Caps keep it fair: a flood of short pieces, or one viral piece, cannot take the whole fund. Desk bylines, editorials and the AI desk's pieces earn nothing.

**How the month's budget is shared:**

1. **Fixed honours (half the budget):** editor's best piece, readers' choice, best new writer; fixed amounts, announced in the issue.
2. **Points pool (the other half):** shared by points. A writer gets (their points ÷ all points) × pool, never more than 20% of the pool. Below the voucher minimum (about ₹50), the amount waits for next month and is not lost.

Example, only to show the arithmetic: a ₹4,000 month = ₹2,000 honours (₹1,000 / ₹600 / ₹400) + ₹2,000 shared among, say, 15 writers by points.

**Who can be paid:** published writers who said yes to the terms ("সম্মানী নিতে চাই"), with a confirmed e-mail, not removed by the desk. Paying never changes an editorial decision (§1).

**The monthly routine:**

1. On the 1st, the site works out points and amounts.
2. /desk → লেখক সম্মানী shows the list and the Xoxoday balance. **The owner approves with one tap**, because real money leaves.
3. Vouchers are sent; each writer gets an e-mail and sees "সম্মানী" in their account (earned, sent, waiting).
4. A public quarterly report of the total paid (§1.6).

**Where the money comes from at the start:** before there is income, the writers' fund (§3) is empty, so the owner decides a **starting budget** for a 3-month test (for example ₹3,000–5,000 a month). Later the 25% share of income takes over.

**Tax:** a voucher given for a writer's work is still payment for that work. A chartered accountant should confirm tax deduction and GST on vouchers before the first month.

**Bangladesh and abroad:** Indian vouchers may not work there. Until Xoxoday confirms coverage, their amount is held for them (shown in their account), or sent another way later (phone top-up or a transfer service).

## 7. Decisions for the owner

1. Agree to the six rules in §1.
2. Which payment gateway, and when (D7).
3. The fund's share (suggested 25%) and the tip share (suggested 100% at first).
4. The amounts for monthly honours, once 3 months of income are known.
5. Bangladesh payout route.
6. Ask a chartered accountant about tax before the first payment.
7. Approve the "what we tell writers now" text.
