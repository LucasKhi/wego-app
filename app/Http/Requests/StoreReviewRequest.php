<?php

namespace App\Http\Requests;

use App\Models\RideTrip;
use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $trip = RideTrip::query()->find($this->input('ride_trip_id'));

        return $trip !== null && ($this->user()?->can('review', $trip) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ride_trip_id' => ['required', 'integer', 'exists:ride_trips,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:600'],
        ];
    }
}
