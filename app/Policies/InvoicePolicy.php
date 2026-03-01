<?php

namespace App\Policies;

use App\Enums\InvoiceStatus;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function create(User $user, Contract $contract): bool
    {
        return (int) $contract->tenant_id === (int) $user->tenant_id;
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return (int) $invoice->tenant_id === (int) $user->tenant_id;
    }

    public function recordPayment(User $user, Invoice $invoice): bool
    {
        if ($invoice->status === InvoiceStatus::Cancelled) {
            return false;
        }

        return (int) $invoice->tenant_id === (int) $user->tenant_id;
    }
}
