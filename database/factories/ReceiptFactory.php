<?php

namespace Database\Factories;

use App\Models\Competency;
use App\Models\Receipt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Receipt>
 */
class ReceiptFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $numberInt = fake()->unique()->numberBetween(1, 99999);

        return [
            'user_id' => User::factory(),
            'competency_id' => Competency::factory(),
            'number' => 'KM-'.str_pad((string) $numberInt, 6, '0', STR_PAD_LEFT),
            'number_int' => $numberInt,
            'landlord_name' => fake()->name(),
            'landlord_cpf' => null,
            'landlord_city' => fake()->city(),
            'tenant_name' => fake()->name(),
            'tenant_document' => null,
            'property_nickname' => 'Casa 1',
            'property_address' => fake()->streetAddress(),
            'property_city_state' => fake()->city().'/SP',
            'reference_month' => now()->startOfMonth()->toDateString(),
            'period_label' => now()->locale('pt_BR')->translatedFormat('F/Y'),
            'amount_cents' => 150000,
            'amount_words' => 'mil e quinhentos reais',
            'received_on' => now()->toDateString(),
            'payment_method' => 'pix',
            'issued_on' => now()->toDateString(),
            'issued_place' => fake()->city(),
            'cancelled_at' => null,
            'cancel_reason' => null,
            'reprint_count' => 0,
        ];
    }
}
