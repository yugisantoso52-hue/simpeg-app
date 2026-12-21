param(
    [string]$BaseCommit = "",
    [switch]$SkipBuild
)

$ErrorActionPreference = "Stop"

$repoRoot = (Resolve-Path (Join-Path $PSScriptRoot "..")).Path
Set-Location $repoRoot

$backupDir = Join-Path $repoRoot "backup"
if (-not (Test-Path $backupDir)) {
    New-Item -ItemType Directory -Path $backupDir | Out-Null
}

$lastCommitFile = Join-Path $backupDir ".last_online_commit"
if ([string]::IsNullOrWhiteSpace($BaseCommit)) {
    if (Test-Path $lastCommitFile) {
        $BaseCommit = (Get-Content $lastCommitFile -Raw).Trim()
    } else {
        $BaseCommit = "a7ff08d"
    }
}

# Validate base commit exists
git cat-file -e "$BaseCommit^{commit}" 2>$null
if ($LASTEXITCODE -ne 0) {
    throw "BaseCommit '$BaseCommit' tidak ditemukan di riwayat git."
}

$headFull = (git rev-parse HEAD).Trim()
$headShort = (git rev-parse --short HEAD).Trim()
$stamp = Get-Date -Format "yyyyMMdd"

if (-not $SkipBuild) {
    Write-Host "[1/4] Menjalankan npm.cmd run build..." -ForegroundColor Cyan
    npm.cmd run build
    if ($LASTEXITCODE -ne 0) {
        throw "Vite build gagal."
    }
} else {
    Write-Host "[1/4] Melewati build Vite (-SkipBuild)." -ForegroundColor Yellow
}

Write-Host "[2/4] Mengumpulkan daftar file berubah ($BaseCommit..$headShort)..." -ForegroundColor Cyan
$changedFiles = @(git diff --name-only --diff-filter=ACMRT "$BaseCommit..HEAD") | Where-Object { $_ -and $_.Trim() -ne "" }

# Always include public/build/* so manifest and hashed assets stay matched
$buildFiles = @()
$buildRoot = Join-Path $repoRoot "public\build"
if (Test-Path $buildRoot) {
    $buildFiles = Get-ChildItem -Path $buildRoot -Recurse -File | ForEach-Object {
        $_.FullName.Substring($repoRoot.Length + 1).Replace('\', '/')
    }
}

$allEntries = @($changedFiles + $buildFiles) |
    ForEach-Object { $_.Trim().Replace('\', '/') } |
    Where-Object {
        $_ -ne "" -and
        $_ -notmatch '^tests/' -and
        $_ -notmatch '^backup/' -and
        $_ -notmatch '^\.env'
    } |
    Sort-Object -Unique

if ($allEntries.Count -eq 0) {
    throw "Tidak ada file berubah antara $BaseCommit dan $headShort."
}

$zipName = "sikap_update_${stamp}_${headShort}.zip"
$zipPath = Join-Path $backupDir $zipName
if (Test-Path $zipPath) {
    Remove-Item $zipPath -Force
}

$listFile = Join-Path $backupDir ".release_entries.txt"
[System.IO.File]::WriteAllLines($listFile, $allEntries, (New-Object System.Text.UTF8Encoding($false)))

Write-Host "[3/4] Membuat ZIP Linux-safe dengan PHP ZipArchive ($($allEntries.Count) file)..." -ForegroundColor Cyan
$phpCode = @'
<?php
$repoRoot = $argv[1];
$listFile = $argv[2];
$zipPath  = $argv[3];

$lines = array_values(array_filter(array_map('trim', file($listFile))));
$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Gagal membuka ZIP target: $zipPath\n");
    exit(1);
}

$added = 0;
$skipped = [];
foreach ($lines as $rel) {
    $norm = str_replace('\\', '/', $rel);
    $full = $repoRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $norm);
    if (!is_file($full)) {
        $skipped[] = $norm;
        continue;
    }
    $zip->addFile($full, $norm);
    $added++;
}
$zip->close();

// Verify slash separators
$verify = new ZipArchive();
if ($verify->open($zipPath) !== true) {
    fwrite(STDERR, "Gagal memverifikasi ZIP: $zipPath\n");
    exit(1);
}
$bad = 0;
for ($i = 0; $i < $verify->numFiles; $i++) {
    $name = $verify->getNameIndex($i);
    if (strpos($name, '\\') !== false) {
        $bad++;
    }
}
$count = $verify->numFiles;
$verify->close();

echo "ZIP_OK entries=$count added=$added skipped=" . count($skipped) . " bad_slashes=$bad\n";
if (!empty($skipped)) {
    echo "SKIPPED: " . implode(', ', $skipped) . "\n";
}
if ($bad > 0) {
    exit(2);
}
'@

$tmpPhp = Join-Path $backupDir ".make_zip.php"
[System.IO.File]::WriteAllText($tmpPhp, $phpCode, (New-Object System.Text.UTF8Encoding($false)))
try {
    php $tmpPhp $repoRoot $listFile $zipPath
    if ($LASTEXITCODE -ne 0) {
        throw "Pembuatan/verifikasi ZIP gagal."
    }
} finally {
    Remove-Item $tmpPhp -Force -ErrorAction SilentlyContinue
    Remove-Item $listFile -Force -ErrorAction SilentlyContinue
}

$zipSizeKb = [Math]::Round((Get-Item $zipPath).Length / 1KB, 1)

$podCmd = @"
ZIP=`$(find /var/www /home /tmp -maxdepth 4 -name "$zipName" 2>/dev/null | head -n 1) && \
echo "ZIP ditemukan: `$ZIP" && \
test -n "`$ZIP" && \
cd /var/www/html && \
php -r '`$z=new ZipArchive; `$f=`$argv[1]; if(`$z->open(`$f)!==true){exit(1);} if(!`$z->extractTo("/var/www/html")){exit(1);} `$z->close(); echo "EXTRACT OK\n";' "`$ZIP" && \
rm -f "`$ZIP" && \
php artisan migrate --force && \
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache && \
cat public/build/manifest.json
"@

$cmdFile = Join-Path $backupDir "DEPLOY_POD_CMD.txt"
[System.IO.File]::WriteAllText($cmdFile, $podCmd, (New-Object System.Text.UTF8Encoding($false)))

Write-Host "[4/4] Selesai!" -ForegroundColor Green
Write-Host "  ZIP   : $zipPath ($zipSizeKb KB)" -ForegroundColor White
Write-Host "  Range : $BaseCommit..$headShort ($headFull)" -ForegroundColor White
Write-Host "  Cmd   : $cmdFile" -ForegroundColor White
Write-Host ""
Write-Host "Unggah $zipName lewat Bastion SFTP (https://bastion.unri.ac.id/), lalu tempel perintah berikut di Terminal Pod Headlamp:" -ForegroundColor Cyan
Write-Host $podCmd -ForegroundColor Yellow
