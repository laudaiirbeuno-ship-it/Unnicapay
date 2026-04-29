<?php

declare(strict_types=1);

$docInput = $argv[1] ?? '529.982.247-25';
$digits = preg_replace('/\D+/', '', $docInput) ?? '';

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = App\Models\User::query()
    ->where(function ($q) use ($digits, $docInput): void {
        $q->where('document', $digits)
            ->orWhere('document', $docInput)
            ->orWhere('document', 'like', '%'.$digits.'%');
    })
    ->first();

if ($user === null) {
    fwrite(STDERR, "Nenhum utilizador com documento «{$docInput}» (dígitos: {$digits}).\n");
    exit(1);
}

$exists = App\Models\Client::query()->where('user_id', $user->id)->count();
$client = $user->clients()->create([
    'name' => 'Cliente demonstração '.now()->format('d/m/Y H:i'),
    'email' => 'cliente-demo-'.$user->id.'-'.time().'@example.local',
    'phone' => '11 98888-7777',
    'document' => $digits !== '' ? $digits : null,
    'street' => 'Rua Exemplo',
    'number' => '100',
    'city' => 'São Paulo',
    'state' => 'SP',
    'zip_code' => '01310-100',
]);

echo "Utilizador: #{$user->id} {$user->name} ({$user->email})\n";
echo "Clientes na conta antes: {$exists}\n";
echo "Cliente criado: #{$client->id} — {$client->name} (user_id={$client->user_id})\n";
