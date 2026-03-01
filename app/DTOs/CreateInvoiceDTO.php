<?php

namespace App\DTOs;

use App\Http\Requests\StoreInvoiceRequest;
use App\Models\Contract;

readonly class CreateInvoiceDTO
{
    public function __construct(
        public int $contract_id,
        public string $due_date,
        public int $tenant_id,
    ) {}

    public static function fromRequest(StoreInvoiceRequest $request, Contract $contract): self
    {
        return new self(
            contract_id: $contract->id,
            due_date: $request->validated('due_date'),
            tenant_id: $request->user()->tenant_id,
        );
    }
}
