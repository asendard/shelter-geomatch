# QA v0.4.0 RC · 18 Desember 2026

- PASS regresi 5, geospasial 27, provider 8 dan kontrak matrix 2. Lint PHP dan JS. Uji reservasi kredit pada MySQL dalam transaksi yang di-rollback.
- PASS Edge Playwright pada DB QA terpisah. Cengkareng Jakarta, Cipinang, Tebet, Kalibata dan Palmerah menampilkan pilihan GeoNames nyata dengan koordinat. Respons sukses Geoapify disimulasikan terpisah. Sesi, CSRF, hak tiga peran, impor CSV/XLSX, ekspor, lockout, marker, cakupan 3/4, data master simulasi dan portal kandidat lulus. GPS simulasi browser, keyboard, 320, 360, 390, 768 dan 1366 px. Axe sampel hasil 360 dan 1366 tanpa temuan pada aturan yang diperiksa. Tile OSM nyata dimuat pada pengujian TEST_TILES=1. [Desktop](ui-1366.png) dan [kandidat](candidate.png).
- PASS PowerShell baru -Check untuk kedua DB, DPAPI dengan nilai acak terisolasi. XAMPP memuat OpenSSL di php.ini baris 932 dan 974. Global tidak diubah.
- FAIL awal teratasi. Presisi koordinat panjang hilang saat implode lalu perbandingan strict menolak konfirmasi. pinText menjaga round trip JSON.
- BLOCKED autentikasi live Geoapify. Sebelum perubahan, DB demo tidak memiliki bucket global atau audit provider. Server lama tidak mengirim bukti kesalahan provider. CLI PHP mencapai API lewat TLS dan menerima 401 tanpa kunci. Ini tidak membuktikan masalah kuota, kunci atau browser di sesi lama. Skrip lama hanya mewarisi environment saat server dimulai. Kunci yang pernah terbuka tidak dibaca, diuji atau dicetak. Kunci baru belum tersedia.
- NOT TESTED akun Geoapify nyata, GPS fisik, OSRM live, kegagalan tile di jaringan putus, uji beban, staging dan UAT. Gunakan prosedur reproduksi di bawah ditambah php tests/budget.php melalui tests/run.ps1 pada DB kosong baru. Uji akses jaringan peta hanya dengan TEST_TILES=1.

## Arsip pengujian sebelumnya


# QA v0.3.0 · 17 Desember 2026
PASS berarti dijalankan dan sesuai harapan. FAIL menyatakan hasil aktual menyimpang. BLOCKED berarti prasyarat belum tersedia. NOT TESTED berarti belum dijalankan.

|Lingkup|Hasil|Bukti|
|---|---|---|
|Baseline dan regresi|PASS|php test.php 5 pemeriksaan sebelum dan sesudah|
|Sintaks|PASS|php -l 16 file Git, node --check 4 JS/CJS, parser PowerShell 2 skrip|
|Geo dan impor|PASS|php tests/geo.php 27 pemeriksaan termasuk simetri, 1°, batas, short URL, domain, pin, tie ID, nonaktif, kosong, Top 3, fallback parsial/gagal, respons provider dan formula|
|Kontrak Geoapify|PASS|php tests/provider.php 8 pemeriksaan transport simulasi, filter, bias, kosong, timeout simulasi, 401/403/429/500, JSON rusak|
|MySQL 5.7.24|PASS|Dump dan restore ke skema baru. Checksum identik. Migrasi dua kali. 32/32 baris cocok pada ID, nama, wilayah, tautan, lat, lon, verified. 32 aktif, nol verified|
|Instalasi bersih|PASS|Arsip git, composer install, migrasi dan seed QA kosong, tests/run.ps1 dengan dependensi Node lokal. init-local, migrate dan demo juga diuji terpisah. Prompt interaktif local.ps1 belum diuji oleh pengguna lain|
|Playwright Edge + MySQL|PASS|Login 3 peran, regenerasi ID, logout, 401/403, lockout keenam, health IT, konfigurasi/sumber privat 404, input manual via keyboard, tautan pendek, Geoapify tanpa kunci 503, saran mock, konfirmasi, 4 marker, 3 kartu dan cakupan 3/4|
|Impor dan master|PASS|Skrip menyamar ditolak, CSV campuran 1 valid 2 gagal, netralisasi =1 di hasil CSV, XLSX valid, filter dan simpan Delta sintetis tanpa verifikasi|
|Lebar viewport|PASS|Tidak ada overflow horizontal di halaman hasil Edge. [320](ui-320.png), [360](ui-360.png), [390](ui-390.png), [768](ui-768.png), [1366](ui-1366.png). Inspeksi visual 320 dan 1366|
|Smoke aksesibilitas|PASS|axe-core pada hasil 360 dan 1366 melaporkan 0 pelanggaran untuk tag wcag2a, wcag2aa, wcag21aa. Tab dan Enter menuju pemeriksaan pin|
|Composer|PASS|composer audit --locked tanpa advisory pada saat uji. XAMPP memperingatkan OpenSSL dimuat dua kali|
|Geoapify, OSRM dan tile live|BLOCKED|Kunci dan endpoint berizin tidak tersedia. Tile dinonaktifkan|
|Deployment privat|BLOCKED|Belum ada akses atau persetujuan target|
|Lainnya|NOT TESTED|Lighthouse, pembaca layar, ponsel fisik, lintas browser, kuota konkuren, arsip berbahaya kompleks, Excel desktop, rollback layanan penuh, UAT, portal kandidat|

FAIL sementara yang diperbaiki. Pengulangan suite di skema yang sama mencapai kuota IP karena login sukses ikut dihitung. Login sukses sekarang mengurangi penghitung IP. Default callable string memicu error PHP 8.2 selama refactor provider, diganti dengan resolusi saat runtime. Suite akhir lulus pada skema baru.

## Reproduksi
Jalankan dari root proyek. Siapkan MySQL lokal kosong bernama sgm_demo_qa diikuti sufiks unik, SGM_USER dan SGM_PASSWORD melalui terminal privat. Gunakan Edge dan Node. Jalankan pada database QA terpisah setiap kali karena percobaan gagal tetap dihitung.
```powershell
composer install
php test.php
php tests/geo.php
php tests/provider.php
npm install --prefix storage --ignore-scripts playwright-core@1.66.0 axe-core@4.14.1
$env:SGM_DEMO='1'
$env:SGM_DSN='mysql:host=127.0.0.1;dbname=sgm_demo_qa01;charset=utf8mb4'
php setup.php migrate
php setup.php demo
.\tests\run.ps1
```
Skrip membuat akun acak pada skema QA, menjalankan server sementara port 8037 dengan provider mati, memperbarui screenshot sintetis dan menutup server. Jangan gunakan akun atau data produksi.


## SGM-027
PASS 42 pemeriksaan PHP dan sintaks JS. Edge menguji autocomplete live Manggarai, koreksi pin, tiga rute motor sintetis, pemisahan 8030/8031 serta hasil kosong operasional. Satu kegagalan sementara memicu fallback Haversine. Uji ulang demo lulus setelah timeout dinaikkan. Perbandingan Monas ke Gambir dan Istiqlal menunjukkan urutan sama dengan Maps dan jarak berbeda.

## SGM-028
Akar masalah: DSN dan autentikasi berfungsi. Demo memiliki 1 akun aktif, sedangkan database operasional memiliki 0 akun. UI memakai pesan generik untuk username tidak ditemukan. Lockout IP operasional tercatat 2/15 dan tidak memblokir login. Akun QA sementara dibuat dan dihapus. Browser login berhasil di 8030 dan 8031 dengan sesi database masing-masing. Master operasional tetap 32.
