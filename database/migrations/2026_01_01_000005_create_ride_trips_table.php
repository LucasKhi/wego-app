<?php

use App\Enums\TripStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ride_trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ride_request_id')->constrained('ride_requests')->cascadeOnDelete();
            $table->date('scheduled_date');
            $table->time('departure_time');
            $table->boolean('driver_confirmed')->default(false);
            $table->boolean('passenger_confirmed')->default(false);
            $table->string('status', 20)->default(TripStatus::SCHEDULED->value);
            $table->foreignId('cancelled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['ride_request_id', 'scheduled_date'], 'ride_trips_request_date_unique');
            $table->index(['scheduled_date', 'status'], 'ride_trips_date_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ride_trips');
    }
};
