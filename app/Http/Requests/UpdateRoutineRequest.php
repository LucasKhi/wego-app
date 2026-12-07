<?php

namespace App\Http\Requests;

use App\Enums\DayOfWeek;
use App\Enums\RoutineType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoutineRequest extends FormRequest
{
    public function authorize(): bool
    {
        $routine = $this->route('routine');

        return $routine && $this->user()?->can('update', $routine);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'title' => ['sometimes', 'required', 'string', 'min:3', 'max:120'],
            'role_in_routine' => ['sometimes', 'required', Rule::enum(RoutineType::class)],
            'vehicle_id' => [
                'nullable',
                'integer',
                Rule::exists('vehicles', 'id')->where('user_id', $userId),
            ],
            'origin_label' => ['sometimes', 'required', 'string', 'min:3', 'max:180'],
            'origin_lat' => ['sometimes', 'required', 'numeric', 'between:-90,90'],
            'origin_lng' => ['sometimes', 'required', 'numeric', 'between:-180,180'],
            'destination_label' => ['sometimes', 'required', 'string', 'min:3', 'max:180'],
            'destination_lat' => ['sometimes', 'required', 'numeric', 'between:-90,90'],
            'destination_lng' => ['sometimes', 'required', 'numeric', 'between:-180,180'],
            'days_of_week' => ['sometimes', 'required', 'array', 'min:1', 'max:7'],
            'days_of_week.*' => ['required', 'distinct', Rule::enum(DayOfWeek::class)],
            'departure_time' => ['sometimes', 'required', 'date_format:H:i'],
            'time_tolerance_minutes' => ['sometimes', 'required', 'integer', 'min:0', 'max:120'],
            'seats' => ['sometimes', 'required', 'integer', 'min:1', 'max:6'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
