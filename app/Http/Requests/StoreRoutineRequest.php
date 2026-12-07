<?php

namespace App\Http\Requests;

use App\Enums\DayOfWeek;
use App\Enums\RoutineType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoutineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'role_in_routine' => ['required', Rule::enum(RoutineType::class)],
            'vehicle_id' => [
                'nullable',
                'integer',
                Rule::exists('vehicles', 'id')->where('user_id', $userId),
            ],
            'origin_label' => ['required', 'string', 'min:3', 'max:180'],
            'origin_lat' => ['required', 'numeric', 'between:-90,90'],
            'origin_lng' => ['required', 'numeric', 'between:-180,180'],
            'destination_label' => ['required', 'string', 'min:3', 'max:180'],
            'destination_lat' => ['required', 'numeric', 'between:-90,90'],
            'destination_lng' => ['required', 'numeric', 'between:-180,180'],
            'days_of_week' => ['required', 'array', 'min:1', 'max:7'],
            'days_of_week.*' => ['required', 'distinct', Rule::enum(DayOfWeek::class)],
            'departure_time' => ['required', 'date_format:H:i'],
            'time_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'seats' => ['required', 'integer', 'min:1', 'max:6'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
