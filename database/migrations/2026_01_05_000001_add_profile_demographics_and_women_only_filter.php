<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (! Schema::hasColumn('users', 'birth_date')) {
                    $table->date('birth_date')->nullable()->after('phone');
                }

                if (! Schema::hasColumn('users', 'gender')) {
                    $table->string('gender', 30)->nullable()->after('birth_date');
                    $table->index('gender', 'users_gender_idx');
                }
            });
        }

        if (Schema::hasTable('routines')) {
            Schema::table('routines', function (Blueprint $table): void {
                if (! Schema::hasColumn('routines', 'women_only')) {
                    $table->boolean('women_only')->default(false)->after('is_active');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('routines') && Schema::hasColumn('routines', 'women_only')) {
            Schema::table('routines', function (Blueprint $table): void {
                $table->dropColumn('women_only');
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (Schema::hasColumn('users', 'gender')) {
                    $table->dropIndex('users_gender_idx');
                }

                $columns = array_values(array_filter(
                    ['birth_date', 'gender'],
                    static fn (string $column): bool => Schema::hasColumn('users', $column)
                ));

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
