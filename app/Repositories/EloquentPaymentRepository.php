<?php

namespace App\Repositories;

use App\Contracts\PaymentRepositoryInterface;
use App\Models\Payment;

class EloquentPaymentRepository implements PaymentRepositoryInterface
{
    public function create(array $data): Payment
    {
        return Payment::create($data);
    }

    public function getTotalPaidForInvoice(int $invoiceId): float
    {
        return (float) Payment::where('invoice_id', $invoiceId)->sum('amount');
    }
}
