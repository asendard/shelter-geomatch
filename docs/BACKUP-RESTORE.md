# Cadangan dan pemulihan

Gunakan terminal privat Linux, akun backup yang disahkan dan media terenkripsi. Simpan dump, kunci dan checksum di luar direktori aplikasi. Jangan mengekspor ke webroot. Sesuaikan nama skema dan login MySQL. Gunakan prompt sandi.

1. Aktifkan pemeliharaan, hentikan penulisan dan catat target direktori rilis, versi PHP, konfigurasi serta revisi master. Catat jumlah per klien, status, pengguna dan versi migrasi tanpa menyalin kredensial ke laporan.
2. Di direktori backup privat jalankan

```sh
umask 077
stamp=$(date +%Y%m%d-%H%M%S)
dump="sgm-$stamp.sql"
mysqldump -u sgm_backup -p --single-transaction --quick --no-tablespaces --result-file="$dump" sgm_operational
sha256sum "$dump" > "$dump.sha256"
sha256sum -c "$dump.sha256"
```

Pastikan setiap perintah berhasil dan hasil tidak kosong. Simpan terpisah salinan privat storage/review.json bila ada, konfigurasi rahasia, dan rilis sebelumnya. Dump memuat hash pengguna dan audit. Terapkan kebijakan akses dan retensi IT.

3. DBA menyiapkan skema kosong baru, misalnya sgm_restore_01. Jangan pernah menggunakan nama database aktif untuk tujuan restore.

```sh
mysql -u sgm_restore -p sgm_restore_01 < "$dump"
mysql -u sgm_restore -p sgm_restore_01 -e "SELECT COUNT(*),SUM(verified),COUNT(lat) FROM dc; SELECT COUNT(*),SUM(active) FROM sgm_users;"
```

Bandingkan jumlah, ID, nama, URL, koordinat, revisi, status, peran dan kesamaan hash akun tanpa mencetak hash. Uji migrasi dua kali pada salinan privat dan login dengan akun uji resmi sebelum menyentuh skema aktif.

4. Untuk pergantian rilis Linux di direktori /srv/sgm, simpan keluaran `readlink -f current`, kemudian gunakan tautan sementara baru dan `mv -T` hanya bila current adalah symlink terverifikasi. Contoh untuk rilis baru

```sh
ln -s /srv/sgm/releases/v1.0.1 current.next
mv -T current.next current
```

5. Jika ditemukan masalah, bekukan akses kembali. Ambil cadangan tambahan untuk merekonsiliasi perubahan sesudah cutover. Pulihkan dump yang cocok ke skema baru. Arahkan DSN, penyimpanan sesi kosong dan rilis ke pasangan versi lama yang kompatibel, ulangi pergantian tautan dengan target yang tadi dicatat. Di cPanel kembalikan Document Root ke public rilis sebelumnya. Muat ulang FPM, batalkan sesi dan kode lama, uji akun, hitungan serta izin. Jangan buka kembali versi lama dengan kelemahan yang belum ditangani atau mengabaikan perubahan pengguna setelah dump. Minta persetujuan IT dan HR sebelum melanjutkan.
