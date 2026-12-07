<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 120);
            $table->string('role_in_routine', 20);
            $table->string('origin_label', 180);
            $table->decimal('origin_lat', 10, 7);
            $table->decimal('origin_lng', 10, 7);
            $table->decimal('origin_public_lat', 10, 7);
            $table->decimal('origin_public_lng', 10, 7);
            $table->string('destination_label', 180);
            $table->decimal('destination_lat', 10, 7);
            $table->decimal('destination_lng', 10, 7);
            $table->json('days_of_week');
            $table->time('departure_time');
            $table->unsignedSmallInteger('time_tolerance_minutes')->default(15);
            $table->unsignedTinyInteger('seats')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'role_in_routine', 'departure_time'], 'routines_match_filter_idx');
            $table->index(['origin_lat', 'origin_lng'], 'routines_origin_coords_idx');
            $table->index(['destination_lat', 'destination_lng'], 'routines_destination_coords_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('routines');
    }
};
