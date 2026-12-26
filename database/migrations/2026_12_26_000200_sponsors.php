<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D512: the desk's record of sponsors and income. Desk only: nothing here is shown to readers, no price is printed
 * and no payment is taken; the owner writes down who took which place, for when, for how much, and when it was paid.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sponsors', function (Blueprint $t) {
            $t->id();
            $t->string('name', 160);                       // who: the organisation or the person
            $t->string('contact', 190)->nullable();        // a name, an e-mail or a phone, as the owner wants to keep it
            $t->string('place', 20);                       // App\Models\Sponsor::PLACES
            $t->date('starts_on')->nullable();
            $t->date('ends_on')->nullable();
            $t->unsignedInteger('amount')->default(0);     // whole rupees, as agreed
            $t->date('paid_on')->nullable();               // the day the money came; income is counted from this
            $t->string('status', 12)->default('enquiry')->index();   // enquiry | booked | running | done | cancelled
            $t->text('note')->nullable();
            $t->foreignId('contact_message_id')->nullable()->constrained()->nullOnDelete();   // the enquiry it began with
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index('paid_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sponsors');
    }
};
