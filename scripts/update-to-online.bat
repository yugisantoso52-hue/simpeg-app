@echo off
setlocal EnableExtensions
title SIKAP FKp UNRI - Update ke Server Online (1-Klik Direct ZIP Push)
color 0A

echo ==============================================================================
echo   SIKAP FKp UNRI - UPDATE KE SERVER ONLINE (1-KLIK DIRECT ZIP PUSH)
echo ==============================================================================
echo  Tujuan: Kirim perbaikan dari PC Lokal ke https://sikap.fkp.unri.ac.id
echo  Alur  : Build ^& Commit - Push GitHub - Direct ZIP Push HTTPS (Fallback Bastion)
echo ==============================================================================
echo.

set "REPO=C:\laragon\www\simpeg"
set "GIT=C:\laragon\bin\git\bin\git.exe"

if not exist "%GIT%" (
    set "GIT=git"
)

if not exist "%REPO%\.git" (
    color 0C
    echo [ERROR] Folder proyek Git tidak ditemukan di %REPO%
    pause
    exit /b 1
)

cd /d "%REPO%"

"%GIT%" config credential.helper manager >nul 2>&1

echo [1/4] Mengecek perubahan file di PC lokal...
"%GIT%" status --porcelain > "%TEMP%\sikap_git_status.txt"

set "HAS_CHANGES="
for /f "tokens=*" %%i in ('type "%TEMP%\sikap_git_status.txt"') do set "HAS_CHANGES=1"

if not defined HAS_CHANGES (
    echo [INFO] Tidak ada perubahan lokal baru yang belum di-commit.
    goto :AFTER_CHANGES
)

echo [INFO] Ditemukan perubahan kode baru di PC lokal:
type "%TEMP%\sikap_git_status.txt"
echo.

set "NEED_BUILD="
"%GIT%" status --porcelain -- resources tailwind.config.js vite.config.js package.json > "%TEMP%\sikap_fe_status.txt"
for /f "tokens=*" %%i in ('type "%TEMP%\sikap_fe_status.txt"') do set "NEED_BUILD=1"

if defined NEED_BUILD (
    echo [BUILD] Perubahan tampilan/frontend terdeteksi. Menjalankan npm.cmd run build...
    call npm.cmd run build
    if errorlevel 1 (
        color 0C
        echo [ERROR] Vite build gagal! Perbaiki error CSS/JS terlebih dahulu.
        pause
        exit /b 1
    )
)

set "COMMIT_MSG="
set /p COMMIT_MSG="Ketik catatan perbaikan (Enter untuk default): "
if not defined COMMIT_MSG set "COMMIT_MSG=Pembaruan sistem SIKAP FKp UNRI"

echo.
echo [PACKAGING] Menyimpan perubahan ke Git...
"%GIT%" add -A
if errorlevel 1 (
    color 0C
    echo [ERROR] git add -A gagal.
    pause
    exit /b 1
)

"%GIT%" commit -m "%COMMIT_MSG%"
if errorlevel 1 (
    color 0C
    echo [ERROR] git commit gagal.
    pause
    exit /b 1
)

:AFTER_CHANGES

echo.
echo [2/4] Mengunggah kode ke GitHub Repository dan mirror...
powershell -NoProfile -ExecutionPolicy Bypass -Command ^
  "$GIT = '%GIT%'; $REPO = '%REPO%'; $DOCS = 'C:\Users\OPAC\Documents\GitHub\simpeg-app'; " ^
  "$src = 'using System; using System.Runtime.InteropServices; using System.Text; public class CredR { [StructLayout(LayoutKind.Sequential, CharSet=CharSet.Unicode)] public struct CRED { public int F; public int T; public string N; public string C; public System.Runtime.InteropServices.ComTypes.FILETIME L; public int S; public IntPtr B; public int P; public int AC; public IntPtr A; public string TA; public string U; } [DllImport(\"advapi32.dll\", EntryPoint=\"CredReadW\", CharSet=CharSet.Unicode)] public static extern bool CredRead(string t, int type, int f, out IntPtr p); [DllImport(\"advapi32.dll\")] public static extern void CredFree(IntPtr p); public static string Get(string t) { IntPtr p; if (CredRead(t,1,0,out p)) { var c = Marshal.PtrToStructure<CRED>(p); byte[] b = new byte[c.S]; Marshal.Copy(c.B,b,0,c.S); CredFree(p); return Encoding.UTF8.GetString(b); } return null; } }'; " ^
  "Add-Type -TypeDefinition $src -Language CSharp -ErrorAction SilentlyContinue; " ^
  "$tok = [CredR]::Get('GitHub - https://api.github.com/yugisantoso52-hue'); " ^
  "if ($tok) { $env:GIT_TERMINAL_PROMPT='0'; & $GIT -C $REPO -c credential.helper= push \"https://yugisantoso52-hue:$tok@github.com/yugisantoso52-hue/simpeg-app.git\" main; if (Test-Path $DOCS) { & $GIT -C $DOCS fetch origin main 2>&1 | Out-Null; & $GIT -C $DOCS reset --hard origin/main 2>&1 | Out-Null; } } else { & $GIT -C $REPO push origin main }"

if errorlevel 1 (
    echo.
    color 0C
    echo ==============================================================================
    echo [GAGAL] Terjadi kendala saat push ke GitHub. Pastikan koneksi internet aktif.
    echo ==============================================================================
    pause
    exit /b 1
)

set "HEAD_SHORT="
for /f "delims=" %%i in ('"%GIT%" rev-parse --short HEAD') do set "HEAD_SHORT=%%i"

set "LAST_ONLINE="
if exist "%REPO%\backup\.last_online_commit" (
    set /p LAST_ONLINE=<"%REPO%\backup\.last_online_commit"
)

if defined LAST_ONLINE (
    if /I "%HEAD_SHORT%"=="%LAST_ONLINE%" (
        echo.
        echo ==============================================================================
        echo  [INFO] Commit lokal ^(%HEAD_SHORT%^) sudah SAMA dengan versi online terakhir!
        echo  Tidak ada file baru yang perlu dikirim ke server online.
        echo ==============================================================================
        echo.
        pause
        exit /b 0
    )
)

echo.
echo [3/4] Membuat paket ZIP diferensial dan mengirim LANGSUNG ke server online...
set "ZIP_SKIP=-SkipBuild"
if not exist "%REPO%\public\build\manifest.json" set "ZIP_SKIP="

powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0build-release-zip.ps1" %ZIP_SKIP%
if errorlevel 1 (
    color 0C
    echo [ERROR] Gagal membuat paket ZIP release.
    pause
    exit /b 1
)

set "LATEST_ZIP="
for /f "delims=" %%f in ('dir /b /o-d "%REPO%\backup\sikap_update_*.zip" 2^>nul') do (
    if not defined LATEST_ZIP set "LATEST_ZIP=%REPO%\backup\%%f"
)

if not defined LATEST_ZIP (
    color 0C
    echo [ERROR] File ZIP release tidak ditemukan di folder backup.
    pause
    exit /b 1
)

echo.
echo [PUSH] Mengirim %LATEST_ZIP% langsung ke https://sikap.fkp.unri.ac.id/deploy-webhook ...
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0deploy-online.ps1" -ZipPath "%LATEST_ZIP%" -TimeoutSec 60
if not errorlevel 1 (
    call "%~dp0tandai-online.bat"
    echo.
    echo ==============================================================================
    echo  SELESAI 100%%! PEMBARUAN LANGSUNG AKTIF DI SERVER ONLINE TANPA BASTION!
    echo ==============================================================================
    echo  Web Resmi: https://sikap.fkp.unri.ac.id
    echo  Commit   : %HEAD_SHORT%
    echo ==============================================================================
    echo.
    pause
    exit /b 0
)

echo.
echo [4/4] Direct ZIP Push belum aktif di server. Beralih ke MODE FALLBACK MANUAL...
if exist "%REPO%\backup\DEPLOY_POD_CMD.txt" (
    clip < "%REPO%\backup\DEPLOY_POD_CMD.txt"
    echo [CLIPBOARD] Perintah ekstrak Pod sudah OTOMATIS disalin ke Clipboard Windows!
)

echo [EXPLORER] Membuka folder backup dan menyorot file ZIP terbaru...
explorer.exe /select,"%LATEST_ZIP%"

echo.
echo ==============================================================================
echo   PENTING — LANGKAH FALLBACK 1 KALI (UNTUK MENGAKTIFKAN MODE 1-KLIK):
echo ==============================================================================
echo   1. Upload file ZIP yang disorot ke folder Home/DEFAULT/sikap/web
echo      lewat Bastion File Manager: https://bastion.unri.ac.id/
echo   2. BUKA TERMINAL POD HEADLAMP ^(dep-php-sikap-*^), BUKAN terminal Bastion
echo      ^(dep-sftp-sikap-*^), lalu tekan Ctrl+V dan Enter!
echo   3. Setelah muncul EXTRACT OK di Terminal Pod, konfirmasi di bawah ini.
echo      Mulai update berikutnya, cukup klik UPDATE-KE-SERVER-ONLINE saja!
echo ==============================================================================
echo.

set "MARK_DONE="
set /p MARK_DONE="Sudah selesai ekstrak di Pod Headlamp (EXTRACT OK)? [Y/N]: "
if /I "%MARK_DONE%"=="Y" (
    call "%~dp0tandai-online.bat"
    echo [OK] Status versi online sudah diperbarui ke commit %HEAD_SHORT%.
) else (
    echo [INFO] Status commit online belum diubah. Setelah selesai ekstrak nanti, jalankan: scripts\tandai-online
)

echo.
pause
exit /b 0
