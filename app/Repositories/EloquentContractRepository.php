<?php

namespace App\Repositories;

use App\Contracts\ContractRepositoryInterface;
use App\Models\Contract;

class EloquentContractRepository implements ContractRepositoryInterface
{
    public function findById(int $id): ?Contract
    {
        return Contract::find($id);
    }

    public function getByIdAndTenant(int $id, int $tenantId): ?Contract
    {
        return Contract::where('id', $id)->where('tenant_id', $tenantId)->first();
    }
}
