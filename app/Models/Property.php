<?php

namespace App\Models;

use Database\Factories\PropertyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    /**
     * @property int $id
     * @property int $user_id
     * @property string $nickname
     * @property string $type
     * @property string $address
     * @property string|null $neighborhood
     * @property string $city
     * @property string $state
     * @property string|null $notes
     * @property string|null $photo_path
     * @property-read User $user
     */

    /** @use HasFactory<PropertyFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    public const TYPES = ['Casa residencial', 'Apartamento', 'Kitnet', 'Ponto comercial', 'Galpão', 'Outro'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'nickname',
        'type',
        'address',
        'neighborhood',
        'city',
        'state',
        'notes',
        'photo_path',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasPhoto(): bool
    {
        return $this->photo_path !== null && $this->photo_path !== '';
    }

    /**
     * @return HasMany<Contract, $this>
     */
    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    /**
     * @return HasMany<Expense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
