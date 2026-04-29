<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['slug' => 'network.merchants', 'description' => 'Ver e gerir comerciantes da própria rede'],
            ['slug' => 'finance.reports.own', 'description' => 'Relatórios e financeiro da própria conta'],
            ['slug' => 'plans.catalog.own', 'description' => 'Catálogo de produtos/planos da própria conta'],
            ['slug' => 'integrations.clientbase.use', 'description' => 'Usar integração de cobranças (JWT MASTER da plataforma)'],
        ];

        foreach ($rows as $row) {
            Permission::query()->updateOrCreate(
                ['slug' => $row['slug']],
                ['description' => $row['description']]
            );
        }

        $revenda = Role::query()->where('name', Role::ADMIN_REVENDA)->first();
        $comerciante = Role::query()->where('name', Role::COMERCIANTE)->first();
        $cliente = Role::query()->where('name', Role::CLIENTE)->first();
        $clienteFinal = Role::query()->where('name', Role::CLIENTE_FINAL)->first();

        if ($revenda !== null) {
            $revenda->permissions()->sync(
                Permission::query()->whereIn('slug', ['network.merchants', 'finance.reports.own', 'plans.catalog.own'])->pluck('id')
            );
        }

        if ($comerciante !== null) {
            $comerciante->permissions()->sync(
                Permission::query()->whereIn('slug', ['finance.reports.own', 'plans.catalog.own', 'integrations.clientbase.use'])->pluck('id')
            );
        }

        if ($cliente !== null) {
            $cliente->permissions()->sync([]);
        }
        if ($clienteFinal !== null) {
            $clienteFinal->permissions()->sync([]);
        }
    }
}
