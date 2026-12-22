<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ExpenseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    /**
     * @property int $id
     * @property int $user_id
     * @property int $property_id
     * @property string $category
     * @property string $description
     * @property int $amount_cents
     * @property CarbonImmutable $spent_on
     * @property bool $deductible
     * @property-read User $user
     * @property-read Property $property
     */

    /** @use HasFactory<ExpenseFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @var list<string>
     */
    public const CATEGORIES = ['IPTU', 'Condomínio', 'Manutenção', 'Outro'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'property_id',
        'category',
        'description',
        'amount_cents',
        'spent_on',
        'deductible',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'spent_on' => 'immutable_date',
            'amount_cents' => 'integer',
            'deductible' => 'boolean',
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
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
