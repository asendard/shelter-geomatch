# Shelter GeoMatch v0.4.0 RC · 18 Desember 2026

**GO lokal untuk simulasi HR dan kandidat. NO-GO staging eksternal, pilot dan produksi.** Rp0. Tidak ada target hosting berizin. Tidak ada tag atau URL deployment. Rekomendasi VM privat IT dengan PHP-FPM dan MySQL tanpa biaya tambahan hanya setelah konfirmasi kapasitas dan otorisasi.

- SGM-017/018. Pencarian lima wilayah bekerja dari data GeoNames publik. Server Windows memuat konfigurasi baru DPAPI setiap restart. Kunci lama diabaikan. Pemilik akun wajib mencabut kunci lama dan memasukkan pengganti lokal. Belum ada bukti sukses live Geoapify.
- SGM-019. sgm_operational terpisah, 32 nama asli, 1 pasangan koordinat tersimpan, 0 terverifikasi. 15 tautan memiliki pin eksplisit termasuk satu pin awal. 17 perlu input manual. Semua perlu penilaian HR, termasuk kecocokan nama tempat. Lihat storage/review.json dan storage/review-summary.csv lokal yang tidak masuk Git. Tidak ada verifikasi otomatis. Migrasi 001 tetap, tanpa DDL tambahan untuk database lama.
- SGM-020 sampai 023. Peta interaktif OSM diuji di demo. Route Matrix opsional dibatasi untuk demo dan tujuan dekat, OSRM privat tetap didukung. Kegagalan atau kuota habis mengembalikan Haversine. Kredit aplikasi dihitung per DB. Saran wilayah dan simulasi kandidat tidak memerlukan kunci. Portal hanya untuk sesi demo terautentikasi, tanpa catatan lamaran permanen.
- SGM-024/025. [Bukti QA](TEST-REPORT.md). [Deployment](DEPLOY.md). Backup dan rollback skema terpisah mengikuti [RUNBOOK](RUNBOOK.md). Tidak ada perubahan PHP global.

Backlog prioritas berikutnya adalah rotasi dan pengujian live provider, pembuktian semua pin, audit akses/retensi dan privasi, GPS perangkat fisik, UAT HR, otorisasi jaringan dan hosting. G1–G8 memiliki bukti lokal terbatas. G9–G14 belum lengkap. Gate produksi tetap tertutup.

## Arsip v0.3

# Shelter GeoMatch v0.3.0 · 17 Desember 2026

**GO untuk demo HR lokal sintetis. NO-GO untuk deployment eksternal, pilot nyata dan produksi.** Tidak ada URL staging atau tag rilis eksternal. Bukti di [TEST-REPORT](TEST-REPORT.md). Lihat [DEPLOY](DEPLOY.md) sebelum memberi persetujuan.

|Gate|Status|Dasar|
|---|---|---|
|G1|PASS|Audit baseline dan POST pada salinan lokal|
|G2|PASS terbatas|.env.example, Git lokal baru. git grep pola literal apiKey/password/secret pada sumber dan dokumentasi seluruh commit lokal tidak menemukan kecocokan. Bukan jaminan forensik. Tidak ada riwayat awal yang dapat dipindai|
|G3|PASS|Edge, ketiga role, CSRF, pembatasan login, 401/403|
|G4|PASS|Backup, pemulihan terpisah, migrasi ulang, perbandingan semua baris|
|G5|PASS|Regresi dan uji emas PHP|
|G6|PASS|Demo 3/4, Delta dikecualikan. Master asli 0/32|
|G7|PASS lokal|Respons mock dan fallback tanpa kunci, OSRM gagal dan parsial. Layanan live BLOCKED|
|G8|PASS smoke|320–1366 px, axe dan keyboard sampel|
|G9|BLOCKED|Belum ada DC operasional terverifikasi. Satu pin awal belum disahkan|
|G10|BLOCKED|Persetujuan HR dan Legal untuk privasi, consent, retensi|
|G11|NOT TESTED|Kuota dan syarat penyedia perlu dikonfirmasi IT|
|G12|BLOCKED|Hosting, HTTPS, jadwal backup dan monitoring belum tersedia|
|G13|BLOCKED|UAT belum ditandatangani|
|G14|BLOCKED|Persetujuan penggunaan nyata belum tersedia|

## Backlog eksplisit

1. IT menyediakan kunci Geoapify khusus pengujian, endpoint OSRM berizin dan kebijakan tile. Jalankan uji langsung, pembatalan, kuota konkuren, circuit breaker dan cek 10–20 patokan umum terhadap Maps. Validasi bukti seluruh pin bersama HR secara terpisah. Jangan menyalin master ke demo.
2. Pilih VM privat dan konfirmasi biaya, kontrol VPN, TLS, DB terbatas, backup terjadwal, pemulihan layanan penuh dan retensi log. Lakukan review keamanan independen, uji beban unggahan, pembersihan bucket dan UAT. Verifikasi matriks peran dan akun sebelum pilot.
3. Lengkapi peta jalan yang disetujui, pin geser, opsi GPS, peringatan area, filter klien, deteksi duplikat, CRUD dan riwayat master, skema multi-klien/posisi, laporan audit dan snapshot setelah persetujuan penyimpanan. Pertimbangkan provider tambahan, retry, pengaturan kuota dan telemetry agregat.
4. Portal kandidat demonstrasi ditunda hingga validasi P0 selesai. Pengajuan publik perlu consent, undangan, idempotensi, retensi, kontrol penyalahgunaan serta persetujuan. Tidak ada aturan usia.
5. Uji Lighthouse, pembaca layar, perangkat nyata, lintas browser, file kompleks dan TLS. Lanjutkan ekspor XLSX, antrean massal, SSO/2FA, CI/CD dan integrasi lanjutan sesuai PRD.


## SGM-027
GO untuk demo dan tinjauan lokal. NO-GO pilot dan produksi. Master 32, pin usulan 29, terverifikasi 0. Senen, CP Kosambi Baru dan Ujung Menteng memerlukan pin manual. HR meninjau semua usulan dan menjalankan UAT. Belum ada deployment.

## SGM-028
Login teruji pada dua skema. Demo punya satu akun aktif. Operational memerlukan provisioning akun pertama melalui prompt lokal sebelum login HR. Tidak ada reset database atau password akun lama.
