<?php

use App\Enums\MatchRequestStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ride_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_routine_id')->constrained('routines')->cascadeOnDelete();
            $table->foreignId('passenger_routine_id')->constrained('routines')->cascadeOnDelete();
            $table->foreignId('requested_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->json('selected_days');
            $table->string('meeting_point_label', 180);
            $table->decimal('meeting_lat', 10, 7);
            $table->decimal('meeting_lng', 10, 7);
            $table->decimal('estimated_cost_split', 8, 2);
            $table->string('status', 20)->default(MatchRequestStatus::PENDING->value);
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            // MySQL 8 generated column ensures at most one active (pending or accepted)
            // request per (driver_routine_id, passenger_routine_id) pair under concurrency.
            $table->unsignedTinyInteger('active_guard')
                ->storedAs("CASE WHEN status IN ('pending', 'accepted') THEN 1 ELSE NULL END")
                ->nullable();

            $table->unique(
                ['driver_routine_id', 'passenger_routine_id', 'active_guard'],
                'ride_requests_unique_active_pair'
            );
            $table->index(['driver_routine_id', 'status'], 'ride_requests_driver_status_idx');
            $table->index(['passenger_routine_id', 'status'], 'ride_requests_passenger_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ride_requests');
    }
};
