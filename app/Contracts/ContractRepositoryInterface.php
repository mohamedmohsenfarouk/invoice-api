<?php

namespace App\Contracts;

use App\Models\Contract;

interface ContractRepositoryInterface
{
    public function findById(int $id): ?Contract;

    public function getByIdAndTenant(int $id, int $tenantId): ?Contract;
}
