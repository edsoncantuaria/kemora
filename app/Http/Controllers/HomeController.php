<?php

namespace App\Http\Controllers;

use App\Models\Competency;
use App\Models\Property;
use App\Models\Receipt;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $today = CarbonImmutable::today('America/Sao_Paulo');
        $month = $today->startOfMonth();

        $demoUser = Schema::hasTable('users')
            ? User::query()->where('email', 'demo@kemora.example')->first()
            : null;

        $heroItems = [];
        $stats = [
            'received_year_cents' => 7705000,
            'receipts_count' => 27,
            'skipped_count' => 0,
            'properties_count' => 4,
            'next_receipt_int' => 28,
            'year' => $month->year,
            'month_label' => ucfirst($month->locale(app()->getLocale())->translatedFormat('F/Y')),
            'month_short' => ucfirst($month->locale(app()->getLocale())->translatedFormat('M/Y')),
        ];

        if ($demoUser) {
            $properties = Property::query()
                ->where('user_id', $demoUser->id)
                ->with(['contracts' => fn ($q) => $q->orderByDesc('starts_on')])
                ->get();

            $stats['properties_count'] = $properties->count();

            $yearReceived = (int) Competency::query()
                ->whereHas('contract.property', fn ($q) => $q->where('user_id', $demoUser->id))
                ->whereYear('reference_month', $month->year)
                ->whereNotNull('received_at')
                ->sum('amount_cents');

            $receiptsCount = Receipt::query()->where('user_id', $demoUser->id)->count();
            $maxNumberInt = (int) (Receipt::query()->where('user_id', $demoUser->id)->max('number_int') ?? 0);

            if ($receiptsCount > 0) {
                $stats['received_year_cents'] = $yearReceived;
                $stats['receipts_count'] = $receiptsCount;
                $stats['skipped_count'] = max(0, $maxNumberInt - $receiptsCount);
                $stats['next_receipt_int'] = $maxNumberInt + 1;
            }

            $monthComps = Competency::query()
                ->whereHas('contract.property', fn ($q) => $q->where('user_id', $demoUser->id))
                ->whereDate('reference_month', $month->toDateString())
                ->with(['contract.property', 'receipt'])
                ->orderBy('due_on')
                ->get();

            foreach ($monthComps as $comp) {
                $visual = $comp->visualStatus($today);
                $heroItems[] = [
                    'id' => 'prop-'.$comp->contract->property->id,
                    'nickname' => $comp->contract->property->nickname,
                    'tenant' => $comp->contract->tenant_name,
                    'due_day' => str_pad((string) $comp->contract->due_day, 2, '0', STR_PAD_LEFT),
                    'amount_cents' => $comp->amount_cents,
                    'received_at' => $comp->received_at ? CarbonImmutable::parse($comp->received_at)->toDateString() : null,
                    'due_on' => CarbonImmutable::parse($comp->due_on)->toDateString(),
                    'status_key' => $visual['key'],
                    'pill_class' => $visual['pill_class'],
                    'label' => $visual['label'],
                    'receipt_number' => $comp->receipt?->number,
                    'receipt_issued_on' => $comp->receipt ? CarbonImmutable::parse($comp->receipt->issued_on)->format('d/m/Y') : null,
                    'receipt_words' => $comp->receipt?->amount_words,
                ];
            }
        }

        if (count($heroItems) === 0) {
            $heroItems = [
                [
                    'id' => 'kitnet',
                    'nickname' => 'Kitnet Centro',
                    'tenant' => 'Ana Souza',
                    'due_day' => '03',
                    'amount_cents' => 110000,
                    'received_at' => null,
                    'due_on' => $month->day(3)->toDateString(),
                    'status_key' => 'atrasado',
                    'pill_class' => 'p-vencido',
                    'label' => '! ATRASADO',
                    'receipt_number' => null,
                    'receipt_issued_on' => null,
                    'receipt_words' => null,
                ],
                [
                    'id' => 'apto302',
                    'nickname' => 'Apto. 302',
                    'tenant' => 'Clara Mendes',
                    'due_day' => '05',
                    'amount_cents' => 240000,
                    'received_at' => $month->day(5)->toDateString(),
                    'due_on' => $month->day(5)->toDateString(),
                    'status_key' => 'recebido',
                    'pill_class' => 'p-recebido',
                    'label' => '✓ RECEBIDO',
                    'receipt_number' => 'KM-000027',
                    'receipt_issued_on' => $month->day(5)->format('d/m/Y'),
                    'receipt_words' => 'dois mil e quatrocentos reais',
                ],
                [
                    'id' => 'cedro',
                    'nickname' => 'Casa do Cedro',
                    'tenant' => 'João Ribeiro',
                    'due_day' => '10',
                    'amount_cents' => 180000,
                    'received_at' => null,
                    'due_on' => $month->day(10)->toDateString(),
                    'status_key' => 'aberto',
                    'pill_class' => 'p-aberto',
                    'label' => 'A RECEBER',
                    'receipt_number' => null,
                    'receipt_issued_on' => null,
                    'receipt_words' => null,
                ],
                [
                    'id' => 'loja',
                    'nickname' => 'Loja da Praça',
                    'tenant' => 'Paulo Araújo',
                    'due_day' => '15',
                    'amount_cents' => 150000,
                    'received_at' => null,
                    'due_on' => $month->day(15)->toDateString(),
                    'status_key' => 'aberto',
                    'pill_class' => 'p-aberto',
                    'label' => 'A RECEBER',
                    'receipt_number' => null,
                    'receipt_issued_on' => null,
                    'receipt_words' => null,
                ],
            ];
        }

        return view('welcome', [
            'heroItems' => $heroItems,
            'stats' => $stats,
            'today' => $today,
        ]);
    }
}
