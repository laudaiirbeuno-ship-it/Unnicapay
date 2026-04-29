<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankAccount extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'clientbase_uuid',
        'bank_code',
        'agency',
        'account',
        'account_digit',
        'account_type',
        'holder_name',
        'holder_document',
        'pix_key',
    ];

    /**
     * @return BelongsTo<User, BankAccount>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
