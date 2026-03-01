<?php

namespace App\Tax;

class TaxService
{
    public function __construct(
        private array $calculators
    ) {}

    public function calculateTotalTax(float $amount): float
    {
        $total = 0.0;
        foreach ($this->calculators as $calculator) {
            if ($calculator instanceof TaxCalculatorInterface) {
                $total += $calculator->calculate($amount);
            }
        }
        return round($total, 2);
    }
}
