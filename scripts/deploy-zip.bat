@echo off
setlocal EnableExtensions

pushd "%~dp0.." >nul
if errorlevel 1 (
    echo [ERROR] Gagal masuk ke folder proyek.
    exit /b 1
)

set "SKIP_BUILD="
set "COMMIT_MSG="

if /I "%~1"=="--skip-build" (
    set "SKIP_BUILD=-SkipBuild"
    set "COMMIT_MSG=%~2"
) else (
    set "COMMIT_MSG=%~1"
    if /I "%~2"=="--skip-build" set "SKIP_BUILD=-SkipBuild"
)

set "HAS_CHANGES="
for /f "delims=" %%i in ('git status --porcelain') do set "HAS_CHANGES=1"

if defined HAS_CHANGES (
    if "%COMMIT_MSG%"=="" (
        set /p "COMMIT_MSG=Masukkan pesan commit [default: update: perubahan aplikasi SIKAP]: "
    )
    if "%COMMIT_MSG%"=="" set "COMMIT_MSG=update: perubahan aplikasi SIKAP"

    echo [GIT] Menyimpan perubahan lokal...
    git add -A
    if errorlevel 1 goto :err

    git commit -m "%COMMIT_MSG%"
    if errorlevel 1 goto :err

    echo [GIT] Push ke origin/main...
    git push origin main
    if errorlevel 1 goto :err

    if exist "C:\Users\OPAC\Documents\GitHub\simpeg-app\.git" (
        echo [GIT] Sinkronisasi mirror GitHub Desktop...
        git -C "C:\Users\OPAC\Documents\GitHub\simpeg-app" pull --ff-only origin main
    )
) else (
    echo [INFO] Tidak ada perubahan lokal baru. Langsung membuat paket ZIP dari commit terakhir...
)

powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0build-release-zip.ps1" %SKIP_BUILD%
if errorlevel 1 goto :err

echo.
echo [SELANJUTNYA]
echo   1. Upload file ZIP di folder backup\ lewat Bastion SFTP (https://bastion.unri.ac.id/).
echo   2. Tempel isi file backup\DEPLOY_POD_CMD.txt ke Terminal Pod Headlamp.
echo   3. Setelah EXTRACT OK, jalankan: scripts\tandai-online
echo.

popd >nul
exit /b 0

:err
echo.
echo [ERROR] Proses gagal. Periksa pesan error di atas.
popd >nul
exit /b 1
