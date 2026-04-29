$ProgressPreference = 'SilentlyContinue'

function Get-TokenFromHtml {
    param([string]$Html)
    $match = [regex]::Match($Html, 'name="_token" value="([^"]+)"')
    if (-not $match.Success) {
        throw 'CSRF token not found'
    }
    return $match.Groups[1].Value
}

$session = $null
$loginPage = Invoke-WebRequest -Uri 'http://localhost/login' -SessionVariable session -UseBasicParsing
$token = Get-TokenFromHtml -Html $loginPage.Content

$loginBody = @{
    _token   = $token
    email    = 'buenolaudair@gmail.com'
    password = 'Rastrear123*'
    remember = 'on'
}

try {
    $loginResponse = Invoke-WebRequest -Uri 'http://localhost/login' -Method POST -WebSession $session -Body $loginBody -MaximumRedirection 0 -ErrorAction Stop -UseBasicParsing
    $loginStatus = [int]$loginResponse.StatusCode
    $loginLocation = [string]$loginResponse.Headers.Location
} catch {
    $resp = $_.Exception.Response
    if ($resp) {
        $loginStatus = [int]$resp.StatusCode
        if ($resp.Headers) {
            $loginLocation = [string]$resp.Headers['Location']
        } else {
            $loginLocation = ''
        }
    } else {
        $loginStatus = 0
        $loginLocation = ''
    }
}

Write-Output ("LOGIN_STATUS=" + $loginStatus)
Write-Output ("LOGIN_LOCATION=" + $loginLocation)

$cobrancasPage = Invoke-WebRequest -Uri 'http://localhost/cobrancas' -WebSession $session -UseBasicParsing
$cobrancasStatus = [int]$cobrancasPage.StatusCode
$cobrancasHtml = $cobrancasPage.Content
$cobrancasToken = Get-TokenFromHtml -Html $cobrancasHtml

Write-Output ("COBRANCAS_STATUS=" + $cobrancasStatus)

$createBody = @{
    _token = $cobrancasToken
    client_id = '20'
    amount = '10.50'
    status = 'Pendente'
    title = 'Cobranca teste Sixth'
    description = 'Fluxo automatizado'
    issued_at = '2026-04-14'
    due_date = '2026-04-20'
    payment_method = 'PIX'
    charge_kind = 'unica'
    discount_policy = 'no_discount'
    interest_policy = 'no_interest'
    return_to = 'cobrancas.index'
    sync_clientbase = '0'
    serasa_negativation_enabled = '0'
    send_customer_welcome = '0'
    notification_email = '0'
    notification_sms = '0'
    notification_whatsapp = '0'
    enable_customer_select_quantity = '0'
    prorated_charge = '0'
}

try {
    $createResponse = Invoke-WebRequest -Uri 'http://localhost/cobrancas' -Method POST -WebSession $session -Body $createBody -MaximumRedirection 0 -ErrorAction Stop -UseBasicParsing
    $createStatus = [int]$createResponse.StatusCode
    $createLocation = [string]$createResponse.Headers.Location
} catch {
    $resp = $_.Exception.Response
    if ($resp) {
        $createStatus = [int]$resp.StatusCode
        if ($resp.Headers) {
            $createLocation = [string]$resp.Headers['Location']
        } else {
            $createLocation = ''
        }
    } else {
        $createStatus = 0
        $createLocation = ''
    }
}

Write-Output ("CREATE_STATUS=" + $createStatus)
Write-Output ("CREATE_LOCATION=" + $createLocation)

$afterCreate = Invoke-WebRequest -Uri 'http://localhost/cobrancas' -WebSession $session -UseBasicParsing
$debugFile = 'after_create.html'
Set-Content -Path $debugFile -Value $afterCreate.Content
$matches = [regex]::Matches($afterCreate.Content, '/cobrancas/(\d+)/cancelar')
if ($matches.Count -lt 1) {
    Write-Output ("AFTER_CREATE_DEBUG_FILE=" + $debugFile)
    throw 'No charge ID found after create'
}
$chargeId = $matches[$matches.Count - 1].Groups[1].Value
$flowToken = Get-TokenFromHtml -Html $afterCreate.Content
Write-Output ("CHARGE_ID=" + $chargeId)

$cancelBody = @{ _token = $flowToken }
try {
    $cancelResponse = Invoke-WebRequest -Uri ("http://localhost/cobrancas/" + $chargeId + "/cancelar") -Method POST -WebSession $session -Body $cancelBody -MaximumRedirection 0 -ErrorAction Stop -UseBasicParsing
    $cancelStatus = [int]$cancelResponse.StatusCode
} catch {
    $resp = $_.Exception.Response
    $cancelStatus = [int]$resp.StatusCode
}
Write-Output ("CANCEL_STATUS=" + $cancelStatus)

$afterCancel = Invoke-WebRequest -Uri 'http://localhost/cobrancas' -WebSession $session -UseBasicParsing
$markToken = Get-TokenFromHtml -Html $afterCancel.Content

$createBody2 = @{
    _token = $markToken
    client_id = '20'
    amount = '11.75'
    status = 'Pendente'
    title = 'Cobranca teste paga'
    description = 'Fluxo automatizado'
    issued_at = '2026-04-14'
    due_date = '2026-04-21'
    payment_method = 'PIX'
    charge_kind = 'unica'
    discount_policy = 'no_discount'
    interest_policy = 'no_interest'
    return_to = 'cobrancas.index'
    sync_clientbase = '0'
    serasa_negativation_enabled = '0'
    send_customer_welcome = '0'
    notification_email = '0'
    notification_sms = '0'
    notification_whatsapp = '0'
    enable_customer_select_quantity = '0'
    prorated_charge = '0'
}

try {
    $createResponse2 = Invoke-WebRequest -Uri 'http://localhost/cobrancas' -Method POST -WebSession $session -Body $createBody2 -MaximumRedirection 0 -ErrorAction Stop -UseBasicParsing
    $createStatus2 = [int]$createResponse2.StatusCode
} catch {
    $resp = $_.Exception.Response
    $createStatus2 = [int]$resp.StatusCode
}

Write-Output ("CREATE2_STATUS=" + $createStatus2)

$afterCreate2 = Invoke-WebRequest -Uri 'http://localhost/cobrancas' -WebSession $session -UseBasicParsing
$matches2 = [regex]::Matches($afterCreate2.Content, '/cobrancas/(\d+)/marcar-paga')
if ($matches2.Count -lt 1) {
    throw 'No charge ID found for mark as paid'
}
$chargeId2 = $matches2[$matches2.Count - 1].Groups[1].Value
$paidToken = Get-TokenFromHtml -Html $afterCreate2.Content
Write-Output ("CHARGE2_ID=" + $chargeId2)

$paidBody = @{
    _token = $paidToken
    amount_paid = '11.75'
    date_paid = '2026-04-14'
    direct_type = 'pix'
    comment = 'Teste automatizado'
}

try {
    $paidResponse = Invoke-WebRequest -Uri ("http://localhost/cobrancas/" + $chargeId2 + "/marcar-paga") -Method POST -WebSession $session -Body $paidBody -MaximumRedirection 0 -ErrorAction Stop -UseBasicParsing
    $paidStatus = [int]$paidResponse.StatusCode
} catch {
    $resp = $_.Exception.Response
    $paidStatus = [int]$resp.StatusCode
}
Write-Output ("MARK_PAID_STATUS=" + $paidStatus)
