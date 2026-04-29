<?php

/**
 * GET /register + POST /register (mesmo fluxo do browser) e imprime o registo em `clients`.
 * Uso (no contentor): php scripts/register_via_register_page.php
 */

declare(strict_types=1);

$base = getenv('APP_INTERNAL_URL') ?: 'http://127.0.0.1';
$cookieJar = tempnam(sys_get_temp_dir(), 'reg_ck_');

$ch = curl_init($base.'/register');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => $cookieJar,
    CURLOPT_COOKIEFILE => $cookieJar,
]);
$html = curl_exec($ch);
if ($html === false) {
    fwrite(STDERR, "GET /register falhou: ".curl_error($ch)."\n");
    exit(1);
}

if (! preg_match('/name="_token"\s+value="([^"]+)"/', (string) $html, $m)) {
    fwrite(STDERR, "CSRF token não encontrado na página de registo.\n");
    exit(1);
}
$token = $m[1];

$email = 'cadastro-real-'.gmdate('YmdHis').'-'.bin2hex(random_bytes(3)).'@unnicapay-demo.local';
$fields = http_build_query([
    '_token' => $token,
    'name' => 'Utilizador cadastro público',
    'email' => $email,
    'phone' => '21 9988776655',
    'document' => '52998224725',
    'password' => 'Password1!Cadastro',
    'password_confirmation' => 'Password1!Cadastro',
]);

curl_setopt_array($ch, [
    CURLOPT_URL => $base.'/register',
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $fields,
    CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    CURLOPT_FOLLOWLOCATION => false,
]);
$body = curl_exec($ch);
$code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
@unlink($cookieJar);

if ($code !== 302 && $code !== 200) {
    fwrite(STDERR, "POST /register HTTP {$code}\n");
    fwrite(STDERR, is_string($body) ? substr($body, 0, 2000) : '');
    exit(1);
}

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = App\Models\User::query()->where('email', $email)->first();
if ($user === null) {
    fwrite(STDERR, "Utilizador não encontrado na BD após registo: {$email}\n");
    exit(1);
}

$client = App\Models\Client::query()->where('portal_user_id', $user->id)->first();
if ($client === null) {
    fwrite(STDERR, "Sem linha em `clients` para portal_user_id={$user->id}. Confirme que existe um SUPERADMIN na BD.\n");
    exit(1);
}

$owner = App\Models\User::query()->find($client->user_id);
$super = $owner?->isSuperAdmin() ? 'sim' : 'não';

echo "Registo OK (via /register).\n";
echo "  E-mail: {$email}\n";
echo "  user_id: {$user->id}\n";
echo "  clients.id: {$client->id} (dono user_id={$client->user_id}, superadmin dono? {$super})\n";
echo "  documentation_submitted_at: ".($user->documentation_submitted_at ? $user->documentation_submitted_at->toIso8601String() : 'null (Pendente na lista Clientes)')."\n";
