<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// An already seeded database is not seeded again, so its banner is updated here.
return new class extends Migration
{
    private const OLD = 'Digital game keys from several sellers, delivered as soon as you pay.';

    private const NEW = 'Games, gift cards, software and subscriptions from several sellers, delivered as soon as you pay.';

    public function up(): void
    {
        DB::table('homepage_blocks')->where('banner_content', self::OLD)->update(['banner_content' => self::NEW]);
    }

    public function down(): void
    {
        DB::table('homepage_blocks')->where('banner_content', self::NEW)->update(['banner_content' => self::OLD]);
    }
};
