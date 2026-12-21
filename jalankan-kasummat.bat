@echo off
title KasUmmat
cd /d "%~dp0"

rem Port untuk server lokal. Lembaga dibuka lewat subdomain, mis. http://alhuda.localhost:8010 (localhost sudah mengarah ke pusat).
set PORT=8010
set APP_URL=http://localhost:%PORT%
set CENTRAL_DOMAIN=localhost

rem Server berjalan di jendela terpisah agar bisa dihentikan dengan menutup jendelanya.
start "KasUmmat server" cmd /k "php artisan serve --host=127.0.0.1 --port=%PORT%"

rem Beri waktu server menyala, lalu buka halaman pusat (pendaftaran lembaga).
timeout /t 3 /nobreak >nul
start "" "http://localhost:%PORT%/"
