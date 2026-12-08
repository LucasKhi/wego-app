<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePricingSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $numericFields = [
            'bus_fare_brl',
            'reference_distance_km',
            'service_fee_percent',
            'minimum_contribution_brl',
        ];

        $normalized = [];

        foreach ($numericFields as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $normalized[$field] = str_replace(',', '.', trim($value));
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'bus_fare_brl' => ['required', 'numeric', 'min:0.5', 'max:100'],
            'reference_distance_km' => ['required', 'numeric', 'min:0.5', 'max:200'],
            'service_fee_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'minimum_contribution_brl' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bus_fare_brl.required' => 'Informe a tarifa de ônibus de referência.',
            'bus_fare_brl.numeric' => 'A tarifa de ônibus de referência deve ser um valor numérico válido.',
            'bus_fare_brl.min' => 'A tarifa de ônibus de referência deve ser de no mínimo R$ 0,50.',
            'bus_fare_brl.max' => 'A tarifa de ônibus de referência não pode ultrapassar R$ 100,00.',

            'reference_distance_km.required' => 'Informe a distância de referência em quilômetros.',
            'reference_distance_km.numeric' => 'A distância de referência deve ser um número válido em km.',
            'reference_distance_km.min' => 'A distância de referência deve ser de no mínimo 0,5 km.',
            'reference_distance_km.max' => 'A distância de referência não pode ultrapassar 200 km.',

            'service_fee_percent.required' => 'Informe o percentual da taxa de serviço do app.',
            'service_fee_percent.numeric' => 'A taxa de serviço deve ser um percentual numérico válido.',
            'service_fee_percent.min' => 'A taxa de serviço não pode ser negativa.',
            'service_fee_percent.max' => 'A taxa de serviço não pode ultrapassar 50%.',

            'minimum_contribution_brl.required' => 'Informe o valor da contribuição mínima.',
            'minimum_contribution_brl.numeric' => 'A contribuição mínima deve ser um valor numérico válido.',
            'minimum_contribution_brl.min' => 'A contribuição mínima não pode ser negativa.',
            'minimum_contribution_brl.max' => 'A contribuição mínima não pode ultrapassar R$ 100,00.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'bus_fare_brl' => 'tarifa de ônibus de referência',
            'reference_distance_km' => 'distância de referência',
            'service_fee_percent' => 'taxa de serviço do app',
            'minimum_contribution_brl' => 'contribuição mínima',
        ];
    }
}
