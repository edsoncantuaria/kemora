<?php

namespace Tests\Unit\Domain\ServiceContract;

use App\Domain\ServiceContract\ServicePaymentPlan;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ServicePaymentPlanTest extends TestCase
{
    private CarbonImmutable $firstDue;

    protected function setUp(): void
    {
        parent::setUp();
        $this->firstDue = CarbonImmutable::create(2026, 7, 10);
    }

    public function test_avista_is_single_payment(): void
    {
        $schedule = ServicePaymentPlan::schedule(300000, 'avista', 1, $this->firstDue);

        $this->assertCount(1, $schedule);
        $this->assertSame(300000, $schedule[0]['amount_cents']);
        $this->assertSame('2026-07-10', $schedule[0]['due_on']->toDateString());
    }

    public function test_metade_entry_plus_monthly_rest(): void
    {
        $schedule = ServicePaymentPlan::schedule(300000, 'metade', 3, $this->firstDue);

        $this->assertCount(4, $schedule);
        $this->assertSame('Entrada (metade)', $schedule[0]['label']);
        $this->assertSame(150000, $schedule[0]['amount_cents']);
        $this->assertSame([50000, 50000, 50000], array_column(array_slice($schedule, 1), 'amount_cents'));
        $this->assertSame('2026-08-10', $schedule[1]['due_on']->toDateString());
        $this->assertSame('2026-10-10', $schedule[3]['due_on']->toDateString());
        $this->assertSame(300000, array_sum(array_column($schedule, 'amount_cents')));
    }

    public function test_metade_with_odd_cents_closes_total(): void
    {
        $schedule = ServicePaymentPlan::schedule(100001, 'metade', 3, $this->firstDue);

        $this->assertSame(100001, array_sum(array_column($schedule, 'amount_cents')));
        $this->assertSame(50001, $schedule[0]['amount_cents']);
    }

    public function test_parcelado_splits_with_remainder_first(): void
    {
        $schedule = ServicePaymentPlan::schedule(100000, 'parcelado', 3, $this->firstDue);

        $this->assertSame([33334, 33333, 33333], array_column($schedule, 'amount_cents'));
        $this->assertSame('Parcela 1 de 3', $schedule[0]['label']);
    }

    public function test_invalid_combinations_throw(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ServicePaymentPlan::schedule(100000, 'parcelado', 1, $this->firstDue);
    }

    public function test_unknown_mode_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ServicePaymentPlan::schedule(100000, 'boleto', 3, $this->firstDue);
    }
}
