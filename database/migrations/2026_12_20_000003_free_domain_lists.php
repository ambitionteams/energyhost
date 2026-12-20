<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Turbo's free first-year domain is ".com or .in" on the site, so the plan row lists both TLDs.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('hosting_plans')->where('slug', 'cloud-turbo')->whereIn('free_domain', ['.com', 'com'])->update(['free_domain' => '.com,.in']);
    }

    public function down(): void
    {
        DB::table('hosting_plans')->where('slug', 'cloud-turbo')->where('free_domain', '.com,.in')->update(['free_domain' => '.com']);
    }
};
