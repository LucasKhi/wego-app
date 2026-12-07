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

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'driver_routine_id.required' => 'Selecione a rotina do motorista.',
            'driver_routine_id.exists' => 'A rotina do motorista selecionada não foi encontrada.',
            'passenger_routine_id.required' => 'Selecione a sua rotina de passageiro.',
            'passenger_routine_id.exists' => 'A rotina de passageiro selecionada não foi encontrada.',
            'passenger_routine_id.different' => 'A rotina de passageiro deve ser diferente da rotina do motorista.',
            'selected_days.required' => 'Selecione pelo menos um dia da semana para a carona.',
            'selected_days.array' => 'Os dias selecionados devem ser enviados em formato de lista.',
            'selected_days.min' => 'Selecione pelo menos um dia da semana.',
            'selected_days.max' => 'Você pode selecionar no máximo 7 dias da semana.',
            'selected_days.*.distinct' => 'Não repita dias da semana na solicitação.',
            'meeting_point_label.required' => 'Informe o ponto de encontro sugerido.',
            'meeting_point_label.min' => 'O ponto de encontro deve ter pelo menos 3 caracteres.',
            'meeting_point_label.max' => 'O ponto de encontro pode ter no máximo 180 caracteres.',
            'meeting_lat.required' => 'As coordenadas do ponto de encontro são obrigatórias.',
            'meeting_lat.between' => 'A latitude do ponto de encontro é inválida.',
            'meeting_lng.required' => 'As coordenadas do ponto de encontro são obrigatórias.',
            'meeting_lng.between' => 'A longitude do ponto de encontro é inválida.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'driver_routine_id' => 'rotina do motorista',
            'passenger_routine_id' => 'rotina do passageiro',
            'selected_days' => 'dias selecionados',
            'meeting_point_label' => 'ponto de encontro',
            'meeting_lat' => 'latitude do ponto de encontro',
            'meeting_lng' => 'longitude do ponto de encontro',
        ];
    }
}
