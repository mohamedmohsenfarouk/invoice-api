<?php

namespace App\Services;

use App\Contracts\ContractRepositoryInterface;
use App\Contracts\InvoiceRepositoryInterface;
use App\Contracts\PaymentRepositoryInterface;
use App\DTOs\CreateInvoiceDTO;
use App\DTOs\RecordPaymentDTO;
use App\Enums\InvoiceStatus;
use App\Exceptions\ContractNotActiveException;
use App\Exceptions\InsufficientBalanceException;
use App\Models\Invoice;
use App\Models\Payment;
use App\Tax\TaxService;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function __construct(
        private ContractRepositoryInterface $contractRepo,
        private InvoiceRepositoryInterface $invoiceRepo,
        private PaymentRepositoryInterface $paymentRepo,
        private TaxService $taxService,
    ) {}

    public function createInvoice(CreateInvoiceDTO $dto): Invoice
    {
        return DB::transaction(function () use ($dto) {
            $contract = $this->contractRepo->getByIdAndTenant($dto->contract_id, $dto->tenant_id);
            if (! $contract) {
                abort(404, 'Contract not found.');
            }
            if ($contract->status->value !== 'active') {
                throw new ContractNotActiveException();
            }

            $subtotal = (float) $contract->rent_amount;
            $taxAmount = $this->taxService->calculateTotalTax($subtotal);
            $total = round($subtotal + $taxAmount, 2);

            $yearMonth = now()->format('Ym');
            $sequence = $this->invoiceRepo->getNextSequenceForTenantAndMonth($dto->tenant_id, $yearMonth);
            $tenantPart = str_pad((string) $dto->tenant_id, 3, '0', STR_PAD_LEFT);
            $sequencePart = str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
            $invoiceNumber = "INV-{$tenantPart}-{$yearMonth}-{$sequencePart}";

            return $this->invoiceRepo->create([
                'contract_id' => $dto->contract_id,
                'tenant_id' => $dto->tenant_id,
                'invoice_number' => $invoiceNumber,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'status' => InvoiceStatus::Pending,
                'due_date' => $dto->due_date,
                'paid_at' => null,
            ]);
        });
    }

    public function recordPayment(RecordPaymentDTO $dto): Payment
    {
        return DB::transaction(function () use ($dto) {
            $invoice = $this->invoiceRepo->findById($dto->invoice_id);
            if (! $invoice) {
                abort(404, 'Invoice not found.');
            }
            if ($invoice->status === InvoiceStatus::Cancelled) {
                abort(422, 'Cannot record payment on a cancelled invoice.');
            }

            $totalPaid = $this->paymentRepo->getTotalPaidForInvoice($invoice->id);
            $remaining = (float) $invoice->total - $totalPaid;
            if ($dto->amount > $remaining) {
                throw new InsufficientBalanceException();
            }

            $payment = $this->paymentRepo->create([
                'invoice_id' => $dto->invoice_id,
                'amount' => $dto->amount,
                'payment_method' => $dto->payment_method,
                'reference_number' => $dto->reference_number,
                'paid_at' => now(),
            ]);

            $newTotalPaid = $totalPaid + $dto->amount;
            $status = $newTotalPaid >= (float) $invoice->total
                ? InvoiceStatus::Paid
                : InvoiceStatus::PartiallyPaid;
            $paidAt = $status === InvoiceStatus::Paid ? now() : null;

            $this->invoiceRepo->update($invoice, [
                'status' => $status,
                'paid_at' => $paidAt,
            ]);

            return $payment;
        });
    }

    public function getContractSummary(int $contractId): array
    {
        $contract = $this->contractRepo->findById($contractId);
        if (! $contract) {
            abort(404, 'Contract not found.');
        }

        $invoices = $this->invoiceRepo->getByContractId($contractId);
        $totalInvoiced = $invoices->sum('total');
        $totalPaid = 0.0;
        foreach ($invoices as $invoice) {
            $totalPaid += $this->paymentRepo->getTotalPaidForInvoice($invoice->id);
        }
        $outstandingBalance = $totalInvoiced - $totalPaid;
        $latestInvoice = $invoices->sortByDesc('due_date')->first();

        return [
            'contract_id' => $contract->id,
            'total_invoiced' => round($totalInvoiced, 2),
            'total_paid' => round($totalPaid, 2),
            'outstanding_balance' => round($outstandingBalance, 2),
            'invoices_count' => $invoices->count(),
            'latest_invoice_date' => $latestInvoice?->due_date?->format('Y-m-d'),
        ];
    }
}
