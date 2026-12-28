<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('roles')) {
            $adminRoleId = DB::table('roles')->where('name', 'admin')->value('id');
            $obsoleteRoleIds = DB::table('roles')
                ->whereNotIn('name', ['owner', 'admin'])
                ->pluck('id');

            if ($obsoleteRoleIds->isNotEmpty() && Schema::hasTable('users')) {
                DB::table('users')
                    ->whereIn('email', ['dapur@miejebew.local', 'packing@miejebew.local', 'kurir@miejebew.local'])
                    ->delete();

                if ($adminRoleId !== null) {
                    DB::table('users')
                        ->whereIn('role_id', $obsoleteRoleIds)
                        ->update(['role_id' => $adminRoleId]);
                } else {
                    DB::table('users')
                        ->whereIn('role_id', $obsoleteRoleIds)
                        ->update(['role_id' => null]);
                }
            }

            DB::table('roles')->whereNotIn('name', ['owner', 'admin'])->delete();
        }

        if (Schema::hasTable('business_settings')) {
            DB::table('business_settings')->where('key', 'delivery_fee')->delete();
        }
    }

    public function down(): void
    {
        // Irreversible cleanup of obsolete roles and deprecated flat delivery fee setting.
    }
};
