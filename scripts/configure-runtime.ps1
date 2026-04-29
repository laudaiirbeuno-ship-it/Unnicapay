#Requires -Version 5.1
<#
  Configura o runtime recomendado: Docker Compose (PHP 8.4, MySQL, Redis, scheduler, filas).
  Uso (na raiz do repo):  .\scripts\configure-runtime.ps1
#>
# Native commands (docker) escrevem em stderr; Continue evita parar o script por avisos.
$ErrorActionPreference = "Continue"
$Root = Split-Path -Parent $PSScriptRoot
Set-Location $Root

Write-Host ('==> Diretorio: ' + $Root)

if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
    Write-Error "Docker nao esta no PATH. Instale Docker Desktop e tente de novo."
}

Write-Host '==> docker compose down (contentores antigos; volumes MySQL/Redis mantem-se)...'
docker compose -f compose.yaml down --remove-orphans 2>&1 | Out-Null

Write-Host '==> docker compose build laravel.test (imagem partilhada por app, fila e agendador)...'
docker compose -f compose.yaml build laravel.test
if ($LASTEXITCODE -ne 0) {
    Write-Error 'docker compose build falhou. Abra o Docker Desktop, espere ficar Running e execute de novo: .\scripts\configure-runtime.ps1'
    exit 1
}

Write-Host '==> docker compose up -d: mysql redis mailpit laravel.test scheduler queue'
Write-Host '    WPPConnect opcional: docker compose -f compose.yaml --profile whatsapp up -d'
docker compose -f compose.yaml up -d mysql redis mailpit laravel.test scheduler queue
if ($LASTEXITCODE -ne 0) {
    Write-Error 'docker compose up falhou. Confirme que o Docker esta a correr e que a porta 80/3306/6379 nao esta ocupada.'
    exit 1
}

Write-Host '==> Aguardar MySQL ficar disponivel...'
$attempts = 0
$max = 36
do {
    Start-Sleep -Seconds 5
    $attempts++
    docker compose -f compose.yaml exec -T mysql mysqladmin ping -h 127.0.0.1 -uroot -ppassword 2>$null
    if ($LASTEXITCODE -eq 0) { break }
} while ($attempts -lt $max)

if ($attempts -ge $max) {
    Write-Warning 'MySQL nao respondeu a tempo; verifique DB_PASSWORD no .env e o contentor mysql.'
}

Write-Host '==> composer install (no contentor PHP 8.4)...'
docker compose -f compose.yaml exec -T laravel.test composer install --no-interaction --prefer-dist
if ($LASTEXITCODE -ne 0) { Write-Error 'composer install falhou dentro do contentor.'; exit 1 }

Write-Host '==> php artisan migrate...'
docker compose -f compose.yaml exec -T laravel.test php artisan migrate --force --no-interaction
if ($LASTEXITCODE -ne 0) { Write-Error 'migrate falhou.'; exit 1 }

Write-Host '==> php artisan db:seed (RBAC, superadmin, demo se BD vazia)...'
docker compose -f compose.yaml exec -T laravel.test php artisan db:seed --force --no-interaction
if ($LASTEXITCODE -ne 0) { Write-Error 'db:seed falhou.'; exit 1 }

Write-Host '==> schedule:list (schedule:work corre no servico scheduler)...'
docker compose -f compose.yaml exec -T laravel.test php artisan schedule:list

$appPort = 80
$envFile = Join-Path $Root ".env"
if (Test-Path $envFile) {
    $line = Select-String -Path $envFile -Pattern '^\s*APP_PORT\s*=' | Select-Object -Last 1
    if ($null -ne $line -and $line.Line -match '=\s*(\d+)') {
        $appPort = [int]$Matches[1]
    }
}
$baseUrl = if ($appPort -eq 80) { "http://localhost" } else { "http://localhost:$appPort" }

Write-Host ""
Write-Host ('Pronto. App: ' + $baseUrl + '  |  Login: ' + $baseUrl + '/login')
Write-Host 'Mailpit: http://localhost:8025'
Write-Host 'Superadmin: superadmin@unnicapay.local / SuperAdmin123!'
Write-Host 'WhatsApp: docker compose -f compose.yaml --profile whatsapp up -d --build'
Write-Host 'Comandos uteis:'
Write-Host '  docker compose -f compose.yaml exec laravel.test php artisan tinker'
Write-Host '  docker compose -f compose.yaml logs -f scheduler'

try {
    Start-Process ($baseUrl + '/login')
} catch {
    Write-Host 'Nao foi possivel abrir o browser automaticamente.'
}
