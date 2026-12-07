<?php

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('password');
            $table->string('role', 20)->default(UserRole::BOTH->value)->after('phone');
            $table->string('organization_name', 120)->nullable()->after('role');
            $table->boolean('is_verified')->default(false)->after('organization_name');
            $table->decimal('rating_avg', 3, 2)->default(0.00)->after('is_verified');
            $table->unsignedInteger('trips_count')->default(0)->after('rating_avg');

            $table->index(['role', 'is_verified']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'is_verified']);
            $table->dropColumn([
                'phone',
                'role',
                'organization_name',
                'is_verified',
                'rating_avg',
                'trips_count',
            ]);
        });
    }
};
