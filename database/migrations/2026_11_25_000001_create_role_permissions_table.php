<?php

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('role', 20);
            $table->string('permission', 40);
            $table->unique(['role', 'permission']);
        });

        foreach (UserRole::cases() as $role) {
            foreach ($role->defaultPermissions() as $permission) {
                DB::table('role_permissions')->insertOrIgnore(['role' => $role->value, 'permission' => $permission->value]);
            }
        }

        /** Until now "admin" meant full access, which is what a super admin has from here on. */
        DB::table('users')->where('role', 'admin')->update(['role' => 'super_admin']);
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'super_admin')->update(['role' => 'admin']);
        Schema::dropIfExists('role_permissions');
    }
};
