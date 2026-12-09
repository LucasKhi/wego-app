<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'notify_rides')) {
                $table->boolean('notify_rides')->default(true)->after('trips_count');
            }

            if (! Schema::hasColumn('users', 'quiet_weekends')) {
                $table->boolean('quiet_weekends')->default(false)->after('notify_rides');
            }

            if (! Schema::hasColumn('users', 'hide_photo_until_confirmed')) {
                $table->boolean('hide_photo_until_confirmed')->default(false)->after('quiet_weekends');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $columns = array_values(array_filter(
                ['notify_rides', 'quiet_weekends', 'hide_photo_until_confirmed'],
                static fn (string $column): bool => Schema::hasColumn('users', $column)
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
