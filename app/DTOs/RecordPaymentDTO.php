<?php

namespace App\DTOs;

use App\Enums\PaymentMethod;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Invoice;

readonly class RecordPaymentDTO
{
    public function __construct(
        public int $invoice_id,
        public float $amount,
        public PaymentMethod $payment_method,
        public ?string $reference_number,
    ) {}

    public static function fromRequest(StorePaymentRequest $request, Invoice $invoice): self
    {
        $paymentMethod = $request->validated('payment_method');
        if (is_string($paymentMethod)) {
            $paymentMethod = PaymentMethod::from($paymentMethod);
        }

        return new self(
            invoice_id: $invoice->id,
            amount: (float) $request->validated('amount'),
            payment_method: $paymentMethod,
            reference_number: $request->validated('reference_number'),
        );
    }
}
