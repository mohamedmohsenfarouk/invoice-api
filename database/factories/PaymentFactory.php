<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'amount' => fake()->randomFloat(2, 100, 2000),
            'payment_method' => fake()->randomElement(PaymentMethod::cases()),
            'reference_number' => fake()->optional(0.7)->numerify('REF-########'),
            'paid_at' => now(),
        ];
    }
}
