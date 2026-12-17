# Keputusan v0.3.0
- Instruksi sesi menentukan prioritas dan penomoran tugas. PRD v1.0 disimpan utuh. Temuan bagian 10 dan 18 diperbarui melalui AUDIT dan ASSETS.
- Aplikasi tetap PHP, MySQL, JavaScript native. Entrypoint dipindah ke public. Master asli dan gambar tetap di folder awal lokal, dikecualikan dari riwayat baru.
- Dua flag verified dan needs_review menjaga kompatibilitas. is_active menentukan penyebut cakupan. Batas kasar Indonesia mengikuti PRD. Tidak ada aturan usia atau ambang perjalanan.
- Semua tujuan layak masuk satu permintaan table individu. Massal menggunakan Haversine agar tidak menghabiskan kuota dan waktu. Ekspor dihitung saat impor dan ditandatangani per sesi, tanpa tabel kandidat. Tidak ada panggilan Nominatim. Jalur geocoder teks generik lama yang tidak dikonfigurasi tidak diaktifkan lagi.
- Hak akses mengikuti usulan PRD 24.3 untuk demo. Keputusan HR final belum tersedia. Tidak ada portal kandidat sebelum validasi P0 dan privasi.
- Leaflet lokal dan grid relatif secara default. Tidak ada permintaan tile sampai diaktifkan. Font sistem untuk menghindari permintaan font eksternal.
