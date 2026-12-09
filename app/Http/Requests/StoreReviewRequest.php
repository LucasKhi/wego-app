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
            'tags' => ['nullable', 'array', 'max:6'],
            'tags.*' => ['string', 'max:40'],
            'redirect_home' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ride_trip_id.required' => 'Selecione a viagem que deseja avaliar.',
            'ride_trip_id.exists' => 'A viagem informada não foi encontrada.',
            'rating.required' => 'Selecione uma nota de 1 a 5 estrelas.',
            'rating.integer' => 'A nota da avaliação deve ser um número inteiro.',
            'rating.min' => 'A nota mínima permitida é 1 estrela.',
            'rating.max' => 'A nota máxima permitida é 5 estrelas.',
            'comment.string' => 'O comentário deve ser um texto válido.',
            'comment.max' => 'O comentário pode ter no máximo 600 caracteres.',
            'tags.array' => 'Os destaques da avaliação devem ser enviados em lista.',
            'tags.max' => 'Selecione no máximo 6 destaques para a avaliação.',
            'tags.*.string' => 'Cada destaque deve ser um texto válido.',
            'tags.*.max' => 'Cada destaque pode ter no máximo 40 caracteres.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'ride_trip_id' => 'viagem',
            'rating' => 'avaliação',
            'comment' => 'comentário',
            'tags' => 'destaques',
            'tags.*' => 'destaque',
        ];
    }
}
