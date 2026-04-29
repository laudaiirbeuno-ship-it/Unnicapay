$ProgressPreference = 'SilentlyContinue'
$loginPage = Invoke-WebRequest -Uri 'http://localhost/login' -SessionVariable session -UseBasicParsing
$html = $loginPage.Content

$tokenMatch = [regex]::Match($html, 'name="_token" value="([^"]+)"')
if (-not $tokenMatch.Success) {
    Write-Error 'CSRF token not found'
    exit 1
}

$token = $tokenMatch.Groups[1].Value

$body = @{
    _token   = $token
    email    = 'buenolaudair@gmail.com'
    password = 'Rastrear123*'
    remember = 'on'
}

$response = Invoke-WebRequest -Uri 'http://localhost/login' -Method POST -WebSession $session -Body $body -MaximumRedirection 0 -ErrorAction SilentlyContinue -UseBasicParsing

if ($response -and $response.StatusCode) {
    Write-Output ("LOGIN_STATUS=" + $response.StatusCode)
    if ($response.Headers.Location) {
        Write-Output ("LOGIN_LOCATION=" + $response.Headers.Location)
    }
} else {
    $last = $error[0].Exception.Response
    if ($last) {
        Write-Output ("LOGIN_STATUS=" + [int]$last.StatusCode)
        if ($last.Headers['Location']) {
            Write-Output ("LOGIN_LOCATION=" + $last.Headers['Location'])
        }
    } else {
        Write-Error 'No response captured'
        exit 1
    }
}

$cobrancas = Invoke-WebRequest -Uri 'http://localhost/cobrancas' -WebSession $session -MaximumRedirection 0 -ErrorAction SilentlyContinue -UseBasicParsing
if ($cobrancas -and $cobrancas.StatusCode) {
    Write-Output ("COBRANCAS_STATUS=" + $cobrancas.StatusCode)
    if ($cobrancas.Headers.Location) {
        Write-Output ("COBRANCAS_LOCATION=" + $cobrancas.Headers.Location)
    }
} else {
    $last = $error[0].Exception.Response
    if ($last) {
        Write-Output ("COBRANCAS_STATUS=" + [int]$last.StatusCode)
        if ($last.Headers['Location']) {
            Write-Output ("COBRANCAS_LOCATION=" + $last.Headers['Location'])
        }
    } else {
        Write-Error 'No cobrancas response captured'
        exit 1
    }
}
