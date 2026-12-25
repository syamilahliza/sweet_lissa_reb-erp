@echo off
setlocal EnableDelayedExpansion
cd /d "%~dp0"
set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" (
    echo PHP tidak ditemukan di C:\xampp\php\php.exe.
    echo Jika XAMPP terpasang di lokasi lain, jalankan php.exe -l per file dari Command Prompt.
    pause
    exit /b 1
)
set "FAIL=0"
for /r %%F in (*.php) do (
    "%PHP%" -l "%%F"
    if errorlevel 1 set "FAIL=1"
)
if "!FAIL!"=="0" (
    echo Semua file PHP lolos pengecekan sintaks.
    echo Selanjutnya jalankan checklist fungsi pada PANDUAN_REVISI.txt.
) else (
    echo Terdapat error sintaks. Catat nama file yang gagal.
)
pause
exit /b !FAIL!
