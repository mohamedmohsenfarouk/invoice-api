<?php

namespace Database\Factories;

use App\Enums\ContractStatus;
use App\Models\Contract;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContractFactory extends Factory
{
    protected $model = Contract::class;

    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('-1 year', 'now');
        $endDate = (clone $startDate)->modify('+1 year');

        return [
            'tenant_id' => 1,
            'unit_name' => 'Unit ' . fake()->buildingNumber(),
            'customer_name' => fake()->name(),
            'rent_amount' => fake()->randomFloat(2, 500, 5000),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => ContractStatus::Active,
        ];
    }
}
