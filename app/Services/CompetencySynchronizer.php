<?php

namespace App\Services;

use App\Domain\Rent\Competencies;
use App\Models\Competency;
use App\Models\Contract;
use Carbon\CarbonImmutable;

class CompetencySynchronizer
{
    public function sync(Contract $contract, CarbonImmutable $throughMonth): void
    {
        $items = Competencies::forContract(
            startsOn: CarbonImmutable::parse($contract->starts_on),
            endsOn: $contract->ends_on ? CarbonImmutable::parse($contract->ends_on) : null,
            dueDay: (int) $contract->due_day,
            monthlyRentCents: (int) $contract->monthly_rent_cents,
            throughMonth: $throughMonth,
        );

        $scheduledFrom = $contract->scheduled_from_month
            ? CarbonImmutable::parse($contract->scheduled_from_month)->startOfMonth()
            : null;
        $scheduledCents = $contract->scheduled_adjustment_cents;

        foreach ($items as $item) {
            $appliesScheduled = $scheduledFrom !== null
                && $scheduledCents !== null
                && $scheduledCents > 0
                && $item['reference_month']->greaterThanOrEqualTo($scheduledFrom);

            $effectiveAmount = $appliesScheduled ? (int) $scheduledCents : $item['amount_cents'];

            /** @var Competency|null $existing */
            $existing = $contract->competencies()
                ->whereDate('reference_month', $item['reference_month']->toDateString())
                ->first();

            if ($existing !== null) {
                if (
                    $appliesScheduled
                    && $existing->received_at === null
                    && ! $existing->manually_adjusted
                    && $existing->amount_cents !== $effectiveAmount
                ) {
                    $existing->update(['amount_cents' => $effectiveAmount]);
                }

                continue;
            }

            $contract->competencies()->create([
                'reference_month' => $item['reference_month']->toDateString(),
                'due_on' => $item['due_on']->toDateString(),
                'amount_cents' => $effectiveAmount,
            ]);
        }
    }
}
