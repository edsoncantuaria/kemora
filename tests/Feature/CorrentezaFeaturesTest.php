<?php

namespace Tests\Feature;

use App\Domain\Pix\BrCode;
use App\Domain\Rent\AdjustmentSimulator;
use App\Domain\Tax\CarneLeao;
use App\Models\Competency;
use App\Models\Contract;
use App\Models\Property;
use App\Models\Receipt;
use App\Models\User;
use App\Services\CompetencySynchronizer;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CorrentezaFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_demo_reproduz_4_imoveis_sequencia_27_recibos_e_totais_de_2026(): void
    {
        CarbonImmutable::setTestNow('2026-12-08');

        $this->seed(DemoSeeder::class);

        $user = User::query()->where('email', 'demo@kemora.example')->firstOrFail();
        $this->assertSame('Marina Costa', $user->name);
        $this->assertSame('529.982.247-25', $user->cpf);
        $this->assertSame('marina.costa@kemora.example', $user->pix_key);

        $this->assertSame(4, $user->properties()->count());
        $this->assertSame(8, $user->expenses()->count());
        $this->assertSame(119500, (int) $user->expenses()->sum('amount_cents'));

        $receipts = Receipt::query()->where('user_id', $user->id)->orderBy('number_int')->get();
        $this->assertCount(27, $receipts);
        $this->assertSame(range(1, 27), $receipts->pluck('number_int')->all());
        $this->assertSame('KM-000001', $receipts->first()->number);
        $this->assertSame('KM-000027', $receipts->last()->number);

        $r16 = $receipts->firstWhere('number', 'KM-000016');
        $r17 = $receipts->firstWhere('number', 'KM-000017');
        $this->assertNotNull($r16);
        $this->assertNotNull($r17);
        $this->assertTrue($r16->isCancelled());
        $this->assertFalse($r17->isCancelled());
        $this->assertSame(165000, $r17->amount_cents);

        // Dezembro/2026: previsto 6.800, recebido 2.400, atrasado 1.100, a vencer 3.300
        $decComps = Competency::query()
            ->whereHas('contract.property', fn ($q) => $q->where('user_id', $user->id))
            ->whereDate('reference_month', '2026-12-01')
            ->get();

        $this->assertSame(680000, (int) $decComps->sum('amount_cents'));
        $this->assertSame(240000, (int) $decComps->whereNotNull('received_at')->sum('amount_cents'));

        // Ano 2026: recebido 77.050, despesas 1.195, lucro 75.855
        $yearReceived = (int) Competency::query()
            ->whereHas('contract.property', fn ($q) => $q->where('user_id', $user->id))
            ->whereYear('reference_month', 2026)
            ->whereNotNull('received_at')
            ->sum('amount_cents');
        $this->assertSame(7705000, $yearReceived);

        CarbonImmutable::setTestNow();
    }

    public function test_relatorios_exibe_kpis_e_carne_leao_estimado_de_dezembro(): void
    {
        CarbonImmutable::setTestNow('2026-12-08');

        $this->seed(DemoSeeder::class);
        $user = User::query()->where('email', 'demo@kemora.example')->firstOrFail();

        $calc = CarneLeao::estimate(680000, 9500);
        $this->assertSame(670500, $calc['base_cents']);
        $this->assertSame(94788, $calc['estimated_tax_cents']);

        // Nunca negativo
        $zero = CarneLeao::estimate(100000, 0);
        $this->assertSame(0, $zero['estimated_tax_cents']);

        $response = $this->actingAs($user)->get(route('reports.index'));
        $response->assertOk();
        $response->assertSee('R$ 77.050,00');
        $response->assertSee('R$ 1.195,00');
        $response->assertSee('R$ 75.855,00');
        $response->assertSee('26 de 27');
        // Carnê-leão em regime de caixa: dezembro recebeu R$ 2.400,00 reais menos R$ 95,00 dedutíveis
        $response->assertSee('R$ 2.400,00');
        $response->assertSee('R$ 2.305,00');
        $response->assertSee('R$ 0,00');

        CarbonImmutable::setTestNow();
    }

    public function test_lancar_despesa_valida_e_atualiza_lucro_e_backup_json(): void
    {
        CarbonImmutable::setTestNow('2026-12-08');

        $user = User::factory()->create();
        $property = Property::factory()->for($user)->create(['nickname' => 'Casa Teste']);

        $invalid = $this->actingAs($user)->post(route('expenses.store', $property), [
            'category' => 'Invalida',
            'description' => '',
            'amount' => '0',
            'spent_on' => 'nao-e-data',
        ]);
        $invalid->assertSessionHasErrors(['category', 'description', 'spent_on']);

        $response = $this->actingAs($user)->post(route('expenses.store', $property), [
            'category' => 'Manutenção',
            'description' => 'Troca de fechadura',
            'amount' => '120.50',
            'spent_on' => '2026-12-08',
        ]);
        $response->assertRedirect();
        $this->assertDatabaseHas('expenses', [
            'user_id' => $user->id,
            'property_id' => $property->id,
            'category' => 'Manutenção',
            'description' => 'Troca de fechadura',
            'amount_cents' => 12050,
        ]);

        $backup = $this->actingAs($user)->get(route('export.backup'));
        $backup->assertOk();
        $backup->assertJsonPath('despesas.0.descricao', 'Troca de fechadura');
        $backup->assertJsonPath('despesas.0.valor_centavos', 12050);

        CarbonImmutable::setTestNow();
    }

    public function test_simulador_e_agendamento_de_reajuste_aplica_em_competencias_futuras_sem_sobrescrever_manual(): void
    {
        CarbonImmutable::setTestNow('2026-12-08');

        $sim = AdjustmentSimulator::simulate(180000, 'IPCA', 4.68);
        $this->assertSame(188424, $sim['new_cents']);
        $this->assertSame(8424, $sim['diff_cents']);

        $user = User::factory()->create();
        $property = Property::factory()->for($user)->create();
        $contract = Contract::factory()->for($property)->create([
            'monthly_rent_cents' => 180000,
            'due_day' => 10,
            'starts_on' => '2026-01-01',
        ]);

        // Rejeita mês passado/atual e percentual inválido
        $this->actingAs($user)->post(route('contracts.schedule-adjustment', $contract), [
            'index' => 'IPCA',
            'rate' => 4.68,
            'from_month' => '2026-12',
        ])->assertSessionHasErrors('from_month');

        $this->actingAs($user)->post(route('contracts.schedule-adjustment', $contract), [
            'index' => 'IPCA',
            'rate' => 150,
            'from_month' => '2027-06',
        ])->assertSessionHasErrors('rate');

        // Agenda IPCA 4,68% a partir de 2027-06
        $this->actingAs($user)->post(route('contracts.schedule-adjustment', $contract), [
            'index' => 'IPCA',
            'rate' => 4.68,
            'from_month' => '2027-06',
        ])->assertRedirect();

        $contract->refresh();
        $this->assertSame('IPCA', $contract->scheduled_adjustment_index);
        $this->assertSame(188424, $contract->scheduled_adjustment_cents);
        $this->assertSame('2027-06-01', CarbonImmutable::parse($contract->scheduled_from_month)->toDateString());

        // Competência manual em 2027-07 não é sobrescrita
        $manualJuly = Competency::factory()->for($contract)->create([
            'reference_month' => '2027-07-01',
            'due_on' => '2027-07-10',
            'amount_cents' => 195000,
            'manually_adjusted' => true,
        ]);

        $sync = new CompetencySynchronizer;
        $sync->sync($contract, CarbonImmutable::parse('2027-08-01'));

        $june = Competency::query()->where('contract_id', $contract->id)->whereDate('reference_month', '2027-06-01')->firstOrFail();
        $august = Competency::query()->where('contract_id', $contract->id)->whereDate('reference_month', '2027-08-01')->firstOrFail();
        $manualJuly->refresh();

        $this->assertSame(188424, $june->amount_cents);
        $this->assertSame(195000, $manualJuly->amount_cents);
        $this->assertSame(188424, $august->amount_cents);

        CarbonImmutable::setTestNow();
    }

    public function test_portal_do_inquilino_exibe_pix_copia_e_cola_historico_e_recibo_atual(): void
    {
        CarbonImmutable::setTestNow('2026-12-08');

        $this->seed(DemoSeeder::class);
        $user = User::query()->where('email', 'demo@kemora.example')->firstOrFail();
        $apto = Property::query()->where('user_id', $user->id)->where('nickname', 'Apto. 302')->firstOrFail();
        $contract = $apto->contracts()->firstOrFail();

        $payload = BrCode::payload('marina.costa@kemora.example', 'Marina Costa', 'Belo Horizonte', 240000, 'KEM20261202');
        $this->assertStringStartsWith('000201', $payload);
        $this->assertStringContainsString('br.gov.bcb.pix', $payload);
        $this->assertStringContainsString('marina.costa@kemora.example', $payload);
        $this->assertStringContainsString('2400.00', $payload);

        $response = $this->actingAs($user)->get(route('portal.show', $contract));
        $response->assertOk();
        $response->assertSee('Clara Mendes');
        $response->assertSee('Apto. 302');
        $response->assertSee('marina.costa@kemora.example');
        $response->assertSee('br.gov.bcb.pix');
        $response->assertSee('<div class="pix-qr"><svg', false);
        $this->assertNotSame(BrCode::qrSvg($payload), BrCode::qrSvg($payload.'0'));
        $response->assertSee('KM-000027');
        $response->assertSee('Baixar 2ª via em PDF');

        CarbonImmutable::setTestNow();
    }

    public function test_receber_com_emit_receipt_emite_recibo_automatico_no_fluxo(): void
    {
        CarbonImmutable::setTestNow('2026-12-08');

        $this->seed(DemoSeeder::class);
        $user = User::query()->where('email', 'demo@kemora.example')->firstOrFail();
        $kitnet = Property::query()->where('user_id', $user->id)->where('nickname', 'Kitnet Centro')->firstOrFail();
        $comp = Competency::query()
            ->where('contract_id', $kitnet->contracts()->firstOrFail()->id)
            ->whereDate('reference_month', '2026-12-01')
            ->firstOrFail();

        $response = $this->actingAs($user)->post(route('competencies.receive', $comp), [
            'received_at' => '2026-12-08',
            'payment_method' => 'pix',
            'emit_receipt' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('born_receipt_id');

        $receipt = Receipt::query()->where('user_id', $user->id)->where('number', 'KM-000028')->first();
        $this->assertNotNull($receipt);
        $this->assertSame(110000, $receipt->amount_cents);

        CarbonImmutable::setTestNow();
    }
}
