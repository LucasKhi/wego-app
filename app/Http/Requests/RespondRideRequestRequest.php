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

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Informe a ação desejada para esta solicitação.',
            'decision.in' => 'A ação informada é inválida. Use aceitar, recusar ou cancelar.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'decision' => 'decisão',
        ];
    }
}
