<?php

namespace Database\Seeders;

use App\Enums\ContractStatus;
use App\Models\Contract;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'tenant_id' => 1,
        ]);

        Contract::withoutGlobalScopes()->create([
            'tenant_id' => 1,
            'unit_name' => 'Unit 101',
            'customer_name' => 'John Doe',
            'rent_amount' => 1500.00,
            'start_date' => now(),
            'end_date' => now()->addYear(),
            'status' => ContractStatus::Active,
        ]);
    }
}
