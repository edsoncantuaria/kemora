<?php

namespace App\Models;

use App\Domain\Document\Cnpj;
use App\Domain\ServiceContract\ServicePaymentPlan;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Contrato de prestação de serviços (PJ/autônomo) gerado como modelo
 * educacional. Não é contrato de locação nem aconselhamento jurídico.
 *
 * @property int $id
 * @property int $user_id
 * @property string $contractor_name
 * @property string $contractor_document
 * @property string|null $contractor_address
 * @property string $provider_name
 * @property string $provider_document
 * @property string|null $provider_address
 * @property string $object
 * @property int $amount_cents
 * @property string $payment_mode
 * @property int $installments_count
 * @property CarbonImmutable $first_due_on
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable|null $ends_on
 * @property string $forum_city
 * @property string $forum_uf
 * @property string|null $extra_clause
 * @property-read User $user
 */
class ServiceContract extends Model
{
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'contractor_name',
        'contractor_document',
        'contractor_address',
        'provider_name',
        'provider_document',
        'provider_address',
        'object',
        'amount_cents',
        'payment_mode',
        'installments_count',
        'first_due_on',
        'starts_on',
        'ends_on',
        'forum_city',
        'forum_uf',
        'extra_clause',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'installments_count' => 'integer',
            'first_due_on' => 'immutable_date',
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function formattedAmount(): string
    {
        return 'R$ '.number_format($this->amount_cents / 100, 2, ',', '.');
    }

    public function paymentModeLabel(): string
    {
        return ServicePaymentPlan::modes()[$this->payment_mode] ?? $this->payment_mode;
    }

    /**
     * @return list<array{label: string, due_on: CarbonImmutable, amount_cents: int}>
     */
    public function paymentSchedule(): array
    {
        return ServicePaymentPlan::schedule(
            $this->amount_cents,
            $this->payment_mode,
            $this->installments_count,
            CarbonImmutable::parse($this->first_due_on),
        );
    }

    public static function formatDocument(?string $document): string
    {
        $digits = Cnpj::digits($document);

        return match (strlen($digits)) {
            14 => Cnpj::format($digits),
            11 => substr($digits, 0, 3).'.'.substr($digits, 3, 3).'.'.substr($digits, 6, 3).'-'.substr($digits, 9, 2),
            default => (string) $document,
        };
    }

    public static function documentKind(?string $document): string
    {
        return strlen(Cnpj::digits($document)) === 14 ? 'CNPJ' : 'CPF';
    }
}
