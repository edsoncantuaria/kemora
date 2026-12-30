<?php

namespace Tests\Feature;

use App\Models\Competency;
use App\Models\Contract;
use App\Models\Property;
use App\Models\Receipt;
use App\Models\User;
use App\Services\CompetencySynchronizer;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CompetencyAndReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_estados_derivados_da_competencia(): void
    {
        CarbonImmutable::setTestNow('2026-05-10');

        $competency = Competency::factory()->make([
            'due_on' => '2026-05-05',
            'received_at' => null,
        ]);
        $this->assertSame('atrasado', $competency->status(CarbonImmutable::today()));
        $this->assertSame('Atrasado', $competency->statusLabel(CarbonImmutable::today()));

        $competency->received_at = CarbonImmutable::parse('2026-05-06');
        $competency->payment_method = 'pix';
        $this->assertSame('recebido', $competency->status(CarbonImmutable::today()));

        $pending = Competency::factory()->make([
            'due_on' => '2026-05-15',
            'received_at' => null,
        ]);
        $this->assertSame('aguardando', $pending->status(CarbonImmutable::today()));

        CarbonImmutable::setTestNow();
    }

    public function test_marcar_recebido_exige_autorizacao_e_registra_dados(): void
    {
        CarbonImmutable::setTestNow('2026-05-10');

        $user = User::factory()->create();
        $property = Property::factory()->for($user)->create();
        $contract = Contract::factory()->for($property)->create([
            'monthly_rent_cents' => 150000,
            'due_day' => 10,
            'starts_on' => '2026-05-01',
        ]);
        $competency = Competency::factory()->for($contract)->create([
            'reference_month' => '2026-05-01',
            'due_on' => '2026-05-10',
            'amount_cents' => 150000,
        ]);

        $response = $this->actingAs($user)->post(route('competencies.receive', $competency), [
            'received_at' => '2026-05-10',
            'payment_method' => 'pix',
        ]);

        $response->assertRedirect();
        $competency->refresh();
        $this->assertSame('2026-05-10', CarbonImmutable::parse($competency->received_at)->toDateString());
        $this->assertSame('pix', $competency->payment_method);

        CarbonImmutable::setTestNow();
    }

    public function test_emite_recibo_com_numero_sequencial_por_locador(): void
    {
        CarbonImmutable::setTestNow('2026-05-10');

        $user = User::factory()->create(['name' => 'Locador Teste', 'city' => 'Recife']);
        $property = Property::factory()->for($user)->create(['nickname' => 'Casa 1', 'city' => 'Recife', 'state' => 'PE']);
        $contract = Contract::factory()->for($property)->create([
            'tenant_name' => 'Inquilino Um',
            'monthly_rent_cents' => 150000,
            'due_day' => 10,
            'starts_on' => '2026-04-01',
        ]);

        $c1 = Competency::factory()->for($contract)->create([
            'reference_month' => '2026-04-01',
            'due_on' => '2026-04-10',
            'amount_cents' => 150000,
            'received_at' => '2026-04-10',
            'payment_method' => 'pix',
        ]);
        $c2 = Competency::factory()->for($contract)->create([
            'reference_month' => '2026-05-01',
            'due_on' => '2026-05-10',
            'amount_cents' => 150000,
            'received_at' => '2026-05-10',
            'payment_method' => 'dinheiro',
        ]);

        $this->actingAs($user)->post(route('receipts.store', $c1))->assertRedirect();
        $this->actingAs($user)->post(route('receipts.store', $c2))->assertRedirect();

        $numbers = Receipt::query()->where('user_id', $user->id)->orderBy('number_int')->pluck('number')->all();
        $this->assertSame(['KM-000001', 'KM-000002'], $numbers);

        $otherUser = User::factory()->create();
        $otherProperty = Property::factory()->for($otherUser)->create();
        $otherContract = Contract::factory()->for($otherProperty)->create();
        $otherComp = Competency::factory()->for($otherContract)->create([
            'reference_month' => '2026-05-01',
            'due_on' => '2026-05-10',
            'amount_cents' => 100000,
            'received_at' => '2026-05-10',
            'payment_method' => 'pix',
        ]);

        $this->actingAs($otherUser)->post(route('receipts.store', $otherComp))->assertRedirect();
        $otherReceipt = Receipt::query()->where('user_id', $otherUser->id)->firstOrFail();
        $this->assertSame('KM-000001', $otherReceipt->number);

        CarbonImmutable::setTestNow();
    }

    public function test_recibo_pdf_e_gerado_com_conteudo_esperado(): void
    {
        CarbonImmutable::setTestNow('2026-05-10');

        $user = User::factory()->create(['name' => 'Ana Locadora', 'city' => 'Salvador']);
        $property = Property::factory()->for($user)->create([
            'nickname' => 'Casa Azul',
            'address' => 'Rua das Flores, 10',
            'city' => 'Salvador',
            'state' => 'BA',
        ]);
        $contract = Contract::factory()->for($property)->create([
            'tenant_name' => 'Carlos Inquilino',
            'monthly_rent_cents' => 250050,
            'due_day' => 5,
            'starts_on' => '2026-01-01',
        ]);
        $competency = Competency::factory()->for($contract)->create([
            'reference_month' => '2026-05-01',
            'due_on' => '2026-05-05',
            'amount_cents' => 250050,
            'received_at' => '2026-05-05',
            'payment_method' => 'pix',
        ]);

        $this->actingAs($user)->post(route('receipts.store', $competency));
        $receipt = Receipt::query()->firstOrFail();

        $show = $this->actingAs($user)->get(route('receipts.show', $receipt));
        $show->assertOk();
        $show->assertSee('KM-000001');
        $show->assertSee('Ana Locadora');
        $show->assertSee('Carlos Inquilino');
        $show->assertSee('Casa Azul');
        $show->assertSee('2.500,50');
        $show->assertSee('dois mil e quinhentos reais e cinquenta centavos');
        $show->assertSee('Recibo simples de aluguel');

        $pdf = $this->actingAs($user)->get(route('receipts.pdf', $receipt));
        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('recibo-KM-000001.pdf', (string) $pdf->headers->get('content-disposition'));

        $receipt->refresh();
        $this->assertSame(1, $receipt->reprint_count);

        CarbonImmutable::setTestNow();
    }

    public function test_url_assinada_do_recibo_publico_funciona_e_rejeita_assinatura_invalida(): void
    {
        $user = User::factory()->create();
        $property = Property::factory()->for($user)->create();
        $contract = Contract::factory()->for($property)->create(['starts_on' => '2026-01-01', 'due_day' => 10]);
        $competency = Competency::factory()->for($contract)->create([
            'reference_month' => '2026-05-01',
            'due_on' => '2026-05-10',
            'amount_cents' => 100000,
            'received_at' => '2026-05-10',
            'payment_method' => 'pix',
        ]);

        $this->actingAs($user)->post(route('receipts.store', $competency));
        $receipt = Receipt::query()->firstOrFail();

        $signed = URL::temporarySignedRoute('receipts.public', now()->addDays(30), ['receipt' => $receipt->id]);
        // O locador autenticado vê direto; quem não tem sessão confirma a identidade antes.
        $this->get($signed)->assertOk()->assertSee($receipt->number)->assertSee('Recibo simples de aluguel');
        auth()->logout();
        $contract->update(['tenant_document' => '390.533.447-05']);
        $this->get($signed)->assertOk()->assertDontSee($receipt->number);
        $this->post($signed, ['identity' => '4705'])->assertRedirect($signed);
        $this->get($signed)->assertOk()->assertSee($receipt->number);

        $this->get(route('receipts.public', $receipt))->assertForbidden();
    }

    public function test_sincronizador_gera_competencias_sem_sobrescrever_ajuste_manual(): void
    {
        $user = User::factory()->create();
        $property = Property::factory()->for($user)->create();
        $contract = Contract::factory()->for($property)->create([
            'monthly_rent_cents' => 150000,
            'due_day' => 10,
            'starts_on' => '2026-01-01',
            'ends_on' => null,
        ]);

        $sync = new CompetencySynchronizer;
        $sync->sync($contract, CarbonImmutable::parse('2026-03-01'));

        $this->assertSame(3, Competency::query()->where('contract_id', $contract->id)->count());

        $feb = Competency::query()->where('contract_id', $contract->id)->whereDate('reference_month', '2026-02-01')->firstOrFail();
        $feb->update(['amount_cents' => 170000]);

        $sync->sync($contract, CarbonImmutable::parse('2026-04-01'));

        $feb->refresh();
        $this->assertSame(170000, $feb->amount_cents);
        $this->assertSame(4, Competency::query()->where('contract_id', $contract->id)->count());
    }
}
