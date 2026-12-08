<?php

namespace App\Http\Controllers;

use App\Domain\Pix\BrCode;
use App\Models\Competency;
use App\Models\Contract;
use App\Models\Payment;
use App\Models\Receipt;
use App\Services\CompetencySynchronizer;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function show(Request $request, Contract $contract, CompetencySynchronizer $synchronizer): View
    {
        $this->authorize('view', $contract);

        $today = CarbonImmutable::today('America/Sao_Paulo');
        $currentMonth = $today->startOfMonth();

        $synchronizer->sync($contract, $currentMonth);

        $contract->load([
            'property.user',
            'competencies' => fn ($q) => $q->orderByDesc('reference_month')->with(['receipt', 'activeReceipts', 'payments.receipt']),
        ]);

        $user = $contract->property->user;

        /** @var Competency|null $currentComp */
        $currentComp = $contract->competencies
            ->first(fn (Competency $c) => CarbonImmutable::parse($c->reference_month)->format('Y-m') === $currentMonth->format('Y-m'))
            ?? $contract->competencies->first();

        /** @var Competency|null $openComp */
        $openComp = $contract->competencies
            ->filter(fn (Competency $c) => $c->remainingCents() > 0)
            ->sortBy('due_on')
            ->first();

        // Próximas parcelas agendadas em aberto deste contrato
        $upcomingInstallments = $contract->competencies
            ->flatMap(fn (Competency $c) => $c->payments->filter(fn (Payment $p) => $p->kind === Payment::KIND_INSTALLMENT && $p->isScheduled()))
            ->sortBy('due_on')
            ->values();

        /** @var Payment|null $nextInstallment */
        $nextInstallment = $upcomingInstallments->first();

        $pixTarget = $openComp ?? $currentComp;
        $pixAmountCents = $nextInstallment !== null
            ? $nextInstallment->amount_cents
            : ($openComp !== null ? $openComp->remainingCents() : ($currentComp !== null ? $currentComp->amount_cents : $contract->monthly_rent_cents));

        $pixPayload = '';
        $pixQrSvg = '';
        if ($user->pix_key && $pixTarget) {
            $txid = 'ZELO'.CarbonImmutable::parse($pixTarget->reference_month)->format('Ym').str_pad((string) $contract->property->id, 2, '0', STR_PAD_LEFT);
            $pixPayload = BrCode::payload(
                pixKey: $user->pix_key,
                merchantName: $user->name,
                merchantCity: $user->city ?: $contract->property->city,
                amountCents: $pixAmountCents,
                txid: $txid,
            );
            $pixQrSvg = BrCode::svgMatrix($pixPayload);
        }

        // Recibo ativo mais recente deste contrato
        /** @var Receipt|null $latestReceipt */
        $latestReceipt = $contract->competencies
            ->map(fn (Competency $c) => $c->receipt)
            ->filter()
            ->first();

        $history = $contract->competencies->take(12);

        return view('portal.show', [
            'contract' => $contract,
            'property' => $contract->property,
            'landlord' => $user,
            'today' => $today,
            'currentComp' => $currentComp,
            'openComp' => $openComp,
            'nextInstallment' => $nextInstallment,
            'upcomingInstallments' => $upcomingInstallments,
            'pixAmountCents' => $pixAmountCents,
            'pixPayload' => $pixPayload,
            'pixQrSvg' => $pixQrSvg,
            'latestReceipt' => $latestReceipt,
            'history' => $history,
        ]);
    }
}
