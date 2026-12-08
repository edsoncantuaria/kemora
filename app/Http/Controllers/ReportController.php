<?php

namespace App\Http\Controllers;

use App\Domain\Tax\CarneLeao;
use App\Models\Competency;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Receipt;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $today = CarbonImmutable::today('America/Sao_Paulo');
        $year = (int) $request->query('ano', $today->year);
        if ($year < 2000 || $year > 2100) {
            $year = $today->year;
        }

        $properties = Property::query()
            ->where('user_id', $user->id)
            ->with(['contracts' => fn ($q) => $q->orderByDesc('starts_on')])
            ->orderBy('id')
            ->get();

        $competencies = Competency::query()
            ->whereHas('contract.property', fn ($q) => $q->where('user_id', $user->id))
            ->whereYear('reference_month', $year)
            ->with(['contract.property', 'payments'])
            ->get();

        $paidPayments = Payment::query()
            ->whereHas('competency.contract.property', fn ($q) => $q->where('user_id', $user->id))
            ->whereNotNull('paid_on')
            ->whereYear('paid_on', $year)
            ->with('competency.contract')
            ->get();

        $scheduledInstallmentsCents = (int) Payment::query()
            ->whereHas('competency.contract.property', fn ($q) => $q->where('user_id', $user->id))
            ->where('kind', Payment::KIND_INSTALLMENT)
            ->whereNull('paid_on')
            ->whereYear('due_on', $year)
            ->sum('amount_cents');

        $remainingYearCents = (int) $competencies->sum(fn (Competency $c) => $c->remainingCents());

        $expenses = Expense::query()
            ->where('user_id', $user->id)
            ->whereYear('spent_on', $year)
            ->with('property')
            ->orderByDesc('spent_on')
            ->orderByDesc('id')
            ->get();

        // Recebido por mês (1..12) derivado de payments.paid_on
        $monthlyBars = [];
        $monthNamesShort = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
        $maxMonthCents = 1;

        for ($m = 1; $m <= 12; $m++) {
            $ym = sprintf('%04d-%02d', $year, $m);
            $receivedCents = (int) $paidPayments
                ->filter(fn (Payment $p) => $p->paid_on !== null && CarbonImmutable::parse($p->paid_on)->format('Y-m') === $ym)
                ->sum('amount_cents');
            $dueCents = (int) $competencies
                ->filter(fn (Competency $c) => CarbonImmutable::parse($c->reference_month)->format('Y-m') === $ym)
                ->sum('amount_cents');

            if ($receivedCents > $maxMonthCents) {
                $maxMonthCents = $receivedCents;
            }

            $monthlyBars[] = [
                'month' => $m,
                'ym' => $ym,
                'short' => $monthNamesShort[$m - 1],
                'label' => ucfirst(CarbonImmutable::create($year, $m, 1)->locale('pt_BR')->translatedFormat('F/Y')),
                'received_cents' => $receivedCents,
                'due_cents' => $dueCents,
                'is_current' => $ym === $today->format('Y-m'),
            ];
        }

        $totalReceivedCents = (int) $paidPayments->sum('amount_cents');
        $totalExpensesCents = (int) $expenses->sum('amount_cents');
        $netProfitCents = $totalReceivedCents - $totalExpensesCents;

        $totalReceipts = Receipt::query()->where('user_id', $user->id)->count();
        $cancelledReceipts = Receipt::query()->where('user_id', $user->id)->whereNotNull('cancelled_at')->count();
        $activeReceipts = $totalReceipts - $cancelledReceipts;

        // Lucro real por imóvel no ano (recebido real − despesas)
        $byProperty = [];
        foreach ($properties as $property) {
            $propReceived = (int) $paidPayments
                ->filter(fn (Payment $p) => $p->competency->contract->property_id === $property->id)
                ->sum('amount_cents');
            $propExpenses = (int) $expenses
                ->filter(fn (Expense $e) => $e->property_id === $property->id)
                ->sum('amount_cents');
            $activeContract = $property->contracts->first();

            $byProperty[] = [
                'property' => $property,
                'tenant_name' => $activeContract?->tenant_name,
                'received_cents' => $propReceived,
                'expenses_cents' => $propExpenses,
                'net_cents' => $propReceived - $propExpenses,
            ];
        }

        // Carnê-leão estimado do mês atual (ou dezembro do ano filtrado): receita real recebida no mês
        $carneMonth = $year === $today->year
            ? $today->startOfMonth()
            : CarbonImmutable::create($year, 12, 1)->startOfMonth();
        $carneYm = $carneMonth->format('Y-m');

        $carneRevenueCents = (int) $paidPayments
            ->filter(fn (Payment $p) => $p->paid_on !== null && CarbonImmutable::parse($p->paid_on)->format('Y-m') === $carneYm)
            ->sum('amount_cents');

        $carneDeductibleCents = (int) $expenses
            ->filter(fn (Expense $e) => $e->deductible && CarbonImmutable::parse($e->spent_on)->format('Y-m') === $carneYm)
            ->sum('amount_cents');

        $carneLeao = CarneLeao::estimate($carneRevenueCents, $carneDeductibleCents);

        return view('reports.index', [
            'year' => $year,
            'today' => $today,
            'properties' => $properties,
            'monthlyBars' => $monthlyBars,
            'maxMonthCents' => $maxMonthCents,
            'totalReceivedCents' => $totalReceivedCents,
            'remainingYearCents' => $remainingYearCents,
            'scheduledInstallmentsCents' => $scheduledInstallmentsCents,
            'totalExpensesCents' => $totalExpensesCents,
            'netProfitCents' => $netProfitCents,
            'totalReceipts' => $totalReceipts,
            'activeReceipts' => $activeReceipts,
            'cancelledReceipts' => $cancelledReceipts,
            'byProperty' => $byProperty,
            'expenses' => $expenses,
            'carneMonth' => $carneMonth,
            'carneLeao' => $carneLeao,
        ]);
    }
}
