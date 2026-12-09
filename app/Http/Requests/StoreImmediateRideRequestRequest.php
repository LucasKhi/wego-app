<?php

namespace App\Http\Requests;

use App\Enums\DayOfWeek;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreImmediateRideRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Client-submitted pricing values are intentionally excluded;
     * the server always computes pricing via RoadRoutingService + CostSplitService.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'driver_routine_id' => ['required', 'integer', 'exists:routines,id'],
            'origin_label' => ['required', 'string', 'min:2', 'max:180'],
            'origin_lat' => ['required', 'numeric', 'between:-90,90'],
            'origin_lng' => ['required', 'numeric', 'between:-180,180'],
            'destination_label' => ['required', 'string', 'min:2', 'max:180'],
            'destination_lat' => ['required', 'numeric', 'between:-90,90'],
            'destination_lng' => ['required', 'numeric', 'between:-180,180'],
            'selected_days' => ['nullable', 'array', 'min:1', 'max:7'],
            'selected_days.*' => ['required', 'distinct', Rule::enum(DayOfWeek::class)],
            'departure_time' => ['nullable', 'date_format:H:i'],
            'time_tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'women_only' => ['sometimes', 'boolean'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $user = $this->user();
            if ($user && $this->boolean('women_only') && ! $user->canUseWomenOnlyFilter()) {
                $validator->errors()->add(
                    'women_only',
                    'A opção "Apenas mulheres" está disponível apenas para usuárias e pessoas que não se identificam como homem.'
                );
            }
        });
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
            'driver_routine_id.required' => 'Selecione a carona que deseja solicitar.',
            'driver_routine_id.integer' => 'A carona selecionada é inválida.',
            'driver_routine_id.exists' => 'A carona selecionada não foi encontrada.',
            'origin_label.required' => 'Informe o ponto de embarque.',
            'origin_label.min' => 'O ponto de embarque deve ter pelo menos 2 caracteres.',
            'origin_label.max' => 'O ponto de embarque pode ter no máximo 180 caracteres.',
            'origin_lat.required' => 'As coordenadas de embarque são obrigatórias.',
            'origin_lat.numeric' => 'A latitude de embarque deve ser um número válido.',
            'origin_lat.between' => 'A latitude de embarque está fora dos limites permitidos.',
            'origin_lng.required' => 'As coordenadas de embarque são obrigatórias.',
            'origin_lng.numeric' => 'A longitude de embarque deve ser um número válido.',
            'origin_lng.between' => 'A longitude de embarque está fora dos limites permitidos.',
            'destination_label.required' => 'Informe o destino da carona.',
            'destination_label.min' => 'O destino deve ter pelo menos 2 caracteres.',
            'destination_label.max' => 'O destino pode ter no máximo 180 caracteres.',
            'destination_lat.required' => 'As coordenadas de destino são obrigatórias.',
            'destination_lat.numeric' => 'A latitude de destino deve ser um número válido.',
            'destination_lat.between' => 'A latitude de destino está fora dos limites permitidos.',
            'destination_lng.required' => 'As coordenadas de destino são obrigatórias.',
            'destination_lng.numeric' => 'A longitude de destino deve ser um número válido.',
            'destination_lng.between' => 'A longitude de destino está fora dos limites permitidos.',
            'selected_days.array' => 'Os dias selecionados devem ser enviados em formato de lista.',
            'selected_days.min' => 'Selecione pelo menos um dia da semana.',
            'selected_days.max' => 'Você pode selecionar no máximo 7 dias da semana.',
            'selected_days.*.distinct' => 'Não repita dias da semana na solicitação.',
            'departure_time.date_format' => 'Informe o horário de saída no formato HH:MM.',
            'time_tolerance_minutes.integer' => 'A tolerância de horário deve ser um número inteiro de minutos.',
            'time_tolerance_minutes.min' => 'A tolerância de horário deve ser de no mínimo 0 minutos.',
            'time_tolerance_minutes.max' => 'A tolerância de horário não pode exceder 120 minutos.',
            'women_only.boolean' => 'A preferência "Apenas mulheres" deve ser verdadeiro ou falso.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'driver_routine_id' => 'rotina do motorista',
            'origin_label' => 'ponto de embarque',
            'origin_lat' => 'latitude de embarque',
            'origin_lng' => 'longitude de embarque',
            'destination_label' => 'destino',
            'destination_lat' => 'latitude de destino',
            'destination_lng' => 'longitude de destino',
            'selected_days' => 'dias selecionados',
            'departure_time' => 'horário de saída',
            'time_tolerance_minutes' => 'tolerância de horário',
            'women_only' => 'apenas mulheres',
        ];
    }
}
