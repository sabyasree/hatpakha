<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** D402 (owner, 2026-12-11: "price is not same all time, it can change"): each printed issue has its own price, in rupees. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('issues', fn (Blueprint $table) => $table->unsignedSmallInteger('print_price')->nullable());
    }

    public function down(): void
    {
        Schema::table('issues', fn (Blueprint $table) => $table->dropColumn('print_price'));
    }
};
