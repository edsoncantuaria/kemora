<?php

namespace Database\Seeders;

use App\Domain\Money\AmountInWords;
use App\Models\Competency;
use App\Models\Contract;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Receipt;
use App\Models\User;
use App\Services\CompetencySynchronizer;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->updateOrCreate(
            ['email' => 'demo@kemora.example'],
            [
                'name' => 'Marina Costa',
                'cpf' => '529.982.247-25',
                'city' => 'Belo Horizonte',
                'pix_key' => 'marina.costa@kemora.example',
                'password' => Hash::make('senha-demo-1234'),
                'email_verified_at' => now(),
            ]
        );

        $propertiesData = [
            'cedro' => [
                'nickname' => 'Casa do Cedro',
                'type' => 'Casa residencial',
                'address' => 'Rua das Acácias, 120',
                'neighborhood' => 'Santo Antônio',
                'city' => 'Belo Horizonte',
                'state' => 'MG',
                'notes' => 'Quintal nos fundos e garagem para 2 carros. IPTU pago pela locadora e repassado fora do aluguel.',
                'tenant_name' => 'João Ribeiro',
                'tenant_document' => '390.533.447-05',
                'tenant_phone' => '31988124401',
                'tenant_email' => 'joao.ribeiro@kemora.example',
                'rent' => 180000,
                'due_day' => 10,
                'starts_on' => '2025-06-01',
                'adjustment_index' => 'IPCA',
                'adjustment_note' => 'Reajuste anual em junho; o locador informa o novo valor.',
                'checklist' => [
                    ['label' => 'RG e CPF do inquilino', 'ok' => true],
                    ['label' => 'Comprovante de renda (3x o aluguel)', 'ok' => true],
                    ['label' => 'Comprovante de residência anterior', 'ok' => true],
                    ['label' => 'Termo de vistoria de entrada assinado', 'ok' => true],
                    ['label' => 'Contato de emergência registrado', 'ok' => false],
                ],
            ],
            'apto302' => [
                'nickname' => 'Apto. 302',
                'type' => 'Apartamento',
                'address' => 'Av. do Contorno, 845, apto 302',
                'neighborhood' => 'Floresta',
                'city' => 'Belo Horizonte',
                'state' => 'MG',
                'notes' => 'Condomínio pago direto pela inquilina; fundo de reserva ressarcido pela locadora.',
                'tenant_name' => 'Clara Mendes',
                'tenant_document' => '854.129.360-72',
                'tenant_phone' => '31991045520',
                'tenant_email' => 'clara.mendes@kemora.example',
                'rent' => 240000,
                'due_day' => 5,
                'starts_on' => '2025-08-01',
                'adjustment_index' => 'IPCA',
                'adjustment_note' => 'Reajuste anual em agosto; o locador informa o novo valor.',
                'checklist' => [
                    ['label' => 'RG e CPF da inquilina', 'ok' => true],
                    ['label' => 'Comprovante de renda', 'ok' => true],
                    ['label' => 'Termo de vistoria de entrada', 'ok' => true],
                    ['label' => 'Apólice de seguro incêndio', 'ok' => true],
                ],
            ],
            'loja' => [
                'nickname' => 'Loja da Praça',
                'type' => 'Ponto comercial',
                'address' => 'Praça Sete, 55, loja 2',
                'neighborhood' => 'Centro',
                'city' => 'Belo Horizonte',
                'state' => 'MG',
                'notes' => 'Porta de aço revisada em setembro/2026.',
                'tenant_name' => 'Paulo Araújo',
                'tenant_document' => '612.840.915-10',
                'tenant_phone' => '31984221190',
                'tenant_email' => 'paulo.araujo@kemora.example',
                'rent' => 150000,
                'due_day' => 15,
                'starts_on' => '2025-10-01',
                'adjustment_index' => 'IGPM',
                'adjustment_note' => 'Reajuste anual em outubro; o locador informa o novo valor.',
                'checklist' => [
                    ['label' => 'Documento pessoal e comprovante de atividade', 'ok' => true],
                    ['label' => 'Vistoria de entrada com fotos', 'ok' => true],
                    ['label' => 'Alvará de funcionamento (cópia)', 'ok' => false],
                ],
            ],
            'kitnet' => [
                'nickname' => 'Kitnet Centro',
                'type' => 'Kitnet',
                'address' => 'Rua da Bahia, 900, kit 12',
                'neighborhood' => 'Centro',
                'city' => 'Belo Horizonte',
                'state' => 'MG',
                'notes' => 'Imóvel compacto próximo à Praça da Liberdade.',
                'tenant_name' => 'Ana Souza',
                'tenant_document' => '247.619.830-44',
                'tenant_phone' => '31997338810',
                'tenant_email' => 'ana.souza@kemora.example',
                'rent' => 110000,
                'due_day' => 3,
                'starts_on' => '2026-01-01',
                'adjustment_index' => 'INPC',
                'adjustment_note' => 'Reajuste anual em janeiro (12 meses em jan/2027).',
                'checklist' => [
                    ['label' => 'RG e CPF da inquilina', 'ok' => true],
                    ['label' => 'Comprovante de renda', 'ok' => true],
                    ['label' => 'Termo de vistoria de entrada', 'ok' => true],
                ],
            ],
        ];

        $sync = new CompetencySynchronizer;
        $throughMonth = CarbonImmutable::parse('2026-12-01');
        $todayMonth = CarbonImmutable::today('America/Sao_Paulo')->startOfMonth();
        if ($todayMonth->gt($throughMonth)) {
            $throughMonth = $todayMonth;
        }

        /** @var array<string, Property> $properties */
        $properties = [];
        /** @var array<string, Contract> $contracts */
        $contracts = [];

        foreach ($propertiesData as $key => $data) {
            $property = Property::query()->updateOrCreate(
                ['user_id' => $user->id, 'nickname' => $data['nickname']],
                [
                    'type' => $data['type'],
                    'address' => $data['address'],
                    'neighborhood' => $data['neighborhood'],
                    'city' => $data['city'],
                    'state' => $data['state'],
                    'notes' => $data['notes'],
                ]
            );

            $contract = Contract::query()->updateOrCreate(
                ['property_id' => $property->id, 'tenant_name' => $data['tenant_name']],
                [
                    'tenant_document' => $data['tenant_document'],
                    'tenant_phone' => $data['tenant_phone'],
                    'tenant_email' => $data['tenant_email'],
                    'monthly_rent_cents' => $data['rent'],
                    'due_day' => $data['due_day'],
                    'starts_on' => $data['starts_on'],
                    'ends_on' => null,
                    'adjustment_note' => $data['adjustment_note'],
                    'adjustment_index' => $data['adjustment_index'],
                    'checklist' => $data['checklist'],
                ]
            );

            $sync->sync($contract, $throughMonth);

            $properties[$key] = $property;
            $contracts[$key] = $contract;
        }

        // Limpa recibos, pagamentos e despesas existentes do usuário demo para manter sequência exata KM-000001..27 ao re-rodar seed.
        Receipt::query()->where('user_id', $user->id)->delete();
        Payment::query()->whereHas('competency.contract.property', fn ($q) => $q->where('user_id', $user->id))->delete();
        Expense::query()->where('user_id', $user->id)->delete();

        // Marca todas as competências de 2025 como recebidas no vencimento (histórico anterior a 2026).
        foreach ($contracts as $contract) {
            $past = Competency::query()
                ->where('contract_id', $contract->id)
                ->whereDate('reference_month', '<', '2026-01-01')
                ->get();

            foreach ($past as $comp) {
                $paidDate = CarbonImmutable::parse($comp->due_on)->toDateString();
                $comp->update([
                    'received_at' => $paidDate,
                    'payment_method' => 'pix',
                ]);
                Payment::query()->create([
                    'competency_id' => $comp->id,
                    'amount_cents' => $comp->amount_cents,
                    'paid_on' => $paidDate,
                    'payment_method' => 'pix',
                    'kind' => Payment::KIND_INTEGRAL,
                ]);
            }
        }

        // Competências de 2026 com datas, formas de pagamento e ajustes exatos do mockup v2.
        $payments2026 = [
            // Janeiro a Maio (anteriores à sequência de recibos, exceto loja mai/2026)
            ['cedro', '2026-01', '2026-01-10', 'pix'],
            ['apto302', '2026-01', '2026-01-05', 'pix'],
            ['loja', '2026-01', '2026-01-15', 'transferencia'],
            ['kitnet', '2026-01', '2026-01-03', 'pix'],

            ['cedro', '2026-02', '2026-02-10', 'pix'],
            ['apto302', '2026-02', '2026-02-05', 'pix'],
            ['loja', '2026-02', '2026-02-15', 'transferencia'],
            ['kitnet', '2026-02', '2026-02-04', 'pix'],

            ['cedro', '2026-03', '2026-03-10', 'pix'],
            ['apto302', '2026-03', '2026-03-05', 'pix'],
            ['loja', '2026-03', '2026-03-15', 'dinheiro'],
            ['kitnet', '2026-03', '2026-03-03', 'pix'],

            ['cedro', '2026-04', '2026-04-10', 'transferencia'],
            ['apto302', '2026-04', '2026-04-05', 'pix'],
            ['loja', '2026-04', '2026-04-15', 'dinheiro'],
            ['kitnet', '2026-04', '2026-04-03', 'pix'],

            ['cedro', '2026-05', '2026-05-10', 'pix'],
            ['apto302', '2026-05', '2026-05-05', 'pix'],
            ['kitnet', '2026-05', '2026-05-03', 'pix'],
            ['loja', '2026-05', '2026-05-15', 'pix'],

            // Junho
            ['kitnet', '2026-06', '2026-06-03', 'pix'],
            ['apto302', '2026-06', '2026-06-05', 'pix'],
            ['cedro', '2026-06', '2026-06-10', 'pix'],
            ['loja', '2026-06', '2026-06-15', 'transferencia'],

            // Julho
            ['kitnet', '2026-07', '2026-07-03', 'pix'],
            ['apto302', '2026-07', '2026-07-05', 'pix'],
            ['cedro', '2026-07', '2026-07-10', 'pix'],
            ['loja', '2026-07', '2026-07-15', 'dinheiro'],

            // Agosto
            ['kitnet', '2026-08', '2026-08-05', 'pix'],
            ['apto302', '2026-08', '2026-08-05', 'pix'],
            ['cedro', '2026-08', '2026-08-10', 'transferencia'],
            ['loja', '2026-08', '2026-08-15', 'pix'],

            // Setembro (Casa do Cedro ajustada para R$ 1.650,00)
            ['kitnet', '2026-09', '2026-09-03', 'pix'],
            ['apto302', '2026-09', '2026-09-05', 'pix'],
            ['cedro', '2026-09', '2026-09-10', 'pix', 165000, 'Abatimento de R$ 150,00 por reparo hidráulico.'],
            ['loja', '2026-09', '2026-09-15', 'transferencia'],

            // Outubro
            ['kitnet', '2026-10', '2026-10-03', 'pix'],
            ['apto302', '2026-10', '2026-10-05', 'pix'],
            ['cedro', '2026-10', '2026-10-10', 'pix'],
            ['loja', '2026-10', '2026-10-15', 'dinheiro'],

            // Novembro (Clara pagou +3 dias atrasada, dia 08/11)
            ['kitnet', '2026-11', '2026-11-03', 'pix'],
            ['apto302', '2026-11', '2026-11-08', 'pix'],
            ['cedro', '2026-11', '2026-11-10', 'transferencia'],
            ['loja', '2026-11', '2026-11-14', 'dinheiro'],

            // Dezembro (somente Clara/Apto. 302 paga; Kitnet atrasada; Cedro e Loja a vencer)
            ['apto302', '2026-12', '2026-12-05', 'pix'],
        ];

        /** @var array<string, Competency> $compMap */
        $compMap = [];
        foreach ($contracts as $key => $contract) {
            foreach ($contract->competencies()->get() as $c) {
                $ym = CarbonImmutable::parse($c->reference_month)->format('Y-m');
                $compMap["{$key}:{$ym}"] = $c;
            }
        }

        // Garante que as 3 competências em aberto de dez/2026 fiquem sem received_at
        foreach (['kitnet', 'cedro', 'loja'] as $openKey) {
            if (isset($compMap["{$openKey}:2026-12"])) {
                $compMap["{$openKey}:2026-12"]->update([
                    'received_at' => null,
                    'payment_method' => null,
                ]);
            }
        }

        /** @var array<int, Payment> $paymentByCompId */
        $paymentByCompId = [];
        foreach ($payments2026 as $row) {
            $key = $row[0];
            $ym = $row[1];
            $receivedAt = $row[2];
            $method = $row[3];
            $comp = $compMap["{$key}:{$ym}"] ?? null;
            if (! $comp) {
                continue;
            }

            $update = [
                'received_at' => $receivedAt,
                'payment_method' => $method,
            ];
            if (isset($row[4])) {
                $update['amount_cents'] = $row[4];
                $update['manually_adjusted'] = true;
                $update['adjust_note'] = $row[5];
            }
            $comp->update($update);
            $comp->refresh();

            $paymentByCompId[$comp->id] = Payment::query()->create([
                'competency_id' => $comp->id,
                'amount_cents' => $comp->amount_cents,
                'paid_on' => $receivedAt,
                'payment_method' => $method,
                'kind' => Payment::KIND_INTEGRAL,
            ]);
        }

        // Sequência exata KM-000001..KM-000027 sem pular número (KM-000016 cancelado, KM-000017 ativo ajustado)
        $receiptsSeed = [
            [1, 'loja', '2026-05', 150000, '2026-05-15', 'pix', 0, null],
            [2, 'kitnet', '2026-06', 110000, '2026-06-03', 'pix', 0, null],
            [3, 'apto302', '2026-06', 240000, '2026-06-05', 'pix', 0, null],
            [4, 'cedro', '2026-06', 180000, '2026-06-10', 'pix', 0, null],
            [5, 'loja', '2026-06', 150000, '2026-06-15', 'transferencia', 0, null],
            [6, 'kitnet', '2026-07', 110000, '2026-07-03', 'pix', 0, null],
            [7, 'apto302', '2026-07', 240000, '2026-07-05', 'pix', 0, null],
            [8, 'cedro', '2026-07', 180000, '2026-07-10', 'pix', 0, null],
            [9, 'loja', '2026-07', 150000, '2026-07-15', 'dinheiro', 0, null],
            [10, 'kitnet', '2026-08', 110000, '2026-08-05', 'pix', 0, null],
            [11, 'apto302', '2026-08', 240000, '2026-08-05', 'pix', 0, null],
            [12, 'cedro', '2026-08', 180000, '2026-08-10', 'transferencia', 0, null],
            [13, 'loja', '2026-08', 150000, '2026-08-15', 'pix', 0, null],
            [14, 'kitnet', '2026-09', 110000, '2026-09-03', 'pix', 0, null],
            [15, 'apto302', '2026-09', 240000, '2026-09-05', 'pix', 0, null],
            [16, 'cedro', '2026-09', 180000, '2026-09-10', 'pix', 0, 'Valor emitido antes do abatimento de R$ 150,00 referente a reparo hidráulico; substituído pelo KM-000017.'],
            [17, 'cedro', '2026-09', 165000, '2026-09-10', 'pix', 1, null],
            [18, 'loja', '2026-09', 150000, '2026-09-15', 'transferencia', 0, null],
            [19, 'kitnet', '2026-10', 110000, '2026-10-03', 'pix', 0, null],
            [20, 'apto302', '2026-10', 240000, '2026-10-05', 'pix', 0, null],
            [21, 'cedro', '2026-10', 180000, '2026-10-10', 'pix', 1, null],
            [22, 'loja', '2026-10', 150000, '2026-10-15', 'dinheiro', 0, null],
            [23, 'kitnet', '2026-11', 110000, '2026-11-03', 'pix', 0, null],
            [24, 'apto302', '2026-11', 240000, '2026-11-08', 'pix', 1, null],
            [25, 'cedro', '2026-11', 180000, '2026-11-10', 'transferencia', 1, null],
            [26, 'loja', '2026-11', 150000, '2026-11-14', 'dinheiro', 1, null],
            [27, 'apto302', '2026-12', 240000, '2026-12-05', 'pix', 2, null],
        ];

        foreach ($receiptsSeed as [$numInt, $key, $ym, $amountCents, $receivedOn, $method, $reprints, $cancelReason]) {
            $comp = $compMap["{$key}:{$ym}"];
            $property = $properties[$key];
            $contract = $contracts[$key];
            $reference = CarbonImmutable::parse($ym.'-01');

            $linkedPayment = $paymentByCompId[$comp->id] ?? null;

            $receipt = Receipt::query()->create([
                'user_id' => $user->id,
                'competency_id' => $comp->id,
                'payment_id' => $cancelReason === null ? $linkedPayment?->id : null,
                'number' => 'KM-'.str_pad((string) $numInt, 6, '0', STR_PAD_LEFT),
                'number_int' => $numInt,
                'landlord_name' => $user->name,
                'landlord_cpf' => $user->cpf,
                'landlord_city' => $user->city,
                'tenant_name' => $contract->tenant_name,
                'tenant_document' => $contract->tenant_document,
                'property_nickname' => $property->nickname,
                'property_address' => $property->address,
                'property_city_state' => $property->city.'/'.$property->state,
                'reference_month' => $reference->toDateString(),
                'period_label' => ucfirst($reference->locale('pt_BR')->translatedFormat('F/Y')),
                'amount_cents' => $amountCents,
                'amount_words' => AmountInWords::fromCents($amountCents),
                'received_on' => $receivedOn,
                'payment_method' => $method,
                'issued_on' => $receivedOn,
                'issued_place' => $user->city,
                'cancelled_at' => $cancelReason !== null ? CarbonImmutable::parse($receivedOn)->setTime(14, 30) : null,
                'cancel_reason' => $cancelReason,
                'reprint_count' => $reprints,
            ]);

            if ($cancelReason === null && $linkedPayment !== null) {
                $linkedPayment->update(['receipt_id' => $receipt->id]);
            }
        }

        // 8 despesas de 2026 (total R$ 1.195,00)
        $expensesSeed = [
            ['cedro', '2026-12-04', 'IPTU', 'Parcela 11/11 IPTU BH 2026', 16500, false],
            ['apto302', '2026-12-06', 'Condomínio', 'Fundo de reserva (cota proprietária)', 9500, true],
            ['loja', '2026-12-02', 'IPTU', 'Parcela 11/11 IPTU comercial', 19000, false],
            ['kitnet', '2026-12-05', 'Condomínio', 'Taxa extra pintura hall', 8000, false],
            ['cedro', '2026-11-18', 'Manutenção', 'Troca de registro no banheiro social', 24000, false],
            ['apto302', '2026-11-10', 'Condomínio', 'Fundo de reserva (cota proprietária)', 9500, true],
            ['loja', '2026-11-08', 'Manutenção', 'Lubrificação e ajuste da porta de aço', 18000, false],
            ['cedro', '2026-09-09', 'Manutenção', 'Reparo hidráulico pia da cozinha', 15000, false],
        ];

        foreach ($expensesSeed as [$key, $spentOn, $category, $description, $amountCents, $deductible]) {
            Expense::query()->create([
                'user_id' => $user->id,
                'property_id' => $properties[$key]->id,
                'category' => $category,
                'description' => $description,
                'amount_cents' => $amountCents,
                'spent_on' => $spentOn,
                'deductible' => $deductible,
            ]);
        }
    }
}
