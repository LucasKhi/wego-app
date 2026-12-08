<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;
use Throwable;

class PricingSetting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'bus_fare_brl',
        'reference_distance_km',
        'base_rate_per_km_brl',
        'service_fee_percent',
        'minimum_contribution_brl',
        'updated_by_user_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bus_fare_brl' => 'float',
            'reference_distance_km' => 'float',
            'base_rate_per_km_brl' => 'float',
            'service_fee_percent' => 'float',
            'minimum_contribution_brl' => 'float',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }

    /**
     * Computes base rate per km (bus_fare / reference_distance) with 6 decimal places (HALF UP).
     */
    public static function computeBaseRatePerKm(float|string $busFareBrl, float|string $referenceDistanceKm): string
    {
        $bus = (float) $busFareBrl;
        $ref = (float) $referenceDistanceKm;

        if ($ref <= 0.0) {
            throw new InvalidArgumentException('A distância de referência deve ser maior que zero.');
        }

        if (function_exists('bcdiv') && function_exists('bcadd')) {
            $busStr = number_format($bus, 6, '.', '');
            $refStr = number_format($ref, 6, '.', '');
            $raw = bcdiv($busStr, $refStr, 8);
            $rounded = bcadd($raw, '0.0000005', 6);

            return number_format((float) $rounded, 6, '.', '');
        }

        return number_format(round($bus / $ref, 6, PHP_ROUND_HALF_UP), 6, '.', '');
    }

    /**
     * Returns the latest persisted pricing configuration, with safe fallback to config('wego.pricing').
     */
    public static function current(): self
    {
        try {
            $latest = static::query()->latest('id')->first();
            if ($latest instanceof self) {
                return $latest;
            }
        } catch (Throwable) {
            // Table may not exist yet during early bootstrap/migration
        }

        $busFare = (float) config('wego.pricing.bus_fare_brl', 5.10);
        $referenceKm = (float) config('wego.pricing.reference_distance_km', 7.0);
        $serviceFeePercent = (float) config('wego.pricing.service_fee_percent', 12.0);
        $minContribution = (float) config('wego.pricing.minimum_contribution_brl', 2.50);

        return new self([
            'bus_fare_brl' => $busFare,
            'reference_distance_km' => $referenceKm,
            'base_rate_per_km_brl' => (float) self::computeBaseRatePerKm($busFare, $referenceKm),
            'service_fee_percent' => $serviceFeePercent,
            'minimum_contribution_brl' => $minContribution,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toFrontendArray(): array
    {
        $baseRateFormatted = self::computeBaseRatePerKm(
            (float) $this->bus_fare_brl,
            (float) $this->reference_distance_km,
        );

        return [
            'id' => $this->id,
            'bus_fare_brl' => round((float) $this->bus_fare_brl, 2),
            'reference_distance_km' => round((float) $this->reference_distance_km, 3),
            'base_rate_per_km_brl' => (float) $baseRateFormatted,
            'base_rate_per_km_formatted' => $baseRateFormatted,
            'service_fee_percent' => round((float) $this->service_fee_percent, 2),
            'minimum_contribution_brl' => round((float) $this->minimum_contribution_brl, 2),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
