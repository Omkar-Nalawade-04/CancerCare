@echo off
title CancerCare AI - Servers
echo ============================================
echo   CancerCare AI - Starting Servers
echo ============================================
echo.

set PHP_EXE=C:\Users\rajar\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe
set PROJ=c:\Users\rajar\Desktop\internship project
set AI_DIR=%PROJ%\ai_service
set PUB_DIR=%PROJ%\public

echo [1/2] Starting Python AI Service on port 8000...
start "CancerCare AI - Python Service" /MIN cmd /c "cd /d %AI_DIR% && python -m uvicorn main:app --host 127.0.0.1 --port 8000 --log-level info"

echo     Waiting 5 seconds for AI service to boot...
timeout /t 5 /nobreak >nul

echo [2/2] Starting PHP Web Server on port 8080...
start "CancerCare AI - PHP Server" cmd /c "cd /d %PUB_DIR% && %PHP_EXE% -S 127.0.0.1:8080 -d display_errors=1"

echo     Waiting 3 seconds for PHP server to boot...
timeout /t 3 /nobreak >nul

echo.
echo ============================================
echo   SERVERS ARE RUNNING!
echo ============================================
echo.
echo   Web App:    http://127.0.0.1:8080
echo   AI Service: http://127.0.0.1:8000/health
echo.
echo   LOGIN (password: Password@123)
echo   Admin:   admin@cancercare.local
echo   Doctor:  dr.elena@cancercare.local
echo   Patient: patient.john@cancercare.local
echo.
echo   Keep this window open.
echo   Close the two server windows to stop servers.
echo ============================================
echo.
pause

