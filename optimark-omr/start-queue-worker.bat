@echo off
REM ================================================================
REM   OptiMark OMR - Queue Worker (cham bai nen)
REM
REM   Chay file nay de bat worker cham bai chay nen.
REM   Khi worker dang chay: nguoi dung bam "Bat dau cham" xong co the
REM   dong trinh duyet / tat man hinh, he thong van cham tiep.
REM
REM   GIU CUA SO NAY MO trong luc su dung chuc nang Cham bai.
REM   Dong cua so = tam dung cham nen (cac dot dang cho se cham lai
REM   khi mo worker lai).
REM
REM   LUU Y:
REM   - AI Server (FastAPI/YOLO) phai dang chay thi worker moi cham duoc.
REM   - Moi khi sua code PHP, hay dong va mo lai file nay (worker cache code).
REM ================================================================
cd /d "%~dp0"

echo ================================================================
echo   OptiMark OMR - Queue Worker dang chay...
echo   Giu cua so nay mo. Nhan Ctrl+C hoac dong de dung.
echo ================================================================

:loop
php artisan queue:work --tries=1 --timeout=200 --sleep=3
echo.
echo [!] Worker da dung. Tu khoi dong lai sau 3 giay... (Ctrl+C de thoat)
timeout /t 3 /nobreak >nul
goto loop
