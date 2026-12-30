<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\CompetencyFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Competency extends Model
{
    /**
     * @property int $id
     * @property int $contract_id
     * @property CarbonImmutable $reference_month
     * @property CarbonImmutable $due_on
     * @property int $amount_cents
     * @property CarbonImmutable|null $received_at
     * @property string|null $payment_method
     * @property bool $manually_adjusted
     * @property string|null $adjust_note
     * @property-read Contract $contract
     * @property-read Receipt|null $receipt
     * @property-read Collection<int, Receipt> $receipts
     * @property-read Collection<int, Payment> $payments
     */

    /** @use HasFactory<CompetencyFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'aguardando';

    public const STATUS_LATE = 'atrasado';

    public const STATUS_PARTIAL = 'parcial';

    public const STATUS_PAID = 'recebido';

    /**
     * @var list<string>
     */
    public const PAYMENT_METHODS = ['pix', 'dinheiro', 'transferencia', 'outro'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'contract_id',
        'reference_month',
        'due_on',
        'amount_cents',
        'received_at',
        'payment_method',
        'manually_adjusted',
        'adjust_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reference_month' => 'immutable_date',
            'due_on' => 'immutable_date',
            'received_at' => 'immutable_date',
            'amount_cents' => 'integer',
            'manually_adjusted' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Contract, $this>
     */
    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    /**
     * Active (non-cancelled) receipt for this competency.
     *
     * @return HasOne<Receipt, $this>
     */
    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class)->whereNull('cancelled_at')->latest('id');
    }

    /**
     * All receipts (including cancelled) issued for this competency.
     *
     * @return HasMany<Receipt, $this>
     */
    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class)->orderBy('number_int');
    }

    /**
     * Active (non-cancelled) receipts issued for this competency.
     *
     * @return HasMany<Receipt, $this>
     */
    public function activeReceipts(): HasMany
    {
        return $this->hasMany(Receipt::class)->whereNull('cancelled_at')->orderBy('number_int');
    }

    /**
     * Payments and scheduled installments linked to this competency.
     *
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)
            ->orderByRaw('COALESCE(paid_on, due_on) ASC')
            ->orderBy('installment_no')
            ->orderBy('id');
    }

    public function receivedCents(): int
    {
        if ($this->relationLoaded('payments')) {
            $paidSum = (int) $this->payments
                ->filter(fn (Payment $p) => $p->paid_on !== null)
                ->sum('amount_cents');

            if ($paidSum > 0) {
                return $paidSum;
            }

            if ($this->received_at !== null && $this->payments->isEmpty()) {
                return (int) $this->amount_cents;
            }

            return 0;
        }

        if (! $this->exists) {
            return $this->received_at !== null ? (int) $this->amount_cents : 0;
        }

        $paidSum = (int) $this->payments()->whereNotNull('paid_on')->sum('amount_cents');
        if ($paidSum > 0) {
            return $paidSum;
        }

        if ($this->received_at !== null && ! $this->payments()->exists()) {
            return (int) $this->amount_cents;
        }

        return 0;
    }

    public function remainingCents(): int
    {
        return max(0, (int) $this->amount_cents - $this->receivedCents());
    }

    public function isPartial(): bool
    {
        $received = $this->receivedCents();

        return $received > 0 && $this->remainingCents() > 0;
    }

    public function hasActiveInstallmentPlan(): bool
    {
        if ($this->relationLoaded('payments')) {
            return $this->payments->contains(fn (Payment $p) => $p->kind === Payment::KIND_INSTALLMENT && $p->paid_on === null);
        }

        if (! $this->exists) {
            return false;
        }

        return $this->payments()
            ->where('kind', Payment::KIND_INSTALLMENT)
            ->whereNull('paid_on')
            ->exists();
    }

    public function canBeInstallmented(?CarbonImmutable $today = null): bool
    {
        if ($this->remainingCents() <= 0 || $this->hasActiveInstallmentPlan()) {
            return false;
        }

        $today = ($today ?? CarbonImmutable::today('America/Sao_Paulo'))->startOfDay();

        return CarbonImmutable::parse($this->due_on)->startOfDay()->lt($today);
    }

    /**
     * Sync legacy settlement markers (received_at, payment_method) based on payments.
     */
    public function syncSettlementMarkers(): void
    {
        $this->unsetRelation('payments');
        $paidPayments = $this->payments()
            ->whereNotNull('paid_on')
            ->reorder('paid_on', 'desc')
            ->orderByDesc('id')
            ->get();
        $paidTotal = (int) $paidPayments->sum('amount_cents');

        if ($paidTotal >= (int) $this->amount_cents && $paidPayments->isNotEmpty()) {
            /** @var Payment $latest */
            $latest = $paidPayments->first();
            $this->update([
                'received_at' => $latest->paid_on?->toDateString(),
                'payment_method' => $latest->payment_method,
            ]);
        } else {
            $this->update([
                'received_at' => null,
                'payment_method' => null,
            ]);
        }
    }

    public function status(?CarbonImmutable $today = null): string
    {
        if ($this->isPaid()) {
            return self::STATUS_PAID;
        }

        if ($this->isPartial()) {
            return self::STATUS_PARTIAL;
        }

        $today ??= CarbonImmutable::today();
        $dueOn = CarbonImmutable::parse($this->due_on);

        if ($dueOn->lt($today->startOfDay())) {
            return self::STATUS_LATE;
        }

        return self::STATUS_PENDING;
    }

    public function isPaid(): bool
    {
        return $this->remainingCents() === 0 && ($this->receivedCents() > 0 || $this->received_at !== null);
    }

    public function statusLabel(?CarbonImmutable $today = null): string
    {
        return match ($this->status($today)) {
            self::STATUS_PAID => __('Recebido'),
            self::STATUS_PARTIAL => __('Parcial'),
            self::STATUS_LATE => __('Atrasado'),
            default => __('Aguardando'),
        };
    }

    public function referenceLabel(): string
    {
        return CarbonImmutable::parse($this->reference_month)->locale(app()->getLocale())->translatedFormat('F/Y');
    }

    public function paymentMethodLabel(): string
    {
        return match ($this->payment_method) {
            'pix' => __('Pix'),
            'transferencia' => __('Transferência'),
            'dinheiro' => __('Dinheiro'),
            'outro' => __('Outro'),
            default => '—',
        };
    }

    public function paidDelayDays(): int
    {
        if ($this->received_at === null) {
            return 0;
        }

        $due = CarbonImmutable::parse($this->due_on)->startOfDay();
        $paid = CarbonImmutable::parse($this->received_at)->startOfDay();

        return $paid->gt($due) ? (int) $due->diffInDays($paid) : 0;
    }

    public function overdueDays(?CarbonImmutable $today = null): int
    {
        if ($this->received_at !== null) {
            return 0;
        }

        $today = ($today ?? CarbonImmutable::today('America/Sao_Paulo'))->startOfDay();
        $due = CarbonImmutable::parse($this->due_on)->startOfDay();

        return $today->gt($due) ? (int) $due->diffInDays($today) : 0;
    }

    /**
     * @return array{key: string, pill_class: string, label: string, sub: string, due?: string, day_class: string, node_mark: string}
     */
    public function visualStatus(?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today('America/Sao_Paulo');

        if ($this->isPaid()) {
            $delay = $this->paidDelayDays();
            $paidDate = $this->received_at !== null
                ? CarbonImmutable::parse($this->received_at)->format('d/m/Y')
                : '—';

            if ($delay > 0) {
                $days = trans_choice('{1} :count dia|[2,*] :count dias', $delay);

                return [
                    'key' => 'atraso-pago',
                    'pill_class' => 'p-atraso',
                    'label' => '✓ RECEBIDO COM ATRASO',
                    'sub' => "+{$days} · {$paidDate}",
                    'day_class' => 'recebido',
                    'node_mark' => '✓',
                ];
            }

            return [
                'key' => 'recebido',
                'pill_class' => 'p-recebido',
                'label' => '✓ RECEBIDO',
                'sub' => "{$paidDate} · {$this->paymentMethodLabel()}",
                'day_class' => 'recebido',
                'node_mark' => '✓',
            ];
        }

        if ($this->isPartial()) {
            $remainingFormatted = 'R$ '.number_format($this->remainingCents() / 100, 2, ',', '.');
            $receivedFormatted = 'R$ '.number_format($this->receivedCents() / 100, 2, ',', '.');

            return [
                'key' => 'parcial',
                'pill_class' => 'p-parcial',
                'label' => "◐ PARCIAL · falta {$remainingFormatted}",
                'sub' => __('recebido :received · falta :remaining', ['received' => $receivedFormatted, 'remaining' => $remainingFormatted]),
                'day_class' => 'parcial',
                'node_mark' => '◐',
            ];
        }

        $overdue = $this->overdueDays($today);
        $due = CarbonImmutable::parse($this->due_on);

        if ($overdue > 0) {
            return [
                'key' => 'atrasado',
                'pill_class' => 'p-vencido',
                'label' => '! ATRASADO',
                'sub' => trans_choice('{1} :count dia de atraso|[2,*] :count dias de atraso', $overdue),
                'due' => __('Venceu em :date', ['date' => $due->format('d/m/Y')]),
                'day_class' => 'atrasado',
                'node_mark' => '!',
            ];
        }

        return [
            'key' => 'aberto',
            'pill_class' => 'p-aberto',
            'label' => 'A RECEBER',
            'sub' => __('vence dia :day', ['day' => $due->format('d')]),
            'day_class' => $due->isSameDay($today) ? 'hoje' : '',
            'node_mark' => '·',
        ];
    }
}
