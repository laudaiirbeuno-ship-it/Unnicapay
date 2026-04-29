<?php

namespace App\Models;

use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string|null $cnpj
 * @property string|null $address
 * @property string|null $city
 * @property string|null $state
 * @property string|null $logo_path
 * @property string|null $contrato_social_path
 * @property string|null $faturamento
 */
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'cnpj',
        'address',
        'city',
        'state',
        'logo_path',
        'contrato_social_path',
        'faturamento',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'faturamento' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, Company>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
