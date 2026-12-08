<?php

namespace App\Http\Controllers;

use App\Domain\Pix\BrCode;
use App\Models\Competency;
use App\Models\Contract;
use App\Models\Payment;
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
            ->with(['contract.property', 'receipt', 'activeReceipts', 'payments.receipt'])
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
            $receivedCents = $competency->receivedCents();
            $remainingCents = $competency->remainingCents();
            $pixAmountCents = $remainingCents > 0 ? $remainingCents : (int) $competency->amount_cents;

            $pixPayload = '';
            $pixQrSvg = '';
            if ($user->pix_key) {
                $txid = 'ZELO'.$month->format('Ym').str_pad((string) $property->id, 2, '0', STR_PAD_LEFT);
                $pixPayload = BrCode::payload(
                    pixKey: $user->pix_key,
                    merchantName: $user->name,
                    merchantCity: $user->city ?: $property->city,
                    amountCents: $pixAmountCents,
                    txid: $txid,
                );
                $pixQrSvg = BrCode::svgMatrix($pixPayload);
            }

            $installments = $competency->payments
                ->filter(fn (Payment $p) => $p->kind === Payment::KIND_INSTALLMENT)
                ->sortBy('installment_no')
                ->values();

            $installmentPix = [];
            if ($user->pix_key) {
                foreach ($installments as $inst) {
                    if ($inst->isScheduled()) {
                        $instTxid = 'ZELOP'.$month->format('Ym').str_pad((string) $inst->id, 4, '0', STR_PAD_LEFT);
                        $pPayload = BrCode::payload(
                            pixKey: $user->pix_key,
                            merchantName: $user->name,
                            merchantCity: $user->city ?: $property->city,
                            amountCents: $inst->amount_cents,
                            txid: $instTxid,
                        );
                        $installmentPix[$inst->id] = [
                            'payload' => $pPayload,
                            'svg' => BrCode::svgMatrix($pPayload),
                        ];
                    }
                }
            }

            $paidPayments = $competency->payments
                ->filter(fn (Payment $p) => $p->isPaid())
                ->values();

            $paymentsPayload = $paidPayments->map(fn (Payment $p): array => [
                'id' => $p->id,
                'kind_label' => $p->kindLabel(),
                'amount_formatted' => $p->formattedAmount(),
                'paid_on' => $p->paid_on ? CarbonImmutable::parse($p->paid_on)->format('d/m/Y') : '—',
                'method' => $p->paymentMethodLabel(),
                'receipt_number' => $p->receipt?->number,
                'receipt_url' => $p->receipt ? route('receipts.show', $p->receipt) : null,
                'emit_receipt_url' => $p->receipt ? null : route('receipts.store', $competency),
                'refund_url' => route('competencies.payments.refund', [$competency, $p]),
            ])->all();

            $nextDueBase = $today->startOfMonth()->addMonthNoOverflow();
            $defaultFirstDueOn = $nextDueBase->day(min($contract->due_day, $nextDueBase->daysInMonth))->toDateString();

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
                'received_cents' => $receivedCents,
                'remaining_cents' => $remainingCents,
                'can_installment' => $competency->canBeInstallmented($today),
                'has_installments' => $competency->hasActiveInstallmentPlan(),
                'installments' => $installments,
                'installment_pix' => $installmentPix,
                'paid_payments' => $paidPayments,
                'payments_payload' => $paymentsPayload,
                'default_first_due_on' => $defaultFirstDueOn,
                'pix_payload' => $pixPayload,
                'pix_qr_svg' => $pixQrSvg,
            ];

            $summary['due_cents'] += $competency->amount_cents;
            $summary['received_cents'] += $receivedCents;
            $summary['total_count']++;

            if ($competency->isPaid()) {
                $summary['received_count']++;
            } elseif ($remainingCents > 0) {
                if (CarbonImmutable::parse($competency->due_on)->startOfDay()->lt($today->startOfDay())) {
                    $summary['late_cents'] += $remainingCents;
                } else {
                    $summary['open_cents'] += $remainingCents;
                }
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
                ->with(['competency.contract.property', 'competency.payments', 'payment'])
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
