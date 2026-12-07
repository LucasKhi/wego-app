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
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'role')) {
            return;
        }

        // Normaliza explicitamente com LOWER(role) para garantir conversão mesmo em collations case-insensitive (MySQL)
        DB::table('users')
            ->whereRaw('LOWER(role) = ?', ['admin'])
            ->update(['role' => UserRole::ADMIN->value]);

        DB::table('users')
            ->whereRaw('LOWER(role) != ? OR role IS NULL', ['admin'])
            ->update(['role' => UserRole::USER->value]);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 20)->default(UserRole::USER->value)->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'role')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 20)->default('both')->change();
        });

        DB::table('users')
            ->whereRaw('LOWER(role) = ?', ['user'])
            ->update(['role' => 'both']);
    }
};
