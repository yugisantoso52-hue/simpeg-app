[CmdletBinding()]
param(
    [string]$ZipPath = "",
    [int]$TimeoutSec = 60
)

$secret = "sikap_deploy_sec_2026_unri"
$url = "https://sikap.fkp.unri.ac.id/deploy-webhook"

if (-not [string]::IsNullOrWhiteSpace($ZipPath)) {
    if (-not (Test-Path $ZipPath)) {
        Write-Host ("[SERVER ERROR]    File ZIP tidak ditemukan: " + $ZipPath) -ForegroundColor Red
        exit 1
    }

    $resolvedZip = (Resolve-Path $ZipPath).Path
    $raw = & curl.exe -sS --max-time $TimeoutSec -w "`nHTTP_CODE:%{http_code}" -X POST `
        -H "X-Deploy-Key: $secret" `
        -H "Accept: application/json" `
        -F "key=$secret" `
        -F "mode=upload_zip" `
        -F "release_zip=@$resolvedZip" `
        $url 2>&1

    $curlExit = $LASTEXITCODE
    $text = ($raw | Out-String)

    if ($curlExit -ne 0) {
        Write-Host ("[SERVER ERROR]    Gagal mengirim ZIP via HTTPS: " + $text.Trim()) -ForegroundColor Red
        exit 1
    }

    $httpCode = 0
    $bodyText = $text
    if ($text -match "(?s)^(.*)\r?\nHTTP_CODE:(\d+)\s*$") {
        $bodyText = $Matches[1].Trim()
        $httpCode = [int]$Matches[2]
    }

    if ($httpCode -ne 200) {
        $snippet = if ($bodyText.Length -gt 300) { $bodyText.Substring(0, 300) } else { $bodyText }
        Write-Host ("[SERVER ERROR]    HTTP $httpCode - " + $snippet) -ForegroundColor Red
        exit 1
    }

    try {
        $resp = $bodyText | ConvertFrom-Json
    } catch {
        Write-Host ("[SERVER ERROR]    Respons server bukan JSON valid: " + $bodyText) -ForegroundColor Red
        exit 1
    }

    $codeUpdate = if ($resp.logs -and $resp.logs.code_update) { [string]$resp.logs.code_update } else { "" }
    if ($resp.status -eq "success" -and $codeUpdate -like "*Direct ZIP Push*") {
        Write-Host ("[SERVER RESPONSE] " + $resp.message) -ForegroundColor Green
        Write-Host ("[DETAIL UPDATE]   " + $codeUpdate) -ForegroundColor Cyan
        if ($resp.logs.migrate) {
            Write-Host ("[MIGRATE]         " + $resp.logs.migrate) -ForegroundColor Gray
        }
        exit 0
    } else {
        Write-Host ("[SERVER INFO]     Server belum mendukung mode Direct ZIP Push (upload_zip). Detail: " + $codeUpdate) -ForegroundColor Yellow
        exit 1
    }
}

try {
    $headers = @{
        "X-Deploy-Key" = $secret
        "Accept"       = "application/json"
    }
    $body = @{
        key     = $secret
        mode    = "fast"
        commits = 10
    }

    $resp = Invoke-RestMethod -Uri $url -Method POST -Body $body -Headers $headers -TimeoutSec $TimeoutSec

    if ($resp -and $resp.status -eq "success") {
        Write-Host ("[SERVER RESPONSE] " + $resp.message) -ForegroundColor Green
        if ($resp.logs -and $resp.logs.code_update) {
            Write-Host ("[DETAIL UPDATE]   " + $resp.logs.code_update) -ForegroundColor Cyan
        }
        if ($resp.logs -and $resp.logs.migrate) {
            Write-Host ("[MIGRATE]         " + $resp.logs.migrate) -ForegroundColor Gray
        }
        exit 0
    } else {
        $msg = if ($resp -and $resp.message) { $resp.message } else { "Unknown server response" }
        Write-Host ("[SERVER ERROR]    " + $msg) -ForegroundColor Red
        exit 1
    }
} catch {
    Write-Host ("[SERVER ERROR]    " + $_.Exception.Message) -ForegroundColor Red
    if ($_.Exception.Response) {
        try {
            $stream = $_.Exception.Response.GetResponseStream()
            $reader = New-Object System.IO.StreamReader($stream)
            $errBody = $reader.ReadToEnd()
            if ($errBody) {
                Write-Host ("[SERVER BODY]     " + $errBody) -ForegroundColor DarkRed
            }
        } catch {}
    }
    exit 1
}
