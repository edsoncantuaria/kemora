<?php

namespace App\Http\Controllers;

use App\Models\Competency;
use App\Models\Payment;
use App\Models\Receipt;
use App\Services\PaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class CompetencyController extends Controller
{
    public function receive(Request $request, Competency $competency, PaymentService $payments): RedirectResponse
    {
        $this->authorize('update', $competency);

        $data = $request->validate([
            'received_at' => ['required', 'date'],
            'payment_method' => ['required', 'string', Rule::in(Competency::PAYMENT_METHODS)],
            'amount_brl' => ['nullable', 'string'],
            'amount_cents' => ['nullable', 'integer'],
            'emit_receipt' => ['nullable', 'boolean'],
        ], [
            'received_at.required' => __('Informe a data do recebimento.'),
            'received_at.date' => __('A data do recebimento é inválida.'),
            'payment_method.required' => __('Informe a forma de recebimento.'),
            'payment_method.in' => __('A forma de recebimento é inválida.'),
        ]);

        $remaining = $competency->remainingCents();
        if ($remaining <= 0) {
            return back()->withErrors(['competency' => __('Esta competência já está quitada.')]);
        }

        $amountCents = $remaining;
        if (isset($data['amount_cents'])) {
            $amountCents = (int) $data['amount_cents'];
        } elseif (isset($data['amount_brl']) && trim((string) $data['amount_brl']) !== '') {
            $parsed = $payments->parseBrlToCents((string) $data['amount_brl']);
            if ($parsed === null) {
                return back()->withErrors(['amount_brl' => __('Informe um valor válido maior que zero.')]);
            }
            $amountCents = $parsed;
        }

        if ($amountCents <= 0) {
            return back()->withErrors(['amount_brl' => __('Informe um valor maior que zero.')]);
        }

        if ($amountCents > $remaining) {
            return back()->withErrors([
                'amount_brl' => __('O valor não pode ultrapassar o restante a receber (:amount).', ['amount' => 'R$ '.number_format($remaining / 100, 2, ',', '.')]),
            ]);
        }

        try {
            $result = $payments->recordPayment(
                user: $request->user(),
                competency: $competency,
                amountCents: $amountCents,
                paidOn: CarbonImmutable::parse($data['received_at']),
                paymentMethod: $data['payment_method'],
                emitReceipt: $request->boolean('emit_receipt'),
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['amount_brl' => $e->getMessage()]);
        }

        $competency->refresh();
        $receipt = $result['receipt'];
        $prefix = $competency->isPaid() ? 'Recebimento registrado' : 'Recebimento parcial registrado';

        if ($receipt !== null) {
            return back()
                ->with('status', $prefix.' · recibo '.$receipt->number.' emitido.')
                ->with('born_receipt_id', $receipt->id);
        }

        return back()->with('status', $prefix.'.');
    }

    public function undoReceive(Request $request, Competency $competency): RedirectResponse
    {
        $this->authorize('update', $competency);

        $activeReceipts = Receipt::query()
            ->where('competency_id', $competency->id)
            ->whereNull('cancelled_at')
            ->get();

        if ($activeReceipts->isNotEmpty()) {
            if ($request->boolean('cancel_receipt')) {
                Receipt::query()
                    ->where('competency_id', $competency->id)
                    ->whereNull('cancelled_at')
                    ->update([
                        'cancelled_at' => now(),
                        'cancel_reason' => __('Recebimento desfeito pelo locador no quadro do mês.'),
                    ]);
            } else {
                return back()->withErrors(['competency' => __('Cancele o recibo antes de desfazer o recebimento.')]);
            }
        }

        $competency->payments()->whereNotNull('paid_on')->delete();
        $competency->update([
            'received_at' => null,
            'payment_method' => null,
        ]);

        return back()->with('status', 'Recebimento desfeito. A competência voltou para "a receber".');
    }

    public function createInstallments(Request $request, Competency $competency, PaymentService $payments): RedirectResponse
    {
        $this->authorize('update', $competency);

        $data = $request->validate([
            'installments' => ['required', 'integer', 'min:2', 'max:12'],
            'first_due_on' => ['required', 'date'],
        ], [
            'installments.required' => __('Informe o número de parcelas.'),
            'installments.integer' => __('Informe um número inteiro de parcelas.'),
            'installments.min' => 'O parcelamento deve ter entre 2 e 12 parcelas.',
            'installments.max' => 'O parcelamento deve ter entre 2 e 12 parcelas.',
            'first_due_on.required' => __('Informe o vencimento da primeira parcela.'),
            'first_due_on.date' => __('A data do primeiro vencimento é inválida.'),
        ]);

        try {
            $payments->createInstallments(
                competency: $competency,
                count: (int) $data['installments'],
                firstDueOn: CarbonImmutable::parse($data['first_due_on']),
                today: CarbonImmutable::today('America/Sao_Paulo'),
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['installments' => $e->getMessage()]);
        }

        return back()->with('status', 'Parcelamento em '.$data['installments'].'x criado.');
    }

    public function payInstallment(Request $request, Competency $competency, Payment $payment, PaymentService $payments): RedirectResponse
    {
        $this->authorize('update', $competency);

        $data = $request->validate([
            'received_at' => ['required', 'date'],
            'payment_method' => ['required', 'string', Rule::in(Competency::PAYMENT_METHODS)],
            'emit_receipt' => ['nullable', 'boolean'],
        ], [
            'received_at.required' => __('Informe a data do recebimento.'),
            'received_at.date' => __('A data do recebimento é inválida.'),
            'payment_method.required' => __('Informe a forma de recebimento.'),
            'payment_method.in' => __('A forma de recebimento é inválida.'),
        ]);

        try {
            $result = $payments->payInstallment(
                user: $request->user(),
                competency: $competency,
                payment: $payment,
                paidOn: CarbonImmutable::parse($data['received_at']),
                paymentMethod: $data['payment_method'],
                emitReceipt: $request->boolean('emit_receipt'),
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        $label = $result['payment']->kindLabel();
        $receipt = $result['receipt'];

        if ($receipt !== null) {
            return back()
                ->with('status', $label.' recebida · recibo '.$receipt->number.' emitido.')
                ->with('born_receipt_id', $receipt->id);
        }

        return back()->with('status', $label.' marcada como recebida.');
    }

    public function cancelInstallments(Competency $competency, PaymentService $payments): RedirectResponse
    {
        $this->authorize('update', $competency);

        try {
            $payments->cancelInstallments($competency);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['installments' => $e->getMessage()]);
        }

        return back()->with('status', 'Parcelas em aberto canceladas. Pagamentos já confirmados foram mantidos.');
    }

    public function refundPayment(Competency $competency, Payment $payment, PaymentService $payments): RedirectResponse
    {
        $this->authorize('update', $competency);

        try {
            $payments->refundPayment($competency, $payment);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return back()->with('status', 'Pagamento estornado.');
    }

    public function updateAmount(Request $request, Competency $competency, PaymentService $payments): RedirectResponse
    {
        $this->authorize('update', $competency);

        $data = $request->validate([
            'amount_brl' => ['required', 'string'],
            'adjust_note' => ['nullable', 'string', 'max:255'],
            'apply_forward' => ['nullable', 'boolean'],
        ], [
            'amount_brl.required' => __('Informe o valor.'),
        ]);

        $cents = $payments->parseBrlToCents($data['amount_brl']);
        if ($cents === null || $cents <= 0) {
            return back()->withErrors(['amount_brl' => __('Informe um valor válido maior que zero.')]);
        }

        $receivedCents = $competency->receivedCents();
        if ($cents < $receivedCents) {
            return back()->withErrors([
                'amount_brl' => __('O valor não pode ser menor do que já foi recebido (:amount).', ['amount' => 'R$ '.number_format($receivedCents / 100, 2, ',', '.')]),
            ]);
        }

        $competency->update([
            'amount_cents' => $cents,
            'manually_adjusted' => true,
            'adjust_note' => isset($data['adjust_note']) && trim($data['adjust_note']) !== '' ? trim($data['adjust_note']) : $competency->adjust_note,
        ]);

        $competency->syncSettlementMarkers();

        if ($request->boolean('apply_forward')) {
            $referenceMonth = CarbonImmutable::parse($competency->reference_month);
            Competency::query()
                ->where('contract_id', $competency->contract_id)
                ->whereDate('reference_month', '>', $referenceMonth->toDateString())
                ->whereNull('received_at')
                ->whereDoesntHave('payments')
                ->update([
                    'amount_cents' => $cents,
                    'manually_adjusted' => true,
                ]);
        }

        return back()->with('status', 'Valor atualizado.');
    }
}
