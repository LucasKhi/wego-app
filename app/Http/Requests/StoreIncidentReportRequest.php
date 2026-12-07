<?php

namespace App\Http\Requests;

use App\Models\RideTrip;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIncidentReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (! $this->user()) {
            return false;
        }

        if ($this->filled('ride_trip_id')) {
            $trip = RideTrip::query()->find($this->input('ride_trip_id'));

            return $trip !== null && $this->user()->can('report', $trip);
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ride_trip_id' => ['nullable', 'integer', 'exists:ride_trips,id'],
            'reported_user_id' => ['required', 'integer', 'exists:users,id', Rule::notIn([$this->user()?->id])],
            'category' => ['required', 'string', Rule::in(['no_show', 'safety', 'conduct', 'route_deviation', 'other'])],
            'description' => ['required', 'string', 'min:10', 'max:1500'],
        ];
    }
}
