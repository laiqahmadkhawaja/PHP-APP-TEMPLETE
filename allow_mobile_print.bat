@echo off
title WAMP - Allow Mobile Print (Port 80)

:: Check for Administrator privileges, auto-elevate if needed
net session >nul 2>&1
if %errorlevel% neq 0 (
    echo Requesting Administrator privileges...
    powershell -Command "Start-Process -FilePath '%~f0' -Verb RunAs"
    exit /b
)

echo ============================================
echo  Allowing WAMP Port 80 in Windows Firewall
echo ============================================

netsh advfirewall firewall delete rule name="WAMP Mobile Print Port 80" >nul 2>&1
netsh advfirewall firewall add rule name="WAMP Mobile Print Port 80" dir=in action=allow protocol=TCP localport=80 profile=any

if %errorlevel% equ 0 (
    echo.
    echo [OK] Port 80 is now ALLOWED for mobile printing on Wi-Fi!
) else (
    echo.
    echo [ERROR] Failed to add firewall rule.
)

echo.
echo Your current Wi-Fi IPv4 Address:
powershell -NoProfile -Command "Get-NetIPAddress -AddressFamily IPv4 | Where-Object { $_.InterfaceAlias -like '*Wi-Fi*' -and $_.IPAddress -notlike '169.254.*' } | Select-Object -ExpandProperty IPAddress"
echo.
pause
