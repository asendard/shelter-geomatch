# QA SGM-034 · 1.0.1

- PASS untuk lint 29 berkas PHP, 3 JavaScript dan 69 pemeriksaan fungsi. Matriks simulasi menguji pengurutan jarak jalan, durasi dan garis lurus, kombinasi batas km dan menit sebelum pemotongan hasil, serta fallback. Tidak ada klaim pengujian API langsung baru.
- PASS untuk instalasi ZIP di skema MySQL lokal terpisah, dua migrasi berurutan, check, administrator awal, login akun sama pada tiga proses PHP, RBAC, CSRF, aktivasi, pemulihan manual, kode kedaluwarsa dan bekas, pencabutan sesi, penonaktifan serta pembatasan login.
- PASS untuk Edge dengan data sintetis, filter dan urutan, pemisahan klien, CSV/XLSX, salin melalui papan klip simulasi dan lebar 320/360/390/768/1366. Server aplikasi dari ZIP menggunakan mode lokal. Mode produksi menolak permintaan HTTP tanpa TLS dalam simulasi CLI.
- PASS untuk pemeriksaan launcher Windows dan halaman masuk 8031 di Edge (HTTP 200). Peringatan OpenSSL ganda lokal tetap ada.
- NOT TESTED untuk Linux di hosting, terminasi TLS, SMTP aktual dan UAT HR. Docker lokal tidak aktif. Validasi manual masih diperlukan sebelum pembukaan akses.

---

# QA SGM-032 · 19 Desember 2026

PASS berarti pemeriksaan dijalankan dan memenuhi ekspektasi. FAIL berarti ekspektasi tidak terpenuhi. BLOCKED memerlukan akses atau prasyarat yang belum tersedia. NOT TESTED belum dijalankan.

| Status | Hasil aktual |
|---|---|
| PASS | PHP 8.2.0, MySQL 5.7.24 lokal. Lint 30 berkas PHP termasuk pembuat paket dan tiga berkas JS/CJS. Pemeriksaan persyaratan platform Composer produksi dijalankan. Peringatan konfigurasi OpenSSL ganda tetap ada. |
| PASS | php test.php 5, tests/geo.php 27, tests/provider.php 10 dan tests/placement.php 20 pemeriksaan. Termasuk batas kategori, indeks matriks tertukar, duplikat dan respons parsial, koordinat, tanpa lokasi resmi, radius dan jalur cadangan. Penyedia pada unit test disimulasikan. |
| PASS | Cadangan dan restore ke skema terpisah. Migrasi diulang pada salinan. 32 rekaman dan akun asli cocok pada seluruh kolom lama yang dibandingkan, termasuk kesamaan hash. |
| PASS | Edge lewat tests/run.ps1 pada port 8037. Satu akun HR Lead masuk pada tiga proses server PHP baru berturut-turut tanpa dibuat ulang. Sesi berubah saat login. Uji 401, 403, 429, CSRF, akses berkas privat, peran, undangan, aktivasi, masa berlaku, pemakaian ulang, pencabutan sesi, ganti sandi dan penonaktifan lulus. Pemulihan manual dan tanggapan generik diuji. |
| PASS | Database QA terpisah. Pengujian JNE nonaktif lalu pengaktifan dengan data sintetis, nama DC sama pada dua klien, pencarian dan impor terisolasi serta penolakan ekspor lintas klien. CSV, XLSX, unggahan tak sah dan mitigasi formula CSV diuji. |
| PASS | Seleksi otomatis, klik koreksi pin, jumlah 1/3/5/10/semua, hasil radius kosong, pemisahan usulan dan salin resmi memakai papan klip simulasi. Demo hanya untuk IT, simulasi kandidat dan GPS sintetis lulus. |
| PASS | Edge tanpa luapan horizontal pada 320, 360, 390, 768 dan 1366 px. Pemeriksaan axe otomatis pada hasil 360 dan 1366 px tanpa pelanggaran aturan yang dijalankan. Tangkapan layar 360 dan desktop diperiksa lokal. |
| PASS | Operasional 8031 memberi HTTP 200. Login akun uji sementara berhasil dan akun uji dibersihkan. 32 aktif, 0 resmi, 29 pin usulan, 3 tanpa pin valid. Peta Leaflet memuat empat ubin OSM HTTP 200 saat diperiksa ulang. |

## Pemeriksaan paket

PASS untuk 813 berkas ZIP, integritas CRC dan SHA-256, pemeriksaan nama berkas terlarang serta pola rahasia umum. Pada salinan hasil ekstraksi, kelas SMTP dan pembaca XLSX dimuat, berkas XLSX sintetis terbaca, dan setup.php migrate serta check berhasil dengan database hasil restore. Ini tidak mencakup pengiriman SMTP atau server hosting. Login dan logout di 8031 diuji ulang dengan pemeriksaan akses health.php untuk Recruiter.

## Pengujian langsung Geoapify

Browser Edge pada 8031 menggunakan patokan publik. Semua saran menghasilkan HTTP 200 dan tiga pratinjau rute motor. Angka berikut merupakan observasi sekali uji dalam km dan tidak menjadi data master. Pengujian ulang untuk Pasar Rebo dan Kalibata dilakukan setelah penyesuaian prioritas wilayah.

| Pencarian | Koordinat pilihan | Estimasi jalan tiga teratas |
|---|---|---|
| Pasar Rebo | -6.32778, 106.85417 | 3,5 / 8,1 / 9,8 |
| Manggarai | -6.2134963, 106.8509392 | 2,5 / 2,8 / 5,4 |
| Cengkareng | -6.1490933, 106.734781 | 8,2 / 8,5 / 11,0 |
| Tebet | -6.226728, 106.8499443 | 2,1 / 3,6 / 5,1 |
| Kalibata | -6.2623624, 106.8402824 | 2,1 / 4,8 / 6,3 |

Pasar Rebo memprioritaskan Kecamatan Pasar Rebo, Jakarta Timur. Uji ulang 1, 5, 10, semua 29, lalu 3 mempertahankan urutan jarak naik dan metode motor. Pengujian langsung dilakukan sebelum penyesuaian cadangan kredit untuk rute dekat. Tes batas kredit terpisah menggunakan transaksi uji. Tidak ada hasil resmi atau waktu lalu lintas langsung yang diasumsikan.

## Batas bukti

- BLOCKED untuk SMTP resmi, akses staging/produksi dan validasi operasional hasil resmi. Tidak tersedia konfigurasi yang disahkan atau pin terverifikasi.
- NOT TESTED untuk restart Windows, tiga restart PowerShell operasional, perbandingan rute lapangan, izin clipboard asli, penetrasi, uji beban dan UAT HR. Tiga restart PHP terisolasi dan satu server operasional dibedakan.
- Tidak ada FAIL tersisa pada rangkaian otomatis di atas. Hasil ini tidak mencakup penerimaan bisnis.
