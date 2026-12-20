@echo off
title Vigilante de Base de Datos - Alerta con Sonido
color 0A
echo ========================================================
echo   INICIANDO VIGILANTE DE BASE DE DATOS Y NOTIFICACIONES
echo ========================================================
echo.

IF EXIST "c:\xampp\php\php.exe" (
    SET PHP_EXE=c:\xampp\php\php.exe
) ELSE (
    SET PHP_EXE=php
)

echo Usando ejecutable PHP: %PHP_EXE%
echo Presione Ctrl + C para detener en cualquier momento.
echo.

"%PHP_EXE%" "%~dp0daemon.php"

pause
