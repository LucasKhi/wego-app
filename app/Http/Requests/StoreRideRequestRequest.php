<?php

namespace App\Http\Requests;

use App\Enums\DayOfWeek;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRideRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Client-submitted status or cost values are intentionally excluded;
     * the server calculates estimated_cost_split and sets initial status.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'driver_routine_id' => ['required', 'integer', 'exists:routines,id'],
            'passenger_routine_id' => ['required', 'integer', 'exists:routines,id', 'different:driver_routine_id'],
            'selected_days' => ['required', 'array', 'min:1', 'max:7'],
            'selected_days.*' => ['required', 'distinct', Rule::enum(DayOfWeek::class)],
            'meeting_point_label' => ['required', 'string', 'min:3', 'max:180'],
            'meeting_lat' => ['required', 'numeric', 'between:-90,90'],
            'meeting_lng' => ['required', 'numeric', 'between:-180,180'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function idempotencyKey(): ?string
    {
        return $this->header('Idempotency-Key') ?: $this->input('idempotency_key');
    }
}
