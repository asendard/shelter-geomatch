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
