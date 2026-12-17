# Operasi dan pemulihan

Gunakan kredensial melalui prompt atau penyimpanan rahasia IT. Jalankan dari direktori backup privat terenkripsi di luar webroot. Bekukan penulisan sebelum dump. Ganti nama contoh dengan skema yang benar.

```powershell
mysqldump -u operator -p --single-transaction --result-file=before.sql asal
Get-FileHash before.sql -Algorithm SHA256
mysql -u operator -p -e "CREATE DATABASE pemulihan CHARACTER SET utf8mb4"
mysql -u operator -p pemulihan -e "source before.sql"
mysql -u operator -p -e "CHECKSUM TABLE asal.dc,pemulihan.dc"
```

Hentikan jika perintah gagal atau checksum tidak cocok. Uji pemulihan berkala. Jadwal harian, enkripsi, masa simpan dan penanggung jawab wajib ditetapkan IT sebelum produksi.

Rollback dengan mengisolasi layanan, mempertahankan database yang gagal untuk rekonsiliasi, memulihkan backup ke skema baru, mengarahkan DSN dan mengembalikan paket kode kompatibel. Gunakan smoke test DEPLOY sebelum membuka akses. Baseline tanpa autentikasi hanya boleh dijalankan terisolasi. Durasi pemulihan penuh belum diukur.

Bila kunci dicurigai bocor, cabut pada penyedia, ganti melalui secret manager, restart worker, cek kuota dan log bebas PII. Nonaktifkan akun melalui sgm_users.active=0 dan batalkan sesi pada penyimpanan sesi. Tinjau sgm_audit tanpa memasukkan nama atau koordinat ke tiket. Bersihkan bucket kedaluwarsa dengan tugas IT setelah kebijakan disepakati. Teruskan permintaan akses/hapus kepada HR dan Legal, termasuk penelusuran salinan ekspor. Tidak ada penyimpanan kandidat permanen di aplikasi.
