<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\CompetencyFactory;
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
     */

    /** @use HasFactory<CompetencyFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'aguardando';

    public const STATUS_LATE = 'atrasado';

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
        return $this->hasMany(Receipt::class);
    }

    public function status(?CarbonImmutable $today = null): string
    {
        if ($this->received_at !== null) {
            return self::STATUS_PAID;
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
        return $this->received_at !== null;
    }

    public function statusLabel(?CarbonImmutable $today = null): string
    {
        return match ($this->status($today)) {
            self::STATUS_PAID => 'Recebido',
            self::STATUS_LATE => 'Atrasado',
            default => 'Aguardando',
        };
    }

    public function referenceLabel(): string
    {
        return CarbonImmutable::parse($this->reference_month)->locale('pt_BR')->translatedFormat('F/Y');
    }

    public function paymentMethodLabel(): string
    {
        return match ($this->payment_method) {
            'pix' => 'Pix',
            'transferencia' => 'Transferência',
            'dinheiro' => 'Dinheiro',
            'outro' => 'Outro',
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
     * @return array{key: string, pill_class: string, label: string, sub: string, day_class: string, node_mark: string}
     */
    public function visualStatus(?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today('America/Sao_Paulo');

        if ($this->received_at !== null) {
            $delay = $this->paidDelayDays();
            $paidDate = CarbonImmutable::parse($this->received_at)->format('d/m/Y');

            if ($delay > 0) {
                $plural = $delay === 1 ? 'dia' : 'dias';

                return [
                    'key' => 'atraso-pago',
                    'pill_class' => 'p-atraso',
                    'label' => '✓ RECEBIDO COM ATRASO',
                    'sub' => "+{$delay} {$plural} · {$paidDate}",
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

        $overdue = $this->overdueDays($today);
        $due = CarbonImmutable::parse($this->due_on);

        if ($overdue > 0) {
            $plural = $overdue === 1 ? 'dia' : 'dias';

            return [
                'key' => 'atrasado',
                'pill_class' => 'p-vencido',
                'label' => '! ATRASADO',
                'sub' => "há {$overdue} {$plural} · venceu ".$due->format('d/m/Y'),
                'day_class' => 'atrasado',
                'node_mark' => '!',
            ];
        }

        return [
            'key' => 'aberto',
            'pill_class' => 'p-aberto',
            'label' => 'A RECEBER',
            'sub' => 'vence dia '.$due->format('d'),
            'day_class' => '',
            'node_mark' => '·',
        ];
    }
}
