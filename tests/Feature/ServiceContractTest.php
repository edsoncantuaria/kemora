<?php

namespace Tests\Feature;

use App\Models\ServiceContract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceContractTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return [
            'contractor_name' => 'Padaria do Cedro LTDA',
            'contractor_document' => '11.222.333/0001-81',
            'contractor_address' => 'Rua das Flores, 100, Niterói/RJ',
            'provider_name' => 'Ateliê Fictício de Costura MEI',
            'provider_document' => '12.345.678/0001-95',
            'provider_address' => '',
            'object' => 'Confecção de uniformes sob medida para a equipe da padaria.',
            'amount_brl' => "R\u{00A0}3.000,00",
            'payment_mode' => 'metade',
            'installments_count' => 3,
            'first_due_on' => '2026-07-10',
            'starts_on' => '2026-07-01',
            'ends_on' => '2026-12-31',
            'forum_city' => 'Niterói',
            'forum_uf' => 'rj',
            'extra_clause' => 'Entregas em até 15 dias úteis após a aprovação das medidas.',
            ...$overrides,
        ];
    }

    public function test_creates_contract_with_half_plus_installments_and_preview(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('service-contracts.store'), $this->payload());

        $contract = ServiceContract::sole();
        $response->assertRedirect(route('service-contracts.show', $contract));
        $this->assertSame(300000, $contract->amount_cents);
        $this->assertSame('11222333000181', $contract->contractor_document);
        $this->assertSame('RJ', $contract->forum_uf);
        $this->assertNull($contract->provider_address);

        $this->actingAs($this->user)
            ->get(route('service-contracts.show', $contract))
            ->assertOk()
            ->assertSee('Contrato de prestação de serviços')
            ->assertSee('Modelo educacional')
            ->assertSee('não substitui a revisão de um advogado')
            ->assertSee('Padaria do Cedro LTDA')
            ->assertSee('11.222.333/0001-81')
            ->assertSee('Confecção de uniformes sob medida')
            ->assertSee('R$ 3.000,00')
            ->assertSee('três mil reais')
            ->assertSee('Entrada (metade)')
            ->assertSee('Parcela 3 de 3 (restante)')
            ->assertSee('endereço não informado')
            ->assertSee('Niterói/RJ')
            ->assertSee('Disposições adicionais')
            ->assertSee('Entregas em até 15 dias úteis');
    }

    public function test_pdf_download_contains_warning_and_fields(): void
    {
        $this->actingAs($this->user)->post(route('service-contracts.store'), $this->payload());
        $contract = ServiceContract::sole();

        $response = $this->actingAs($this->user)->get(route('service-contracts.pdf', $contract));

        $response->assertOk();
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_avista_and_parcelado_modes(): void
    {
        $this->actingAs($this->user)->post(route('service-contracts.store'), $this->payload([
            'payment_mode' => 'avista',
            'installments_count' => 9,
        ]));
        $avista = ServiceContract::sole();
        $this->assertSame(1, $avista->installments_count);
        $this->assertCount(1, $avista->paymentSchedule());

        $this->actingAs($this->user)->post(route('service-contracts.store'), $this->payload([
            'payment_mode' => 'parcelado',
            'installments_count' => 6,
        ]));
        $parcelado = ServiceContract::latest('id')->first();
        $this->assertCount(6, $parcelado->paymentSchedule());
        $this->assertSame(300000, array_sum(array_column($parcelado->paymentSchedule(), 'amount_cents')));
    }

    public function test_validation_rejects_bad_document_and_dates(): void
    {
        $this->actingAs($this->user)
            ->post(route('service-contracts.store'), $this->payload([
                'contractor_document' => '11.222.333/0001-82',
            ]))
            ->assertSessionHasErrors('contractor_document');

        $this->actingAs($this->user)
            ->post(route('service-contracts.store'), $this->payload([
                'ends_on' => '2026-06-01',
            ]))
            ->assertSessionHasErrors('ends_on');

        $this->actingAs($this->user)
            ->post(route('service-contracts.store'), $this->payload([
                'payment_mode' => 'parcelado',
                'installments_count' => 1,
            ]))
            ->assertSessionHasErrors('installments_count');

        $this->assertSame(0, ServiceContract::count());
    }

    public function test_index_search_edit_and_delete(): void
    {
        $this->actingAs($this->user)->post(route('service-contracts.store'), $this->payload());
        $contract = ServiceContract::sole();

        $this->actingAs($this->user)
            ->get(route('service-contracts.index', ['q' => 'Cedro']))
            ->assertOk()
            ->assertSee('Padaria do Cedro LTDA');

        $this->actingAs($this->user)
            ->get(route('service-contracts.index', ['q' => 'inexistente']))
            ->assertOk()
            ->assertSee('Nenhum contrato encontrado');

        $this->actingAs($this->user)
            ->put(route('service-contracts.update', $contract), $this->payload([
                'amount_brl' => '4.500,00',
            ]))
            ->assertRedirect(route('service-contracts.show', $contract));
        $this->assertSame(450000, $contract->refresh()->amount_cents);

        $this->actingAs($this->user)
            ->delete(route('service-contracts.destroy', $contract))
            ->assertRedirect(route('service-contracts.index'));
        $this->assertSame(0, ServiceContract::count());
    }

    public function test_other_user_cannot_access_contract(): void
    {
        $this->actingAs($this->user)->post(route('service-contracts.store'), $this->payload());
        $contract = ServiceContract::sole();
        $other = User::factory()->create();

        $this->actingAs($other)->get(route('service-contracts.show', $contract))->assertForbidden();
        $this->actingAs($other)->get(route('service-contracts.pdf', $contract))->assertForbidden();
        $this->actingAs($other)->delete(route('service-contracts.destroy', $contract))->assertForbidden();
        $this->actingAs($other)
            ->get(route('service-contracts.index'))
            ->assertOk()
            ->assertDontSee('Padaria do Cedro LTDA');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('service-contracts.index'))->assertRedirect(route('login'));
    }
}
