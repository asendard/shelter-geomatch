## Perubahan v0.4.0 RC
Belum di-deploy. Pertahankan skema 001, tanpa DDL baru untuk upgrade. Backup dan rollback mengikuti RUNBOOK. Pisahkan skema demo dan master. Untuk staging sintetis izinkan juga candidate.php melalui sesi HR, sertakan jakarta.json, gunakan SGM_GEO_KEY baru dari secret manager setelah rotasi, SGM_MATRIX=0 kecuali uji disetujui. Jangan sertakan file DPAPI atau review.json. Gunakan hanya infrastruktur internal yang disetujui tanpa biaya tambahan. Uji penolakan akses portal dari luar demo, autocomplete, batas kredit, tile dan fallback.

# Staging privat · rencana, belum diterapkan

Rekomendasi awal adalah VM Linux internal yang sudah dikelola IT, VPN atau allowlist IP, TLS di Nginx, PHP-FPM dan MySQL privat. Biaya aktual sesi Rp0. Tambahan kapasitas berpotensi Rp0 bila VM dan kuota tersedia. Harga hosting baru belum diketahui, perlu penawaran dan persetujuan. CLI SSH tersedia, tidak ada remote Git, target deployment perusahaan atau akun hosting terotorisasi yang teridentifikasi. Tidak ada sumber daya dibuat di luar mesin lokal.

## Sebelum deploy

1. Dapatkan persetujuan lingkungan dan pembatasan jaringan. Gunakan PHP dan MySQL yang masih didukung IT. Ekstensi sesuai README, Composer dengan lockfile, HTTPS, storage sesi terbatas, log tanpa body, URL provider, IP mentah atau query pribadi.
2. Bangun dari Git bersih. Sertakan public/, src/, config.php, engine.php, template.csv dan vendor/ dari `composer install --no-dev --no-interaction --no-plugins --no-scripts --optimize-autoloader`. Gunakan setup.php, schema.sql, migrations/ dan tests/demo.csv pada proses provisioning terpisah. Jangan kirim master.csv, storage/, .git, backup, PRD, aset perusahaan atau konfigurasi lokal.
3. Sediakan database sgm_demo_stage kosong. Isi secret manager sesuai .env.example dan SGM_DEMO=1. Kredensial migrasi terpisah dari proses web. Jalankan `php setup.php migrate`, `php setup.php demo`, buat akun individual melalui CLI sesuai MIGRATION. Izin web minimal untuk baca dan perubahan terbatas pada dc, sgm_users, sgm_limits, sgm_audit serta baca sgm_migrations. Aktifkan TLS database untuk server terpisah.
4. Document root hanya public/. Tolak file tersembunyi, directory listing dan PHP selain index.php, geoapify.php dan health.php. Redirect HTTP, HSTS dan HTTPS=on di FastCGI hanya dari terminator tepercaya. Pastikan alamat klien yang dipakai limiter benar. Nonaktifkan display_errors, batasi upload 5 MB, POST 6 MB, batasi juga di proxy. Jangan gunakan php -S untuk staging.
5. Default tanpa layanan eksternal. Mengaktifkan Geoapify mengirim teks patokan. OSRM menerima koordinat. Tile mengungkap area dan IP browser. Navigasi membuka tujuan di Google Maps atas tindakan pengguna. Gunakan data sintetis dan provider yang disetujui. Ekspor CSV mengandung titik dan harus dibatasi.
6. Smoke setelah rilis privat. Pastikan akses luar VPN ditolak, TLS dan cookie Secure, endpoint tanpa sesi 401, CSRF 403, health.php khusus IT, login dan logout, pencarian sintetis, cakupan 3/4, CSV/XLSX, penolakan ekspor staf dan sumber privat 404. Uji provider mati serta 320/360/390 px. Jika gagal tutup akses dan jalankan RUNBOOK.


## SGM-027 manual tanpa biaya tambahan
Gunakan VM perusahaan yang telah diotorisasi dengan kapasitas tersedia, PHP-FPM, MySQL, HTTPS dan VPN. Backup dan uji restore dahulu. Salin kode commit yang diuji dan vendor sesuai lockfile. Webroot hanya public/. Masukkan rahasia lewat environment host, pisahkan DB demo dan operasional, dan jalankan setup.php migrate bila diperlukan. Sediakan review.json privat di luar webroot bila dibutuhkan. Uji login, otorisasi, cakupan, isolasi demo dan fallback. Bila gagal, pulihkan commit lama dan arahkan DSN ke DB hasil restore. Deployment belum dilakukan.
