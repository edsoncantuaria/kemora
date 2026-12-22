<?php

namespace App\Http\Controllers;

use App\Models\Competency;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function csv(Request $request): StreamedResponse
    {
        $user = $request->user();
        $year = (int) $request->query('ano', now('America/Sao_Paulo')->year);

        $rows = Competency::query()
            ->whereHas('contract.property', fn ($q) => $q->where('user_id', $user->id))
            ->whereYear('reference_month', $year)
            ->with(['contract.property', 'receipt', 'activeReceipts', 'payments'])
            ->orderBy('reference_month')
            ->get();

        $filename = "kemora-competencias-{$year}.csv";

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'competencia',
                'imovel',
                'inquilino',
                'vencimento',
                'valor_centavos',
                'valor_brl',
                'status',
                'recebido_em',
                'forma',
                'recibo',
                'recebido_centavos',
                'recebido_brl',
                'resto_centavos',
                'resto_brl',
                'recibos',
            ], ';');

            foreach ($rows as $competency) {
                $status = $competency->status(CarbonImmutable::today('America/Sao_Paulo'));
                $receivedCents = $competency->receivedCents();
                $remainingCents = $competency->remainingCents();
                $receiptNumbers = $competency->activeReceipts->pluck('number')->implode('|');

                fputcsv($out, [
                    CarbonImmutable::parse($competency->reference_month)->format('Y-m'),
                    $competency->contract->property->nickname,
                    $competency->contract->tenant_name,
                    CarbonImmutable::parse($competency->due_on)->format('Y-m-d'),
                    $competency->amount_cents,
                    number_format($competency->amount_cents / 100, 2, ',', '.'),
                    $status,
                    $competency->received_at ? CarbonImmutable::parse($competency->received_at)->format('Y-m-d') : null,
                    $competency->payment_method,
                    $competency->receipt?->number,
                    $receivedCents,
                    number_format($receivedCents / 100, 2, ',', '.'),
                    $remainingCents,
                    number_format($remainingCents / 100, 2, ',', '.'),
                    $receiptNumbers,
                ], ';');
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function backup(Request $request)
    {
        $user = $request->user()->load([
            'properties.contracts.competencies.receipts',
            'properties.contracts.competencies.payments',
            'properties.expenses',
        ]);

        $properties = [];
        $allExpenses = [];
        foreach ($user->properties as $property) {
            $contracts = [];
            foreach ($property->contracts as $contract) {
                $competencies = [];
                foreach ($contract->competencies as $competency) {
                    $activeReceipt = $competency->receipts->first(fn ($r) => $r->cancelled_at === null);
                    $competencies[] = [
                        'competencia' => CarbonImmutable::parse($competency->reference_month)->format('Y-m'),
                        'vencimento' => CarbonImmutable::parse($competency->due_on)->toDateString(),
                        'valor_centavos' => $competency->amount_cents,
                        'recebido_em' => $competency->received_at ? CarbonImmutable::parse($competency->received_at)->toDateString() : null,
                        'forma' => $competency->payment_method,
                        'recibo' => $activeReceipt ? [
                            'numero' => $activeReceipt->number,
                            'cancelado_em' => null,
                            'motivo_cancelamento' => null,
                        ] : null,
                        'recibos' => $competency->receipts->map(fn ($r) => [
                            'numero' => $r->number,
                            'valor_centavos' => $r->amount_cents,
                            'payment_id' => $r->payment_id,
                            'cancelado_em' => $r->cancelled_at ? CarbonImmutable::parse($r->cancelled_at)->toIso8601String() : null,
                            'motivo_cancelamento' => $r->cancel_reason,
                        ])->values()->all(),
                        'pagamentos' => $competency->payments->map(fn ($p) => [
                            'id' => $p->id,
                            'valor_centavos' => $p->amount_cents,
                            'pago_em' => $p->paid_on ? CarbonImmutable::parse($p->paid_on)->toDateString() : null,
                            'forma' => $p->payment_method,
                            'tipo' => $p->kind,
                            'parcela_numero' => $p->installment_no,
                            'parcela_total' => $p->installment_total,
                            'grupo_parcelamento' => $p->installment_group,
                            'vencimento' => $p->due_on ? CarbonImmutable::parse($p->due_on)->toDateString() : null,
                            'receipt_id' => $p->receipt_id,
                        ])->values()->all(),
                    ];
                }
                $contracts[] = [
                    'inquilino' => $contract->tenant_name,
                    'documento_inquilino' => $contract->tenant_document,
                    'telefone_inquilino' => $contract->tenant_phone,
                    'valor_mensal_centavos' => $contract->monthly_rent_cents,
                    'dia_vencimento' => $contract->due_day,
                    'inicio' => CarbonImmutable::parse($contract->starts_on)->toDateString(),
                    'fim' => $contract->ends_on ? CarbonImmutable::parse($contract->ends_on)->toDateString() : null,
                    'reajuste_agendado' => $contract->scheduled_from_month ? [
                        'indice' => $contract->scheduled_adjustment_index,
                        'percentual' => $contract->scheduled_adjustment_rate,
                        'valor_centavos' => $contract->scheduled_adjustment_cents,
                        'a_partir_de' => CarbonImmutable::parse($contract->scheduled_from_month)->format('Y-m'),
                    ] : null,
                    'competencias' => $competencies,
                ];
            }

            $propExpenses = $property->expenses->map(function ($expense) use ($property): array {
                return [
                    'imovel' => $property->nickname,
                    'data' => CarbonImmutable::parse($expense->spent_on)->toDateString(),
                    'categoria' => $expense->category,
                    'descricao' => $expense->description,
                    'valor_centavos' => $expense->amount_cents,
                    'dedutivel' => $expense->deductible,
                ];
            })->values()->all();

            foreach ($propExpenses as $item) {
                $allExpenses[] = $item;
            }

            $properties[] = [
                'apelido' => $property->nickname,
                'tipo' => $property->type,
                'endereco' => $property->address,
                'bairro' => $property->neighborhood,
                'cidade' => $property->city,
                'uf' => $property->state,
                'observacoes' => $property->notes,
                'contratos' => $contracts,
                'despesas' => $propExpenses,
            ];
        }

        $payload = [
            'exportado_em' => now('America/Sao_Paulo')->toIso8601String(),
            'locador' => [
                'nome' => $user->name,
                'email' => $user->email,
                'cpf' => $user->cpf,
                'cidade' => $user->city,
                'chave_pix' => $user->pix_key,
            ],
            'imoveis' => $properties,
            'despesas' => $allExpenses,
        ];

        $filename = 'kemora-backup-'.now('America/Sao_Paulo')->format('Y-m-d').'.json';

        return response()->json($payload, 200, [
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}
