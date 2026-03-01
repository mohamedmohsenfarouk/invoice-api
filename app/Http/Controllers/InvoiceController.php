<?php

namespace App\Http\Controllers;

use App\Contracts\ContractRepositoryInterface;
use App\Contracts\InvoiceRepositoryInterface;
use App\DTOs\CreateInvoiceDTO;
use App\DTOs\RecordPaymentDTO;
use App\Http\Requests\ListInvoicesRequest;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Resources\ContractSummaryResource;
use App\Http\Resources\InvoiceResource;
use App\Http\Resources\PaymentResource;
use App\Models\Contract;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Http\JsonResponse;

class InvoiceController extends Controller
{
    public function __construct(
        private InvoiceService $invoiceService,
        private ContractRepositoryInterface $contractRepo,
        private InvoiceRepositoryInterface $invoiceRepo,
    ) {}

    public function store(StoreInvoiceRequest $request, Contract $contract): JsonResponse
    {
        $this->authorize('create', [Invoice::class, $contract]);
        $dto = CreateInvoiceDTO::fromRequest($request, $contract);
        $invoice = $this->invoiceService->createInvoice($dto);

        return InvoiceResource::make($invoice)
            ->response()
            ->setStatusCode(201);
    }

    public function index(ListInvoicesRequest $request, Contract $contract): \Illuminate\Http\Resources\Json\AnonymousResourceCollection
    {
        $this->authorize('view', $contract);
        $filters = $request->validated();
        $paginate = $request->boolean('paginate', false);
        $invoices = $this->invoiceRepo->getByContractId($contract->id, $filters, $paginate);

        return InvoiceResource::collection($invoices);
    }

    public function show(Invoice $invoice): InvoiceResource
    {
        $this->authorize('view', $invoice);
        $invoice->load(['contract', 'payments']);

        return InvoiceResource::make($invoice);
    }

    public function storePayment(StorePaymentRequest $request, Invoice $invoice): JsonResponse
    {
        $this->authorize('recordPayment', $invoice);
        $dto = RecordPaymentDTO::fromRequest($request, $invoice);
        $payment = $this->invoiceService->recordPayment($dto);

        return PaymentResource::make($payment)
            ->response()
            ->setStatusCode(201);
    }

    public function summary(Contract $contract): ContractSummaryResource
    {
        $this->authorize('view', $contract);
        $summary = $this->invoiceService->getContractSummary($contract->id);

        return ContractSummaryResource::make($summary);
    }
}
