<?php

namespace App\Services;

use App\Domain\Money\AmountInWords;
use App\Models\Competency;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentService
{
    /**
     * @return array{payment: Payment, receipt: Receipt|null}
     */
    public function recordPayment(
        User $user,
        Competency $competency,
        int $amountCents,
        CarbonImmutable $paidOn,
        string $paymentMethod,
        bool $emitReceipt = false,
    ): array {
        return DB::transaction(function () use ($user, $competency, $amountCents, $paidOn, $paymentMethod, $emitReceipt): array {
            $competency->unsetRelation('payments');
            $remaining = $competency->remainingCents();

            if ($remaining <= 0) {
                throw new InvalidArgumentException(__('Esta competência já está quitada.'));
            }

            if ($amountCents <= 0 || $amountCents > $remaining) {
                throw new InvalidArgumentException(__('O valor deve ser maior que zero e até o restante a receber.'));
            }

            $hasPlan = $competency->hasActiveInstallmentPlan();
            if ($hasPlan && $amountCents < $remaining) {
                throw new InvalidArgumentException(__('Esta competência tem parcelamento ativo: baixe as parcelas ou cancele o plano antes de registrar outro valor.'));
            }

            $kind = $amountCents === $remaining ? Payment::KIND_INTEGRAL : Payment::KIND_PARTIAL;

            $payment = Payment::query()->create([
                'competency_id' => $competency->id,
                'amount_cents' => $amountCents,
                'paid_on' => $paidOn->toDateString(),
                'payment_method' => $paymentMethod,
                'kind' => $kind,
            ]);

            if ($hasPlan) {
                // O pagamento direto fechou o saldo: as parcelas agendadas deixam de fazer sentido.
                $competency->payments()
                    ->where('kind', Payment::KIND_INSTALLMENT)
                    ->whereNull('paid_on')
                    ->delete();
            }

            $competency->syncSettlementMarkers();

            $receipt = null;
            if ($emitReceipt) {
                $receipt = $this->issueReceiptForPayment($user, $competency, $payment);
            }

            return [
                'payment' => $payment->fresh() ?? $payment,
                'receipt' => $receipt,
            ];
        });
    }

    /**
     * @return array<int, Payment>
     */
    public function createInstallments(
        Competency $competency,
        int $count,
        CarbonImmutable $firstDueOn,
        ?CarbonImmutable $today = null,
    ): array {
        if ($count < 2 || $count > 12) {
            throw new InvalidArgumentException('Escolha entre 2 e 12 parcelas.');
        }

        return DB::transaction(function () use ($competency, $count, $firstDueOn, $today): array {
            $competency->unsetRelation('payments');

            if (! $competency->canBeInstallmented($today)) {
                throw new InvalidArgumentException(__('Só é possível parcelar competências atrasadas com valor em aberto e sem parcelamento ativo.'));
            }

            $remaining = $competency->remainingCents();
            $base = intdiv($remaining, $count);
            if ($base <= 0) {
                throw new InvalidArgumentException(__('O valor restante é muito baixo para dividir nesse número de parcelas.'));
            }
            $remainder = $remaining - ($base * $count);
            $group = 'PAR-'.$competency->id.'-'.time();

            $created = [];
            for ($i = 1; $i <= $count; $i++) {
                $dueOn = $firstDueOn->addMonthsNoOverflow($i - 1);
                $created[] = Payment::query()->create([
                    'competency_id' => $competency->id,
                    'amount_cents' => $i === $count ? ($base + $remainder) : $base,
                    'paid_on' => null,
                    'payment_method' => null,
                    'kind' => Payment::KIND_INSTALLMENT,
                    'installment_no' => $i,
                    'installment_total' => $count,
                    'installment_group' => $group,
                    'due_on' => $dueOn->toDateString(),
                ]);
            }

            return $created;
        });
    }

    /**
     * @return array{payment: Payment, receipt: Receipt|null}
     */
    public function payInstallment(
        User $user,
        Competency $competency,
        Payment $payment,
        CarbonImmutable $paidOn,
        string $paymentMethod,
        bool $emitReceipt = false,
    ): array {
        if ($payment->competency_id !== $competency->id || $payment->kind !== Payment::KIND_INSTALLMENT) {
            throw new InvalidArgumentException(__('Parcela inválida para esta competência.'));
        }

        if ($payment->isPaid()) {
            throw new InvalidArgumentException(__('Esta parcela já foi marcada como paga.'));
        }

        return DB::transaction(function () use ($user, $competency, $payment, $paidOn, $paymentMethod, $emitReceipt): array {
            $payment->update([
                'paid_on' => $paidOn->toDateString(),
                'payment_method' => $paymentMethod,
            ]);

            $competency->syncSettlementMarkers();

            $receipt = null;
            if ($emitReceipt) {
                $receipt = $this->issueReceiptForPayment($user, $competency, $payment);
            }

            return [
                'payment' => $payment->fresh() ?? $payment,
                'receipt' => $receipt,
            ];
        });
    }

    public function cancelInstallments(Competency $competency): int
    {
        return DB::transaction(function () use ($competency): int {
            $competency->unsetRelation('payments');

            if (! $competency->hasActiveInstallmentPlan()) {
                throw new InvalidArgumentException(__('Não há parcelas agendadas em aberto para cancelar.'));
            }

            $deleted = $competency->payments()
                ->where('kind', Payment::KIND_INSTALLMENT)
                ->whereNull('paid_on')
                ->delete();

            $competency->syncSettlementMarkers();

            return $deleted;
        });
    }

    public function refundPayment(Competency $competency, Payment $payment): void
    {
        if ($payment->competency_id !== $competency->id) {
            throw new InvalidArgumentException(__('Pagamento inválido para esta competência.'));
        }

        if (! $payment->isPaid()) {
            throw new InvalidArgumentException(__('Este pagamento ainda não foi confirmado.'));
        }

        DB::transaction(function () use ($competency, $payment): void {
            Receipt::query()
                ->where('payment_id', $payment->id)
                ->whereNull('cancelled_at')
                ->update([
                    'cancelled_at' => now(),
                    'cancel_reason' => __('Pagamento estornado pelo locador'),
                ]);

            if ($payment->kind === Payment::KIND_INSTALLMENT && $payment->installment_group !== null) {
                $hasOtherInGroup = Payment::query()
                    ->where('competency_id', $competency->id)
                    ->where('installment_group', $payment->installment_group)
                    ->where('id', '!=', $payment->id)
                    ->exists();

                if ($hasOtherInGroup) {
                    $payment->update([
                        'paid_on' => null,
                        'payment_method' => null,
                        'receipt_id' => null,
                    ]);
                } else {
                    $payment->delete();
                }
            } else {
                $payment->delete();
            }

            $competency->syncSettlementMarkers();
        });
    }

    public function issueReceiptForPayment(User $user, Competency $competency, Payment $payment): Receipt
    {
        $existing = Receipt::query()
            ->where('payment_id', $payment->id)
            ->whereNull('cancelled_at')
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $competency->loadMissing('contract.property');
        $contract = $competency->contract;
        $property = $contract->property;

        $number = Receipt::nextNumberForUser($user->id);
        $issuedOn = CarbonImmutable::today('America/Sao_Paulo');
        $reference = CarbonImmutable::parse($competency->reference_month);
        $periodLabel = ucfirst($reference->locale('pt_BR')->translatedFormat('F/Y')).$payment->periodSuffix();

        $receipt = Receipt::query()->create([
            'user_id' => $user->id,
            'competency_id' => $competency->id,
            'payment_id' => $payment->id,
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
            'period_label' => $periodLabel,
            'amount_cents' => $payment->amount_cents,
            'amount_words' => AmountInWords::fromCents((int) $payment->amount_cents),
            'received_on' => $payment->paid_on ? CarbonImmutable::parse($payment->paid_on)->toDateString() : $issuedOn->toDateString(),
            'payment_method' => (string) ($payment->payment_method ?: 'pix'),
            'issued_on' => $issuedOn->toDateString(),
            'issued_place' => $user->city,
        ]);

        $payment->update(['receipt_id' => $receipt->id]);

        return $receipt;
    }

    public function parseBrlToCents(?string $value): ?int
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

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
