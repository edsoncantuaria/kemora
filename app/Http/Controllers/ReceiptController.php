<?php

namespace App\Http\Controllers;

use App\Domain\Money\AmountInWords;
use App\Exceptions\MailNotConfiguredException;
use App\Mail\ReceiptMail;
use App\Models\Competency;
use App\Models\Payment;
use App\Models\Receipt;
use App\Services\MailDelivery;
use App\Services\PaymentService;
use App\Services\TenantIdentity;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function index(Request $request): View
    {
        $userId = $request->user()->id;

        $query = Receipt::query()
            ->where('user_id', $userId)
            ->with(['competency.contract.property', 'payment']);

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('number', 'like', "%{$search}%")
                    ->orWhere('tenant_name', 'like', "%{$search}%")
                    ->orWhere('property_nickname', 'like', "%{$search}%");
            });
        }

        $statusFilter = (string) $request->query('status', 'todos');
        if ($statusFilter === 'ativos') {
            $query->whereNull('cancelled_at');
        } elseif ($statusFilter === 'cancelados') {
            $query->whereNotNull('cancelled_at');
        }

        $order = (string) $request->query('ordem', 'recentes');
        if ($order === 'antigos') {
            $query->orderBy('number_int');
        } else {
            $query->orderByDesc('number_int');
        }

        $firstNumber = Receipt::query()->where('user_id', $userId)->orderBy('number_int')->value('number');
        $lastNumber = Receipt::query()->where('user_id', $userId)->orderByDesc('number_int')->value('number');

        return view('receipts.index', [
            'receipts' => $query->paginate(50)->withQueryString(),
            'search' => $search,
            'statusFilter' => $statusFilter,
            'order' => $order,
            'firstNumber' => $firstNumber,
            'lastNumber' => $lastNumber,
        ]);
    }

    public function store(Request $request, Competency $competency, PaymentService $payments): RedirectResponse
    {
        $this->authorize('update', $competency);

        $competency->load('contract.property', 'receipt', 'payments');

        $paymentId = $request->input('payment_id');
        if ($paymentId !== null && $paymentId !== '') {
            $payment = Payment::query()
                ->where('competency_id', $competency->id)
                ->where('id', (int) $paymentId)
                ->first();

            if (! $payment || ! $payment->isPaid()) {
                return back()->withErrors(['receipt' => __('Selecione um pagamento já confirmado para emitir o recibo.')]);
            }

            $existingForPayment = Receipt::query()
                ->where('payment_id', $payment->id)
                ->whereNull('cancelled_at')
                ->first();

            if ($existingForPayment) {
                return redirect()->route('receipts.show', $existingForPayment)->with('status', __('Este pagamento já tem um recibo ativo.'));
            }

            $receipt = $payments->issueReceiptForPayment($request->user(), $competency, $payment);

            return redirect()->route('receipts.show', $receipt)->with('status', __('Recibo emitido.'));
        }

        if (! $competency->isPaid()) {
            return back()->withErrors(['receipt' => __('Marque o recebimento antes de emitir o recibo.')]);
        }

        $existing = Receipt::query()
            ->where('competency_id', $competency->id)
            ->whereNull('cancelled_at')
            ->first();

        if ($existing) {
            return redirect()->route('receipts.show', $existing)->with('status', __('Esta competência já tem um recibo ativo.'));
        }

        $singleIntegralPayment = $competency->payments
            ->filter(fn (Payment $p) => $p->isPaid())
            ->values();

        if ($singleIntegralPayment->count() === 1) {
            /** @var Payment $payment */
            $payment = $singleIntegralPayment->first();
            $receipt = $payments->issueReceiptForPayment($request->user(), $competency, $payment);

            return redirect()->route('receipts.show', $receipt)->with('status', __('Recibo emitido.'));
        }

        $user = $request->user();
        $contract = $competency->contract;
        $property = $contract->property;

        $number = Receipt::nextNumberForUser($user->id);
        $issuedOn = CarbonImmutable::today('America/Sao_Paulo');
        $reference = CarbonImmutable::parse($competency->reference_month);

        $receipt = Receipt::query()->create([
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
            'period_label' => ucfirst($reference->locale(app()->getLocale())->translatedFormat('F/Y')),
            'amount_cents' => $competency->amount_cents,
            'amount_words' => AmountInWords::fromCents((int) $competency->amount_cents),
            'received_on' => $competency->received_at ? CarbonImmutable::parse($competency->received_at)->toDateString() : null,
            'payment_method' => (string) $competency->payment_method,
            'issued_on' => $issuedOn->toDateString(),
            'issued_place' => $user->city,
        ]);

        return redirect()->route('receipts.show', $receipt)->with('status', __('Recibo emitido.'));
    }

    public function show(Request $request, Receipt $receipt, TenantIdentity $identity): View
    {
        $this->authorize('view', $receipt);

        $receipt->load(['competency.contract.property', 'competency.payments', 'payment']);

        $identity->prepareSharing($receipt->competency->contract);

        $expiresAt = now('America/Sao_Paulo')->addDays(30);
        $signedUrl = URL::temporarySignedRoute('receipts.public', $expiresAt, ['receipt' => $receipt->id]);

        $phoneDigits = preg_replace('/\D/', '', (string) ($receipt->competency->contract->tenant_phone ?? '')) ?? '';
        $whatsText = rawurlencode(
            __('Recibo :number — :amount (:period, :property). Link: :url', ['number' => $receipt->number, 'amount' => $receipt->formattedAmount(), 'period' => $receipt->period_label, 'property' => $receipt->property_nickname, 'url' => $signedUrl])
        );
        $whatsappUrl = $phoneDigits !== ''
            ? 'https://wa.me/'.(strlen($phoneDigits) > 11 ? $phoneDigits : '55'.$phoneDigits).'?text='.$whatsText
            : 'https://wa.me/?text='.$whatsText;

        return view('receipts.show', [
            'receipt' => $receipt,
            'signedUrl' => $signedUrl,
            'signedUntil' => $expiresAt,
            'whatsappUrl' => $whatsappUrl,
        ]);
    }

    public function pdf(Request $request, Receipt $receipt)
    {
        $this->authorize('view', $receipt);

        $receipt->load(['competency.contract.property', 'competency.payments', 'payment']);
        $receipt->increment('reprint_count');
        $receipt->refresh();

        $pdf = Pdf::loadView('receipts.pdf', [
            'receipt' => $receipt,
            'public' => false,
        ])->setPaper('a4');

        $filename = 'recibo-'.$receipt->number.'.pdf';

        return $pdf->download($filename);
    }

    public function publicPdf(Request $request, Receipt $receipt)
    {
        $receipt->load(['competency.contract.property', 'competency.payments', 'payment']);
        $receipt->increment('reprint_count');
        $receipt->refresh();

        $pdf = Pdf::loadView('receipts.pdf', [
            'receipt' => $receipt,
            'public' => true,
        ])->setPaper('a4');

        $filename = 'recibo-'.$receipt->number.'.pdf';

        return $pdf->download($filename);
    }

    public function cancel(Request $request, Receipt $receipt): RedirectResponse
    {
        $this->authorize('update', $receipt);

        if ($receipt->isCancelled()) {
            return back()->withErrors(['receipt' => __('Este recibo já está cancelado.')]);
        }

        $data = $request->validate([
            'cancel_reason' => ['required', 'string', 'max:500'],
        ], [
            'cancel_reason.required' => __('Informe o motivo do cancelamento.'),
        ]);

        $receipt->update([
            'cancelled_at' => now(),
            'cancel_reason' => $data['cancel_reason'],
        ]);

        if ($receipt->payment_id !== null) {
            Payment::query()
                ->where('id', $receipt->payment_id)
                ->where('receipt_id', $receipt->id)
                ->update(['receipt_id' => null]);
        }

        return back()->with('status', __('Recibo cancelado. A sequência não pula número.'));
    }

    public function sendEmail(Request $request, Receipt $receipt, MailDelivery $mail): RedirectResponse
    {
        $this->authorize('view', $receipt);

        $receipt->loadMissing('competency.contract');
        $email = trim((string) ($receipt->competency->contract->tenant_email ?? ''));

        if ($email === '') {
            return back()->withErrors(['email' => __('Cadastre o e-mail do inquilino no contrato para enviar o recibo.')]);
        }

        try {
            $mail->send($email, new ReceiptMail($receipt));
        } catch (MailNotConfiguredException $e) {
            return back()->withErrors(['email' => $e->getMessage()]);
        }

        return back()->with('status', __('Recibo :number enviado para :email.', ['number' => $receipt->number, 'email' => $email]));
    }

    public function publicShow(Request $request, Receipt $receipt): View
    {
        $receipt->load(['competency.contract.property', 'competency.payments', 'payment']);

        $expiresTs = $request->query('expires');
        $validUntil = is_numeric($expiresTs)
            ? CarbonImmutable::createFromTimestamp((int) $expiresTs, 'America/Sao_Paulo')
            : CarbonImmutable::parse($receipt->issued_on)->addDays(30);

        $pdfUrl = URL::temporarySignedRoute('receipts.public-pdf', $validUntil, ['receipt' => $receipt->id]);

        return view('receipts.public', [
            'receipt' => $receipt,
            'validUntil' => $validUntil,
            'pdfUrl' => $pdfUrl,
        ]);
    }
}
