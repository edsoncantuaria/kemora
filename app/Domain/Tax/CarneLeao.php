<?php

namespace App\Domain\Tax;

class CarneLeao
{
    public const RATE = 0.275;

    public const DEDUCTION_CENTS = 89600;

    /**
     * Estimativa simplificada de carnê-leão mensal (faixa 27,5% com parcela a deduzir R$ 896,00).
     * Não substitui cálculo oficial nem declaração de IR.
     *
     * @return array{revenue_cents: int, deductible_cents: int, base_cents: int, estimated_tax_cents: int}
     */
    public static function estimate(int $revenueCents, int $deductibleCents): array
    {
        $revenue = max(0, $revenueCents);
        $deductible = max(0, $deductibleCents);
        $base = max(0, $revenue - $deductible);

        if ($base <= 0) {
            return [
                'revenue_cents' => $revenue,
                'deductible_cents' => $deductible,
                'base_cents' => 0,
                'estimated_tax_cents' => 0,
            ];
        }

        $grossTax = (int) round($base * self::RATE);
        $tax = max(0, $grossTax - self::DEDUCTION_CENTS);

        return [
            'revenue_cents' => $revenue,
            'deductible_cents' => $deductible,
            'base_cents' => $base,
            'estimated_tax_cents' => $tax,
        ];
    }
}
