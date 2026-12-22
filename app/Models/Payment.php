<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $competency_id
 * @property int $amount_cents
 * @property CarbonImmutable|null $paid_on
 * @property string|null $payment_method
 * @property string $kind
 * @property int|null $installment_no
 * @property int|null $installment_total
 * @property string|null $installment_group
 * @property CarbonImmutable|null $due_on
 * @property int|null $receipt_id
 * @property-read Competency $competency
 * @property-read Receipt|null $receipt
 */
class Payment extends Model
{
    public const KIND_INTEGRAL = 'integral';

    public const KIND_PARTIAL = 'parcial';

    public const KIND_INSTALLMENT = 'parcela';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'competency_id',
        'amount_cents',
        'paid_on',
        'payment_method',
        'kind',
        'installment_no',
        'installment_total',
        'installment_group',
        'due_on',
        'receipt_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'paid_on' => 'immutable_date',
            'due_on' => 'immutable_date',
            'installment_no' => 'integer',
            'installment_total' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Competency, $this>
     */
    public function competency(): BelongsTo
    {
        return $this->belongsTo(Competency::class);
    }

    /**
     * Active (non-cancelled) receipt for this payment.
     *
     * @return HasOne<Receipt, $this>
     */
    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class, 'payment_id')->whereNull('cancelled_at')->latest('id');
    }

    /**
     * All receipts (including cancelled) linked to this payment.
     *
     * @return HasMany<Receipt, $this>
     */
    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class, 'payment_id');
    }

    public function isPaid(): bool
    {
        return $this->paid_on !== null;
    }

    public function isScheduled(): bool
    {
        return $this->paid_on === null;
    }

    public function isOverdue(?CarbonImmutable $today = null): bool
    {
        if ($this->paid_on !== null || $this->due_on === null) {
            return false;
        }

        $today = ($today ?? CarbonImmutable::today('America/Sao_Paulo'))->startOfDay();

        return CarbonImmutable::parse($this->due_on)->startOfDay()->lt($today);
    }

    public function kindLabel(): string
    {
        return match ($this->kind) {
            self::KIND_PARTIAL => __('Parcial'),
            self::KIND_INSTALLMENT => $this->installment_no !== null && $this->installment_total !== null
                ? __('Parcela :n', ['n' => $this->installment_no.'/'.$this->installment_total])
                : __('Parcela'),
            default => __('Integral'),
        };
    }

    public function periodSuffix(): string
    {
        return match ($this->kind) {
            self::KIND_PARTIAL => ' · parcial',
            self::KIND_INSTALLMENT => $this->installment_no !== null && $this->installment_total !== null
                ? " · parcela {$this->installment_no}/{$this->installment_total}"
                : ' · parcela',
            default => '',
        };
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

    public function formattedAmount(): string
    {
        return 'R$ '.number_format($this->amount_cents / 100, 2, ',', '.');
    }
}
