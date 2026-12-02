@echo off
REM TP N11 - Inicia el servidor WebSocket de notificaciones (Ratchet)
REM Dejá esta ventana abierta mientras usás el sistema. Para detenerlo: Ctrl + C
cd /d "%~dp0"
title Servidor de notificaciones - Control de Stock
"C:\xampp\php\php.exe" ws\servidor.php
pause
