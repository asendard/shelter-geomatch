# Migrasi 001

Pertahankan database asli. schema.sql hanya mendefinisikan tabel awal pada database yang sudah dipilih. Gunakan setup.php migrate agar tabel dc dibuat pada DSN yang dipilih. Tidak ada rename atau penghapusan. Pastikan database target benar, kosong atau persis skema awal.

1. Bekukan perubahan. Ikuti RUNBOOK untuk backup dan pemulihan ke salinan kosong. Simpan jumlah, checksum dan perbandingan data asli.
2. Isi SGM_DSN, SGM_USER dan SGM_PASSWORD untuk salinan. Jalankan `php setup.php migrate` dua kali. Versi sukses dicatat pada sgm_migrations. MySQL melakukan implicit commit untuk DDL. Jika terputus sebagian, pulihkan ke skema baru sebelum mencoba ulang.
3. Periksa jumlah dan semua kolom lama dengan kueri berikut. Ganti nama skema sesuai salinan. Pastikan kedua jumlah tabel sama dengan jumlah identik.
```sql
SELECT COUNT(*) FROM asal.dc;
SELECT COUNT(*) FROM salinan.dc;
SELECT COUNT(*) FROM asal.dc a JOIN salinan.dc b USING(id)
WHERE a.name=b.name AND a.region=b.region AND a.maps_url=b.maps_url
 AND (a.lat <=> b.lat) AND (a.lon <=> b.lon) AND a.verified=b.verified;
```
4. is_active awal 1. verified lama dipertahankan. needs_review mengecualikan pin berubah sampai disahkan ulang. Tabel baru sgm_users, sgm_limits, sgm_audit, sgm_migrations. Jangan jalankan seed jika tabel berisi data.
5. Pada database internal baru saja, setelah otorisasi, SGM_DEMO=0 dan `php setup.php master` membaca master.csv lokal. Jangan unggah data master ke staging. Tambahkan akun dengan SGM_NEW_PASSWORD sekali pakai dan `php setup.php user nama hr_staff`, lalu hapus variabel. Gunakan hr_lead atau it_admin sesuai hak yang disetujui.

Dry-run lokal sgm_audit_0317 → sgm_restore_0317. Checksum tabel sebelum migrasi sama 1999841437. Perbandingan pascamigrasi dijelaskan di TEST-REPORT. Rollback memakai restore terpisah demi mempertahankan baris dan bukti. Tidak ada down destruktif.
