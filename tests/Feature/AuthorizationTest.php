<?php

namespace Tests\Feature;

use App\Models\Competency;
use App\Models\Contract;
use App\Models\Property;
use App\Models\Receipt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_usuario_nao_acessa_dados_de_outro_usuario(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $property = Property::factory()->for($owner)->create();
        $contract = Contract::factory()->for($property)->create([
            'starts_on' => '2026-01-01',
            'due_day' => 10,
        ]);
        $competency = Competency::factory()->for($contract)->create([
            'reference_month' => '2026-05-01',
            'due_on' => '2026-05-10',
            'amount_cents' => 100000,
            'received_at' => '2026-05-10',
            'payment_method' => 'pix',
        ]);
        $receipt = Receipt::factory()->for($owner)->for($competency)->create([
            'number' => 'ZL-000001',
            'number_int' => 1,
        ]);

        $this->actingAs($intruder)->get(route('properties.edit', $property))->assertForbidden();
        $this->actingAs($intruder)->put(route('properties.update', $property), [
            'nickname' => 'X', 'address' => 'X', 'city' => 'X', 'state' => 'SP',
        ])->assertForbidden();

        $this->actingAs($intruder)->get(route('contracts.show', $contract))->assertForbidden();
        $this->actingAs($intruder)->get(route('contracts.edit', $contract))->assertForbidden();
        $this->actingAs($intruder)->put(route('contracts.update', $contract), [
            'tenant_name' => 'X', 'monthly_rent_brl' => '1.000,00', 'due_day' => 10, 'starts_on' => '2026-01-01',
        ])->assertForbidden();
        $this->actingAs($intruder)->post(route('contracts.end', $contract), ['ends_on' => '2026-05-01'])->assertForbidden();

        $this->actingAs($intruder)->post(route('competencies.receive', $competency), [
            'received_at' => '2026-05-10', 'payment_method' => 'pix',
        ])->assertForbidden();
        $this->actingAs($intruder)->post(route('competencies.update-amount', $competency), [
            'amount_brl' => '2.000,00',
        ])->assertForbidden();

        $this->actingAs($intruder)->get(route('receipts.show', $receipt))->assertForbidden();
        $this->actingAs($intruder)->get(route('receipts.pdf', $receipt))->assertForbidden();
        $this->actingAs($intruder)->post(route('receipts.cancel', $receipt), [
            'cancel_reason' => 'teste',
        ])->assertForbidden();

        $this->actingAs($intruder)->get(route('portal.show', $contract))->assertForbidden();
        $this->actingAs($intruder)->post(route('expenses.store', $property), [
            'category' => 'IPTU',
            'description' => 'Teste',
            'amount' => '100.00',
            'spent_on' => '2026-12-08',
        ])->assertForbidden();
        $this->actingAs($intruder)->post(route('contracts.schedule-adjustment', $contract), [
            'index' => 'IPCA',
            'rate' => 4.68,
            'from_month' => '2027-06',
        ])->assertForbidden();
    }

    public function test_rotas_protegidas_exigem_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('properties.index'))->assertRedirect(route('login'));
        $this->get(route('receipts.index'))->assertRedirect(route('login'));
        $this->get(route('reports.index'))->assertRedirect(route('login'));
        $this->get(route('account.show'))->assertRedirect(route('login'));
        $this->get(route('export.csv'))->assertRedirect(route('login'));
        $this->get(route('export.backup'))->assertRedirect(route('login'));
    }
}
