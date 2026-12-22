<?php

namespace Tests\Feature;

use App\Models\Competency;
use App\Models\Contract;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Receipt;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $competencyOverrides
     * @return array{user: User, contract: Contract, competency: Competency}
     */
    private function buildScenario(string $today, array $competencyOverrides = []): array
    {
        CarbonImmutable::setTestNow($today);

        $user = User::factory()->create(['name' => 'Locador Teste', 'city' => 'Recife']);
        $property = Property::factory()->for($user)->create(['nickname' => 'Casa 1', 'city' => 'Recife', 'state' => 'PE']);
        $contract = Contract::factory()->for($property)->create([
            'tenant_name' => 'Inquilino Teste',
            'monthly_rent_cents' => 150000,
            'due_day' => 10,
            'starts_on' => '2026-05-01',
        ]);
        $competency = Competency::factory()->for($contract)->create($competencyOverrides + [
            'reference_month' => '2026-05-01',
            'due_on' => '2026-05-10',
            'amount_cents' => 150000,
        ]);

        return ['user' => $user, 'contract' => $contract, 'competency' => $competency];
    }

    public function test_recebe_metade_registra_pagamento_parcial_e_depois_quita(): void
    {
        ['user' => $user, 'competency' => $competency] = $this->buildScenario('2026-05-10', ['due_on' => '2026-05-15']);

        $this->actingAs($user)
            ->post(route('competencies.receive', $competency), [
                'received_at' => '2026-05-10',
                'payment_method' => 'pix',
                'amount_brl' => 'R$ 750,00',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Recebimento parcial registrado.');

        $competency->refresh();
        $this->assertSame(75000, $competency->receivedCents());
        $this->assertSame(75000, $competency->remainingCents());
        $this->assertTrue($competency->isPartial());
        $this->assertSame(Competency::STATUS_PARTIAL, $competency->status(CarbonImmutable::today()));
        $this->assertNull($competency->received_at);
        $this->assertStringContainsString('PARCIAL', $competency->visualStatus(CarbonImmutable::today())['label']);

        $payment = Payment::query()->sole();
        $this->assertSame(75000, $payment->amount_cents);
        $this->assertSame(Payment::KIND_PARTIAL, $payment->kind);
        $this->assertSame('2026-05-10', CarbonImmutable::parse($payment->paid_on)->toDateString());

        // Envia o resto (sem valor → integral do saldo) e quita
        $this->actingAs($user)
            ->post(route('competencies.receive', $competency), [
                'received_at' => '2026-05-11',
                'payment_method' => 'dinheiro',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Recebimento registrado.');

        $competency->refresh();
        $this->assertTrue($competency->isPaid());
        $this->assertSame('2026-05-11', CarbonImmutable::parse($competency->received_at)->toDateString());
        $this->assertSame('dinheiro', $competency->payment_method);
        $this->assertSame(Competency::STATUS_PAID, $competency->status(CarbonImmutable::today()));
        $this->assertSame(150000, $competency->receivedCents());
        $this->assertSame(Payment::KIND_INTEGRAL, Payment::query()->latest('id')->first()?->kind);

        // Competência quitada: novo recebimento é recusado
        $this->actingAs($user)
            ->post(route('competencies.receive', $competency), [
                'received_at' => '2026-05-12',
                'payment_method' => 'pix',
            ])
            ->assertSessionHasErrors('competency');

        CarbonImmutable::setTestNow();
    }

    public function test_recusa_valor_maior_que_o_resto_e_valor_zero(): void
    {
        ['user' => $user, 'competency' => $competency] = $this->buildScenario('2026-05-10');

        $this->actingAs($user)
            ->post(route('competencies.receive', $competency), [
                'received_at' => '2026-05-10',
                'payment_method' => 'pix',
                'amount_brl' => '2.000,00',
            ])
            ->assertSessionHasErrors('amount_brl');

        $this->actingAs($user)
            ->post(route('competencies.receive', $competency), [
                'received_at' => '2026-05-10',
                'payment_method' => 'pix',
                'amount_brl' => '0,00',
            ])
            ->assertSessionHasErrors('amount_brl');

        $this->assertSame(0, Payment::query()->count());
        $competency->refresh();
        $this->assertNull($competency->received_at);
        $this->assertSame(150000, $competency->remainingCents());

        CarbonImmutable::setTestNow();
    }

    public function test_parcelar_atrasado_em_3x_cria_vencimentos_com_resto_na_ultima(): void
    {
        ['user' => $user, 'competency' => $competency] = $this->buildScenario('2026-12-08', [
            'reference_month' => '2026-11-01',
            'due_on' => '2026-11-10',
            'amount_cents' => 150001,
        ]);
        $this->assertTrue($competency->canBeInstallmented());

        $this->actingAs($user)
            ->post(route('competencies.installments.store', $competency), [
                'installments' => 3,
                'first_due_on' => '2026-12-15',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Parcelamento em 3x criado.');

        $competency->refresh();
        $payments = $competency->payments()->orderBy('installment_no')->get();
        $this->assertCount(3, $payments);
        $this->assertSame(50000, $payments[0]->amount_cents);
        $this->assertSame(50000, $payments[1]->amount_cents);
        $this->assertSame(50001, $payments[2]->amount_cents);
        $this->assertSame([1, 2, 3], $payments->pluck('installment_no')->all());
        $this->assertSame([3, 3, 3], $payments->pluck('installment_total')->all());
        $this->assertSame(1, $payments->pluck('installment_group')->unique()->count());
        $this->assertStringStartsWith('PAR-', (string) $payments[0]->installment_group);
        $this->assertSame('2026-12-15', CarbonImmutable::parse($payments[0]->due_on)->toDateString());
        $this->assertSame('2027-01-15', CarbonImmutable::parse($payments[1]->due_on)->toDateString());
        $this->assertSame('2027-02-15', CarbonImmutable::parse($payments[2]->due_on)->toDateString());
        $this->assertTrue($payments->every(fn (Payment $p) => $p->isScheduled()));

        $this->assertSame(150001, $competency->remainingCents());
        $this->assertSame(Competency::STATUS_LATE, $competency->status(CarbonImmutable::today()));
        $this->assertTrue($competency->hasActiveInstallmentPlan());
        $this->assertFalse($competency->canBeInstallmented());

        // Plano ativo: novo parcelamento é recusado
        $this->actingAs($user)
            ->post(route('competencies.installments.store', $competency), [
                'installments' => 2,
                'first_due_on' => '2026-12-15',
            ])
            ->assertSessionHasErrors('installments');

        CarbonImmutable::setTestNow();
    }

    public function test_baixar_parcela_emite_recibo_da_parcela(): void
    {
        ['user' => $user, 'competency' => $competency] = $this->buildScenario('2026-12-08', [
            'reference_month' => '2026-11-01',
            'due_on' => '2026-11-10',
        ]);

        $this->actingAs($user)->post(route('competencies.installments.store', $competency), [
            'installments' => 3,
            'first_due_on' => '2026-12-15',
        ])->assertRedirect();

        $parcela1 = $competency->payments()->where('installment_no', 1)->firstOrFail();

        $this->actingAs($user)
            ->post(route('competencies.installments.pay', [$competency, $parcela1]), [
                'received_at' => '2026-12-10',
                'payment_method' => 'pix',
                'emit_receipt' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Parcela 1/3 recebida · recibo KM-000001 emitido.');

        $parcela1->refresh();
        $this->assertTrue($parcela1->isPaid());
        $this->assertSame('pix', $parcela1->payment_method);

        $competency->refresh();
        $this->assertSame(50000, $competency->receivedCents());
        $this->assertSame(100000, $competency->remainingCents());
        $this->assertTrue($competency->isPartial());
        $this->assertNull($competency->received_at);

        $receipt = Receipt::query()->sole();
        $this->assertSame(50000, $receipt->amount_cents);
        $this->assertSame($parcela1->id, $receipt->payment_id);
        $this->assertSame('Novembro/2026 · parcela 1/3', $receipt->period_label);
        $this->assertSame('KM-000001', $receipt->number);

        $show = $this->actingAs($user)->get(route('receipts.show', $receipt));
        $show->assertOk();
        $show->assertSee('Parcela 1/3');
        $show->assertSee('Resta R$ 1.000,00 desta competência');

        // Parcela paga não pode ser baixada de novo
        $this->actingAs($user)
            ->post(route('competencies.installments.pay', [$competency, $parcela1]), [
                'received_at' => '2026-12-11',
                'payment_method' => 'pix',
            ])
            ->assertSessionHasErrors('payment');

        CarbonImmutable::setTestNow();
    }

    public function test_parcela_vencida_nao_paga_mantem_competencia_atrasada(): void
    {
        ['user' => $user, 'competency' => $competency] = $this->buildScenario('2026-12-08', [
            'reference_month' => '2026-10-01',
            'due_on' => '2026-10-10',
        ]);

        $this->actingAs($user)->post(route('competencies.installments.store', $competency), [
            'installments' => 3,
            'first_due_on' => '2026-12-01',
        ])->assertRedirect();

        $competency->refresh();
        $payments = $competency->payments()->orderBy('installment_no')->get();

        $this->assertFalse($competency->isPaid());
        $this->assertFalse($competency->isPartial());
        $this->assertSame(Competency::STATUS_LATE, $competency->status(CarbonImmutable::today()));
        $this->assertSame(150000, $competency->remainingCents());

        $this->assertTrue($payments[0]->isOverdue());
        $this->assertFalse($payments[1]->isOverdue());
        $this->assertFalse($payments[2]->isOverdue());

        CarbonImmutable::setTestNow();
    }

    public function test_cancelar_plano_mantem_parcelas_ja_pagas(): void
    {
        ['user' => $user, 'competency' => $competency] = $this->buildScenario('2026-12-08', [
            'reference_month' => '2026-11-01',
            'due_on' => '2026-11-10',
        ]);

        $this->actingAs($user)->post(route('competencies.installments.store', $competency), [
            'installments' => 3,
            'first_due_on' => '2026-12-15',
        ])->assertRedirect();

        $parcela1 = $competency->payments()->where('installment_no', 1)->firstOrFail();
        $this->actingAs($user)->post(route('competencies.installments.pay', [$competency, $parcela1]), [
            'received_at' => '2026-12-10',
            'payment_method' => 'pix',
        ])->assertRedirect();

        $this->actingAs($user)
            ->post(route('competencies.installments.cancel', $competency))
            ->assertRedirect()
            ->assertSessionHas('status', 'Parcelas em aberto canceladas. Pagamentos já confirmados foram mantidos.');

        $competency->refresh();
        $payments = $competency->payments()->get();
        $this->assertCount(1, $payments);
        $this->assertSame($parcela1->id, $payments[0]->id);
        $this->assertTrue($payments[0]->isPaid());
        $this->assertSame(50000, $competency->receivedCents());
        $this->assertSame(100000, $competency->remainingCents());
        $this->assertTrue($competency->isPartial());
        $this->assertFalse($competency->hasActiveInstallmentPlan());
        $this->assertNull($competency->received_at);

        // Sem plano ativo: novo cancelamento é recusado
        $this->actingAs($user)
            ->post(route('competencies.installments.cancel', $competency))
            ->assertSessionHasErrors('installments');

        CarbonImmutable::setTestNow();
    }

    public function test_quitar_resto_com_plano_ativo_cancela_parcelas_agendadas(): void
    {
        ['user' => $user, 'competency' => $competency] = $this->buildScenario('2026-12-08', [
            'reference_month' => '2026-11-01',
            'due_on' => '2026-11-10',
        ]);

        $this->actingAs($user)->post(route('competencies.installments.store', $competency), [
            'installments' => 3,
            'first_due_on' => '2026-12-15',
        ])->assertRedirect();

        $parcela1 = $competency->payments()->where('installment_no', 1)->firstOrFail();
        $this->actingAs($user)->post(route('competencies.installments.pay', [$competency, $parcela1]), [
            'received_at' => '2026-12-10',
            'payment_method' => 'pix',
        ])->assertRedirect();

        // Pagamento direto do saldo restante fecha a competência e remove as parcelas agendadas
        $this->actingAs($user)
            ->post(route('competencies.receive', $competency), [
                'received_at' => '2026-12-12',
                'payment_method' => 'transferencia',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Recebimento registrado.');

        $competency->refresh();
        $payments = $competency->payments()->get();
        $this->assertCount(2, $payments);
        $this->assertTrue($payments->contains(fn (Payment $p) => $p->id === $parcela1->id));
        $this->assertTrue($competency->isPaid());
        $this->assertSame('2026-12-12', CarbonImmutable::parse($competency->received_at)->toDateString());
        $this->assertFalse($competency->hasActiveInstallmentPlan());

        CarbonImmutable::setTestNow();
    }

    public function test_recebe_valor_parcial_com_plano_ativo_e_recusado(): void
    {
        ['user' => $user, 'competency' => $competency] = $this->buildScenario('2026-12-08', [
            'reference_month' => '2026-11-01',
            'due_on' => '2026-11-10',
        ]);

        $this->actingAs($user)->post(route('competencies.installments.store', $competency), [
            'installments' => 3,
            'first_due_on' => '2026-12-15',
        ])->assertRedirect();

        $this->actingAs($user)
            ->post(route('competencies.receive', $competency), [
                'received_at' => '2026-12-10',
                'payment_method' => 'pix',
                'amount_brl' => '500,00',
            ])
            ->assertSessionHasErrors('amount_brl');

        $this->assertSame(3, Payment::query()->count());
        $competency->refresh();
        $this->assertSame(150000, $competency->remainingCents());

        CarbonImmutable::setTestNow();
    }

    public function test_estornar_pagamento_parcial_cancela_recibo_e_volta_saldo(): void
    {
        ['user' => $user, 'competency' => $competency] = $this->buildScenario('2026-05-10', ['due_on' => '2026-05-15']);

        $this->actingAs($user)->post(route('competencies.receive', $competency), [
            'received_at' => '2026-05-10',
            'payment_method' => 'pix',
            'amount_brl' => 'R$ 750,00',
            'emit_receipt' => '1',
        ])->assertRedirect();

        $payment = Payment::query()->sole();
        $receipt = Receipt::query()->sole();
        $this->assertFalse($receipt->isCancelled());

        // Outro locador não pode estornar
        $other = User::factory()->create();
        $this->actingAs($other)
            ->post(route('competencies.payments.refund', [$competency, $payment]))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('competencies.payments.refund', [$competency, $payment]))
            ->assertRedirect()
            ->assertSessionHas('status', 'Pagamento estornado.');

        $receipt->refresh();
        $this->assertTrue($receipt->isCancelled());
        $this->assertSame('Pagamento estornado pelo locador', $receipt->cancel_reason);
        $this->assertSame(0, Payment::query()->count());

        $competency->refresh();
        $this->assertSame(0, $competency->receivedCents());
        $this->assertSame(150000, $competency->remainingCents());
        $this->assertNull($competency->received_at);
        $this->assertSame(Competency::STATUS_PENDING, $competency->status(CarbonImmutable::today()));

        // Recibo cancelado permanece listado (sequência não pula número)
        $this->assertSame(1, Receipt::query()->where('user_id', $user->id)->count());

        CarbonImmutable::setTestNow();
    }

    public function test_desfazer_recebimento_integral_unico_apaga_payment_e_cancela_recibo(): void
    {
        ['user' => $user, 'competency' => $competency] = $this->buildScenario('2026-05-10');

        $this->actingAs($user)->post(route('competencies.receive', $competency), [
            'received_at' => '2026-05-10',
            'payment_method' => 'pix',
            'emit_receipt' => '1',
        ])->assertRedirect();

        $this->assertSame(1, Payment::query()->count());
        $this->assertSame(1, Receipt::query()->count());

        $this->actingAs($user)
            ->post(route('competencies.undo-receive', $competency), ['cancel_receipt' => '1'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Recebimento desfeito. A competência voltou para "a receber".');

        $this->assertSame(0, Payment::query()->count());
        $receipt = Receipt::query()->sole();
        $this->assertTrue($receipt->isCancelled());
        $competency->refresh();
        $this->assertNull($competency->received_at);
        $this->assertNull($competency->payment_method);
        $this->assertSame(150000, $competency->remainingCents());

        CarbonImmutable::setTestNow();
    }

    public function test_relatorios_csv_e_backup_derivam_de_payments(): void
    {
        CarbonImmutable::setTestNow('2026-12-08');

        $user = User::factory()->create();
        $property = Property::factory()->for($user)->create();
        $contract = Contract::factory()->for($property)->create([
            'monthly_rent_cents' => 100000,
            'due_day' => 10,
            'starts_on' => '2026-01-01',
        ]);

        $a = Competency::factory()->for($contract)->create(['reference_month' => '2026-03-01', 'due_on' => '2026-03-10', 'amount_cents' => 200050]);
        $b = Competency::factory()->for($contract)->create(['reference_month' => '2026-04-01', 'due_on' => '2026-04-10', 'amount_cents' => 300070]);
        $c = Competency::factory()->for($contract)->create(['reference_month' => '2026-05-01', 'due_on' => '2026-05-10', 'amount_cents' => 400090]);

        Payment::query()->create([
            'competency_id' => $a->id,
            'amount_cents' => 200050,
            'paid_on' => '2026-03-10',
            'payment_method' => 'pix',
            'kind' => Payment::KIND_INTEGRAL,
        ]);
        Payment::query()->create([
            'competency_id' => $b->id,
            'amount_cents' => 100030,
            'paid_on' => '2026-04-10',
            'payment_method' => 'pix',
            'kind' => Payment::KIND_PARTIAL,
        ]);
        $group = 'PAR-'.$c->id.'-teste';
        foreach ([1 => '2026-05-10', 2 => '2026-06-10'] as $no => $due) {
            Payment::query()->create([
                'competency_id' => $c->id,
                'amount_cents' => 200045,
                'paid_on' => null,
                'payment_method' => null,
                'kind' => Payment::KIND_INSTALLMENT,
                'installment_no' => $no,
                'installment_total' => 2,
                'installment_group' => $group,
                'due_on' => $due,
            ]);
        }

        $reports = $this->actingAs($user)->get(route('reports.index'));
        $reports->assertOk();
        $reports->assertSee('R$ 3.000,80');   // recebido real no ano (parcial conta, parcela agendada não)
        $reports->assertSee('R$ 6.001,30');   // A receber (restos): 2.000,40 + 4.000,90
        $reports->assertSee('R$ 4.000,90');   // Parcelas a vencer no ano

        $csv = $this->actingAs($user)->get(route('export.csv', ['ano' => 2026]));
        $csv->assertOk();
        $body = $csv->streamedContent();
        $this->assertStringContainsString('recebido_centavos', $body);
        $this->assertStringContainsString('100030', $body);
        $this->assertStringContainsString('200040', $body);

        $backup = $this->actingAs($user)->get(route('export.backup'));
        $backup->assertOk();
        $backup->assertJsonPath('imoveis.0.contratos.0.competencias.1.pagamentos.0.tipo', Payment::KIND_PARTIAL);
        $backup->assertJsonPath('imoveis.0.contratos.0.competencias.1.pagamentos.0.valor_centavos', 100030);
        $backup->assertJsonPath('imoveis.0.contratos.0.competencias.2.pagamentos.0.parcela_total', 2);

        CarbonImmutable::setTestNow();
    }
}
