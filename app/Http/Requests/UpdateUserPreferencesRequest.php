<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'notify_rides' => ['required', 'boolean'],
            'quiet_weekends' => ['required', 'boolean'],
            'hide_photo_until_confirmed' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'notify_rides.required' => 'Informe a preferência de notificações de carona.',
            'notify_rides.boolean' => 'A preferência de notificações de carona é inválida.',
            'quiet_weekends.required' => 'Informe a preferência de modo silencioso no fim de semana.',
            'quiet_weekends.boolean' => 'A preferência de modo silencioso no fim de semana é inválida.',
            'hide_photo_until_confirmed.required' => 'Informe a preferência de privacidade da foto.',
            'hide_photo_until_confirmed.boolean' => 'A preferência de privacidade da foto é inválida.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'notify_rides' => 'notificações de carona',
            'quiet_weekends' => 'modo silencioso no fim de semana',
            'hide_photo_until_confirmed' => 'ocultar foto até confirmação',
        ];
    }
}
