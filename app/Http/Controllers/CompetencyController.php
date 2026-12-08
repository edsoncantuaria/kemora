<?php

namespace App\Http\Controllers;

use App\Domain\Money\AmountInWords;
use App\Models\Competency;
use App\Models\Receipt;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompetencyController extends Controller
{
    public function receive(Request $request, Competency $competency): RedirectResponse
    {
        $this->authorize('update', $competency);

        $data = $request->validate([
            'received_at' => ['required', 'date'],
            'payment_method' => ['required', 'string', Rule::in(Competency::PAYMENT_METHODS)],
            'emit_receipt' => ['nullable', 'boolean'],
        ], [
            'received_at.required' => 'Informe a data do recebimento.',
            'received_at.date' => 'A data do recebimento é inválida.',
            'payment_method.required' => 'Informe a forma de recebimento.',
            'payment_method.in' => 'A forma de recebimento é inválida.',
        ]);

        $competency->update([
            'received_at' => $data['received_at'],
            'payment_method' => $data['payment_method'],
        ]);

        if ($request->boolean('emit_receipt')) {
            $existing = Receipt::query()
                ->where('competency_id', $competency->id)
                ->whereNull('cancelled_at')
                ->first();

            if (! $existing) {
                $competency->load('contract.property');
                $user = $request->user();
                $contract = $competency->contract;
                $property = $contract->property;
                $number = Receipt::nextNumberForUser($user->id);
                $issuedOn = CarbonImmutable::today('America/Sao_Paulo');
                $reference = CarbonImmutable::parse($competency->reference_month);

                $existing = Receipt::query()->create([
                    'user_id' => $user->id,
                    'competency_id' => $competency->id,
                    'number' => $number['number'],
                    'number_int' => $number['number_int'],
                    'landlord_name' => $user->name,
                    'landlord_cpf' => $user->cpf,
                    'landlord_city' => $user->city,
                    'tenant_name' => $contract->tenant_name,
                    'tenant_document' => $contract->tenant_document,
                    'property_nickname' => $property->nickname,
                    'property_address' => $property->address,
                    'property_city_state' => $property->city.'/'.$property->state,
                    'reference_month' => $reference->startOfMonth()->toDateString(),
                    'period_label' => ucfirst($reference->locale('pt_BR')->translatedFormat('F/Y')),
                    'amount_cents' => $competency->amount_cents,
                    'amount_words' => AmountInWords::fromCents((int) $competency->amount_cents),
                    'received_on' => CarbonImmutable::parse($competency->received_at)->toDateString(),
                    'payment_method' => (string) $competency->payment_method,
                    'issued_on' => $issuedOn->toDateString(),
                    'issued_place' => $user->city,
                ]);
            }

            return back()
                ->with('status', 'Recebimento registrado · recibo '.$existing->number.' emitido.')
                ->with('born_receipt_id', $existing->id);
        }

        return back()->with('status', 'Recebimento registrado.');
    }

    public function undoReceive(Request $request, Competency $competency): RedirectResponse
    {
        $this->authorize('update', $competency);

        $activeReceipt = Receipt::query()
            ->where('competency_id', $competency->id)
            ->whereNull('cancelled_at')
            ->first();

        if ($activeReceipt) {
            if ($request->boolean('cancel_receipt')) {
                $activeReceipt->update([
                    'cancelled_at' => now(),
                    'cancel_reason' => 'Recebimento desfeito pelo locador no quadro do mês.',
                ]);
            } else {
                return back()->withErrors(['competency' => 'Cancele o recibo antes de desfazer o recebimento.']);
            }
        }

        $competency->update([
            'received_at' => null,
            'payment_method' => null,
        ]);

        return back()->with('status', 'Recebimento desfeito. A competência voltou para "a receber".');
    }

    public function updateAmount(Request $request, Competency $competency): RedirectResponse
    {
        $this->authorize('update', $competency);

        $data = $request->validate([
            'amount_brl' => ['required', 'string'],
            'adjust_note' => ['nullable', 'string', 'max:255'],
            'apply_forward' => ['nullable', 'boolean'],
        ], [
            'amount_brl.required' => 'Informe o valor.',
        ]);

        $cents = $this->parseBrlToCents($data['amount_brl']);
        if ($cents === null || $cents <= 0) {
            return back()->withErrors(['amount_brl' => 'Informe um valor válido maior que zero.']);
        }

        $competency->update([
            'amount_cents' => $cents,
            'manually_adjusted' => true,
            'adjust_note' => isset($data['adjust_note']) && trim($data['adjust_note']) !== '' ? trim($data['adjust_note']) : $competency->adjust_note,
        ]);

        if ($request->boolean('apply_forward')) {
            $referenceMonth = CarbonImmutable::parse($competency->reference_month);
            Competency::query()
                ->where('contract_id', $competency->contract_id)
                ->whereDate('reference_month', '>', $referenceMonth->toDateString())
                ->whereNull('received_at')
                ->update([
                    'amount_cents' => $cents,
                    'manually_adjusted' => true,
                ]);
        }

        return back()->with('status', 'Valor atualizado.');
    }

    private function parseBrlToCents(string $value): ?int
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

        return (int) round(((float) $clean) * 100);
    }
}
