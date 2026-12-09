<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ride_trips', function (Blueprint $table): void {
            if (! Schema::hasColumn('ride_trips', 'boarding_code')) {
                $table->string('boarding_code', 4)->nullable()->after('status');
            }
            if (! Schema::hasColumn('ride_trips', 'arrived_at')) {
                $table->timestamp('arrived_at')->nullable()->after('boarding_code');
            }
            if (! Schema::hasColumn('ride_trips', 'boarded_at')) {
                $table->timestamp('boarded_at')->nullable()->after('arrived_at');
            }
            if (! Schema::hasColumn('ride_trips', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('boarded_at');
            }
        });

        Schema::table('reviews', function (Blueprint $table): void {
            if (! Schema::hasColumn('reviews', 'tags')) {
                $table->json('tags')->nullable()->after('comment');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ride_trips', function (Blueprint $table): void {
            $columns = array_values(array_filter(
                ['boarding_code', 'arrived_at', 'boarded_at', 'completed_at'],
                static fn (string $column): bool => Schema::hasColumn('ride_trips', $column)
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('reviews', function (Blueprint $table): void {
            if (Schema::hasColumn('reviews', 'tags')) {
                $table->dropColumn('tags');
            }
        });
    }
};
