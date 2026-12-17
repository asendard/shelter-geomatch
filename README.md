# Shelter Smart Placement — prototype 0.2
## Laragon
1. Extract folder to C:\laragon\www\shelter-smart-placement. Start Apache and MySQL.
2. Import schema.sql via HeidiSQL/phpMyAdmin. Adjust config.php to local database settings. PHP 8.2+, PDO MySQL, cURL needed. For XLSX run `composer install` in folder; enable extensions required by Composer (zip, xml, mbstring, gd etc.).
3. Open http://localhost/shelter-smart-placement/ . Seed runs automatically. Do not expose to Internet/LAN: this prototype has no authentication or role management. Prefer localhost only.
4. Master: open original links, copy pin coordinates (not map camera center), enter latitude and longitude, verify with HR. Kebayoran Baru has supplied coordinates but is not marked verified. All 32 need verification. No invented coordinates.
5. Individual: coordinates or long Maps URL containing explicit q/query or !3d/!4d coordinates. Short URLs must be opened manually; automatic short-link resolution not implemented. Address input requires an approved geocoder compatible with Nominatim search API, configured in config.php. Confirm the returned location before ranking. Do not send private addresses to public services.
6. Bulk: CSV or XLSX first sheet, header kode,lokasi, max 100 rows and 5MB. Use coordinates/explicit coordinate URLs; unresolved address or short URL requires individual confirmation. Results displayed, not stored or exported. Use anonymous codes.
7. Hybrid: Haversine against all verified locations; optional approved/self-hosted OSRM-compatible table endpoint configured in config.php (without trailing service path). Ranks distances of routes returned by routing profile. Driving profile is not motorcycle-specific and does not reflect live traffic. If routing fails, clearly labeled straight-line fallback. Bulk route calls are sequential; pilot only; use coordinates and offline fallback for large uploads until rate/queue controls added.
8. Run `php test.php`. Local unit checks cover parser, bounds, distance and filtering. Database, Composer XLSX, external provider and UI integration require testing in Laragon. No production deployment.
## Before pilot
Validate every site, select authorized routing/geocoding providers, test 10–20 representative addresses vs manual Maps, confirm data handling with IT/HR. Add login, permissions, network restrictions and timeout/queue controls before shared use. Public Nominatim policy https://operations.osmfoundation.org/policies/nominatim/ prohibits sending confidential/personal data and limits usage; public instance is deliberately not configured. OSRM docs https://project-osrm.org/docs/v5.24.0/api/ .

## Update 0.2 — Geoapify autocomplete
- Backup folder lama dan database. Database/schema sama; tidak perlu import ulang bila sudah berjalan.
- Buat API key baru, cabut key lama yang pernah dibagikan. Jangan simpan key di source.
- Start MySQL Laragon. Buka PowerShell di folder ini. Jalankan `composer install` jika perlu XLSX.
- Masukkan key hanya di terminal lokal (input tersembunyi):
  `$secret = Read-Host 'Geoapify API key' -AsSecureString`
  `$env:GEOAPIFY_API_KEY = [System.Net.NetworkCredential]::new('', $secret).Password`
  `php -S 127.0.0.1:8000`
- Buka http://127.0.0.1:8000/ . Ketik Cengkareng, pilih alamat, klik Cari rekomendasi. Gunakan patokan umum, bukan alamat pribadi tanpa otorisasi. Permintaan pencarian dikirim ke Geoapify; hasil tidak disimpan permanen oleh aplikasi.
- Key hanya berlaku pada proses terminal tersebut; ulangi saat membuka server baru. Jangan menutup terminal selama pengujian. Untuk berhenti Ctrl+C, lalu `Remove-Item Env:GEOAPIFY_API_KEY`.
- Fitur baru: autocomplete, filter Indonesia, bias Jakarta, debounce 500 ms, pembatalan request, koordinat tersembunyi, token CSRF dan pembatasan sederhana per sesi. Bukan rate limiter global.
- Routing OSRM opsional masih perlu konfigurasi; Geoapify Routing belum diintegrasikan. Upload massal tetap koordinat/link eksplisit, bukan alamat teks otomatis. Link Maps pendek belum didukung. Semua 32 DC masih perlu verifikasi (satu punya koordinat awal). Tanpa login: localhost untuk pengujian saja.
