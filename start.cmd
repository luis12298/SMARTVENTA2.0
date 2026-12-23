@echo off
chcp 65001 >nul
title Puente para el celular - SmartVenta
rem Ejecutar como ADMINISTRADOR (clic derecho - Ejecutar como administrador) con el sistema abierto.
rem Detecta el puerto en que corre el sistema y lo publica en el puerto 8081 para que el celular entre.

set PUENTE=8081

net session >nul 2>&1
if errorlevel 1 (
    echo Debe ejecutar este archivo como ADMINISTRADOR.
    pause
    exit /b 1
)

set RES=
for /f "usebackq delims=" %%r in (`powershell -NoProfile -Command "Get-NetTCPConnection -State Listen | Where-Object { (Get-Process -Id $_.OwningProcess -ErrorAction SilentlyContinue).Name -eq 'php' -and $_.LocalAddress -in '127.0.0.1','::1' } | Select-Object -First 1 | ForEach-Object { $_.LocalAddress + ' ' + $_.LocalPort }"`) do set RES=%%r

if "%RES%"=="" (
    echo No se encontro el sistema corriendo. Abra primero la aplicacion SmartVenta y vuelva a ejecutar este archivo.
    pause
    exit /b 1
)

for /f "tokens=1,2" %%a in ("%RES%") do (
    set DIR=%%a
    set PUERTO=%%b
)

netsh interface portproxy delete v4tov4 listenaddress=0.0.0.0 listenport=%PUENTE% >nul 2>&1
netsh interface portproxy delete v4tov6 listenaddress=0.0.0.0 listenport=%PUENTE% >nul 2>&1

if "%DIR%"=="::1" (
    netsh interface portproxy add v4tov6 listenaddress=0.0.0.0 listenport=%PUENTE% connectaddress=::1 connectport=%PUERTO% >nul
) else (
    netsh interface portproxy add v4tov4 listenaddress=0.0.0.0 listenport=%PUENTE% connectaddress=127.0.0.1 connectport=%PUERTO% >nul
)

netsh advfirewall firewall delete rule name="SmartVenta puente" >nul 2>&1
netsh advfirewall firewall add rule name="SmartVenta puente" dir=in action=allow protocol=TCP localport=%PUENTE% profile=any >nul

echo.
echo Listo. El sistema corre en %DIR%:%PUERTO% y se publico en el puerto %PUENTE%.
echo En el celular use la direccion:  http://IP-DE-ESTA-PC:%PUENTE%/controllers/ApiController.php
echo (la IP es la que muestra el modulo App movil, por ejemplo 192.168.1.7)
echo.
echo Si cierra y vuelve a abrir el sistema, ejecute este archivo otra vez.
echo.
netsh interface portproxy show all
pause