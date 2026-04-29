<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const SUPERADMIN = 'SUPERADMIN';

    /** Admin revenda: gere uma rede de comerciantes (multi-tenant). */
    public const ADMIN_REVENDA = 'ADMIN_REVENDA';

    /** @deprecated Use {@see self::ADMIN_REVENDA} */
    public const ADMIN = 'ADMIN_REVENDA';

    /**
     * Comerciante: conta criada pelo registo público ou Google para usar o painel (cobranças, CRM, etc.).
     */
    public const COMERCIANTE = 'COMERCIANTE';

    /**
     * Papel de login de portal atribuível a quem acede ao portal do cliente (CRM).
     * Não confundir com {@see self::COMERCIANTE}.
     */
    public const CLIENTE = 'CLIENTE';

    /** Utilizador de portal do cliente final (subconta criada pelo painel). */
    public const CLIENTE_FINAL = 'CLIENTE_FINAL';

    /**
     * Papéis que o criador pode atribuir ao login de portal ao cadastrar um cliente CRM.
     *
     * @return list<string>
     */
    public static function portalRoleNamesAssignableBy(User $creator): array
    {
        if ($creator->isSuperAdmin()) {
            return [self::ADMIN_REVENDA, self::CLIENTE, self::CLIENTE_FINAL];
        }

        if ($creator->hasRole(self::ADMIN_REVENDA)) {
            return [self::CLIENTE, self::CLIENTE_FINAL];
        }

        return [self::CLIENTE_FINAL];
    }

    public function label(): string
    {
        return match ($this->name) {
            self::SUPERADMIN => 'Super administrador',
            self::ADMIN_REVENDA => 'Administrador revenda',
            self::COMERCIANTE => 'Comerciante',
            self::CLIENTE => 'Cliente (portal)',
            self::CLIENTE_FINAL => 'Cliente final',
            default => $this->name,
        };
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
    ];

    /**
     * @return HasMany<User, Role>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return BelongsToMany<Permission, Role>
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'permission_role')->withTimestamps();
    }
}
