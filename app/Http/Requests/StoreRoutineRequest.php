<?php

namespace App\Http\Requests;

use App\Enums\DayOfWeek;
use App\Enums\RoutineType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRoutineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $role = $this->input('role_in_routine');

        if ($role === RoutineType::PASSENGER->value) {
            if (! $this->exists('detour_radius_km') || $this->input('detour_radius_km') === '' || $this->input('detour_radius_km') === null) {
                $this->merge([
                    'detour_radius_km' => 0.0,
                ]);
            }

            return;
        }

        if ($role === RoutineType::DRIVER->value) {
            $merge = [
                'time_tolerance_minutes' => 0,
            ];

            if (! $this->exists('detour_radius_km')) {
                $merge['detour_radius_km'] = (float) config('wego.detour.default_driver_km', 3);
            }

            $this->merge($merge);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user()?->id;
        $isDriver = $this->input('role_in_routine') === RoutineType::DRIVER->value;
        $minDetour = (float) config('wego.detour.min_km', 0);
        $maxDetour = (float) config('wego.detour.max_km', 50);

        return [
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'role_in_routine' => ['required', Rule::enum(RoutineType::class)],
            'vehicle_id' => [
                'nullable',
                'integer',
                Rule::exists('vehicles', 'id')->where('user_id', $userId),
            ],
            'origin_label' => ['required', 'string', 'min:3', 'max:180'],
            'origin_lat' => ['required', 'numeric', 'between:-90,90'],
            'origin_lng' => ['required', 'numeric', 'between:-180,180'],
            'destination_label' => ['required', 'string', 'min:3', 'max:180'],
            'destination_lat' => ['required', 'numeric', 'between:-90,90'],
            'destination_lng' => ['required', 'numeric', 'between:-180,180'],
            'days_of_week' => ['required', 'array', 'min:1', 'max:7'],
            'days_of_week.*' => ['required', 'distinct', Rule::enum(DayOfWeek::class)],
            'departure_time' => ['required', 'date_format:H:i'],
            'time_tolerance_minutes' => $isDriver
                ? ['nullable', 'integer', 'min:0', 'max:120']
                : ['required', 'integer', 'min:0', 'max:120'],
            'detour_radius_km' => $isDriver
                ? ['required', 'numeric', "min:{$minDetour}", "max:{$maxDetour}"]
                : ['nullable', 'numeric', "min:{$minDetour}", "max:{$maxDetour}"],
            'seats' => ['required', 'integer', 'min:1', 'max:6'],
            'is_active' => ['sometimes', 'boolean'],
            'women_only' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $user = $this->user();
            if (! $user) {
                return;
            }

            if ($this->input('role_in_routine') === RoutineType::DRIVER->value && ! $user->hasRegisteredVehicle()) {
                $validator->errors()->add(
                    'vehicle_id',
                    'Cadastre os dados do seu carro em Configurações → Dados da conta antes de oferecer carona.'
                );
            }

            if ($this->boolean('women_only') && ! $user->canUseWomenOnlyFilter()) {
                $validator->errors()->add(
                    'women_only',
                    'A opção "Apenas mulheres" está disponível apenas para usuárias e pessoas que não se identificam como homem.'
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $minDetour = (int) config('wego.detour.min_km', 0);
        $maxDetour = (int) config('wego.detour.max_km', 50);

        return [
            'title.required' => 'Informe um nome para a rotina.',
            'title.string' => 'O nome da rotina deve ser um texto válido.',
            'title.min' => 'O nome da rotina deve ter pelo menos :min caracteres.',
            'title.max' => 'O nome da rotina pode ter no máximo :max caracteres.',
            'role_in_routine.required' => 'Selecione se você vai oferecer carona ou buscar carona.',
            'role_in_routine.enum' => 'Selecione um papel válido para esta rotina.',
            'vehicle_id.integer' => 'O veículo selecionado é inválido.',
            'vehicle_id.exists' => 'O veículo selecionado não pertence à sua conta.',
            'origin_label.required' => 'Informe o endereço ou referência de origem.',
            'origin_label.min' => 'A referência de origem deve ter pelo menos :min caracteres.',
            'origin_label.max' => 'A referência de origem pode ter no máximo :max caracteres.',
            'origin_lat.required' => 'Selecione o ponto de origem no mapa.',
            'origin_lat.numeric' => 'A latitude de origem deve ser um número válido.',
            'origin_lat.between' => 'A latitude de origem deve estar entre -90 e 90.',
            'origin_lng.required' => 'Selecione o ponto de origem no mapa.',
            'origin_lng.numeric' => 'A longitude de origem deve ser um número válido.',
            'origin_lng.between' => 'A longitude de origem deve estar entre -180 e 180.',
            'destination_label.required' => 'Informe o endereço ou referência de destino.',
            'destination_label.min' => 'O destino deve ter pelo menos :min caracteres.',
            'destination_label.max' => 'O destino pode ter no máximo :max caracteres.',
            'destination_lat.required' => 'Selecione o ponto de destino no mapa.',
            'destination_lat.numeric' => 'A latitude de destino deve ser um número válido.',
            'destination_lat.between' => 'A latitude de destino deve estar entre -90 e 90.',
            'destination_lng.required' => 'Selecione o ponto de destino no mapa.',
            'destination_lng.numeric' => 'A longitude de destino deve ser um número válido.',
            'destination_lng.between' => 'A longitude de destino deve estar entre -180 e 180.',
            'days_of_week.required' => 'Selecione pelo menos um dia da semana.',
            'days_of_week.array' => 'Os dias da semana informados são inválidos.',
            'days_of_week.min' => 'Selecione pelo menos :min dia da semana.',
            'days_of_week.max' => 'Você pode selecionar no máximo :max dias da semana.',
            'days_of_week.*.required' => 'Informe dias da semana válidos.',
            'days_of_week.*.distinct' => 'Não repita dias da semana.',
            'days_of_week.*.enum' => 'Um dos dias da semana selecionados é inválido.',
            'departure_time.required' => 'Informe o horário de saída.',
            'departure_time.date_format' => 'Informe o horário de saída no formato HH:MM.',
            'time_tolerance_minutes.required' => 'Informe a tolerância de horário em minutos.',
            'time_tolerance_minutes.integer' => 'A tolerância de horário deve ser um número inteiro em minutos.',
            'time_tolerance_minutes.min' => 'A tolerância de horário deve ser de no mínimo :min minutos.',
            'time_tolerance_minutes.max' => 'A tolerância de horário máxima permitida é de :max minutos.',
            'detour_radius_km.required' => 'Informe o raio máximo de desvio aceito para esta carona.',
            'detour_radius_km.numeric' => 'Informe um número válido em quilômetros para o raio de desvio.',
            'detour_radius_km.min' => "O raio de desvio deve ser de no mínimo {$minDetour} km.",
            'detour_radius_km.max' => "O raio de desvio máximo permitido é de {$maxDetour} km.",
            'seats.required' => 'Informe a quantidade de vagas.',
            'seats.integer' => 'A quantidade de vagas deve ser um número inteiro.',
            'seats.min' => 'Informe pelo menos :min vaga.',
            'seats.max' => 'O limite máximo permitido é de :max vagas.',
            'is_active.boolean' => 'O status da rotina deve ser ativo ou pausado.',
            'women_only.boolean' => 'A preferência "Apenas mulheres" deve ser verdadeiro ou falso.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'nome da rotina',
            'role_in_routine' => 'tipo de rotina',
            'vehicle_id' => 'veículo',
            'origin_label' => 'referência de origem',
            'origin_lat' => 'latitude de origem',
            'origin_lng' => 'longitude de origem',
            'destination_label' => 'destino',
            'destination_lat' => 'latitude de destino',
            'destination_lng' => 'longitude de destino',
            'days_of_week' => 'dias da semana',
            'departure_time' => 'horário de saída',
            'time_tolerance_minutes' => 'tolerância de horário',
            'detour_radius_km' => 'raio de desvio',
            'seats' => 'vagas',
            'is_active' => 'status da rotina',
            'women_only' => 'apenas mulheres',
        ];
    }
}
