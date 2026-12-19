<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\IdentityDocumentType;
use App\Enums\PassengerType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validation commune aux réservations en ligne et en agence.
 */
class StoreBookingRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'departure_id' => ['required', 'integer', 'exists:departures,id'],
            'customer.phone' => ['required', 'string', 'regex:/^\+?[0-9 ]{8,20}$/'],
            'customer.first_name' => ['required', 'string', 'max:100'],
            'customer.last_name' => ['required', 'string', 'max:100'],
            'customer.email' => ['nullable', 'email', 'max:255'],
            'passengers' => ['required', 'array', 'min:1', 'max:'.(int) config('booking.max_passengers_per_booking')],
            'passengers.*.first_name' => ['required', 'string', 'max:100'],
            'passengers.*.last_name' => ['required', 'string', 'max:100'],
            'passengers.*.phone' => ['nullable', 'string', 'regex:/^\+?[0-9 ]{8,20}$/'],
            // Pièce d'identité obligatoire pour les adultes, facultative pour les enfants et les bébés.
            'passengers.*.id_type' => ['nullable', 'required_unless:passengers.*.type,child,infant', Rule::enum(IdentityDocumentType::class)],
            'passengers.*.id_number' => ['nullable', 'required_unless:passengers.*.type,child,infant', 'string', 'max:50'],
            'passengers.*.type' => ['nullable', Rule::enum(PassengerType::class)],
            'passengers.*.seat_number' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer.phone.regex' => 'Le numéro de téléphone n\'est pas valide.',
            'passengers.*.phone.regex' => 'Le numéro de téléphone du passager n\'est pas valide.',
            'passengers.*.id_type.required_unless' => 'La pièce d\'identité (CNI ou passeport) est obligatoire pour chaque adulte.',
            'passengers.*.id_number.required_unless' => 'Le numéro de la pièce d\'identité est obligatoire pour chaque adulte.',
            'passengers.*.id_type.enum' => 'Pièce d\'identité acceptée : CNI ou passeport.',
            'passengers.max' => 'Une réservation est limitée à :max passagers.',
        ];
    }

    /**
     * Chaque bébé voyage sur les genoux d'un adulte de la même réservation.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $types = array_column($this->passengers(), 'type');
                $infants = count(array_keys($types, PassengerType::Infant->value, true));
                $children = count(array_keys($types, PassengerType::Child->value, true));

                if ($infants > count($types) - $infants - $children) {
                    $validator->errors()->add('passengers', 'Chaque bébé doit être accompagné d\'un adulte dans la même réservation.');
                }
            },
        ];
    }

    /**
     * Téléphone normalisé (sans espaces) pour identifier le voyageur de façon unique.
     *
     * @return array{phone: string, first_name: string, last_name: string, email: string|null}
     */
    public function customerData(): array
    {
        return [
            'phone' => str_replace(' ', '', $this->string('customer.phone')->toString()),
            'first_name' => $this->string('customer.first_name')->trim()->toString(),
            'last_name' => $this->string('customer.last_name')->trim()->toString(),
            'email' => $this->input('customer.email'),
        ];
    }

    /**
     * @return list<array{first_name: string, last_name: string, phone: string|null, id_type: string|null, id_number: string|null, type: string|null, seat_number: int|null}>
     */
    public function passengers(): array
    {
        /** @var list<array<string, mixed>> $passengers */
        $passengers = array_values($this->input('passengers', []));

        return array_map(fn (array $passenger): array => [
            'first_name' => trim((string) $passenger['first_name']),
            'last_name' => trim((string) $passenger['last_name']),
            'phone' => isset($passenger['phone']) ? str_replace(' ', '', (string) $passenger['phone']) : null,
            'id_type' => isset($passenger['id_type']) ? (string) $passenger['id_type'] : null,
            'id_number' => isset($passenger['id_number']) ? (string) $passenger['id_number'] : null,
            'type' => isset($passenger['type']) ? (string) $passenger['type'] : null,
            'seat_number' => isset($passenger['seat_number']) ? (int) $passenger['seat_number'] : null,
        ], $passengers);
    }
}
