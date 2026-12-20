# Shelter GeoMatch v1.0.1 · kandidat rilis internal

Find the right place for the right people.

HR memilih klien dan patokan umum. Setelah satu saran dipilih, aplikasi mengurutkan lokasi aktif berdasarkan estimasi jarak motor. Saat matriks tidak lengkap, seluruh urutan memakai jarak garis lurus. Hanya pin terverifikasi masuk hasil resmi, ekspor dan salinan pesan. Lihat [panduan HR](docs/HR-GUIDE.md).

## Jalankan di Windows

Nyalakan MySQL dan pastikan PHP 8.2+ 64-bit ada di PATH. Klik dua kali **START-GEOMATCH.bat** di folder proyek. Jika menggunakan PowerShell, buka folder yang berisi local.ps1 lalu jalankan

```powershell
.\local.ps1
```

Browser membuka [ruang operasional](http://127.0.0.1:8031/) setelah halaman masuk lulus pemeriksaan HTTP 200. Biarkan terminal tetap terbuka. Hentikan dengan Ctrl+C. Gunakan `.\local.ps1 -NoBrowser` bila ingin membuka alamat sendiri.

Launcher meneruskan konfigurasi sgm_operational dan kunci lokasi yang tersimpan ke proses PHP. Menjalankan PHP langsung tanpa konfigurasi database dapat menghasilkan HTTP 503. Bila port 8031 sudah dipakai, hentikan server lama dari terminalnya dahulu. Jangan menjalankan Setup untuk mengatasi benturan port.

Startup normal hanya memeriksa instalasi. Akun dan data tetap di MySQL. Sesi bisa berakhir dan memerlukan login kembali. Jangan pakai akun demo untuk operasional.

- Periksa koneksi dengan `.\local.ps1 -Check`. Bila kredensial MySQL berubah, gunakan `.\local.ps1 -ConfigureDb -Check`.
- Untuk pembaruan dari versi lama, [cadangkan dahulu](docs/BACKUP-RESTORE.md), lalu `.\local.ps1 -Migrate -Check`. Bila vendor belum sesuai, gunakan `composer install --no-dev --no-scripts --no-plugins` satu kali dari lock.
- Hanya untuk database lokal baru, sediakan master.csv asli secara privat di akar proyek lalu jalankan `.\local.ps1 -Setup -Check`. Data lama tidak diisi ulang. JNE tetap nonaktif.
- IT resmi membuat akun individual dengan `.\local.ps1 -CreateAdmin -Check`. Isi SGM_INVITE_TEAM di sesi CLI dengan nama pengguna yang disetujui dipisahkan koma. Siapkan undangan yang belum ada dengan `.\local.ps1 -InviteTeam -Check`. Ikuti [panduan IT](docs/ADMIN-GUIDE.md).
- Cabut kunci lama yang pernah terungkap. Simpan pengganti melalui `.\local.ps1 -ConfigureApi` dan mulai ulang. Rahasia lokal menggunakan DPAPI untuk profil Windows yang sama. Tanpa kunci gunakan wilayah lokal atau koordinat.
- Demo IT terpisah menggunakan `.\local.ps1 -Demo`, port 8030 dan database sgm_demo_local. Untuk akun IT demo yang disahkan tambahkan `-CreateAdmin -Check` hanya sekali. Jangan gunakan data pelamar.
- Peringatan OpenSSL ganda lokal tidak mematikan PHP. IT dapat memeriksa `php --ini` dan memastikan hanya satu direktif aktif. Launcher tidak mengubah konfigurasi global.

## QA dan distribusi

Uji launcher Windows dengan `.\tests\startup.ps1` setelah konfigurasi lokal siap. Tes memeriksa mode pengecekan dan penanganan proses PHP yang keluar terlalu dini. Jalankan `php test.php`, `php tests/geo.php`, `php tests/provider.php`, dan `php tests/placement.php`. QA Edge melalui `.\tests\run.ps1` memerlukan Node, Edge, playwright-core dan axe-core di storage/node_modules serta izin MySQL lokal membuat basis data sementara. Skrip menghapus hanya skema uji unik yang dibuatnya.

Gunakan `php package.php` untuk menghasilkan ZIP beserta SHA-256 di dist/. Paket menggunakan vendor produksi dari lock dan mengecualikan seluruh data privat. Baca [deployment](docs/DEPLOY.md), [hasil tes](docs/TEST-REPORT.md) dan [keputusan rilis](docs/RELEASE-REPORT.md). PRD, audit dan catatan lama disimpan sebagai riwayat.


## Validasi privat

Dengan lingkungan CLI operasional, master.csv asli dan storage/review.json tersedia, jalankan php validate-dc.php untuk memperbarui storage/dc-validation-report.csv. Skrip hanya membaca database. Jangan unggah laporan ke Git. Untuk menguji distribusi, isi TEST_RELEASE dengan direktori absolut ekstraksi ZIP yang dipercaya sebelum menjalankan tests/run.ps1. Uji ini memakai skema QA acak dan tidak menjalankan demo.
