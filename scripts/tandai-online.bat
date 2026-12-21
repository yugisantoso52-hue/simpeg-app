@echo off
setlocal EnableExtensions

pushd "%~dp0.." >nul
if errorlevel 1 (
    echo [ERROR] Gagal masuk ke folder proyek.
    exit /b 1
)

if not exist "backup" mkdir "backup"

set "HEAD_SHORT="
for /f "delims=" %%i in ('git rev-parse --short HEAD') do set "HEAD_SHORT=%%i"

if "%HEAD_SHORT%"=="" (
    echo [ERROR] Gagal membaca hash commit HEAD.
    popd >nul
    exit /b 1
)

<nul set /p="%HEAD_SHORT%">"backup\.last_online_commit"
echo [OK] Commit online terakhir ditandai: %HEAD_SHORT% (tersimpan di backup\.last_online_commit)

popd >nul
exit /b 0
