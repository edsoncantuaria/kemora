<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class TenantIdentityTest extends TestCase
{
    use RefreshDatabase;

    /** @param array<string, mixed> $tenant */
    private function portalUrl(array $tenant): string
    {
        $property = Property::factory()->for(User::factory()->create(['name' => 'Ana Locadora']))->create();
        $contract = Contract::factory()->for($property)->create($tenant + [
            'tenant_name' => 'Carlos Inquilino',
            'tenant_document' => null,
            'tenant_phone' => null,
            'tenant_email' => null,
        ]);

        return URL::temporarySignedRoute('portal.public', now()->addDay(), ['contract' => $contract->id]);
    }

    public function test_link_assinado_mostra_o_emissor_e_esconde_dados_ate_confirmar(): void
    {
        $url = $this->portalUrl(['tenant_phone' => '(31) 98812-4401']);

        $this->get($url)->assertOk()->assertSee('Ana Locadora')->assertDontSee('Carlos Inquilino');
        $this->post($url, ['identity' => '0000'])->assertRedirect($url)->assertSessionHasErrors('identity');
        $this->get($url)->assertDontSee('Carlos Inquilino');

        $this->post($url, ['identity' => '4401'])->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Carlos Inquilino');
    }

    public function test_sem_dados_o_compartilhamento_cria_um_pin_visto_so_pelo_locador(): void
    {
        $url = $this->portalUrl([]);
        $contract = Contract::query()->firstOrFail();
        $owner = $contract->property->user;

        $page = $this->actingAs($owner)->get(route('portal.show', $contract))->assertOk();
        $pin = (string) $contract->fresh()?->tenant_pin;

        $this->assertMatchesRegularExpression('/^\d{6}$/', $pin);
        $page->assertSee($pin);
        $this->assertNotSame($pin, DB::table('contracts')->value('tenant_pin'), 'o PIN fica criptografado');
        $this->assertStringNotContainsString($pin, $page->viewData('shareUrl'));
        $this->assertArrayNotHasKey('tenant_pin', $contract->fresh()?->toArray() ?? []);

        $this->get(route('portal.show', $contract))->assertSee($pin);
        $this->assertSame($pin, $contract->fresh()?->tenant_pin, 'o PIN não muda a cada visita');

        Auth::logout();
        $wrong = $pin === '000000' ? '111111' : '000000';
        $this->get($url)->assertOk()->assertDontSee('Carlos Inquilino')->assertDontSee($pin);
        $this->post($url, ['identity' => $wrong])->assertSessionHasErrors('identity');
        $this->post($url, ['identity' => $pin])->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Carlos Inquilino')->assertDontSee($pin);
    }

    public function test_tentativas_de_pin_sao_limitadas(): void
    {
        $url = $this->portalUrl([]);
        Contract::query()->firstOrFail()->forceFill(['tenant_pin' => '482913'])->save();

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->post($url, ['identity' => '000000']);
        }
        $this->post($url, ['identity' => '482913'])->assertTooManyRequests();
    }

    public function test_telas_do_pin_estao_traduzidas(): void
    {
        $url = $this->portalUrl([]);
        Contract::query()->firstOrFail()->forceFill(['tenant_pin' => '482913'])->save();

        foreach ([
            'pt_BR' => 'PIN de 6 dígitos informado por quem aluga',
            'en' => '6-digit PIN given by your landlord',
            'es' => 'PIN de 6 dígitos facilitado por quien le alquila',
        ] as $locale => $label) {
            $this->withSession(['locale' => $locale])->get($url)->assertSee($label);
        }
    }

    public function test_sem_dado_de_identificacao_o_link_nao_abre(): void
    {
        $url = $this->portalUrl([]);

        $this->post($url, ['identity' => '1234'])->assertSessionHasErrors('identity');
        $this->get($url)->assertOk()->assertDontSee('Carlos Inquilino');
    }

    public function test_confirmacao_exige_assinatura_e_limita_tentativas(): void
    {
        $url = $this->portalUrl(['tenant_email' => 'carlos@kemora.example']);

        $this->post(strtok($url, '?'), ['identity' => 'carlos@kemora.example'])->assertForbidden();

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->post($url, ['identity' => 'outro@kemora.example']);
        }
        $this->post($url, ['identity' => 'carlos@kemora.example'])->assertTooManyRequests();
    }
}
