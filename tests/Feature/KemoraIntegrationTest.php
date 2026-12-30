<?php

namespace Tests\Feature;

use App\Mail\ReceiptMail;
use App\Mail\RentReminderMail;
use App\Models\Competency;
use App\Models\Contract;
use App\Models\Expense;
use App\Models\Property;
use App\Models\Receipt;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class KemoraIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = "\x89PNG\r\n\x1A\n\0\0\0\rIHDR\0\0\0\1\0\0\0\1\x08\x06\0\0\0\x1f\x15\xc4\x89";

    /**
     * @return array{User, Property, Contract, Competency}
     */
    private function portfolio(): array
    {
        $user = User::factory()->create();
        $property = Property::factory()->for($user)->create();
        $contract = Contract::factory()->for($property)->create([
            'starts_on' => '2026-01-01',
            'due_day' => 10,
            'monthly_rent_cents' => 100000,
            'tenant_email' => 'inquilino@kemora.example',
        ]);
        $competency = Competency::factory()->for($contract)->create([
            'reference_month' => '2026-12-01',
            'due_on' => '2026-12-10',
            'amount_cents' => 100000,
        ]);

        return [$user, $property, $contract, $competency];
    }

    private function configureSmtp(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.example.com',
            'mail.mailers.smtp.username' => 'mailer',
            'mail.mailers.smtp.password' => 'secret',
        ]);
    }

    public function test_migracao_renumera_recibo_legado_sem_perder_sequencia(): void
    {
        [$user, , , $competency] = $this->portfolio();
        $receipt = Receipt::factory()->for($user)->for($competency)->create([
            'number' => 'ZL-000007',
            'number_int' => 7,
        ]);

        $migration = require database_path('migrations/2026_12_21_000002_rename_receipt_prefix_to_km.php');
        $migration->up();

        $this->assertSame('KM-000007', $receipt->fresh()->number);
        $this->assertSame(7, $receipt->fresh()->number_int);
        $this->assertSame(8, Receipt::nextNumberForUser($user->id)['number_int']);
        $this->assertSame('KM-000008', Receipt::nextNumberForUser($user->id)['number']);

        $migration->down();
        $this->assertSame('ZL-000007', DB::table('receipts')->value('number'));
    }

    public function test_api_exige_token_e_isola_proprietarios(): void
    {
        [$user, , , $competency] = $this->portfolio();
        [$other, , , $foreign] = $this->portfolio();

        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->withToken('errado')->getJson('/api/v1/me')->assertUnauthorized();

        $user->forceFill(['api_token' => hash('sha256', 'token-do-dono')])->save();

        $this->withToken('token-do-dono')->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.email', $user->email);
        $this->withToken('token-do-dono')->getJson('/api/v1/properties')->assertOk()->assertJsonCount(1, 'data');
        $this->withToken('token-do-dono')->getJson('/api/v1/competencies?month=2026-12')->assertOk()->assertJsonCount(1, 'data');

        $this->withToken('token-do-dono')->postJson("/api/v1/competencies/{$foreign->id}/payments", [
            'amount_cents' => 100, 'paid_on' => '2026-12-10', 'payment_method' => 'pix',
        ])->assertForbidden();

        $this->withToken('token-do-dono')->postJson("/api/v1/competencies/{$competency->id}/payments", [
            'amount_cents' => 40000, 'paid_on' => '2026-12-10', 'payment_method' => 'pix',
        ])->assertCreated()->assertJsonPath('data.remaining_cents', 60000);
    }

    public function test_webhook_exige_assinatura_e_e_idempotente(): void
    {
        [$user, , , $competency] = $this->portfolio();

        $body = json_encode([
            'id' => 'evt-1',
            'type' => 'payment.received',
            'data' => [
                'user_id' => $user->id,
                'competency_id' => $competency->id,
                'amount_cents' => 30000,
                'paid_on' => '2026-12-10',
            ],
        ], JSON_THROW_ON_ERROR);

        $send = fn (string $signature) => $this->call('POST', '/api/v1/webhooks/payments', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_KEMORA_SIGNATURE' => $signature,
        ], $body);

        config(['kemora.webhook_secret' => '']);
        $send('sha256=abc')->assertStatus(503);

        config(['kemora.webhook_secret' => 'segredo']);
        $send('sha256=abc')->assertUnauthorized();

        $valid = 'sha256='.hash_hmac('sha256', $body, 'segredo');
        $send($valid)->assertOk()->assertJsonPath('duplicate', false);
        $send($valid)->assertOk()->assertJsonPath('duplicate', true);

        $this->assertSame(70000, $competency->fresh()->remainingCents());
        $this->assertSame(1, $competency->payments()->count());
    }

    public function test_envio_sem_smtp_falha_de_forma_visivel(): void
    {
        [$user, , $contract] = $this->portfolio();
        config(['mail.default' => 'log']);
        Mail::fake();

        $this->actingAs($user)->post(route('contracts.reminder', $contract))->assertSessionHasErrors('email');
        Mail::assertNothingSent();
    }

    public function test_envia_recibo_e_lembrete_por_smtp_configurado_e_isola(): void
    {
        [$user, , $contract, $competency] = $this->portfolio();
        $receipt = Receipt::factory()->for($user)->for($competency)->create();
        $this->configureSmtp();
        Mail::fake();

        $intruder = User::factory()->create();
        $this->actingAs($intruder)->post(route('receipts.email', $receipt))->assertForbidden();
        $this->actingAs($intruder)->post(route('contracts.reminder', $contract))->assertForbidden();

        $this->actingAs($user)->post(route('receipts.email', $receipt))->assertSessionHasNoErrors();
        $this->actingAs($user)->post(route('contracts.reminder', $contract))->assertSessionHasNoErrors();

        Mail::assertSent(ReceiptMail::class, fn (ReceiptMail $mail) => $mail->hasTo('inquilino@kemora.example'));
        Mail::assertSent(RentReminderMail::class, 1);
    }

    public function test_foto_do_imovel_valida_conteudo_e_so_o_dono_ve(): void
    {
        [$user, $property] = $this->portfolio();
        Storage::fake('local');
        $fields = [
            'nickname' => $property->nickname,
            'address' => $property->address,
            'city' => $property->city,
            'state' => 'SP',
        ];

        $this->actingAs($user)->put(route('properties.update', $property), $fields + [
            'photo' => UploadedFile::fake()->createWithContent('foto.jpg', '<?php echo 1;'),
        ])->assertSessionHasErrors('photo');
        $this->assertNull($property->fresh()->photo_path);

        $this->actingAs($user)->put(route('properties.update', $property), $fields + [
            'photo' => UploadedFile::fake()->createWithContent('foto.jpg', self::PNG),
        ])->assertSessionHasNoErrors();
        $this->assertSame("property-photos/{$property->id}.png", $property->fresh()->photo_path);

        $this->actingAs($user)->get(route('properties.photo', $property))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs(User::factory()->create())->get(route('properties.photo', $property))->assertForbidden();

        $this->actingAs($user)->put(route('properties.update', $property), $fields + ['remove_photo' => '1']);
        $this->assertNull($property->fresh()->photo_path);
    }

    public function test_seletor_de_idioma_persiste_e_nao_redireciona_para_fora(): void
    {
        $this->get('/idioma/es?redirect=/entrar')->assertRedirect('/entrar')->assertSessionHas('locale', 'es');
        $this->get('/idioma/en?redirect=//evil.example')->assertRedirect(route('home'));
        $this->get('/idioma/xx')->assertRedirect();
        $this->assertSame('en', session('locale'));
    }

    public function test_inquilino_abre_o_portal_por_link_assinado_sem_conta(): void
    {
        $this->seed(DemoSeeder::class);
        $property = Property::query()->where('nickname', 'Apto. 302')->firstOrFail();
        $contract = $property->contracts()->firstOrFail();

        $this->get('/inquilino/'.$contract->id)->assertForbidden();

        $url = URL::temporarySignedRoute('portal.public', now()->addDay(), ['contract' => $contract->id]);
        $this->post($url, ['identity' => substr(preg_replace('/\D/', '', (string) $contract->tenant_document), -4)])
            ->assertRedirect($url);

        $this->get($url)
            ->assertOk()
            ->assertSee('br.gov.bcb.pix')
            ->assertSee('/recibo/', false)
            ->assertDontSee(route('contracts.show', $contract), false)
            ->assertDontSee('/recibos/', false);

        $this->travel(2)->days();
        $this->get($url)->assertForbidden();
    }

    public function test_remover_despesa_pode_ser_desfeito_apenas_pelo_dono(): void
    {
        $this->seed(DemoSeeder::class);
        $owner = User::query()->where('email', 'demo@kemora.example')->firstOrFail();
        $expense = Expense::query()->where('user_id', $owner->id)->firstOrFail();

        $this->actingAs($owner)->delete(route('expenses.destroy', $expense))->assertSessionHas('undo');
        $this->assertSoftDeleted($expense);

        $this->actingAs(User::factory()->create())->post(route('expenses.restore', $expense->id))->assertForbidden();
        $this->actingAs($owner)->post(route('expenses.restore', $expense->id))->assertRedirect();
        $this->assertNotSoftDeleted($expense);
    }
}
