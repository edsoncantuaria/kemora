<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ReceiptFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Receipt extends Model
{
    /**
     * @property int $id
     * @property int $user_id
     * @property int $competency_id
     * @property int|null $payment_id
     * @property string $number
     * @property int $number_int
     * @property string $landlord_name
     * @property string|null $landlord_cpf
     * @property string|null $landlord_city
     * @property string $tenant_name
     * @property string|null $tenant_document
     * @property string $property_nickname
     * @property string $property_address
     * @property string $property_city_state
     * @property CarbonImmutable $reference_month
     * @property string $period_label
     * @property int $amount_cents
     * @property string $amount_words
     * @property CarbonImmutable $received_on
     * @property string $payment_method
     * @property CarbonImmutable $issued_on
     * @property string|null $issued_place
     * @property CarbonImmutable|null $cancelled_at
     * @property string|null $cancel_reason
     * @property int $reprint_count
     * @property-read User $user
     * @property-read Competency $competency
     * @property-read Payment|null $payment
     */

    /** @use HasFactory<ReceiptFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'competency_id',
        'payment_id',
        'number',
        'number_int',
        'landlord_name',
        'landlord_cpf',
        'landlord_city',
        'tenant_name',
        'tenant_document',
        'property_nickname',
        'property_address',
        'property_city_state',
        'reference_month',
        'period_label',
        'amount_cents',
        'amount_words',
        'received_on',
        'payment_method',
        'issued_on',
        'issued_place',
        'cancelled_at',
        'cancel_reason',
        'reprint_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reference_month' => 'immutable_date',
            'received_on' => 'immutable_date',
            'issued_on' => 'immutable_date',
            'cancelled_at' => 'immutable_datetime',
            'amount_cents' => 'integer',
            'number_int' => 'integer',
            'reprint_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Competency, $this>
     */
    public function competency(): BelongsTo
    {
        return $this->belongsTo(Competency::class);
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function paymentKindLabel(): string
    {
        if ($this->payment !== null) {
            return $this->payment->kindLabel();
        }

        if (str_contains($this->period_label, '· parcial')) {
            return __('Parcial');
        }

        if (preg_match('/·\s*parcela\s+(\d+\/\d+)/i', $this->period_label, $matches) === 1) {
            return __('Parcela :n', ['n' => $matches[1]]);
        }

        return __('Integral');
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public const PREFIX = 'KM-';

    public static function nextNumberForUser(int $userId): array
    {
        return DB::transaction(function () use ($userId): array {
            $max = self::query()
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->max('number_int');

            $next = ((int) $max) + 1;

            return [
                'number_int' => $next,
                'number' => self::PREFIX.str_pad((string) $next, 6, '0', STR_PAD_LEFT),
            ];
        });
    }

    public function formattedAmount(): string
    {
        return 'R$ '.number_format($this->amount_cents / 100, 2, ',', '.');
    }

    public function paymentMethodLabel(): string
    {
        return match ($this->payment_method) {
            'pix' => __('Pix'),
            'transferencia' => __('Transferência'),
            'dinheiro' => __('Dinheiro'),
            'outro' => __('Outro'),
            default => $this->payment_method !== '' ? ucfirst($this->payment_method) : '—',
        };
    }
}
