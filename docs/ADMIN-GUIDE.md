# Panduan administrator IT

## Akses awal

Gunakan nama individual yang disahkan perusahaan. Dilarang memakai akun bersama atau memasukkan sandi dalam argumen perintah. Lokal Windows memakai `.\local.ps1 -CreateAdmin -Check`. Untuk hosting, gunakan langkah CLI pada [DEPLOY](DEPLOY.md). Siapkan administrator kedua yang disahkan untuk pemulihan akun IT. Pengguna tidak bisa mengubah peran atau menerbitkan kode sendiri.

| Hak | Administrator IT | HR Lead | Recruiter |
|---|---|---|---|
| Pencarian, lihat master aktif, salin hasil resmi | Ya | Ya | Ya |
| Unggah dan ekspor kandidat | Tidak | Ya | Tidak |
| Tambah, aktifkan, koreksi dan verifikasi lokasi | Ya | Ya | Tidak |
| Pengguna, klien, audit, kesehatan, master klien nonaktif | Ya | Tidak | Tidak |

Peran berlaku pada semua klien aktif. Setiap pencarian, unggahan dan ekspor berlaku untuk satu klien. Bila perusahaan butuh pembatasan klien per orang, jangan aktifkan klien tambahan sebelum kebijakan itu diterapkan.

## Undangan dan pemulihan

1. Buka Administrasi. Periksa nama pada daftar sebelum memilih Undang pengguna. Undangan belum dapat dipakai masuk. Atur SGM_INVITE_TEAM di CLI dengan nama yang disahkan, dipisahkan koma. Perintah invite-team mengabaikan akun lama. Semua akun baru dari daftar usulan mulai sebagai Recruiter tertunda. Tetapkan HR Lead hanya setelah konfirmasi jabatan.
2. Cocokkan identitas melalui prosedur internal yang independen. Untuk mengubah peran, email resmi yang telah dibuktikan, atau status aktif, centang konfirmasi dan simpan. Perubahan mencabut sesi dan kode lama. Jangan mengesahkan akun berdasarkan pesan masuk saja.
3. Setelah verifikasi, pilih Buat kode aktivasi atau Buat kode pemulihan. Serahkan sekali melalui kanal privat yang disetujui. Tutup kode segera. Jangan menyimpan, meneruskan, memotret atau memasukkannya ke URL. Penerbitan ulang membatalkan kode sebelumnya.
4. Pemilik membuka Aktivasi akun atau masukkan kode di halaman masuk, lalu membuat sandi pribadi. Kode berlaku 15 menit, satu kali. Perubahan sandi biasa dilakukan di Akun dengan sandi sekarang. Semua sesi lama dicabut.
5. Lupa kata sandi selalu memberi tanggapan umum. SMTP hanya dipakai bila dikonfigurasi dan akun aktif punya email terverifikasi. Tanpa SMTP lakukan langkah 2–4. Jika tidak ada administrator aktif, operator server resmi bisa membuat administrator individual baru sesuai persetujuan, tanpa menimpa akun lama.
6. Setelah lima percobaan masuk yang gagal per akun atau 15 per IP, tunggu hingga jendela 10 menit berakhir. Sesi menganggur berakhir setelah 30 menit. Periksa mode dan pengguna sebelum meminta pemulihan. Jangan menghapus tabel atau mengubah hash manual.

## Klien dan pemantauan

J&T memakai master lama. Untuk JNE, buka Administrasi, Klien, Kelola master. Isi hanya sumber yang disetujui dan verifikasi bersama HR. Sistem menolak pengaktifan awal tanpa satu lokasi aktif terverifikasi. Tetap minta persetujuan HR untuk cakupan penuh. Satu klien aktif harus tersisa.

Periksa 60 kejadian terakhir dan kesehatan layanan dari Administrasi. Status API menunjukkan konfigurasi dan sisa anggaran aplikasi. Uji akses nyata dengan patokan publik. Selidiki penolakan akses, kegagalan pengiriman dan lonjakan permintaan. Jangan mengaktifkan log isi formulir, cookie atau URL penyedia. Tetapkan retensi audit bersama IT sebelum membuka akses.
