# Shelter GeoMatch 1.0 · SGM-032

**GO untuk uji internal terkontrol dengan patokan umum dan data sintetis. NO-GO untuk pilot HR dengan kandidat nyata maupun produksi.**

## Hasil

- Launcher sebelumnya mengarah ke demo secara bawaan. Database memiliki akun bernama sama dengan hash berbeda. Ini membuka kemungkinan masuk ke mode yang salah. Tidak ditemukan bukti akun dihapus saat restart. Sandi pemilik tidak diuji. Startup kini memilih operasional 8031, memeriksa skema tanpa inisialisasi dan membatasi demo ke IT.
- Migrasi 002 telah diterapkan lokal. Akun HR Lead lama dipertahankan. Tiga undangan Recruiter belum aktif. Tidak ada administrator tetap yang dibuat tanpa identitas resmi.
- Penghitungan lama menyamakan semua lokasi aktif dengan lokasi layak. Pemeriksaan yang sama kini membedakan status, tinjauan dan validitas pin. Sebanyak 32 lokasi J&T dipertahankan. 29 pin hanya untuk pratinjau, 3 belum punya koordinat valid, 0 disahkan. JNE belum aktif.
- Pembatas rute khusus demo sudah dilepas. Matriks motor membandingkan seluruh tujuan yang punya pin valid dalam satu permintaan. Bila gagal, seluruh daftar memakai garis lurus. Hasil resmi dan usulan tetap terpisah. [Bukti pengujian](TEST-REPORT.md).
- Belum ada deployment atau URL eksternal. Tidak ditemukan hosting privat beserta akses deploy yang disahkan. Tidak ada pembelian. Prioritaskan server PHP/MySQL internal yang sudah tersedia. Arsip distribusi tidak menyertakan data, kredensial lokal atau demo.

## Syarat pembukaan akses

1. HR memeriksa 29 usulan terhadap bukti asli dan melengkapi tiga pin. HR menyetujui cakupan dan melakukan UAT dengan pembanding rute.
2. IT mengesahkan administrator perorangan dan hak pengguna, memastikan pencabutan kunci yang pernah terungkap, serta menguji pemulihan akun. SMTP opsional.
3. Setujui pemrosesan data, layanan peta, akses, retensi dan prosedur audit. Pengiriman lamaran langsung tetap tidak tersedia.
4. Sediakan hosting privat, TLS, pengelolaan rahasia, backup dan restore. Ikuti [panduan deployment](DEPLOY.md) untuk staging, uji keamanan dan persetujuan akhir.
