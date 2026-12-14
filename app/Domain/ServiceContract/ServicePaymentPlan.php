<?php

namespace App\Domain\ServiceContract;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Plano de pagamento do contrato de prestação de serviços.
 *
 * - "avista": valor integral em um vencimento.
 * - "metade": metade na entrada e o restante em N parcelas mensais.
 * - "parcelado": valor total em N parcelas mensais.
 *
 * Centavos de resto vão para as primeiras parcelas; a soma fecha o total.
 */
final class ServicePaymentPlan
{
    public const AVISTA = 'avista';

    public const METADE = 'metade';

    public const PARCELADO = 'parcelado';

    /** @return array<string, string> */
    public static function modes(): array
    {
        return [
            self::AVISTA => 'À vista',
            self::METADE => 'Metade na entrada + parcelas',
            self::PARCELADO => 'Parcelado',
        ];
    }

    /**
     * @return list<array{label: string, due_on: CarbonImmutable, amount_cents: int}>
     */
    public static function schedule(
        int $amountCents,
        string $mode,
        int $installments,
        CarbonImmutable $firstDueOn,
    ): array {
        if ($amountCents <= 0) {
            throw new InvalidArgumentException('O valor do contrato deve ser maior que zero.');
        }

        return match ($mode) {
            self::AVISTA => [[
                'label' => 'Pagamento único',
                'due_on' => $firstDueOn,
                'amount_cents' => $amountCents,
            ]],
            self::METADE => self::halfSchedule($amountCents, $installments, $firstDueOn),
            self::PARCELADO => self::installmentsSchedule($amountCents, $installments, $firstDueOn),
            default => throw new InvalidArgumentException('Forma de pagamento desconhecida.'),
        };
    }

    /**
     * @return list<array{label: string, due_on: CarbonImmutable, amount_cents: int}>
     */
    private static function halfSchedule(int $amountCents, int $installments, CarbonImmutable $firstDueOn): array
    {
        if ($installments < 1 || $installments > 24) {
            throw new InvalidArgumentException('O restante deve ter de 1 a 24 parcelas.');
        }

        $entry = intdiv($amountCents + 1, 2);
        $rest = $amountCents - $entry;

        $schedule = [[
            'label' => 'Entrada (metade)',
            'due_on' => $firstDueOn,
            'amount_cents' => $entry,
        ]];

        foreach (self::split($rest, $installments) as $index => $cents) {
            $schedule[] = [
                'label' => 'Parcela '.($index + 1).' de '.$installments.' (restante)',
                'due_on' => $firstDueOn->addMonthsNoOverflow($index + 1),
                'amount_cents' => $cents,
            ];
        }

        return $schedule;
    }

    /**
     * @return list<array{label: string, due_on: CarbonImmutable, amount_cents: int}>
     */
    private static function installmentsSchedule(int $amountCents, int $installments, CarbonImmutable $firstDueOn): array
    {
        if ($installments < 2 || $installments > 24) {
            throw new InvalidArgumentException('O parcelamento deve ter de 2 a 24 parcelas.');
        }

        $schedule = [];
        foreach (self::split($amountCents, $installments) as $index => $cents) {
            $schedule[] = [
                'label' => 'Parcela '.($index + 1).' de '.$installments,
                'due_on' => $firstDueOn->addMonthsNoOverflow($index),
                'amount_cents' => $cents,
            ];
        }

        return $schedule;
    }

    /** @return list<int> */
    private static function split(int $totalCents, int $parts): array
    {
        $base = intdiv($totalCents, $parts);
        $remainder = $totalCents - ($base * $parts);

        $values = [];
        for ($i = 0; $i < $parts; $i++) {
            $values[] = $base + ($i < $remainder ? 1 : 0);
        }

        return $values;
    }
}
