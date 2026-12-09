<?php

namespace App\Http\Requests;

use App\Enums\UserGender;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->exists('birth_date')) {
            $rawBirthDate = trim((string) $this->input('birth_date', ''));
            $merge['birth_date'] = $rawBirthDate !== '' ? $rawBirthDate : null;
        }

        if ($this->exists('gender')) {
            $rawGender = trim((string) $this->input('gender', ''));
            $merge['gender'] = $rawGender !== '' ? $rawGender : null;
        }

        if ($this->exists('vehicle_model')) {
            $rawModel = trim((string) $this->input('vehicle_model', ''));
            $merge['vehicle_model'] = $rawModel !== '' ? $rawModel : null;
        }

        if ($this->exists('vehicle_plate')) {
            $rawPlate = preg_replace('/\s+/', '', strtoupper(trim((string) $this->input('vehicle_plate', '')))) ?? '';
            $merge['vehicle_plate'] = $rawPlate !== '' ? $rawPlate : null;
        }

        if ($this->exists('vehicle_color')) {
            $rawColor = trim((string) $this->input('vehicle_color', ''));
            $merge['vehicle_color'] = $rawColor !== '' ? $rawColor : null;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $existingVehicleId = $user?->vehicles()->orderBy('id')->value('id');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user?->id),
            ],
            'birth_date' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
            'gender' => ['nullable', Rule::enum(UserGender::class)],
            'vehicle_model' => ['nullable', 'required_with:vehicle_plate,vehicle_color', 'string', 'min:2', 'max:100'],
            'vehicle_plate' => [
                'nullable',
                'required_with:vehicle_model,vehicle_color',
                'string',
                'min:7',
                'max:15',
                Rule::unique('vehicles', 'plate')->ignore($existingVehicleId),
            ],
            'vehicle_color' => ['nullable', 'required_with:vehicle_model,vehicle_plate', 'string', 'min:2', 'max:40'],
            'remove_vehicle' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Informe o seu nome completo.',
            'name.string' => 'O nome deve ser um texto válido.',
            'name.max' => 'O nome pode ter no máximo 255 caracteres.',
            'email.required' => 'Informe o seu endereço de e-mail.',
            'email.email' => 'Informe um endereço de e-mail válido.',
            'email.lowercase' => 'O e-mail deve ser informado em letras minúsculas.',
            'email.max' => 'O e-mail pode ter no máximo 255 caracteres.',
            'email.unique' => 'Este endereço de e-mail já está em uso por outra conta.',
            'birth_date.date' => 'Informe uma data de nascimento válida.',
            'birth_date.before' => 'A data de nascimento deve ser anterior a hoje.',
            'birth_date.after' => 'Informe uma data de nascimento válida após 1900.',
            'gender.Illuminate\Validation\Rules\Enum' => 'Selecione uma opção de gênero válida.',
            'vehicle_model.required_with' => 'Informe o modelo do carro para completar o cadastro do veículo.',
            'vehicle_model.min' => 'O modelo do carro deve ter pelo menos :min caracteres.',
            'vehicle_model.max' => 'O modelo do carro pode ter no máximo :max caracteres.',
            'vehicle_plate.required_with' => 'Informe a placa do carro para completar o cadastro do veículo.',
            'vehicle_plate.min' => 'A placa do carro deve ter pelo menos :min caracteres.',
            'vehicle_plate.max' => 'A placa do carro pode ter no máximo :max caracteres.',
            'vehicle_plate.unique' => 'Esta placa já está cadastrada em outra conta.',
            'vehicle_color.required_with' => 'Informe a cor do carro para completar o cadastro do veículo.',
            'vehicle_color.min' => 'A cor do carro deve ter pelo menos :min caracteres.',
            'vehicle_color.max' => 'A cor do carro pode ter no máximo :max caracteres.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nome',
            'email' => 'e-mail',
            'birth_date' => 'data de nascimento',
            'gender' => 'gênero',
            'vehicle_model' => 'modelo do carro',
            'vehicle_plate' => 'placa do carro',
            'vehicle_color' => 'cor do carro',
        ];
    }
}
