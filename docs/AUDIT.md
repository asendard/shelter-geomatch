# SGM-001 • Koreksi bagian 10 PRD
17 Des 2026. Tidak ditemukan AGENTS.md atau riwayat Git. Git lokal diinisialisasi. PHP CLI XAMPP 8.2.0 (peringatan openssl ganda), PDO MySQL, cURL, ZIP, GD, fileinfo, XML, mbstring tersedia. Composer 2.6.5, PhpSpreadsheet ^5 belum terpasang di awal. MySQL 5.7.24 aktif, schema shelter_placement belum ada. GET CLI menampilkan pesan DB. Salinan lokal dengan DSN terpisah menjalankan POST sintetis lewat index.php, seed master.csv 32 nama unik, 1 pin, 0 verified, hasil kosong. test.php 5 PASS.
 
- H01/02/03/12 terbukti dari kode. index.php mencampur seed INSERT IGNORE setiap request, aksi dan HTML. Tanpa auth. geoapify.php hanya CSRF dan jeda sesi. Keduanya memeriksa CSRF POST, PDO prepared, e() dan textContent tersedia. autocomplete.js debounce 500 ms, abort, filter ID dan bias Jakarta di PHP.
- H04 terbukti. engine.php menerima q dari domain asing. Impor template.csv dan XLSX 5 MB/100 baris tanpa MIME, baris kosong hilang. H05 risiko formula karena toArray menghitung formula, ekspor belum ada, eksploitasi tidak diuji.
- H06 kunci Geoapify via env, tidak terlihat di JS. Riwayat lama tidak dapat diuji. config.php literal lokal dikecualikan dari commit awal.
- H07 sebagian. schema.sql dc punya verified, belum ada active, audit, klien. H08/09 terbukti. H10 tidak terbukti, @ saja menghasilkan null. Haversine semua verified, OSRM table opsional seluruh titik, fallback jika tidak lengkap, Top 3 tanpa tie eksplisit.
- H11 sebagian, petunjuk README saja, belum ada kebijakan retensi. H13 belum diuji pada baseline, CSS inline satu kolom dan label belum terhubung. 
- Salinan PRD v1.0 dipertahankan. Lihat ASSETS dan TEST-REPORT untuk pembaruan.
