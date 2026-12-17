# Shelter GeoMatch · v0.3.0
Find the right place for the right people.

Beta privat untuk PT Global Securindo Utama. HR membandingkan hingga tiga lokasi aktif yang sudah diverifikasi. Keputusan akhir tetap pada HR dan kandidat.

![Ruang HR dengan data sintetis](docs/ui-1366.png)

## Demo lokal di Windows

Gunakan PHP 8.2+ dengan PDO MySQL, cURL, fileinfo, GD, XML, ZIP, mbstring, Composer dan server MySQL aktif. Buka PowerShell 7 di folder yang berisi local.ps1. Jangan sajikan folder proyek melalui Apache. Webroot hanya public/.

```powershell
.\local.ps1 -Setup
```

Masukkan pengguna dan sandi MySQL lokal dengan izin membuat database simulasi, lalu buat akun HR Lead. Sandi HR 12–72 byte. Script memakai sgm_demo_local, memuat empat titik sintetis pada tabel kosong dan menjalankan PHP di http://127.0.0.1:8030/. Pakai terminal khusus, tutup setelah Ctrl+C. Pada penggunaan berikutnya jalankan `.\local.ps1`. Untuk menambahkan akun demo gunakan `.\local.ps1 -NewUser`.

Masuk, ketik **-6.2,106.8**, pilih **Periksa lokasi**, lalu **Konfirmasi dan cari**. Harapkan Alfa, Beta, Gamma. Delta dikecualikan. Uji juga menu Impor dengan templat CSV dan Master DC/CP. Mode simulasi wajib memakai skema berawalan sgm_demo. Jangan masukkan data pribadi.

## Konfigurasi

.env.example adalah referensi nama variabel proses. Tidak ada pemuat dotenv. Untuk mengaktifkan saran dengan kunci yang disetujui, sebelum menjalankan server gunakan terminal lokal terpisah.

```powershell
$secret = Read-Host 'Kunci Geoapify' -AsSecureString
$env:GEOAPIFY_API_KEY = [System.Net.NetworkCredential]::new('', $secret).Password
.\local.ps1
```

Alamat umum 3–200 karakter dikirim ke Geoapify setelah 300 ms. Anggaran lokal 300 panggilan/hari WIB, dapat diganti dengan DAILY_AUTOCOMPLETE_BUDGET. Tanpa kunci gunakan koordinat atau tautan Maps dengan q, query, ll atau !3d/!4d. Tautan pendek dan pusat kamera ditolak.

OSRM_BASE_URL opsional, hanya endpoint table yang disetujui tanpa path layanan. Pencarian tunggal mengirim koordinat asal dan semua tujuan layak. Jarak jalan dipakai jika seluruh rute lengkap. Impor selalu Haversine. SGM_TILES=1 mengaktifkan permintaan ubin OpenStreetMap dari browser setelah persetujuan penggunaan. Default menampilkan posisi relatif tanpa jaringan ubin.

## Pengujian dan operasi

- [Audit](docs/AUDIT.md) · [Aset](docs/ASSETS.md) · [PRD](docs/Shelter_GeoMatch_PRD_v1.0.md)
- [Pengujian](docs/TEST-REPORT.md) · [Keputusan rilis dan backlog](docs/RELEASE-REPORT.md)
- [Migrasi](docs/MIGRATION.md) · [Deployment](docs/DEPLOY.md) · [Pemulihan](docs/RUNBOOK.md) · [Keputusan teknis](docs/DECISIONS.md)
