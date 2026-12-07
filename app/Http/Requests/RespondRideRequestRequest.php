<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RespondRideRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $rideRequest = $this->route('rideRequest');
        $decision = (string) $this->input('decision');

        if (! $rideRequest || ! $this->user()) {
            return false;
        }

        if ($decision === 'cancel') {
            return $this->user()->can('cancel', $rideRequest);
        }

        return $this->user()->can('respond', $rideRequest);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', Rule::in(['accept', 'reject', 'cancel'])],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function idempotencyKey(): ?string
    {
        return $this->header('Idempotency-Key') ?: $this->input('idempotency_key');
    }
}
