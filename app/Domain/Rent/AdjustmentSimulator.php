<?php

namespace App\Domain\Rent;

class AdjustmentSimulator
{
    /**
     * Índices de referência (acumulado 12m até nov/2026 — valores de referência editáveis).
     *
     * @return array<string, array{code: string, name: string, rate: float, ref: string}>
     */
    public static function referenceIndices(): array
    {
        return [
            'IPCA' => ['code' => 'IPCA', 'name' => 'IPCA (IBGE)', 'rate' => 4.68, 'ref' => 'acum. 12m até nov/2026'],
            'IGPM' => ['code' => 'IGPM', 'name' => 'IGP-M (FGV)', 'rate' => 6.12, 'ref' => 'acum. 12m até nov/2026'],
            'INPC' => ['code' => 'INPC', 'name' => 'INPC (IBGE)', 'rate' => 4.85, 'ref' => 'acum. 12m até nov/2026'],
        ];
    }

    /**
     * @return list<string>
     */
    public static function validIndexes(): array
    {
        return ['IPCA', 'IGPM', 'INPC', 'FIXO'];
    }

    /**
     * @return array{current_cents: int, new_cents: int, diff_cents: int, rate: float, index: string}
     */
    public static function simulate(int $currentRentCents, string $index, ?float $rate = null, ?int $fixedCents = null): array
    {
        $upper = strtoupper($index);

        if ($upper === 'FIXO') {
            $newCents = max(0, (int) $fixedCents);
            $diff = $newCents - $currentRentCents;
            $computedRate = $currentRentCents > 0 ? round(($diff / $currentRentCents) * 100, 2) : 0.0;

            return [
                'current_cents' => $currentRentCents,
                'new_cents' => $newCents,
                'diff_cents' => $diff,
                'rate' => $computedRate,
                'index' => 'FIXO',
            ];
        }

        $indices = self::referenceIndices();
        $effectiveRate = $rate ?? ($indices[$upper]['rate'] ?? 0.0);
        $newCents = (int) round($currentRentCents * (1 + ($effectiveRate / 100)));
        $diff = $newCents - $currentRentCents;

        return [
            'current_cents' => $currentRentCents,
            'new_cents' => $newCents,
            'diff_cents' => $diff,
            'rate' => round($effectiveRate, 2),
            'index' => $upper,
        ];
    }
}
