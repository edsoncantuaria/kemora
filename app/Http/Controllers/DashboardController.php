<?php

namespace App\Http\Controllers;

use App\Domain\Pix\BrCode;
use App\Models\Competency;
use App\Models\Contract;
use App\Models\Receipt;
use App\Services\CompetencySynchronizer;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, CompetencySynchronizer $synchronizer): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->properties()->exists()) {
            return redirect()->route('onboarding');
        }

        $monthParam = $request->query('mes');
        $month = $this->parseMonth($monthParam);
        $today = CarbonImmutable::today('America/Sao_Paulo');
        $year = $month->year;

        $contracts = Contract::query()
            ->whereHas('property', fn ($q) => $q->where('user_id', $user->id))
            ->with('property')
            ->orderBy('id')
            ->get();

        foreach ($contracts as $contract) {
            $synchronizer->sync($contract, $month);
        }

        // Carrega competências do mês selecionado
        $monthComps = Competency::query()
            ->whereHas('contract.property', fn ($q) => $q->where('user_id', $user->id))
            ->whereDate('reference_month', $month->toDateString())
            ->with(['contract.property', 'receipt'])
            ->orderBy('due_on')
            ->orderBy('id')
            ->get();

        $items = [];
        $summary = [
            'due_cents' => 0,
            'received_cents' => 0,
            'late_cents' => 0,
            'open_cents' => 0,
            'received_count' => 0,
            'total_count' => 0,
        ];

        $daysInMonth = $month->daysInMonth;

        foreach ($monthComps as $competency) {
            $contract = $competency->contract;
            $property = $contract->property;
            $status = $competency->status($today);
            $visual = $competency->visualStatus($today);

            $pixPayload = '';
            $pixQrSvg = '';
            if ($user->pix_key) {
                $txid = 'ZELO'.$month->format('Ym').str_pad((string) $property->id, 2, '0', STR_PAD_LEFT);
                $pixPayload = BrCode::payload(
                    pixKey: $user->pix_key,
                    merchantName: $user->name,
                    merchantCity: $user->city ?: $property->city,
                    amountCents: $competency->amount_cents,
                    txid: $txid,
                );
                $pixQrSvg = BrCode::svgMatrix($pixPayload);
            }

            $day = (int) CarbonImmutable::parse($competency->due_on)->day;
            $nodeLeftPct = $daysInMonth > 1 ? round((($day - 1) / ($daysInMonth - 1)) * 100, 2) : 0.0;

            $items[] = [
                'contract' => $contract,
                'property' => $property,
                'competency' => $competency,
                'status' => $status,
                'visual' => $visual,
                'day' => $day,
                'node_left_pct' => $nodeLeftPct,
                'pix_payload' => $pixPayload,
                'pix_qr_svg' => $pixQrSvg,
            ];

            $summary['due_cents'] += $competency->amount_cents;
            $summary['total_count']++;

            if ($status === Competency::STATUS_PAID) {
                $summary['received_cents'] += $competency->amount_cents;
                $summary['received_count']++;
            } elseif ($status === Competency::STATUS_LATE) {
                $summary['late_cents'] += $competency->amount_cents;
            } else {
                $summary['open_cents'] += $competency->amount_cents;
            }
        }

        // Trilho dos 12 meses do ano selecionado
        $yearComps = Competency::query()
            ->whereHas('contract.property', fn ($q) => $q->where('user_id', $user->id))
            ->whereYear('reference_month', $year)
            ->get(['reference_month', 'received_at']);

        $monthNamesShort = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
        $monthRail = [];
        for ($m = 1; $m <= 12; $m++) {
            $ym = sprintf('%04d-%02d', $year, $m);
            $mComps = $yearComps->filter(fn (Competency $c) => CarbonImmutable::parse($c->reference_month)->format('Y-m') === $ym);
            $monthRail[] = [
                'ym' => $ym,
                'short' => $monthNamesShort[$m - 1].' '.$year,
                'received_count' => $mComps->whereNotNull('received_at')->count(),
                'total_count' => $mComps->count(),
                'active' => $ym === $month->format('Y-m'),
            ];
        }

        // Lembretes de aniversário de contrato (próximo mês ou mês atual)
        $nextMonth = $month->addMonthNoOverflow();
        $adjustmentReminders = $contracts
            ->filter(fn (Contract $contract) => $contract->isActive())
            ->map(function (Contract $contract) use ($month, $nextMonth): ?array {
                $start = CarbonImmutable::parse($contract->starts_on)->startOfMonth();

                if ($nextMonth->gt($start) && (int) $start->month === (int) $nextMonth->month) {
                    return [
                        'contract' => $contract,
                        'anniversary_month' => $nextMonth,
                    ];
                }

                if ($month->gt($start) && (int) $start->month === (int) $month->month) {
                    return [
                        'contract' => $contract,
                        'anniversary_month' => $month,
                    ];
                }

                return null;
            })
            ->filter()
            ->values();

        $bornReceipt = null;
        $bornId = $request->session()->get('born_receipt_id');
        if (is_numeric($bornId)) {
            $bornReceipt = Receipt::query()
                ->where('user_id', $user->id)
                ->where('id', (int) $bornId)
                ->with('competency.contract.property')
                ->first();
        }

        return view('dashboard', [
            'month' => $month,
            'previousMonth' => $month->subMonthNoOverflow(),
            'nextMonth' => $nextMonth,
            'monthRail' => $monthRail,
            'items' => $items,
            'summary' => $summary,
            'adjustmentReminders' => $adjustmentReminders,
            'today' => $today,
            'bornReceipt' => $bornReceipt,
        ]);
    }

    private function parseMonth(mixed $value): CarbonImmutable
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}$/', $value) === 1) {
            $parsed = CarbonImmutable::createFromFormat('Y-m-d', $value.'-01', 'America/Sao_Paulo');
            if ($parsed instanceof CarbonImmutable) {
                return $parsed->startOfMonth();
            }
        }

        return CarbonImmutable::today('America/Sao_Paulo')->startOfMonth();
    }
}
