<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ContractFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $property_id
 * @property string $tenant_name
 * @property string|null $tenant_document
 * @property string|null $tenant_phone
 * @property string|null $tenant_email
 * @property int $monthly_rent_cents
 * @property int $due_day
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable|null $ends_on
 * @property string $adjustment_note
 * @property string|null $adjustment_index
 * @property string|null $scheduled_adjustment_index
 * @property float|null $scheduled_adjustment_rate
 * @property int|null $scheduled_adjustment_cents
 * @property CarbonImmutable|null $scheduled_from_month
 * @property array<int, array{label: string, ok: bool}>|null $checklist
 * @property-read Property $property
 */
class Contract extends Model
{
    /** @use HasFactory<ContractFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'property_id',
        'tenant_name',
        'tenant_document',
        'tenant_phone',
        'tenant_email',
        'monthly_rent_cents',
        'due_day',
        'starts_on',
        'ends_on',
        'adjustment_note',
        'adjustment_index',
        'scheduled_adjustment_index',
        'scheduled_adjustment_rate',
        'scheduled_adjustment_cents',
        'scheduled_from_month',
        'checklist',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'scheduled_from_month' => 'immutable_date',
            'monthly_rent_cents' => 'integer',
            'scheduled_adjustment_cents' => 'integer',
            'scheduled_adjustment_rate' => 'float',
            'due_day' => 'integer',
            'checklist' => 'array',
        ];
    }

    /**
     * @return array<int, array{label: string, ok: bool}>
     */
    public function resolvedChecklist(): array
    {
        if (is_array($this->checklist) && count($this->checklist) > 0) {
            return $this->checklist;
        }

        return [
            ['label' => 'RG e CPF do inquilino', 'ok' => true],
            ['label' => 'Comprovante de renda', 'ok' => true],
            ['label' => 'Termo de vistoria de entrada assinado', 'ok' => false],
        ];
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * @return HasMany<Competency, $this>
     */
    public function competencies(): HasMany
    {
        return $this->hasMany(Competency::class);
    }

    public function isActive(): bool
    {
        if ($this->ends_on === null) {
            return true;
        }

        $endsOn = CarbonImmutable::parse($this->ends_on);

        return $endsOn->isFuture() || $endsOn->isToday();
    }
}
