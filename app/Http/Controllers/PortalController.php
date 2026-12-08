<?php

namespace App\Http\Controllers;

use App\Domain\Pix\BrCode;
use App\Models\Competency;
use App\Models\Contract;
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
            'competencies' => fn ($q) => $q->orderByDesc('reference_month')->with('receipt'),
        ]);

        $user = $contract->property->user;

        // Competência do mês corrente ou a próxima em aberto
        /** @var Competency|null $currentComp */
        $currentComp = $contract->competencies
            ->first(fn (Competency $c) => CarbonImmutable::parse($c->reference_month)->format('Y-m') === $currentMonth->format('Y-m'))
            ?? $contract->competencies->first();

        $openComp = $contract->competencies
            ->filter(fn (Competency $c) => $c->received_at === null)
            ->sortBy('due_on')
            ->first();

        $pixTarget = $openComp ?? $currentComp;
        $pixPayload = '';
        $pixQrSvg = '';
        if ($user->pix_key && $pixTarget) {
            $txid = 'ZELO'.CarbonImmutable::parse($pixTarget->reference_month)->format('Ym').str_pad((string) $contract->property->id, 2, '0', STR_PAD_LEFT);
            $pixPayload = BrCode::payload(
                pixKey: $user->pix_key,
                merchantName: $user->name,
                merchantCity: $user->city ?: $contract->property->city,
                amountCents: $openComp ? $openComp->amount_cents : $pixTarget->amount_cents,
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

        // Histórico dos últimos 12 meses (ou ano corrente)
        $history = $contract->competencies->take(12);

        return view('portal.show', [
            'contract' => $contract,
            'property' => $contract->property,
            'landlord' => $user,
            'today' => $today,
            'currentComp' => $currentComp,
            'openComp' => $openComp,
            'pixPayload' => $pixPayload,
            'pixQrSvg' => $pixQrSvg,
            'latestReceipt' => $latestReceipt,
            'history' => $history,
        ]);
    }
}
