<?php

namespace App\Http\Controllers;

use App\Domain\Pix\BrCode;
use App\Domain\Rent\AdjustmentSimulator;
use App\Exceptions\MailNotConfiguredException;
use App\Http\Requests\ContractRequest;
use App\Mail\RentReminderMail;
use App\Models\Competency;
use App\Models\Contract;
use App\Models\Payment;
use App\Models\Property;
use App\Services\CompetencySynchronizer;
use App\Services\MailDelivery;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContractController extends Controller
{
    public function create(Property $property): View
    {
        $this->authorize('view', $property);

        return view('contracts.form', [
            'property' => $property,
            'contract' => null,
        ]);
    }

    public function store(ContractRequest $request, Property $property, CompetencySynchronizer $synchronizer): RedirectResponse
    {
        $this->authorize('update', $property);

        $data = $request->validated();
        $data['property_id'] = $property->id;

        $contract = Contract::query()->create($data);
        $synchronizer->sync($contract, CarbonImmutable::today('America/Sao_Paulo')->startOfMonth());

        return redirect()->route('properties.index')->with('status', __('Contrato cadastrado.'));
    }

    public function edit(Contract $contract): View
    {
        $this->authorize('view', $contract);

        $contract->load('property');

        return view('contracts.form', [
            'property' => $contract->property,
            'contract' => $contract,
        ]);
    }

    public function update(ContractRequest $request, Contract $contract, CompetencySynchronizer $synchronizer): RedirectResponse
    {
        $this->authorize('update', $contract);

        $contract->update($request->validated());
        $synchronizer->sync($contract, CarbonImmutable::today('America/Sao_Paulo')->startOfMonth());

        return redirect()->route('contracts.show', $contract)->with('status', __('Contrato atualizado.'));
    }

    public function show(Request $request, Contract $contract): View
    {
        $this->authorize('view', $contract);

        $today = CarbonImmutable::today('America/Sao_Paulo');
        $year = $today->year;

        $contract->load([
            'property.user',
            'competencies' => fn ($q) => $q->orderByDesc('reference_month')->with(['receipt', 'activeReceipts', 'payments.receipt']),
        ]);

        $user = $contract->property->user;
        $nextDueBase = $today->startOfMonth()->addMonthNoOverflow();
        $defaultFirstDueOn = $nextDueBase->day(min($contract->due_day, $nextDueBase->daysInMonth))->toDateString();

        $compExtras = [];
        foreach ($contract->competencies->take(18) as $comp) {
            $rem = $comp->remainingCents();
            $pixAmount = $rem > 0 ? $rem : (int) $comp->amount_cents;
            $pixPayload = '';
            $pixQrSvg = '';
            if ($user->pix_key && $rem > 0) {
                $txid = 'KEM'.CarbonImmutable::parse($comp->reference_month)->format('Ym').str_pad((string) $contract->property_id, 2, '0', STR_PAD_LEFT);
                $pixPayload = BrCode::payload(
                    pixKey: $user->pix_key,
                    merchantName: $user->name,
                    merchantCity: $user->city ?: $contract->property->city,
                    amountCents: $pixAmount,
                    txid: $txid,
                );
                $pixQrSvg = BrCode::svgMatrix($pixPayload);
            }

            $paidPayments = $comp->payments->filter(fn (Payment $p) => $p->isPaid())->values();
            $paymentsPayload = $paidPayments->map(fn (Payment $p): array => [
                'id' => $p->id,
                'kind_label' => $p->kindLabel(),
                'amount_formatted' => $p->formattedAmount(),
                'paid_on' => $p->paid_on ? CarbonImmutable::parse($p->paid_on)->format('d/m/Y') : '—',
                'method' => $p->paymentMethodLabel(),
                'receipt_number' => $p->receipt?->number,
                'receipt_url' => $p->receipt ? route('receipts.show', $p->receipt) : null,
                'emit_receipt_url' => $p->receipt ? null : route('receipts.store', $comp),
                'refund_url' => route('competencies.payments.refund', [$comp, $p]),
            ])->all();

            $compExtras[$comp->id] = [
                'pix_payload' => $pixPayload,
                'pix_qr_svg' => $pixQrSvg,
                'payments_payload' => $paymentsPayload,
                'installments' => $comp->payments->filter(fn (Payment $p) => $p->kind === Payment::KIND_INSTALLMENT)->sortBy('installment_no')->values(),
            ];
        }

        $userPropertiesCount = Property::query()
            ->where('user_id', $contract->property->user_id)
            ->count();

        $propertyPosition = Property::query()
            ->where('user_id', $contract->property->user_id)
            ->where('id', '<=', $contract->property_id)
            ->count();

        $yearComps = $contract->competencies
            ->filter(fn (Competency $c) => CarbonImmutable::parse($c->reference_month)->year === $year)
            ->sortBy('reference_month')
            ->values();

        // Opções de meses futuros (próximos 12 meses a partir do mês seguinte)
        $futureMonths = [];
        $cursor = $today->startOfMonth()->addMonthNoOverflow();
        for ($i = 0; $i < 12; $i++) {
            $futureMonths[] = [
                'value' => $cursor->format('Y-m'),
                'label' => ucfirst($cursor->locale(app()->getLocale())->translatedFormat('F/Y')),
            ];
            $cursor = $cursor->addMonthNoOverflow();
        }

        return view('contracts.show', [
            'contract' => $contract,
            'today' => $today,
            'year' => $year,
            'yearComps' => $yearComps,
            'userPropertiesCount' => $userPropertiesCount,
            'propertyPosition' => $propertyPosition,
            'indices' => AdjustmentSimulator::referenceIndices(),
            'futureMonths' => $futureMonths,
            'defaultFirstDueOn' => $defaultFirstDueOn,
            'compExtras' => $compExtras,
        ]);
    }

    public function scheduleAdjustment(Request $request, Contract $contract, CompetencySynchronizer $synchronizer): RedirectResponse
    {
        $this->authorize('update', $contract);

        $today = CarbonImmutable::today('America/Sao_Paulo');

        $data = $request->validate([
            'index' => ['required', 'string', Rule::in(AdjustmentSimulator::validIndexes())],
            'rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'fixed_amount' => ['nullable', 'string'],
            'from_month' => ['required', 'date_format:Y-m'],
        ], [
            'index.required' => __('Escolha o índice ou valor fixo.'),
            'index.in' => __('Índice inválido.'),
            'rate.numeric' => __('Informe um percentual válido.'),
            'rate.min' => __('O percentual deve ficar entre 0% e 100%.'),
            'rate.max' => __('O percentual deve ficar entre 0% e 100%.'),
            'from_month.required' => __('Escolha o mês de início do reajuste.'),
            'from_month.date_format' => __('Mês inválido.'),
        ]);

        $fromMonth = CarbonImmutable::createFromFormat('Y-m-d', $data['from_month'].'-01', 'America/Sao_Paulo');
        if (! $fromMonth instanceof CarbonImmutable || ! $fromMonth->startOfMonth()->gt($today->startOfMonth())) {
            return back()->withErrors(['from_month' => __('Escolha um mês futuro para aplicar o reajuste.')])->withInput();
        }

        $fixedCents = null;
        if ($data['index'] === 'FIXO') {
            $fixedCents = $this->parseAmountToCents((string) ($data['fixed_amount'] ?? ''));
            if ($fixedCents === null || $fixedCents <= 0) {
                return back()->withErrors(['fixed_amount' => __('Informe um novo valor válido maior que zero.')])->withInput();
            }
        }

        $rate = isset($data['rate']) && $data['rate'] !== '' ? (float) $data['rate'] : null;

        $sim = AdjustmentSimulator::simulate(
            currentRentCents: $contract->monthly_rent_cents,
            index: $data['index'],
            rate: $rate,
            fixedCents: $fixedCents,
        );

        $contract->update([
            'scheduled_adjustment_index' => $sim['index'],
            'scheduled_adjustment_rate' => $sim['rate'],
            'scheduled_adjustment_cents' => $sim['new_cents'],
            'scheduled_from_month' => $fromMonth->startOfMonth()->toDateString(),
        ]);

        // Atualiza competências futuras já criadas (sem sobrescrever ajuste manual nem recebidas)
        Competency::query()
            ->where('contract_id', $contract->id)
            ->whereDate('reference_month', '>=', $fromMonth->startOfMonth()->toDateString())
            ->whereNull('received_at')
            ->where('manually_adjusted', false)
            ->update(['amount_cents' => $sim['new_cents']]);

        $synchronizer->sync($contract->fresh(), $today->startOfMonth());

        return back()->with('status', __('Reajuste agendado para :month.', ['month' => ucfirst($fromMonth->locale(app()->getLocale())->translatedFormat('M/Y'))]));
    }

    public function updateChecklist(Request $request, Contract $contract): RedirectResponse
    {
        $this->authorize('update', $contract);

        $items = $contract->resolvedChecklist();
        $checked = array_map('intval', (array) $request->input('checked', []));

        foreach ($items as $idx => $item) {
            $items[$idx]['ok'] = in_array($idx, $checked, true);
        }

        $contract->update(['checklist' => $items]);

        return back()->with('status', __('Checklist de documentos atualizado.'));
    }

    public function sendReminder(Request $request, Contract $contract, MailDelivery $mail): RedirectResponse
    {
        $this->authorize('view', $contract);

        $email = trim((string) ($contract->tenant_email ?? ''));
        if ($email === '') {
            return back()->withErrors(['email' => __('Cadastre o e-mail do inquilino no contrato para enviar o lembrete.')]);
        }

        $contract->load('property');
        $today = CarbonImmutable::today('America/Sao_Paulo');
        $competency = $contract->competencies()
            ->whereDate('reference_month', $today->startOfMonth()->toDateString())
            ->first();

        try {
            $mail->send($email, new RentReminderMail($contract, $competency));
        } catch (MailNotConfiguredException $e) {
            return back()->withErrors(['email' => $e->getMessage()]);
        }

        return back()->with('status', __('Lembrete enviado para :email.', ['email' => $email]));
    }

    public function end(Request $request, Contract $contract): RedirectResponse
    {
        $this->authorize('update', $contract);

        $startsOn = CarbonImmutable::parse($contract->starts_on);
        $data = $request->validate([
            'ends_on' => ['required', 'date', 'after_or_equal:'.$startsOn->toDateString()],
        ], [
            'ends_on.required' => __('Informe a data de encerramento.'),
            'ends_on.date' => __('A data de encerramento é inválida.'),
            'ends_on.after_or_equal' => __('O encerramento não pode ser anterior ao início do contrato.'),
        ]);

        $contract->update(['ends_on' => $data['ends_on']]);

        return back()->with('status', __('Contrato encerrado.'));
    }

    private function parseAmountToCents(string $value): ?int
    {
        $clean = preg_replace('/[^\d,.\s]/', '', $value);
        if ($clean === null) {
            return null;
        }
        $clean = str_replace(' ', '', trim($clean));
        if (str_contains($clean, ',')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        }
        if ($clean === '' || ! is_numeric($clean)) {
            return null;
        }

        $cents = (int) round(((float) $clean) * 100);

        return $cents > 0 ? $cents : null;
    }
}
