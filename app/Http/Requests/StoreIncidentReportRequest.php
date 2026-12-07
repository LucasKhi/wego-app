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

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ride_trip_id.exists' => 'A viagem vinculada ao relato não foi encontrada.',
            'reported_user_id.required' => 'Informe o usuário envolvido na ocorrência.',
            'reported_user_id.exists' => 'O usuário informado não foi encontrado.',
            'reported_user_id.not_in' => 'Você não pode registrar uma ocorrência contra si mesmo.',
            'category.required' => 'Selecione a categoria da ocorrência.',
            'category.in' => 'A categoria de ocorrência selecionada é inválida.',
            'description.required' => 'Descreva o ocorrido para registrar o relato.',
            'description.min' => 'A descrição deve conter pelo menos 10 caracteres.',
            'description.max' => 'A descrição pode ter no máximo 1.500 caracteres.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'ride_trip_id' => 'viagem',
            'reported_user_id' => 'usuário relatado',
            'category' => 'categoria',
            'description' => 'descrição',
        ];
    }
}
