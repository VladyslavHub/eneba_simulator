<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Demo money. Existing accounts start at 0.
        Schema::table('users', fn (Blueprint $table) => $table->integer('balance_cents')->default(0));
        // The last line of defence: the database itself refuses to overspend.
        DB::statement('ALTER TABLE users ADD CONSTRAINT users_balance_not_negative CHECK (balance_cents >= 0)');
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('balance_cents'));
    }
};
