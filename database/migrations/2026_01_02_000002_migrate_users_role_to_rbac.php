<?php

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

        // Normaliza registros em minúsculas ou variantes de ADMIN para 'ADMIN'
        DB::table('users')
            ->whereRaw("UPPER(COALESCE(role, '')) = 'ADMIN'")
            ->update(['role' => 'ADMIN']);

        // Converte papéis legados (driver, passenger, both ou qualquer valor != 'ADMIN') para 'USER'
        DB::table('users')
            ->where(function ($query): void {
                $query->whereNull('role')
                    ->orWhere('role', '!=', 'ADMIN');
            })
            ->update(['role' => 'USER']);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 20)->default('USER')->change();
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
            ->where('role', 'USER')
            ->update(['role' => 'both']);
    }
};
