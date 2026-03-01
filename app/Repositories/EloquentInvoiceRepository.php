<?php

namespace App\Repositories;

use App\Contracts\InvoiceRepositoryInterface;
use App\Models\Invoice;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class EloquentInvoiceRepository implements InvoiceRepositoryInterface
{
    public function create(array $data): Invoice
    {
        return Invoice::create($data);
    }

    public function findById(int $id): ?Invoice
    {
        return Invoice::find($id);
    }

    public function getByIdAndTenant(int $id, int $tenantId): ?Invoice
    {
        return Invoice::where('id', $id)->where('tenant_id', $tenantId)->first();
    }

    public function getByContractId(int $contractId, array $filters = [], bool $paginate = false): Collection|LengthAwarePaginator
    {
        $query = Invoice::where('contract_id', $contractId)->with(['payments']);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['date_from'])) {
            $query->whereDate('due_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('due_date', '<=', $filters['date_to']);
        }

        $query->orderByDesc('due_date');

        return $paginate ? $query->paginate(15) : $query->get();
    }

    public function getNextSequenceForTenantAndMonth(int $tenantId, string $yearMonth): int
    {
        $tenantPart = str_pad((string) $tenantId, 3, '0', STR_PAD_LEFT);
        $pattern = "INV-{$tenantPart}-{$yearMonth}-%";

        $last = Invoice::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('invoice_number', 'like', $pattern)
            ->orderByDesc('id')
            ->first();

        if (! $last) {
            return 1;
        }

        $parts = explode('-', $last->invoice_number);
        $lastSequence = (int) end($parts);

        return $lastSequence + 1;
    }

    public function update(Invoice $invoice, array $data): Invoice
    {
        $invoice->update($data);

        return $invoice->fresh();
    }
}
