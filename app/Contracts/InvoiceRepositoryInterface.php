<?php

namespace App\Contracts;

use App\Models\Invoice;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface InvoiceRepositoryInterface
{
    public function create(array $data): Invoice;

    public function findById(int $id): ?Invoice;

    public function getByIdAndTenant(int $id, int $tenantId): ?Invoice;

    /**
     * @return Collection<int, Invoice>|LengthAwarePaginator
     */
    public function getByContractId(int $contractId, array $filters = [], bool $paginate = false): Collection|LengthAwarePaginator;

    public function getNextSequenceForTenantAndMonth(int $tenantId, string $yearMonth): int;

    public function update(Invoice $invoice, array $data): Invoice;
}
