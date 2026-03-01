<?php

namespace App\Providers;

use App\Tax\MunicipalFeeTaxCalculator;
use App\Tax\TaxService;
use App\Tax\VatTaxCalculator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TaxService::class, function ($app) {
            return new TaxService([
                $app->make(VatTaxCalculator::class),
                $app->make(MunicipalFeeTaxCalculator::class),
            ]);
        });
    }

    public function boot(): void
    {
        //
    }
}
