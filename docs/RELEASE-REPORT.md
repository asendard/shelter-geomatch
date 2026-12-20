# Shelter GeoMatch 1.0.1 · SGM-034

Distribusi manual PHP/MySQL dengan vendor produksi dari composer.lock. Gunakan [panduan IT](DEPLOY.md). Tidak ada deployment atau push. Konfigurasi menggunakan lingkungan proses. Tidak perlu PowerShell, DPAPI atau direktori laptop. Data privat, cadangan dan akun tidak dikemas. Daftar undangan kini melalui SGM_INVITE_TEAM khusus CLI.

Peringkat jarak motor, waktu motor dan garis lurus memakai batas sebelum pemotongan hasil. Waktu memakai menit dan batas km mengikuti mode. Bila rute gagal, aplikasi memberi tahu pengguna bahwa batas menit tidak dapat diperiksa. Usulan tetap terpisah dari ekspor dan pesan resmi.

## Kesiapan

- Paket lulus uji instalasi manual lokal menggunakan database terpisah. Bukti uji tercatat di [laporan pengujian](TEST-REPORT.md).
- Linux Apache/cPanel dan Nginx/PHP-FPM diperiksa dari sisi konfigurasi. Eksekusi di hosting, TLS, SMTP nyata, pemulihan di hosting dan UAT HR masih harus dilakukan IT di staging privat.
- Pemeriksaan pola sumber dan riwayat Git tidak menemukan kredensial yang terkonfirmasi. Pemindaian pola memiliki keterbatasan. Riwayat berisi nama pengguna usulan dan dokumentasi internal. Batasi repositori ke pihak berwenang. Pastikan rotasi kunci yang pernah diungkap di luar Git.
- J&T memiliki 32 data, 29 pin untuk tinjauan internal, 3 belum tersedia dan 0 terverifikasi HR. Tidak ditemukan duplikasi nama, tautan atau pin, pertukaran lintang dan bujur maupun koordinat di luar rentang. JNE nonaktif. HR wajib melengkapi dan mengesahkan lokasi. **NO-GO untuk penggunaan nyata sebelum persetujuan HR dan IT.**
