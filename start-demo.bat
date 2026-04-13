@echo off
color 0B
echo ===========================================================
echo               KASIRKU PUBLIC DEMO STARTER
echo ===========================================================
echo.
echo Skrip ini akan menyalakan sistem KasirKu Anda dan 
echo menghubungkannya langsung ke internet untuk dicoba publik!
echo.
echo [1/3] Menyalakan Mesin Database/Backend...
start "Backend (Laravel API)" cmd /k "cd backend && php artisan serve"
timeout /t 2 > nul

echo [2/3] Menyalakan Mesin Tampilan/Frontend...
start "Frontend (Vue App)" cmd /k "cd frontend && npm run dev"
timeout /t 2 > nul

echo [3/3] Membangun Terowongan Publik (Cloudflare Tunnel)...
echo.
echo PENTING: Mohon tunggu sebentar di layar baru yang muncul.
echo Cari sebuah tautan/link yang berakhiran [.trycloudflare.com]
echo Copy link tersebut dan berikan ke klien Anda.
echo.
start "Jalur Publik (Cloudflare)" cmd /k "cloudflared.exe tunnel --url http://localhost:5173"

echo ===========================================================
echo BERHASIL DILUNCURKAN! 
echo (Jangan tutup 3 layar hitam yang baru saja terbuka jika 
echo  anda ingin sistem tetap berjalan!)
echo ===========================================================
pause
