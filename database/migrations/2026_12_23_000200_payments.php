<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D473–D477 (owner, 2026-12-23: Razorpay for India; monthly supporters, self-serve sponsor bookings, paid printable
 * bundles, reading without ads). Reading, writing and single printables stay free; paying unlocks no reading.
 * payments: one row per order or monthly charge. payment_events: Razorpay's event ids, so a webhook sent twice does
 * nothing the second time. supporters: monthly supporters. sponsor_bookings: a sponsor's booked place and dates.
 * bundle_buyers: one key per buyer address, for their own page of bought bundles (never the marketing list).
 * No card or bank detail is ever kept here: Razorpay holds those.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 10)->index();                      // sponsor | bundle | supporter | adfree (a year without ads)
            $t->unsignedBigInteger('ref_id')->nullable();         // the sponsor booking or the supporter
            $t->string('item', 60)->nullable();                   // the bundle, the supporter's tier, the sponsor's place
            $t->string('email', 190)->index();
            $t->string('name', 80)->nullable();
            $t->unsignedInteger('amount_paise');
            $t->string('currency', 3)->default('INR');
            $t->string('status', 10)->default('created')->index();   // created | paid | failed | refunded
            $t->string('razorpay_order_id', 40)->nullable()->unique();
            $t->string('razorpay_payment_id', 40)->nullable()->unique();
            $t->string('razorpay_refund_id', 40)->nullable();
            $t->unsignedInteger('receipt_no')->nullable()->unique();   // 1, 2, 3 … given when paid
            $t->json('notes')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('refunded_at')->nullable();
            $t->unsignedInteger('refunded_paise')->default(0);     // what has gone back: all of it (status refunded) or a part (still paid, the owner looks)
            $t->timestamp('fulfilled_at')->nullable();             // what was paid for was handed over (the mail, the booking, the ad-free time)
            $t->unsignedTinyInteger('fulfil_tries')->default(0);   // failed tries at handing it over; after Payments::FULFIL_TRIES the owner looks
            $t->timestamps();
            $t->index(['kind', 'status', 'paid_at']);
        });

        Schema::create('payment_events', function (Blueprint $t) {
            $t->id();
            $t->string('event_id', 80)->unique();
            $t->string('type', 60);
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('supporters', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 8)->default('support');            // support | adfree (D477: the monthly ad-free subscription)
            $t->unsignedBigInteger('user_id')->nullable()->index();   // the account it belongs to: always for adfree; for support once the same verified address signs in
            $t->string('email', 190)->index();
            $t->string('name', 60)->nullable();
            $t->boolean('show_name')->default(false);             // on the thank-you list, only if ticked
            $t->string('tier', 10);                               // a key of Supporters::TIERS
            $t->unsignedInteger('amount_paise');
            $t->string('razorpay_subscription_id', 40)->unique();
            $t->string('status', 10)->default('created')->index();   // created | active | halted | cancelled
            $t->string('token', 40)->unique();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('last_charged_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->timestamps();
        });

        Schema::create('sponsor_bookings', function (Blueprint $t) {
            $t->id();
            $t->string('placement', 10);                          // line | home | letter
            $t->unsignedSmallInteger('days')->nullable();         // 7 | 30; null for one letter
            $t->date('starts_on')->nullable();
            $t->date('ends_on')->nullable();                      // the last day it shows
            $t->string('sponsor', 60);                            // the name readers see
            $t->string('text', 120);                              // the sentence or the headline
            $t->string('url', 300);
            $t->string('image_path', 190)->nullable();
            $t->string('contact_name', 80);
            $t->string('email', 190);
            $t->string('phone', 20)->nullable();
            $t->string('status', 14)->default('unpaid')->index();   // unpaid | expired | paid_waiting | paid_late | scheduled | live | ended | declined
            $t->string('ip_hash', 32)->nullable();                // while unpaid only: one hold at a time per sender (a keyed hash, never the address)
            $t->timestamp('hold_until')->nullable();              // an unpaid booking keeps its dates this long
            $t->string('screen', 6)->nullable();                  // ok | check
            $t->string('screen_reason', 300)->nullable();
            $t->unsignedBigInteger('payment_id')->nullable();
            $t->unsignedBigInteger('newsletter_id')->nullable();  // the weekly letter that carried it
            $t->unsignedInteger('views')->default(0);
            $t->unsignedInteger('clicks')->default(0);
            $t->timestamp('live_at')->nullable();
            $t->timestamp('ended_at')->nullable();
            $t->timestamps();
            $t->index(['placement', 'status', 'starts_on']);
        });

        // D477: no ads for a signed-in subscriber (or a supporter at ₹29 or more): until when, and where it came from.
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('ad_free_until')->nullable();
            $t->string('ad_free_source', 10)->nullable();        // monthly | yearly | supporter | desk
            $t->timestamp('ad_free_reminded_at')->nullable();    // the "your year ends in a week" mail went
        });

        Schema::create('bundle_buyers', function (Blueprint $t) {
            $t->id();
            $t->string('email', 190)->unique();
            $t->string('token', 40)->unique();
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['ad_free_until', 'ad_free_source', 'ad_free_reminded_at']));
        foreach (['bundle_buyers', 'sponsor_bookings', 'supporters', 'payment_events', 'payments'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
