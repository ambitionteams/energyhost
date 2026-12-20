<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Plans added by staff in the Pricing Manager (not in config/ambition_pricing.php): shown and sold like catalogue plans. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hosting_plans', function (Blueprint $table) {
            $table->boolean('custom')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('hosting_plans', function (Blueprint $table) {
            $table->dropColumn('custom');
        });
    }
};
