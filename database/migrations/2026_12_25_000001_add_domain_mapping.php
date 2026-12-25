<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Domain mapping: staff link a domain to its client and to the registrar account (API) that holds it, and the registrar
 * must confirm it (mapped_at). Domains may sit in many accounts of one registrar, so registrars.module is no longer unique.
 * ns_* keep the live nameservers public DNS shows (domains:check-ns).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('domains', function (Blueprint $table) {
            $table->timestamp('mapped_at')->nullable()->index();
            $table->unsignedBigInteger('mapped_by')->nullable();
            $table->json('ns_live')->nullable();
            $table->string('ns_status', 12)->nullable()->index(); // ours | other | waiting | none
            $table->timestamp('ns_checked_at')->nullable()->index();
        });
        Schema::table('registrars', function (Blueprint $table) {
            $table->dropUnique(['module']);
            $table->index('module');
        });
    }

    public function down(): void
    {
        Schema::table('registrars', function (Blueprint $table) {
            $table->dropIndex(['module']);
            $table->unique('module');
        });
        Schema::table('domains', function (Blueprint $table) {
            $table->dropIndex(['mapped_at']);
            $table->dropIndex(['ns_status']);
            $table->dropIndex(['ns_checked_at']);
            $table->dropColumn(['mapped_at', 'mapped_by', 'ns_live', 'ns_status', 'ns_checked_at']);
        });
    }
};
