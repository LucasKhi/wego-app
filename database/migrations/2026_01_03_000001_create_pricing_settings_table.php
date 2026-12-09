<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('bus_fare_brl', 8, 2)->default(5.10);
            $table->decimal('reference_distance_km', 8, 3)->default(7.000);
            $table->decimal('base_rate_per_km_brl', 12, 6)->default(0.728571);
            $table->decimal('service_fee_percent', 5, 2)->default(12.00);
            $table->decimal('minimum_contribution_brl', 8, 2)->default(2.50);
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        DB::table('pricing_settings')->insert([
            'bus_fare_brl' => 5.10,
            'reference_distance_km' => 7.000,
            'base_rate_per_km_brl' => 0.728571,
            'service_fee_percent' => 12.00,
            'minimum_contribution_brl' => 2.50,
            'updated_by_user_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_settings');
    }
};
