# Shelter GeoMatch · v0.4.0 RC
Find the right place for the right people.

![Ruang HR sintetis](docs/ui-1366.png)

## Windows • PowerShell 7

Buka folder dengan local.ps1. Siapkan MySQL lokal, Composer dan PHP 8.2+ dengan PDO MySQL, cURL, OpenSSL, fileinfo, GD, XML, ZIP dan mbstring. Webroot hanya public/. Jangan menyalin proyek utuh ke htdocs.

- Instalasi baru memakai `.\local.ps1 -Setup`. Skema yang sudah berisi data tidak di-seed ulang. Gunakan `-NewUser` bila perlu akun HR Lead baru.
- Mode operasional memakai port 8031 secara bawaan. Tambahkan `-PublicLandmarks` untuk menguji patokan publik dengan Geoapify dan peta.
- Dari v0.3, hentikan server lama dengan Ctrl+C, lalu jalankan `.\local.ps1`. Buka http://127.0.0.1:8030/. Ketik Cengkareng, pilih wilayah, periksa pin dan konfirmasi. Untuk menguji GPS simulasi, buka menu Simulasi kandidat. Akses khusus sesi demo, tanpa penyimpanan lamaran.
- Masukkan akun MySQL lokal melalui prompt pertama jika diminta. `-ConfigureDb` mengganti akun lokal, `-Check` memeriksa konfigurasi dan koneksi DB. Jika startup melaporkan OpenSSL dua kali, cek php --ini bersama IT. Skrip tidak mengedit php.ini.
- Cabut kunci lama di [Geoapify](https://myprojects.geoapify.com/), buat kunci pengganti pada proyek Free dan jalankan sekali `.\local.ps1 -ConfigureApi`. Jalankan kembali `.\local.ps1`. Jangan kirim kunci melalui chat atau argumen shell. Variabel lama diabaikan. DPAPI menyimpan kunci dan sandi DB di %LOCALAPPDATA%\ShelterGeoMatch untuk akun Windows ini. Gunakan terminal privat. .env.example hanya referensi konfigurasi host.
- `.\local.ps1 -Operational -Setup -Port 8031` menyiapkan sgm_operational dan akun terpisah. Berikutnya `.\local.ps1 -Operational -Port 8031`. Mode ini untuk peninjauan master lokal. Geoapify dan tile tersedia pada pengujian patokan publik melalui `-PublicLandmarks`. Master.csv asli tetap lokal. Jalankan `php review.php` hanya untuk pemeriksaan tautan asli yang diizinkan. Draft di storage/review.json dipasangkan berdasarkan nama dan URL. Filter Belum diverifikasi, cek nama serta sumber, salin usulan atau isi pin, pratinjau, tulis bukti dan centang hanya setelah HR mengesahkan. Jangan gunakan wilayah GeoNames sebagai pin DC.

## Layanan, privasi dan biaya

Hanya gunakan patokan umum dan data sintetis. Pencarian individual memakai [Geoapify Autocomplete](https://apidocs.geoapify.com/docs/geocoding/address-autocomplete/) setelah 350 ms, minimal 3 karakter. Jika kosong atau gagal, pilihan berlabel berasal dari [GeoNames](https://download.geonames.org/export/dump/) [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/), subset 1.277 titik DKI. Simulasi kandidat selalu memakai subset lokal. GPS memilih wilayah terdekat di perangkat. Input alternatif berupa koordinat atau pin Google Maps eksplisit.

[Free](https://www.geoapify.com/pricing/) mengizinkan penggunaan komersial dengan atribusi dan batas fitur. [Kuota akun](https://www.geoapify.com/get-started-with-maps-api/) 3.000 kredit per hari dibagi semua proyek Free, hingga 5 permintaan/detik. Jangan mengaktifkan paket berbayar. Satu autocomplete memakai 1 kredit. Aplikasi membatasi 2 permintaan per jendela detik dan anggaran bersama 100 kredit/hari WIB per DB, maksimum 300 melalui DAILY_AUTOCOMPLETE_BUDGET. Nilai 0 mematikan panggilan. Pantau pemakaian proyek lain secara terpisah.

Routing opsional. Untuk uji sintetis berizin, mode motor aktif pada demo jika kunci tersedia. Set `$env:SGM_MATRIX='0'` untuk mematikannya. [Route Matrix](https://www.geoapify.com/route-matrix-api/) menghitung semua tujuan layak jika semuanya dalam radius 60 km. Satu asal tanpa opsi tambahan memakai satu kredit per tujuan dan tambahan per 500 km penuh tiap hasil. Reservasi konservatif 3 per tujuan disesuaikan setelah respons lengkap. Kegagalan tetap memakan reservasi internal. Alternatif OSRM_BASE_URL hanya untuk server privat kompatibel yang disetujui. Jika rute tidak lengkap seluruh hasil memakai Haversine. Impor selalu garis lurus. [Routing biasa](https://apidocs.geoapify.com/docs/routing/routing/) tidak dipanggil.

[Tile OpenStreetMap](https://operations.osmfoundation.org/policies/tiles/) untuk demo interaktif ringan, tanpa kredit Geoapify, tanpa prefetch, tanpa SLA. Browser mengirim IP, referer dan area tile. Navigasi ke Maps dibuka hanya atas klik. Jika tile gagal gunakan kartu dan tautan.

## Pengujian dan operasi

- [Audit](docs/AUDIT.md) · [Aset](docs/ASSETS.md) · [PRD](docs/Shelter_GeoMatch_PRD_v1.0.md)
- [Pengujian](docs/TEST-REPORT.md) · [Keputusan rilis dan backlog](docs/RELEASE-REPORT.md)
- [Migrasi](docs/MIGRATION.md) · [Deployment](docs/DEPLOY.md) · [Pemulihan](docs/RUNBOOK.md) · [Keputusan teknis](docs/DECISIONS.md)


## SGM-027
Jalankan .\local.ps1 -Operational untuk port 8031. Tambahkan -PublicLandmarks untuk menguji Geoapify dan peta memakai patokan publik. Demo memakai port 8030. Antrean tinjauan HR tersedia di storage/review-summary.csv lokal.

### Login lokal
Database demo 8030 berisi akun HR yang sudah ada. Database operasional 8031 belum memiliki akun HR aktif. Buat akun HR Lead tanpa reset database dengan .\local.ps1 -Operational -NewUser. Masukkan nama pengguna dan sandi melalui prompt lokal. Jangan jalankan -Setup untuk memperbaiki login karena itu langkah instalasi.
