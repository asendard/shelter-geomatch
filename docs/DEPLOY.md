# Pemasangan manual v1.0.1

## Prasyarat dan batas akses

Gunakan hosting perusahaan yang sudah disetujui dan tersedia tanpa biaya tambahan. Pilih server internal atau virtual host privat dengan VPN dan pembatasan jaringan. Siapkan staging terpisah dahulu. Jika fasilitas ini tidak ada, simpan ZIP privat dan jangan buka akses internet. PHP built-in hanya untuk localhost.

- Linux dengan Apache/cPanel atau Nginx dan PHP-FPM, PHP 64-bit 8.2+ yang masih ditambal, MySQL InnoDB utf8mb4. Uji pada versi hosting sebelum beralih. Gunakan server DB di host yang sama atau koneksi privat yang dilindungi IT.
- Ekstensi PDO MySQL, curl, openssl, mbstring, fileinfo, zip, gd, ctype, dom, iconv, json, libxml, simplexml, xml, xmlreader, xmlwriter, zlib. Aktifkan CA tepercaya dan sinkronisasi jam.
- ZIP sudah menyertakan dependensi produksi dan lisensi. Jika membangun ulang dari sumber, gunakan `composer install --no-dev --prefer-dist --no-interaction --no-plugins --no-scripts`, `composer check-platform-reqs --no-dev`, lalu `php package.php`. Tidak dibutuhkan XAMPP atau DPAPI di hosting.

## Pasang di staging

1. Tentukan nama host privat resmi dan sertifikat TLS. Batasi akses masuk ke jaringan internal. Pisahkan akun server, sesi, database, kunci dan email dari produksi. Gunakan hanya lokasi uji dan data sintetis di staging. Jangan menyalin database operasional ke staging tanpa izin dan penyamaran.
2. Unggah arsip dan checksum ke direktori rilis privat. Di Linux jalankan dari direktori unggahan

```sh
sha256sum -c shelter-geomatch-v1.0.1.zip.sha256
mkdir -p /srv/sgm/releases/v1.0.1
unzip shelter-geomatch-v1.0.1.zip -d /srv/sgm/releases/v1.0.1
cd /srv/sgm/releases/v1.0.1
```

3. Akun deploy memiliki berkas. Proses web hanya membaca kode dan vendor. Simpan direktori sementara upload, log PHP dan sesi khusus aplikasi di luar webroot dengan izin terbatas. Matikan display_errors, aktifkan log_errors dan zend.exception_ignore_args. Gunakan upload_max_filesize 5M, post_max_size 6M dan session.gc_maxlifetime 1800. Matikan halaman debug, daftar direktori dan pencatatan badan permintaan. Jangan log header otorisasi, cookie, kode atau URL Geoapify.
4. Buat database kosong menggunakan panel atau DBA. Untuk peningkatan versi lakukan [backup dan uji pemulihan](BACKUP-RESTORE.md) sebelum migrasi. Pisahkan identitas migrasi yang boleh CREATE, ALTER, INDEX, REFERENCES dan baca/tulis dari akun web dengan SELECT, INSERT, UPDATE, DELETE khusus skema aplikasi. Jangan gunakan root.

```sql
CREATE DATABASE sgm_operational CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

5. Ikuti .env.example sebagai daftar variabel. Aplikasi membaca lingkungan proses dan tidak memuat berkas .env. Masukkan SGM_DSN, SGM_USER dan SGM_PASSWORD melalui penyimpanan rahasia hosting atau konfigurasi pool FPM privat. Berikan juga ke sesi CLI yang disahkan. Contoh DSN berupa `mysql:host=127.0.0.1;dbname=sgm_operational;charset=utf8mb4`. Sesuaikan nama prefiks cPanel. Gunakan SGM_ENV=production dan SGM_DEMO=0 di staging maupun produksi. FPM dapat memakai `env[SGM_DSN] = $SGM_DSN` untuk setiap variabel yang diwarisi dari pengelola layanan. Jangan menaruh nilai di Git atau direktori publik.
6. Di akar rilis dengan identitas migrasi jalankan

```sh
php setup.php migrate
php setup.php migrate
php setup.php check
```

Migrasi 001 menambah status pin. Migrasi 002 menautkan baris lama ke J&T, membatasi nama unik per klien, menyiapkan JNE nonaktif, versi sesi, undangan, kode dan metadata audit. Jangan mengimpor schema.sql secara langsung. DDL MySQL bisa melakukan commit otomatis. Jika gagal, hentikan cutover dan gunakan prosedur restore.

7. Pertahankan akun dan master yang ada. Gunakan master.csv UTF-8 tanpa BOM dengan header persis name,region,maps_url,lat,lon dan kosongkan kedua koordinat bila belum ada. Untuk produksi kosong saja, setelah persetujuan pindahkan master.csv asli melalui kanal privat ke akar rilis dan jalankan `php setup.php master` sekali pada tabel kosong. Hasil tidak otomatis terverifikasi. Kembalikan CSV ke penyimpanan aman. Bila diizinkan pindahkan storage/review.json secara privat ke direktori storage di luar public untuk usulan J&T yang cocok nama dan URL. ZIP tidak berisi data maupun akun. Untuk staging kosong gunakan Tambah lokasi dengan data sintetis.
8. Jika belum ada IT individual yang disahkan, operator terminal resmi dapat membuat satu akun. Di Bash nonaktifkan pelacakan perintah. Pemilik memasukkan sandi sendiri. Jangan menyimpan SGM_NEW_PASSWORD di pool FPM.

```bash
set +x
read -r -p 'Nama akun IT resmi ' IT_ID
read -r -s -p 'Kata sandi awal pribadi ' SGM_NEW_PASSWORD
echo
SGM_NEW_PASSWORD="$SGM_NEW_PASSWORD" php setup.php admin "$IT_ID"
unset SGM_NEW_PASSWORD IT_ID
```

Isi SGM_INVITE_TEAM di sesi CLI dengan nama yang disetujui dipisahkan koma. Hanya untuk tim produksi yang disetujui, jalankan `php setup.php invite-team` sekali bila undangan belum dibuat. Akun lama dilewati. Ikuti [panduan IT](ADMIN-GUIDE.md).

## Webroot dan HTTPS

Gunakan webroot **hanya** /srv/sgm/current/public. Buat tautan current ke rilis staging yang diuji di host staging. Di cPanel arahkan Document Root subdomain internal ke public di folder aplikasi di luar public_html. Minta tim hosting mengatur PHP, HTTPS, pembatasan IP dan variabel rahasia bila panel tidak mendukungnya. Jangan menyalin akar proyek ke webroot.

Contoh di virtual host Apache HTTPS yang sudah dibatasi VPN dan dikonfigurasi PHP. Ganti rentang jaringan dengan jaringan resmi.

```apache
DocumentRoot /srv/sgm/current/public
<Directory /srv/sgm/current/public>
    Options -Indexes
    AllowOverride None
    DirectoryIndex index.php
    Require ip 10.0.0.0/8
    <FilesMatch "^\.|\.(bak|sql|log|ini|zip|env)$">
        Require all denied
    </FilesMatch>
</Directory>
```

Contoh blok Nginx pada server TLS internal. Sesuaikan socket dan jaringan. Gunakan sertifikat organisasi, blokir HTTP atau alihkan ke HTTPS, dan teruskan HTTPS hanya dari terminasi TLS tepercaya.

```nginx
root /srv/sgm/current/public;
index index.php;
allow 10.0.0.0/8;
deny all;
client_max_body_size 6m;
location ~ /\. { return 404; }
location ~ ^/(index|geoapify|health)\.php$ {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    fastcgi_param HTTPS on;
    fastcgi_pass unix:/run/php/sgm.sock;
}
location ~* \.(php|sql|log|env|zip|bak|ini)$ { return 404; }
location / { try_files $uri $uri/ =404; }
```

Pada host baru jalankan `ln -s /srv/sgm/releases/v1.0.1 /srv/sgm/current`. Untuk peningkatan simpan target lama dan gunakan pergantian atomik sesuai [panduan restore](BACKUP-RESTORE.md). Periksa konfigurasi dengan nginx -t atau apachectl configtest lalu muat ulang layanan dan pool FPM.

## Layanan opsional

- Cabut kunci Geoapify yang pernah diungkap. Terbitkan kunci pengganti untuk lingkungan masing-masing dan batasi pemakaian di sisi penyedia. Isi SGM_GEO_KEY hanya di server. SGM_MATRIX=1 mengaktifkan rute motor. Biarkan OSRM_BASE_URL kosong. Tanpa kunci tersedia pencarian wilayah lokal dan garis lurus.
- [Paket Free Geoapify](https://www.geoapify.com/pricing/) mencantumkan 3.000 kredit/hari serta penggunaan komersial bersyarat dengan atribusi. Tetap pada Free. Jangan aktifkan tagihan. DAILY_AUTOCOMPLETE_BUDGET mengatur seluruh pemakaian Geoapify per database, maksimum 300 per hari WIB. Periksa kuota nyata bila kunci dipakai layanan lain. Satu saran memakai satu kredit per permintaan. [Matriks satu asal](https://www.geoapify.com/route-matrix-api/) tanpa opsi tambahan menghitung satu kredit per tujuan ditambah satu per 500 km penuh per pasangan. Aplikasi mencadangkan anggaran tambahan, menyesuaikan setelah berhasil dan mempertahankan cadangan bila gagal. Perhitungan ini estimasi lokal.
- SGM_TILES=0 memakai diagram tanpa layanan peta. Hanya setel ke 1 bila IT menyetujui akses browser ke ubin OSM, pengungkapan area dan [kebijakan penggunaan](https://operations.osmfoundation.org/policies/tiles/). Jangan unduh massal. Tidak memakai kredit Geoapify. Pertahankan atribusi. Dilarang mengirim informasi pribadi tanpa izin.
- SMTP opsional memakai host perusahaan, port 587 STARTTLS atau 465 TLS, akun, sandi dan pengirim sesuai contoh. Tanpa SMTP gunakan verifikasi IT. Uji dengan kotak surat uji yang disetujui.

## Pemeriksaan sebelum beralih

Uji HTTPS dan akses VPN. Periksa penolakan .env, config.php, storage, vendor, SQL dan ZIP. Tanpa login, POST geoapify.php harus 401. Periksa cookie Secure, HttpOnly, SameSite, perpindahan sesi, ketiga peran, CSRF dan pemulihan akun. Masuk sebagai IT dan periksa health.php. Uji lima patokan publik, peringkat, penyalinan resmi, isolasi klien, impor dan ekspor. Pastikan metode cadangan saat kunci dinonaktifkan di staging.

Beralih hanya setelah verifikasi master, persetujuan keamanan dan privasi, hasil UAT HR, pemeriksaan backup, otorisasi infrastruktur dan persetujuan rilis tertulis. Gunakan paket dengan checksum identik dan konfigurasi produksi terpisah. Ulangi smoke test setelah beralih.
