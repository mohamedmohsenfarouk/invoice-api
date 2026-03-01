<?php

namespace App\Providers;

use App\Contracts\ContractRepositoryInterface;
use App\Contracts\InvoiceRepositoryInterface;
use App\Contracts\PaymentRepositoryInterface;
use App\Repositories\EloquentContractRepository;
use App\Repositories\EloquentInvoiceRepository;
use App\Repositories\EloquentPaymentRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ContractRepositoryInterface::class, EloquentContractRepository::class);
        $this->app->bind(InvoiceRepositoryInterface::class, EloquentInvoiceRepository::class);
        $this->app->bind(PaymentRepositoryInterface::class, EloquentPaymentRepository::class);
    }
}
