<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * System roles get the defaults added since they were created (Support: clients.login_as), and every role loses
 * permissions that no longer exist (themes.manage went with the theme manager). Only adds defaults, safe to re-run.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('staff_roles')) {
            return;
        }
        $known = [...\App\Support\Permissions::all(), '*']; // '*' = Administrator (everything)
        foreach (DB::table('staff_roles')->get() as $row) {
            $current = json_decode((string) $row->permissions, true) ?: [];
            $defaults = $row->is_system ? (config("permissions.roles.{$row->slug}.permissions") ?? []) : [];
            $next = array_values(array_intersect(array_unique([...$current, ...$defaults]), $known));
            DB::table('staff_roles')->where('id', $row->id)->update(['permissions' => json_encode($next), 'updated_at' => now()]);
        }
    }

    public function down(): void {}
};
