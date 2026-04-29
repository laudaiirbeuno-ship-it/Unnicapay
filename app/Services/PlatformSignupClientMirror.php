<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Role;
use App\Models\User;

/**
 * Registo público de comerciante:
 *
 * 1) Um {@see Client} no superadmin (com `portal_user_id`) para acompanhamento na lista «Clientes» do superadmin.
 * 2) Um {@see Client} no próprio comerciante (`user_id` = comerciante, sem portal) para poder criar cobranças
 *    — cada comerciante só vê e vincula os seus clientes nas cobranças.
 */
final class PlatformSignupClientMirror
{
    public static function attachMerchantSignupToSuperadminClients(User $merchantUser): void
    {
        if ($merchantUser->managed_by_user_id !== null) {
            return;
        }

        if (! $merchantUser->isComerciante()) {
            return;
        }

        if (! Client::query()->where('portal_user_id', $merchantUser->id)->exists()) {
            $owner = User::query()
                ->whereHas('role', fn ($q) => $q->where('name', Role::SUPERADMIN))
                ->orderBy('id')
                ->first();

            if ($owner !== null) {
                $owner->clients()->create([
                    'name' => $merchantUser->name,
                    'email' => $merchantUser->email,
                    'phone' => $merchantUser->phone,
                    'document' => $merchantUser->document,
                    'portal_user_id' => $merchantUser->id,
                ]);
            }
        }

        if (! Client::query()->where('user_id', $merchantUser->id)->exists()) {
            $merchantUser->clients()->create([
                'name' => $merchantUser->name,
                'email' => $merchantUser->email,
                'phone' => $merchantUser->phone,
                'document' => $merchantUser->document,
            ]);
        }
    }
}
