<?php

namespace App\Services\Finance;

use App\Models\Charge;
use App\Models\User;

/**
 * Garante isolamento multi-tenant em operações financeiras (cobranças, carteira).
 */
final class TenantFinancialScope
{
    public static function ensureUserOwnsCharge(User $actor, Charge $charge): void
    {
        if ((int) $charge->user_id !== (int) $actor->id) {
            abort(403);
        }
    }
}
