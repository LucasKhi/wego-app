<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ride_requests', function (Blueprint $table) {
            $table->string('dropoff_label', 180)->nullable()->after('meeting_lng');
            $table->decimal('dropoff_lat', 10, 7)->nullable()->after('dropoff_label');
            $table->decimal('dropoff_lng', 10, 7)->nullable()->after('dropoff_lat');
            $table->decimal('shared_distance_km', 8, 3)->nullable()->after('dropoff_lng');
            $table->decimal('driver_route_distance_km', 8, 3)->nullable()->after('shared_distance_km');
            $table->string('distance_source', 30)->default('osrm')->after('driver_route_distance_km');
            $table->decimal('base_rate_per_km_brl', 12, 6)->nullable()->after('distance_source');
            $table->decimal('service_fee_percent', 5, 2)->nullable()->after('base_rate_per_km_brl');
            $table->decimal('minimum_contribution_brl', 8, 2)->nullable()->after('service_fee_percent');
            $table->decimal('base_contribution_brl', 8, 2)->nullable()->after('minimum_contribution_brl');
            $table->decimal('service_fee_brl', 8, 2)->nullable()->after('base_contribution_brl');
            $table->decimal('total_passenger_brl', 8, 2)->nullable()->after('service_fee_brl');
            $table->json('pricing_snapshot')->nullable()->after('total_passenger_brl');
        });

        Schema::table('ride_trips', function (Blueprint $table) {
            $table->decimal('shared_distance_km', 8, 3)->nullable()->after('status');
            $table->decimal('driver_route_distance_km', 8, 3)->nullable()->after('shared_distance_km');
            $table->decimal('base_contribution_brl', 8, 2)->nullable()->after('driver_route_distance_km');
            $table->decimal('service_fee_brl', 8, 2)->nullable()->after('base_contribution_brl');
            $table->decimal('total_passenger_brl', 8, 2)->nullable()->after('service_fee_brl');
            $table->json('pricing_snapshot')->nullable()->after('total_passenger_brl');
            $table->decimal('refund_amount_brl', 8, 2)->default(0.00)->after('pricing_snapshot');
            $table->string('refund_status', 20)->default('none')->after('refund_amount_brl');
            $table->timestamp('pricing_adjusted_at')->nullable()->after('refund_status');
        });
    }

    public function down(): void
    {
        Schema::table('ride_trips', function (Blueprint $table) {
            $table->dropColumn([
                'shared_distance_km',
                'driver_route_distance_km',
                'base_contribution_brl',
                'service_fee_brl',
                'total_passenger_brl',
                'pricing_snapshot',
                'refund_amount_brl',
                'refund_status',
                'pricing_adjusted_at',
            ]);
        });

        Schema::table('ride_requests', function (Blueprint $table) {
            $table->dropColumn([
                'dropoff_label',
                'dropoff_lat',
                'dropoff_lng',
                'shared_distance_km',
                'driver_route_distance_km',
                'distance_source',
                'base_rate_per_km_brl',
                'service_fee_percent',
                'minimum_contribution_brl',
                'base_contribution_brl',
                'service_fee_brl',
                'total_passenger_brl',
                'pricing_snapshot',
            ]);
        });
    }
};
