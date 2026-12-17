# Shelter GeoMatch — Product Requirements Document (PRD)

| Atribut | Nilai |
|---|---|
| Dokumen | Shelter_GeoMatch_PRD_v1.0.md |
| Produk | Shelter GeoMatch (SGM) — sebelumnya *Shelter Smart Placement* |
| Baseline → Target | v0.2.0 → v0.3.0 |
| Organisasi | PT Global Securindo Utama (Shelter) |
| Pemilik | Tim IT, AI & Digital Transformation |
| Tanggal dokumen | 17 Desember 2026 (dibuat pukul ±22:45 WIB) |
| Status | Draft implementation-ready — menunggu persetujuan pemangku kepentingan pada item bertanda **[PERLU PERSETUJUAN]** |
| Bahasa | Bahasa Indonesia (istilah teknis tetap Inggris) |

**Legenda label status** (dipakai konsisten di seluruh dokumen):
- **[TERKONFIRMASI]** — disebut langsung oleh pemilik produk.
- **[ASUMSI]** — dugaan kerja; harus divalidasi.
- **[REKOMENDASI]** — saran penulis PRD.
- **[PERLU PERSETUJUAN]** — keputusan milik pemangku kepentingan; jangan diputuskan sepihak oleh Codex.
- **[BELUM DIVERIFIKASI]** — klaim yang tidak sempat dikonfirmasi ke sumber resmi.

---

## 0. Batasan Penting Dokumen Ini (BACA DULU)

1. **Source code dan aset TIDAK dapat diinspeksi.** Pada saat PRD ini disusun, folder unggahan kosong: `shelter-smart-placement-v0.2.zip`, logo, dan gambar tidak tersedia. Seluruh isi Bagian 10 (Audit) dan Bagian 18 (Aset) adalah **hipotesis dari deskripsi baseline**, bukan hasil audit. Tidak ada kode yang dijalankan atau diuji.
2. **Tugas pertama Codex (SGM-001) adalah audit nyata**: menjalankan kode, memverifikasi hipotesis di bawah, dan memperbarui Bagian 10 sebelum mengubah apa pun yang besar.
3. **Fakta harga/kuota penyedia** diverifikasi dari halaman resmi pada 17 Des 2026 (lihat Bagian 23). Kuota bisa berubah; verifikasi ulang sebelum rilis produksi.
4. **Tidak ada koordinat, alamat DC, atau angka bisnis yang dikarang** dalam dokumen ini. Semua data DC datang dari `master.csv`/database eksisting.
5. **Target ≠ hasil terukur.** Semua angka performa adalah *target*; tidak ada klaim perbaikan terukur.
6. **Jujur soal waktu.** 75 menit tidak cukup untuk seluruh ruang lingkup. Rilis malam ini realistisnya adalah **private staging dengan data sintetis** (Bagian 29). Produksi publik **tidak** diklaim.

---

## 1. Ringkasan Eksekutif

Tim HR & Recruitment Shelter menempatkan kandidat kurir J&T Express ke DC/CP terdekat dengan mencari domisili kandidat secara manual di Google Maps dan membandingkan banyak lokasi satu per satu. Prosesnya lambat, bergantung pada pengetahuan individu, dan tidak terstandardisasi.

**Shelter GeoMatch** mengubah proses itu menjadi *decision support system* berbasis lokasi: alamat diketik → saran alamat nyata muncul → lokasi dikonfirmasi → sistem menghitung hingga **3 DC/CP terdekat secara deterministik dan dapat dijelaskan** → HR melihat peta, jarak, dan membuka navigasi. Sistem **hanya memberi rekomendasi**; keputusan akhir tetap pada HR dan kandidat.

Prinsip utama:
- **Deterministik, bukan AI.** Haversine + routing opsional. Tidak ada LLM di jalur kritis (hemat biaya, bisa dijelaskan, bisa diuji).
- **Integritas data di atas kelengkapan fitur.** DC yang koordinatnya belum diverifikasi tidak ditampilkan sebagai rekomendasi terverifikasi.
- **Evolusi, bukan rewrite.** Pertahankan PHP/MySQL, perbaiki bertahap.
- **Privasi sejak desain.** Data minimum, tanpa koordinat rumah persis jika tidak perlu.

Keputusan inti PRD ini:
| # | Keputusan | Label |
|---|---|---|
| 1 | Rilis malam ini = HR Workspace inti + hardening keamanan + gating data terverifikasi, dideploy ke **staging privat** dengan data sintetis | [REKOMENDASI] |
| 2 | Candidate Portal publik ditunda ke P1 karena butuh persetujuan perusahaan (consent, retensi, kebijakan privasi) | [REKOMENDASI] / [PERLU PERSETUJUAN] |
| 3 | Pertahankan stack PHP + MySQL/MariaDB + vanilla JS + Leaflet; tambahkan lapisan provider abstraction | [REKOMENDASI] |
| 4 | Tidak ada aturan penolakan berbasis usia | [TERKONFIRMASI] |
| 5 | OSRM demo server **tidak** dipakai untuk produksi | [REKOMENDASI], didukung kebijakan resmi |

---

## 2. Identitas Produk

| Atribut | Nilai |
|---|---|
| Nama | Shelter GeoMatch |
| Kode | SGM |
| Nama lama | Shelter Smart Placement |
| Tagline | *Find the right place for the right people.* |
| Kategori | Location-Based Workforce Placement System |
| Use case pertama | Rekrutmen & penempatan kurir J&T Express |
| Pengembang | Tim IT, AI & Digital Transformation |
| Bahasa antarmuka | Bahasa Indonesia |

Catatan nama: slug teknis `sgm`; namespace PHP/DB baru memakai `sgm_` bila menambah tabel. Jangan mengganti nama tabel/kolom eksisting tanpa migrasi aditif (Bagian 21).

---

## 3. Latar Belakang dan Masalah Bisnis

**[TERKONFIRMASI]** Masalah saat ini:
1. Domisili kandidat berupa teks bebas tak terstruktur.
2. HR mencari lokasi kandidat manual di Google Maps.
3. HR membandingkan banyak DC secara manual.
4. Proses berulang dan memakan waktu.
5. Rekomendasi bergantung pada pengetahuan individu HR.
6. Tidak ada alur rekomendasi lokasi yang standar dan skalabel.
7. Tingkat literasi teknologi kandidat beragam.
8. Alur rekrutmen eksisting memuat pekerjaan manual yang tidak perlu.

**Akar masalah (analisis):** tidak ada representasi lokasi terstruktur (koordinat tervalidasi) yang bisa dibandingkan secara mesin terhadap master DC. Solusinya bukan AI, melainkan *geocoding yang divalidasi + perhitungan jarak + master data yang bersih*.

---

## 4. Visi Produk

> Setiap kandidat kurir ditempatkan di DC yang masuk akal untuk tempat tinggalnya, dengan alasan yang bisa dijelaskan HR dalam satu kalimat, dan dengan data lokasi yang bisa dipercaya.

Visi 12 bulan: platform penempatan berbasis lokasi multi-klien dan multi-posisi (kurir, security, cleaning, warehouse) tanpa mengubah inti mesin rekomendasi.

---

## 5. Goals dan Non-Goals

### Goals (v0.3.0)
| ID | Goal | Prioritas |
|---|---|---|
| G-1 | HR dapat memperoleh 3 rekomendasi DC terverifikasi untuk satu kandidat dalam beberapa langkah tanpa membuka Google Maps untuk membandingkan | P0 |
| G-2 | Hasil rekomendasi deterministik, dapat dijelaskan, dan memisahkan jarak garis lurus vs jarak jalan | P0 |
| G-3 | Tidak ada rekomendasi "terverifikasi" dari DC yang koordinatnya belum divalidasi | P0 |
| G-4 | Area HR terlindungi autentikasi, RBAC, CSRF, dan tanpa secret di repo | P0 |
| G-5 | Antarmuka HR profesional dan konsisten (design system) | P0/P1 |
| G-6 | Candidate Portal mobile-first dengan data minimum | P1 |
| G-7 | Fondasi multi-klien/multi-posisi tanpa hardcode J&T | P1 (skema) / P2 (UI) |

### Non-Goals (v0.3.0)
- Manajemen vakansi/lowongan.
- Penentuan kelayakan kerja atau penolakan otomatis (termasuk **batas usia** — belum dikonfirmasi resmi, **tidak diimplementasikan**).
- AI/LLM untuk matching, chat, atau scoring.
- Live traffic routing.
- Akun kandidat/login kandidat.
- Aplikasi native.
- Migrasi hosting hanya karena ada opsi gratis.

---

## 6. Pemangku Kepentingan

| Pemangku kepentingan | Peran | Keterlibatan |
|---|---|---|
| Kepala HR & Recruitment | Pemilik proses bisnis; pengambil keputusan kebijakan | Menyetujui pilot, retensi, consent |
| Staf HR & Recruitment | Pengguna harian | Uji penerimaan (UAT), baseline waktu manual |
| Tim IT, AI & Digital Transformation | Pengembang, admin sistem | Implementasi, operasi |
| Manajemen Shelter | Sponsor | Persetujuan rilis dan portofolio publik |
| Tim Legal/Compliance | Pengawas privasi | Review pemrosesan data pribadi **[PERLU PERSETUJUAN]** |
| Klien (J&T Express) | Pemilik data DC/CP | Validasi daftar DC; izin penggunaan nama/aset **[PERLU PERSETUJUAN]** |
| Kandidat | Subjek data | Pengguna Candidate Portal |

---

## 7. Persona Pengguna

**Persona A — Kandidat Kurir.** Beragam usia & literasi digital, memakai smartphone, bandwidth terbatas, tidak paham istilah koordinat. *Butuh:* bahasa sederhana, tombol besar, langkah minim, autocomplete alamat, konfirmasi jelas, alternatif jika alamat tak ditemukan, tanpa unduhan/akun.

**Persona B — Staf HR & Recruitment.** *Butuh:* pencarian lokasi cepat, rekomendasi akurat dan dapat dijelaskan, perbandingan DC terdekat, akses peta, pemrosesan massal, pengelolaan master DC, pesan galat jelas, ekspor.

**Persona C — Administrator IT.** *Butuh:* konfigurasi environment, manajemen API, verifikasi master data, keamanan & monitoring, kode yang mudah dirawat, dokumentasi deploy, prosedur pemulihan.

---

## 8. Proses Bisnis Saat Ini (As-Is)

```mermaid
flowchart TD
    A[Kandidat mengirim domisili teks bebas] --> B[HR membaca teks]
    B --> C[HR mencari lokasi di Google Maps]
    C --> D[HR mengingat/membuka beberapa DC]
    D --> E[HR membandingkan jarak manual]
    E --> F{Yakin?}
    F -- Tidak --> C
    F -- Ya --> G[HR menyampaikan penempatan ke kandidat]
```

Kelemahan: tidak ada jejak keputusan, tidak ada standar, waktu per kandidat tidak terukur (baseline akan diukur, Bagian 32).

## 9. Proses Bisnis Target (To-Be)

```mermaid
flowchart TD
    A[Kandidat/HR mengetik alamat] --> B[Autocomplete: saran alamat nyata]
    B --> C[Pilih alamat + konfirmasi di peta]
    C --> D{Koordinat valid?}
    D -- Tidak --> E[Fallback: pin manual / koordinat / URL Maps]
    E --> C
    D -- Ya --> F[Engine: Haversine ke DC terverifikasi]
    F --> G[Opsional: routing jalan untuk kandidat teratas]
    G --> H[Top 3 + peringatan cakupan data]
    H --> I[HR meninjau peta + kartu perbandingan]
    I --> J[HR memutuskan, kandidat menyetujui]
```

Keputusan akhir selalu manusia. Sistem mencatat rekomendasi sebagai *snapshot* (bukan keputusan).

---

## 10. Audit Aplikasi Eksisting

> **Status audit: BELUM DILAKUKAN.** Kode tidak tersedia saat PRD disusun. Tabel berikut adalah **hipotesis berbasis deskripsi baseline** dan wajib diverifikasi/dikoreksi oleh SGM-001. Kolom "Terverifikasi?" diisi Codex.

### 10.1 Fitur yang dilaporkan sudah ada (harus dipertahankan)
| Fitur (menurut baseline) | Terverifikasi? |
|---|---|
| Autocomplete alamat via Geoapify | ☐ |
| Haversine + Top 3 DC | ☐ |
| Routing OSRM opsional via konfigurasi | ☐ |
| Master 32 entri DC/CP unik | ☐ (hitung ulang) |
| Import kandidat CSV/XLSX (PhpSpreadsheet) | ☐ |
| Verifikasi koordinat manual | ☐ |
| CSRF dasar | ☐ (cek cakupan semua POST) |
| Rate limit per-session | ☐ |
| API key di environment variable server | ☐ (cek tidak ada di JS/repo) |

### 10.2 Hipotesis risiko (diuji di SGM-001)
| ID | Hipotesis | Dampak | Cara verifikasi |
|---|---|---|---|
| H-01 | Tidak ada autentikasi/RBAC pada halaman & endpoint HR | Kritis | Akses tanpa login |
| H-02 | Rate limit per-session mudah dilewati (ganti session/cookie) | Tinggi | Uji curl tanpa cookie |
| H-03 | Logika bisnis bercampur di `index.php`/`engine.php` | Sedang | Baca struktur |
| H-04 | Validasi server-side kurang (koordinat, file import, parameter) | Tinggi | Uji input ekstrem |
| H-05 | Ekspor/impor rentan formula injection (`=`, `+`, `-`, `@`) | Tinggi | Uji sel berawalan `=` |
| H-06 | Kunci Geoapify terekspos atau ikut ter-commit | Kritis | `git grep`, cek JS, riwayat git |
| H-07 | Skema DB belum punya status verifikasi/audit/klien/posisi | Sedang | Baca `schema.sql` |
| H-08 | Tidak ada migrasi berversi dan rollback | Sedang | Cek folder migrasi |
| H-09 | Tes minimal (`test.php`) | Sedang | Jalankan |
| H-10 | Parser URL Maps mungkin menganggap `@lat,lng` (pusat viewport) sebagai pin | Tinggi (akurasi) | Uji URL contoh (Bagian 22.5) |
| H-11 | Tanpa privacy notice, retensi, atau logging aman | Tinggi | Baca alur |
| H-12 | Tidak ada pemisahan route publik vs admin | Tinggi | Baca routing |
| H-13 | UX tidak responsif/aksesibel penuh | Sedang | Lighthouse + uji manual |

**Rekomendasi:** perbaikan inkremental. Rewrite hanya dibenarkan jika SGM-001 menunjukkan bukti (mis. tidak ada pemisahan lapisan sama sekali **dan** biaya refactor > biaya rewrite) dan **disetujui tertulis**.

---

## 11. Ruang Lingkup Produk

| Area | P0 (malam ini) | P1 (jika waktu cukup) | P2 (pasca-rilis) |
|---|---|---|---|
| Keamanan | Login HR, RBAC minimal, CSRF, secret hygiene, rate limit berbasis IP | Audit log, session hardening lanjutan | SSO, 2FA |
| Data | Migrasi aditif, status verifikasi, banner cakupan | Riwayat perubahan master | Multi-klien UI |
| Lokasi | Autocomplete hardened, parser koordinat/URL benar, konfirmasi | Pin map drag | Short-URL resolver aman |
| Rekomendasi | Haversine Top 3 + gating verifikasi + routing opsional + degradasi | Routing batch `/table` | Self-host OSRM, rule per klien |
| UI | Design tokens + HR Workspace inti (cari → rekomendasi → peta) | Candidate Portal | Dashboard analitik |
| Import/Export | Hardening file + anti formula injection | Laporan galat per baris | Queue asinkron |
| Ops | Env config, backup/restore, README deploy, health check | Observability | CI/CD penuh |

---

## 12. Arsitektur Informasi

```mermaid
flowchart LR
    subgraph Publik
      P0[/apply/{token}\nCandidate Portal - P1/]
    end
    subgraph "HR Workspace (login)"
      H1[Beranda]
      H2[Cari Lokasi]
      H3[Kandidat]
      H4[Peta]
      H5[Master DC/CP]
      H6[Impor]
      H7[Ekspor]
      H8[Pengaturan]
    end
    subgraph API
      A1[/api/public/* - token + rate limit/]
      A2[/api/hr/* - sesi + CSRF + role/]
    end
    P0 --> A1
    H1 & H2 & H3 & H4 & H5 & H6 & H7 & H8 --> A2
```

| Route | Akses | Keterangan |
|---|---|---|
| `/login` | Publik | Form login HR; rate limit login |
| `/app/*` | Terautentikasi | Seluruh HR Workspace; redirect ke `/login` jika belum login |
| `/api/hr/*` | Terautentikasi + role | Semua endpoint internal |
| `/apply/{token}` | Publik berbasis undangan (P1) | Hanya endpoint `/api/public/*` |
| `/health` | Internal/IP terbatas | Status DB & konfigurasi (tanpa detail sensitif) |

> Struktur URL final menyesuaikan struktur kode eksisting (SGM-001). Prinsipnya yang wajib: **publik dan admin terpisah**, tidak ada halaman admin tanpa autentikasi.

---

## 13. Perjalanan Pengguna

**J-1 HR mencari satu kandidat (P0):** Cari Lokasi → ketik alamat → pilih saran → konfirmasi peta → lihat 3 kartu rekomendasi + peta → buka Google Maps → (opsional) simpan ke kandidat.

**J-2 HR memproses massal (P0 hardening):** Impor → unduh template → unggah → validasi per baris → lihat baris sukses/gagal/ambigu → tinjau → ekspor hasil.

**J-3 Admin memverifikasi master DC (P0):** Master DC → filter "belum diverifikasi" → buka peta → bandingkan dengan sumber terpercaya → tandai terverifikasi (dicatat siapa & kapan).

**J-4 Kandidat mengisi data (P1):** Buka tautan undangan → baca penjelasan singkat → isi nama & kontak → ketik domisili → pilih saran → konfirmasi (opsi geser pin) → centang persetujuan → kirim → layar konfirmasi.

---

## 14. Persyaratan Fungsional

Format: **ID — Judul — Prioritas — Dependensi**. AC = Given/When/Then.

### FR-01 Address Autocomplete — P0 — dep: SGM-005
Requirement:
- Saran muncul saat mengetik; penyedia utama Geoapify (kuota/syarat di Bagian 23); bias ke Indonesia & Jabodetabek (parameter negara/filter/bias, bukan klaim akurasi).
- Panjang minimum **3 karakter**; debounce **300 ms** (nilai konfigurasi); pembatalan request lama (`AbortController`); timeout klien **5 detik**.
- Tampilkan komponen alamat yang mudah dipahami (jalan, kelurahan/kecamatan, kota).
- State: loading, kosong ("Alamat tidak ditemukan"), galat, fallback manual.
- Pemanggilan melalui proxy server (kunci tidak ke browser); rate limit per IP + anggaran harian global.

AC:
- **Given** pengguna mengetik 2 karakter, **When** berhenti mengetik, **Then** tidak ada request ke provider.
- **Given** pengguna mengetik 3+ karakter, **When** jeda ≥300 ms, **Then** tepat satu request dikirim dan request sebelumnya dibatalkan.
- **Given** provider timeout, **When** 5 detik terlampaui, **Then** muncul pesan galat + tombol "Coba lagi" + opsi "Pilih lewat peta/koordinat".
- **Given** anggaran harian internal tercapai, **When** pengguna mengetik, **Then** sistem menampilkan mode manual tanpa memanggil provider dan HR admin menerima indikator di Pengaturan.

### FR-02 Location Selection — P0 — dep: FR-01
Requirement:
- Ekstrak koordinat dari saran terpilih; tampilkan pin untuk **konfirmasi**; izinkan koreksi.
- Dukung input koordinat eksplisit (`lat, lng`) dan URL Google Maps **yang mengandung koordinat pin valid** (aturan Bagian 22.5).
- **Jangan** memperlakukan pusat viewport (`@lat,lng,zoom`) sebagai pin.
- URL pendek (`maps.app.goo.gl`, `goo.gl/maps`) → pesan jelas "Tautan pendek belum didukung; buka tautan lalu salin dari bilah alamat, atau gunakan koordinat." (tidak mengikuti redirect di P0 untuk mencegah SSRF).
- GPS opsional, berbasis izin; tidak pernah menerima lokasi tidak akurat secara diam-diam (tampilkan akurasi; tolak jika di luar batas wilayah tanpa konfirmasi).

AC:
- **Given** URL `.../@-6.2,106.8,15z` tanpa `!3d!4d`, **When** diproses, **Then** sistem menolak sebagai pin dan meminta pin eksplisit.
- **Given** URL berisi `!3d-6.2!4d106.8`, **When** diproses, **Then** koordinat diambil dan ditampilkan untuk konfirmasi.
- **Given** koordinat di luar kotak batas Indonesia, **When** dikirim, **Then** ditolak dengan pesan jelas.
- **Given** izin GPS ditolak, **When** pengguna menekan "Pakai lokasi saya", **Then** alur lanjut dengan input manual tanpa galat buntu.

### FR-03 Recommendation Engine — P0 — dep: FR-02, FR-05, SGM-004
Requirement:
- Haversine sebagai baseline terhadap **semua DC aktif & terverifikasi** pada klien/posisi yang relevan.
- Tampilkan hingga 3 rekomendasi; urutan deterministik (Bagian 22).
- Routing jalan opsional; label tegas: **"Jarak garis lurus"** vs **"Jarak jalan"**; **"Estimasi waktu tempuh (tanpa lalu lintas langsung)"**.
- Tidak pernah memalsukan jarak jalan/waktu; jika routing gagal → tampil garis lurus saja + lencana "Jalan: tidak tersedia".
- Peringatan cakupan jika DC terverifikasi < total aktif.

AC:
- **Given** 32 DC aktif, 20 terverifikasi, **When** pencarian dilakukan, **Then** hanya 20 yang dipertimbangkan sebagai rekomendasi terverifikasi dan banner "20 dari 32 lokasi terverifikasi" tampil.
- **Given** routing gagal, **When** hasil ditampilkan, **Then** tidak ada angka jarak jalan/waktu tampil dan alasan degradasi dicantumkan.
- **Given** input sama dan data sama, **When** dijalankan dua kali, **Then** urutan & angka identik.
- **Given** 0 DC terverifikasi, **When** pencarian, **Then** hasil "Belum ada lokasi terverifikasi" dan (HR saja) bagian terpisah "Indikatif — belum diverifikasi" **[PERLU PERSETUJUAN]**.

### FR-04 Interactive Map — P0 — dep: FR-03
- Marker: kandidat, DC terverifikasi, DC terpilih. Kontrol responsif. **Daftar alternatif** yang dapat diakses (non-peta). Atribusi peta tampil. Rute opsional jika tersedia. Tombol "Buka di Google Maps" (tautan navigasi dengan koordinat).

AC:
- **Given** hasil rekomendasi, **When** peta dimuat, **Then** atribusi tile terlihat dan semua marker punya label teks alternatif di daftar.
- **Given** peta gagal dimuat, **When** halaman ditampilkan, **Then** daftar rekomendasi tetap berfungsi penuh.

### FR-05 Master Location Management — P0 (daftar/filter/verifikasi), P1 (CRUD penuh + riwayat) — dep: SGM-004
- Tampilkan semua DC/CP; cari & filter (klien, kota, status verifikasi, aktif).
- Buat/ubah/nonaktifkan (soft-delete, tidak hapus fisik).
- Status verifikasi: `unverified` | `verified` | `needs_review`; catat `verified_by`, `verified_at`, `verification_note`.
- Cegah duplikat (nama ternormalisasi + radius jarak, mis. <100 m → peringatan).
- Pertahankan data & koordinat terverifikasi eksisting.

AC:
- **Given** DC bernama sama & <100 m dari DC lain, **When** disimpan, **Then** muncul peringatan duplikat dan simpan butuh konfirmasi eksplisit.
- **Given** koordinat diubah pada DC `verified`, **When** disimpan, **Then** status otomatis kembali `needs_review`.

### FR-06 Candidate Submission — P1 — dep: SGM-011
- Data minimum: nama (atau kode), nomor kontak, domisili terpilih. Tanpa NIK/foto/alamat lengkap. Penjelasan tujuan & privasi singkat. Validasi server-side. Konfirmasi sukses. Cegah submit ganda (idempotency key + tombol nonaktif).

AC:
- **Given** pengiriman tanpa persetujuan, **When** dikirim, **Then** ditolak server-side.
- **Given** tombol kirim ditekan dua kali, **When** diproses, **Then** hanya satu catatan dibuat.
- **Given** respons publik, **When** diperiksa, **Then** tidak memuat data kandidat lain atau data internal HR.

### FR-07 Bulk Candidate Processing — P0 (hardening) — dep: FR-03
- CSV & XLSX; template unduh; validasi tipe (ekstensi + MIME + isi), ukuran maks (mis. 2 MB), jumlah baris maks (mis. 500) — nilai konfigurasi.
- Validasi per baris, galat per kandidat. **Alamat ambigu tidak dipilih otomatis**: tandai `needs_review` bila kecocokan geocoding tidak tunggal/jelas.
- Tidak ada hasil geocoding karangan; baris tanpa koordinat valid tetap tanpa rekomendasi.
- Pertahankan fungsi eksisting. P2: arsitektur antrean.

AC:
- **Given** file `.php` bernama `.csv`, **When** diunggah, **Then** ditolak.
- **Given** sel diawali `=`, **When** diimpor lalu diekspor, **Then** nilai dinetralkan (Bagian 24.4).
- **Given** 3 dari 100 baris invalid, **When** diproses, **Then** 97 diproses & 3 dilaporkan dengan nomor baris dan alasan.

### FR-08 Reporting and Export — P0 (CSV hardened), P1 (XLSX) — dep: FR-09
- Kolom: kode kandidat (atau field identitas yang disetujui), domisili terpilih, DC rekomendasi 1–3, **jenis jarak** (`garis_lurus`/`jalan`) + nilai, status rekomendasi, tanggal-waktu (WIB).
- Hanya role berwenang. Netralkan sel awalan `= + - @ \t \r`.

AC:
- **Given** pengguna role tanpa izin ekspor, **When** memanggil endpoint ekspor, **Then** 403.
- **Given** nama kandidat `=HYPERLINK(...)`, **When** diekspor, **Then** sel diawali apostrof/dinetralkan.

### FR-09 Authentication and Authorization — P0
- Autentikasi HR/Admin: username/email + kata sandi, hash `password_hash()` (Argon2id jika tersedia, atau bcrypt), `password_needs_rehash`.
- Sesi: cookie `HttpOnly`, `Secure`, `SameSite=Lax`/`Strict`, regenerasi ID saat login, timeout idle (mis. 30 menit — konfigurasi), logout menghancurkan sesi.
- Rate limit & jeda login (per IP + per akun). Pesan galat login generik.
- RBAC minimal (Bagian 24.3). Semua endpoint `/api/hr/*` memeriksa sesi + role + CSRF.
- Secret di environment/`.env` di luar webroot; `.env` di `.gitignore`.

AC:
- **Given** pengguna belum login, **When** mengakses `/app/*` atau `/api/hr/*`, **Then** redirect/401 tanpa membocorkan data.
- **Given** 5 gagal login beruntun, **When** percobaan ke-6, **Then** ditolak sementara (lockout/ jeda).
- **Given** request POST tanpa token CSRF valid, **When** diproses, **Then** 403.

### FR-10 API Failure and Recovery — P0 — dep: FR-01, FR-03
| Kondisi | Perilaku wajib |
|---|---|
| Timeout | Pesan jelas + "Coba lagi" + jalur manual |
| 429 / kuota habis | Berhenti memanggil, tampilkan mode manual, catat kejadian |
| 401/403 kunci tidak valid | Tampilkan "Layanan lokasi belum dikonfigurasi" ke pengguna; detail teknis hanya di log & Pengaturan admin |
| Provider tidak tersedia | Circuit breaker (mis. buka 60 detik setelah 3 gagal beruntun) |
| Routing gagal | Degradasi ke garis lurus dengan label eksplisit |
- Tidak ada penurunan kualitas data secara diam-diam: setiap degradasi terlihat oleh pengguna.

---

## 15. Aturan Bisnis

| ID | Aturan | Label |
|---|---|---|
| BR-01 | Master saat ini berisi 32 DC/CP J&T unik (satu duplikat Tanah Abang sudah dihapus). Hitung ulang saat audit. | [TERKONFIRMASI] |
| BR-02 | Jangan mengarang koordinat, alamat, atau info bisnis. | [TERKONFIRMASI] |
| BR-03 | Lokasi tidak boleh masuk rekomendasi terverifikasi tanpa koordinat tervalidasi. | [TERKONFIRMASI] |
| BR-04 | Tampilkan cakupan master data; peringatkan HR bila rekomendasi berbasis data tidak lengkap. | [TERKONFIRMASI] |
| BR-05 | Pertahankan DC & koordinat terverifikasi eksisting saat migrasi. | [TERKONFIRMASI] |
| BR-06 | Jangan hardcode J&T; skema mendukung klien, posisi, wilayah lain. | [TERKONFIRMASI] |
| BR-07 | Tidak ada vakansi di rilis ini. | [TERKONFIRMASI] |
| BR-08 | Batas usia ±45 belum resmi → **tidak ada aturan penolakan usia**; sistem tidak menyimpan tanggal lahir di rilis ini. | [TERKONFIRMASI] |
| BR-09 | Sistem memberi rekomendasi; keputusan final di HR & kandidat. | [TERKONFIRMASI] |
| BR-10 | Ambang "terlalu jauh" (peringatan jika DC terdekat > X km) dikonfigurasi; **nilai awal 30 km hanya usulan**. | [ASUMSI] / [PERLU PERSETUJUAN] |
| BR-11 | Ranking memakai jarak garis lurus sebagai dasar; jarak jalan dipakai sebagai pengurut hanya bila tersedia untuk semua kandidat DC yang dibandingkan. | [REKOMENDASI] |
| BR-12 | Perubahan koordinat DC `verified` mengembalikan status ke `needs_review`. | [REKOMENDASI] |

---

## 16. Persyaratan Non-Fungsional

Semua angka = **target** untuk diukur, bukan hasil terukur.

| Kategori | Target | Cara ukur |
|---|---|---|
| Responsif mobile | Layout bekerja pada lebar 360 px tanpa scroll horizontal | Uji manual + devtools |
| Performa muat (Portal kandidat) | LCP ≤ 2,5 s pada profil Lighthouse "mobile, slow 4G"; JS awal ≤ 150 KB gzip (target) | Lighthouse (hasil dicatat di laporan rilis) |
| Responsivitas pencarian | Server: perhitungan 3 rekomendasi (≤200 DC) ≤ 300 ms di luar panggilan eksternal | Log durasi |
| Penanganan API | Timeout autocomplete 5 s, routing 4 s; tidak ada request tanpa timeout | Kode + tes |
| Keandalan | Degradasi anggun untuk kegagalan provider (FR-10); tidak ada halaman putih | Tes simulasi gagal |
| Aksesibilitas | Target WCAG 2.2 AA pada alur inti; kontras teks ≥ 4,5:1; fokus terlihat; target sentuh ≥ 44×44 px (kandidat) | Axe/Lighthouse + keyboard-only manual |
| Browser | Dua versi mayor terakhir Chrome, Edge, Firefox, Safari; Chrome Android & Safari iOS versi terkini−2 | Uji manual pada matriks |
| Keamanan | Lihat Bagian 24; nol secret di repo; nol endpoint HR tanpa auth | Tes otomatis + `git grep` |
| Pemeliharaan | Logika domain terpisah dari tampilan; fungsi inti punya tes unit; README deploy | Review |
| Integritas data | Foreign key, constraint rentang koordinat, transaksi pada migrasi | Tes migrasi |
| Skalabilitas | Dirancang untuk ≤ 1.000 DC dan ≤ 50.000 kandidat tanpa perubahan arsitektur (target desain) | Indeks + uji data sintetis (P1) |
| Observabilitas | Log terstruktur privasi-aman, `/health`, penghitung pemanggilan provider | Review |
| Kesiapan deploy | Satu perintah/langkah terdokumentasi untuk deploy dan rollback | Dry-run |

---

## 17. Persyaratan UI/UX

**Prinsip:** profesional, tenang, tepercaya. Satu elemen yang diingat: **kartu rekomendasi yang jujur** — setiap kartu memuat DC, jarak garis lurus, jarak jalan (atau "tidak tersedia"), dan status verifikasi dengan bahasa yang jelas. Sisanya sengaja diam.

**Candidate Portal (P1):** mobile-first; bahasa Indonesia sehari-hari; satu kolom; label di atas input; input ≥16 px (mencegah zoom otomatis iOS); tombol tinggi ≥48 px; pesan validasi menyebut cara memperbaiki; indikator langkah hanya karena alurnya memang berurutan; tanpa dekorasi.

**HR Workspace (P0):** navigasi samping (desktop) / bawah atau menu (mobile); halaman Cari Lokasi dua panel (form & hasil | peta); kartu rekomendasi mudah dibandingkan berdampingan; aksi primer jelas (Cari, Simpan), aksi sekunder tenang; state kosong yang mengajak bertindak; skeleton/loading bermakna.

**Pedoman copy** (dari prinsip desain): kalimat aktif, kata kerja jelas ("Cari lokasi", "Simpan hasil"), nama aksi konsisten di seluruh alur (tombol "Simpan hasil" → notifikasi "Hasil disimpan"), galat tidak meminta maaf dan selalu menyebut perbaikan, sentence case, tanpa filler.

Contoh copy:
| Konteks | Teks |
|---|---|
| Autocomplete kosong | "Alamat belum ditemukan. Coba tulis nama jalan atau kelurahan, atau pilih lewat peta." |
| Provider gagal | "Pencarian alamat sedang tidak tersedia. Pilih lokasi lewat peta atau isi koordinat." |
| Jarak jalan tak ada | "Jarak jalan belum tersedia. Angka di bawah adalah jarak garis lurus." |
| Cakupan data | "20 dari 32 lokasi sudah terverifikasi. Hasil bisa berubah setelah semua terverifikasi." |
| Konfirmasi kandidat | "Terima kasih. Data Anda sudah kami terima. Tim Shelter akan menghubungi Anda." |

**Hindari:** animasi berlebihan, gradien berlebihan, teks kecil, efek kaca, widget dashboard dekoratif, klaim pemasaran menyesatkan.

---

## 18. Inventaris Aset dan Rencana Perbaikan

> **Tidak ada aset yang dapat diinspeksi.** Tabel ini adalah *kerangka* yang harus diisi Codex pada SGM-001. Jangan membuat/mengubah logo resmi.

| Filename | Tipe | Tujuan | Kualitas saat ini | Tindakan | Izin perlu dikonfirmasi? |
|---|---|---|---|---|---|
| *(logo Shelter — nama file TBD)* | Logo | Header HR & Portal | Belum diperiksa | Pertahankan; optimalkan (SVG bila tersedia, PNG ≤ 20 KB untuk header) | Ya — pastikan versi resmi |
| *(logo J&T — jika ada)* | Logo klien | Konteks use case | Belum diperiksa | **Jangan dipakai** tanpa izin tertulis klien | Ya (wajib) |
| *(gambar lain)* | Gambar | — | Belum diperiksa | Kompres/ubah ukuran; WebP/AVIF bila perlu | Cek lisensi |
| Marker peta | Ikon | Peta | Belum ada/ belum diperiksa | Buat ikon SVG sendiri (Bagian 19) | Tidak (karya internal) |
| Favicon | Ikon | Tab browser | Belum diperiksa | Turunan dari logo resmi bila diizinkan; jika tidak, ikon netral "pin" internal | Ya |

Strategi pengganti bila aset hilang: teks nama "Shelter GeoMatch" bertipografi (tanpa logo palsu) + placeholder yang ditandai `TODO-ASSET`. Dilarang stok foto tanpa lisensi.

---

## 19. Design System

> Warna **Navy #102C49** dan **Teal #30C9A4** adalah **usulan**; utamakan panduan brand Shelter jika diberikan **[PERLU PERSETUJUAN]**.

### 19.1 Color tokens
Catatan kontras: teal terang #30C9A4 **tidak lolos** sebagai teks di atas putih; gunakan sebagai aksen di atas navy atau sebagai isian non-teks. Rasio kontras berikut adalah estimasi — **wajib dicek dengan alat kontras** di SGM-014.

| Token | Hex | Peran |
|---|---|---|
| `--sgm-navy-900` | #102C49 | Teks utama, header, navigasi |
| `--sgm-navy-700` | #1F4468 | Hover/elemen sekunder |
| `--sgm-teal-400` | #30C9A4 | Aksen di atas navy, indikator, marker DC terverifikasi |
| `--sgm-teal-700` | #0E7C66 | Tombol primer & tautan di atas putih (cek ≥4,5:1) |
| `--sgm-ink-600` | #4A5B6C | Teks sekunder |
| `--sgm-line-200` | #D9E1E8 | Garis/border |
| `--sgm-surface-50` | #F6F8FA | Latar halaman |
| `--sgm-surface-0` | #FFFFFF | Kartu/input |
| `--sgm-warn-600` | #9A5B00 | Peringatan (cakupan data) — pakai ikon + teks, bukan warna saja |
| `--sgm-danger-600` | #B42318 | Galat |
| `--sgm-success-600` | #067647 | Sukses |
| `--sgm-info-600` | #175CD3 | Info |

### 19.2 Tipografi
- Satu keluarga: **Plus Jakarta Sans** (lisensi OFL; di-*self-host*, subset Latin, `font-display: swap`) dengan fallback `system-ui, -apple-system, "Segoe UI", Roboto, sans-serif`. Alasan: karakter humanis-modern, nyaman untuk bahasa Indonesia, tanpa permintaan font pihak ketiga (hemat bandwidth & privasi). **[REKOMENDASI]**; bisa diganti bila brand mengatur lain.
- Skala (rem): 0,875 / 1 / 1,125 / 1,375 / 1,75 / 2,25. Input & teks isi minimal **16 px**. Line-height isi 1,5. Panjang baris < 75 karakter.
- Bobot: 400 isi, 600 judul/aksi, 700 hanya untuk angka kunci.

### 19.3 Spasi, radius, elevasi
- Skala spasi 4 px: 4, 8, 12, 16, 24, 32, 48.
- Radius dibedakan menurut hierarki: input/tombol 8 px, kartu 12 px, sheet/modal 16 px. Elevasi hanya pada elemen mengambang (menu, modal); kartu memakai border, bukan bayangan.

### 19.4 Komponen
| Komponen | Aturan |
|---|---|
| Tombol | Primer (teal-700, teks putih), sekunder (outline navy), tersier (teks). Tinggi ≥44 px (HR) / ≥48 px (kandidat). Kondisi: hover, fokus, aktif, disabled, loading. |
| Input | Label di atas; bantuan di bawah; galat dengan ikon + teks, terhubung via `aria-describedby`. |
| Kartu rekomendasi | Peringkat (hanya angka karena urutan nyata), nama DC, jarak garis lurus, jarak jalan/"tidak tersedia", lencana verifikasi, tombol "Buka di Google Maps". |
| Tabel | Header lengket, baris ≥44 px, sortable, versi kartu di mobile. |
| Navigasi | Sidebar (≥1024 px), menu ringkas di bawah itu. Item aktif ditandai bentuk + warna. |
| Lencana status | `Terverifikasi` (ikon centang), `Belum diverifikasi` (ikon tanda tanya), `Perlu ditinjau` (ikon peringatan). Selalu ikon + teks. |
| Marker peta | Kandidat = pin navy; DC terverifikasi = lingkaran teal dengan tepi navy; DC terpilih = pin besar bernomor; DC belum diverifikasi (HR saja) = lingkaran berongga abu. Bentuk berbeda, bukan hanya warna. |
| Indikator fokus | Outline 3 px kontras tinggi dengan offset 2 px di semua elemen interaktif. |
| State | Loading (skeleton), kosong (ajakan aksi), galat (sebab + perbaikan), sukses (konfirmasi aksi dengan nama aksi yang sama). |

### 19.5 Breakpoint
`<480` (ponsel), `480–767`, `768–1023` (tablet), `≥1024` (desktop). Hormati `prefers-reduced-motion`; gerak hanya sebagai respons aksi (mis. kartu terbuka).

---

## 20. Arsitektur Sistem

Pendekatan: **modular monolith** PHP — tidak ada microservice, tidak ada framework baru kecuali SGM-001 membuktikan perlunya. Pisahkan lapisan agar mesin rekomendasi bisa diuji tanpa HTTP.

```mermaid
flowchart TB
    subgraph Browser
      UI[HTML/CSS/Vanilla JS + Leaflet]
    end
    subgraph "Server PHP"
      R[Router + Middleware\nauth, RBAC, CSRF, rate limit]
      C[Controllers tipis]
      S[Services\nRecommendation, Location, Import, Export, Audit]
      D[Domain\nHaversine, CoordinateParser, Ranking]
      P[Provider Interfaces\nGeocoder, Router]
      Repo[Repositories - PDO prepared statements]
    end
    DB[(MySQL/MariaDB)]
    G[Geoapify]
    O[OSRM-compatible]
    UI --> R --> C --> S --> D
    S --> P
    P --> G
    P --> O
    S --> Repo --> DB
```

Struktur direktori yang disarankan (menyesuaikan kode eksisting; pindahkan bertahap):

```
/public            # satu-satunya webroot: index.php, assets/
/src               # Domain, Services, Providers, Http (middleware/controllers), Repositories
/config            # config.php membaca env; tanpa secret literal
/migrations        # SQL berversi: 001_*.up.sql / .down.sql
/tests             # unit + integrasi + fixtures sintetis
/storage           # log, cache, unggahan sementara (di luar webroot, tidak di git)
/docs              # README, DEPLOY, RUNBOOK, PRIVACY-DRAFT, ASSETS
.env.example       # tanpa nilai rahasia
```

**Provider abstraction:** antarmuka `GeocoderProvider` (`autocomplete`, `reverse`, `geocode`) dan `RoutingProvider` (`route`, `table`). Implementasi awal `GeoapifyGeocoder`, `OsrmRouter`. Penggantian penyedia = implementasi baru + ubah konfigurasi, tanpa menyentuh Domain/Services.

---

## 21. Arsitektur Database dan Strategi Migrasi

> Nama tabel/kolom eksisting ditentukan di SGM-001. Berikut **model logis target**. Aturan migrasi: **aditif**, tidak menjatuhkan atau mengganti nama tabel/kolom eksisting tanpa persetujuan.

```mermaid
erDiagram
    clients ||--o{ job_positions : has
    clients ||--o{ work_locations : owns
    job_positions ||--o{ candidates : applied_for
    candidates ||--o{ placement_recommendations : receives
    work_locations ||--o{ placement_recommendations : recommended
    users }o--|| roles : has
    users ||--o{ audit_log : writes
    import_jobs ||--o{ import_rows : contains
    invitation_tokens }o--|| clients : for
```

| Tabel | Isi utama | Catatan |
|---|---|---|
| `clients` | id, nama, aktif | Seed: "J&T Express" — tanpa hardcode di logika |
| `job_positions` | id, client_id, nama | Seed: "Kurir" |
| `work_locations` | (tabel DC eksisting dipertahankan/dipetakan) + `client_id`, `lat`, `lng`, `verification_status`, `verified_by`, `verified_at`, `verification_note`, `is_active`, `name_normalized` | Constraint: lat −90..90, lng −180..180; indeks pada status & aktif |
| `candidates` | id, kode, nama (opsional), kontak, `job_position_id`, `selected_label`, `lat`, `lng` (presisi terbatas), `location_source`, `consent_at`, `created_at`, `retention_until` | Tanpa NIK/tanggal lahir |
| `placement_recommendations` | candidate_id, rank, location_id, `straight_km`, `road_km` (NULL bila tak ada), `road_min` (NULL), `method`, `coverage_verified`, `coverage_total`, `engine_version`, `created_at` | **Snapshot** agar hasil historis dapat dijelaskan |
| `users`, `roles` | email/username, `password_hash`, role, `is_active`, `last_login_at` | Role: lihat 24.3 |
| `audit_log` | actor_id, action, entity, entity_id, `meta` JSON (tanpa data sensitif), ip_hash, created_at | Minimum: login, perubahan master, ekspor, verifikasi |
| `import_jobs`, `import_rows` | status per berkas & baris, pesan galat | Landasan antrean P2 |
| `invitation_tokens` (P1) | `token_hash`, client/position, `expires_at`, `max_uses`, `used_count`, `revoked_at` | Token mentah tidak disimpan |
| `rate_limits` | key (hash), window, count | Dukungan rate limit berbasis IP |
| `schema_migrations` | versi, waktu | Pelacak migrasi |

**Prosedur migrasi (wajib):**
1. Backup penuh (`mysqldump`) + simpan checksum; **uji restore** ke DB sementara sebelum migrasi.
2. Jalankan migrasi pada salinan (dry-run); bandingkan jumlah baris DC sebelum/sesudah (harus sama) dan seluruh koordinat terverifikasi identik.
3. Migrasi berjalan dalam skrip berversi; tiap migrasi punya `down` bila memungkinkan.
4. Data eksisting: DC dengan koordinat yang sudah diverifikasi sebelumnya → `verified` **hanya jika** ada bukti verifikasi di data eksisting; jika tidak ada penanda, set `unverified` (default aman) dan daftar untuk ditinjau **[PERLU PERSETUJUAN]**.
5. Rollback: restore dari backup + kembalikan rilis kode sebelumnya; waktu pemulihan dicatat di RUNBOOK.

---

## 22. Logika Rekomendasi Geospasial

### 22.1 Algoritma
1. **Input:** koordinat kandidat `(lat, lng)` tervalidasi + konteks (klien, posisi).
2. **Kandidat DC:** `is_active = 1` ∧ `verification_status = 'verified'` ∧ klien/posisi relevan.
3. **Jarak garis lurus:** Haversine, `R = 6371.0088 km`, hasil dibulatkan tampilan 1 desimal (hitungan internal tidak dibulatkan).
4. **Urutan baku:** `straight_km` naik, lalu `location_id` naik (tie-break deterministik).
5. **Routing opsional:** bila aktif, ambil **N = 5** DC teratas garis lurus; satu panggilan `table`/route; timeout 4 s.
6. **Peringkat akhir:** bila jarak jalan tersedia untuk **semua** 5 → urutkan jarak jalan naik; jika tidak → pertahankan urutan garis lurus (BR-11). Ambil 3 teratas.
7. **Peringatan:** cakupan (verified/aktif); ambang jarak (BR-10); koordinat kandidat di luar area layanan.
8. **Output:** struktur eksplisit `straight_km`, `road_km|null`, `road_min|null`, `method: haversine|osrm`, `coverage`, `warnings[]`, `engine_version`.

### 22.2 Pernyataan yang boleh/tidak boleh
| Boleh | Dilarang |
|---|---|
| "Jarak garis lurus 4,2 km" | Menyebut garis lurus sebagai "jarak tempuh" |
| "Estimasi waktu tempuh, tanpa lalu lintas langsung: 18 mnt" (bila dari routing) | Menampilkan waktu dari rumus kecepatan rata-rata karangan |
| "Jarak jalan tidak tersedia" | Mengisi jarak jalan dengan garis lurus × faktor |

### 22.3 Diagram urutan
```mermaid
sequenceDiagram
    participant HR
    participant API as /api/hr/recommend
    participant Eng as RecommendationService
    participant Rt as RoutingProvider
    HR->>API: lat,lng (+CSRF)
    API->>Eng: validasi + hitung
    Eng->>Eng: Haversine semua DC terverifikasi
    alt routing aktif
      Eng->>Rt: table(top5)
      Rt-->>Eng: jarak/waktu atau galat
    end
    Eng-->>API: top3 + method + coverage + warnings
    API-->>HR: JSON
```

### 22.4 Uji emas (golden tests) — data sintetis
| Kasus | Input | Harapan |
|---|---|---|
| Titik sama | (−6,2; 106,8) ke (−6,2; 106,8) | 0 km |
| 1° lintang di ekuator | (0,0) ke (1,0) | ≈ 111,195 km (toleransi ±0,01) |
| Simetri | d(A,B) = d(B,A) | Sama |
| Tie-break | Dua DC jarak identik | Urut `location_id` naik |
| Gating | DC `unverified` paling dekat | Tidak masuk Top 3 terverifikasi |
| Nonaktif | DC `is_active=0` | Tidak dipertimbangkan |
| Kurang dari 3 | Hanya 2 DC terverifikasi | Tampil 2 + peringatan cakupan |
| Routing gagal | Provider melempar galat | `road_*` = null, `method=haversine`, peringatan tampil |

### 22.5 Aturan parsing koordinat & URL Maps
| Pola | Perlakuan |
|---|---|
| `lat,lng` polos (mis. `-6.2, 106.8`) | Terima jika rentang valid; tampilkan konfirmasi |
| `…!3d<lat>!4d<lng>…` | **Pin tempat** → terima |
| `…?q=<lat>,<lng>` / `query=<lat>,<lng>` / `ll=<lat>,<lng>` | Terima sebagai pin eksplisit |
| `…/@<lat>,<lng>,<zoom>z` **saja** | **Pusat viewport → TOLAK** sebagai pin; minta pin eksplisit |
| `maps.app.goo.gl/*`, `goo.gl/maps/*` | Tidak didukung (pesan jelas); tidak mengikuti redirect di P0 |
| Domain lain | Tolak; hanya host Google Maps yang di-whitelist |
Rentang: Indonesia kasar lat −11,5…6,5; lng 94,5…141,5 (usulan konfigurasi; **verifikasi**). Area layanan Jabodetabek = peringatan lunak, bukan penolakan. Pola URL Google dapat berubah; semua pola ditutup oleh tes fixture dan gagal-aman (tolak bila ragu).

---

## 23. Strategi Integrasi API

**Diverifikasi 17 Des 2026 dari halaman resmi/ringkasan hasil pencarian; verifikasi ulang sebelum produksi.**

| Layanan | Fakta terverifikasi | Implikasi | Rujukan |
|---|---|---|---|
| Geoapify (Free) | 3.000 kredit/hari, hingga 5 req/detik; boleh komersial/produksi dengan atribusi; 1 kredit per panggilan geocoding/autocomplete sederhana; bila lewat kuota ada perilaku batas yang harus dibaca di halaman resmi | Anggaran awal Rp0, tetapi **bukan** jaminan gratis permanen; butuh anggaran internal harian + atribusi | https://www.geoapify.com/pricing/ ; https://www.geoapify.com/get-started-with-maps-api/ |
| Geoapify (berbayar) | API 10: US$59/bulan, 10.000 kredit/hari, 12 req/detik | Jalur naik jika kuota habis | https://www.geoapify.com/pricing/ |
| OSRM demo server | Hanya untuk penggunaan wajar, **non-komersial**; maks 1 req/detik; tanpa jaminan uptime; akses bisa dicabut kapan saja | **Jangan** dipakai di produksi; boleh untuk staging sintetis dengan User-Agent jelas | https://github.com/Project-OSRM/osrm-backend/wiki/Demo-server ; https://github.com/Project-OSRM/osrm-backend/wiki/API%20Usage%20Policy |
| OSM tile server standar | Kebijakan penggunaan tile OSMF membatasi pemakaian berat, mewajibkan atribusi & identifikasi klien **[BELUM DIVERIFIKASI sesi ini]** | Cukup untuk staging/pilot kecil; produksi → penyedia tile dengan SLA | https://operations.osmfoundation.org/policies/tiles/ |
| Nominatim publik | Kebijakan publik melarang autocomplete & pemakaian berat **[BELUM DIVERIFIKASI sesi ini]** | **Jangan** dipakai untuk autocomplete | https://operations.osmfoundation.org/policies/nominatim/ |

**Estimasi anggaran (perkiraan penulis, bukan data):** karena 1 kredit per request autocomplete dan satu kandidat bisa memicu beberapa request (3+ karakter, debounce 300 ms), sekitar 5–10 request per pencarian; pada kuota 3.000 kredit/hari ≈ 300–600 pencarian/hari. Cukup untuk pilot HR; perlu dihitung ulang dengan data log nyata.

**Pertanyaan yang harus dijawab sebelum produksi [PERLU VERIFIKASI]:**
1. Apakah ketentuan Geoapify membatasi **penyimpanan/caching** hasil geocoding (dan data pribadi) di database Shelter? Baca *Terms of Service* & dokumentasi sebelum menyimpan hasil autocomplete jangka panjang.
2. Apakah kunci Geoapify dapat dibatasi per domain/IP untuk kunci tile?
3. Apakah atribusi "Powered by Geoapify" + "© OpenStreetMap contributors" diwajibkan pada tampilan Shelter?

**Kebijakan kunci:**
- Kunci **geocoding/routing**: hanya server; tidak pernah di JS/repo/log.
- **Tile peta** membutuhkan permintaan dari browser. Opsi: (a) staging/pilot: tile OSM standar dengan atribusi & volume kecil; (b) produksi: kunci **tile terpisah** yang dibatasi domain (kunci publik-by-design, bukan secret) **atau** penyedia tile berbayar/self-hosted. Ini **pengecualian terdokumentasi** dari aturan "tanpa kunci di frontend" dan harus **[PERLU PERSETUJUAN]**.
- Konfigurasi provider via environment: `GEOCODER_PROVIDER`, `GEOAPIFY_API_KEY`, `ROUTING_PROVIDER`, `OSRM_BASE_URL`, `DAILY_AUTOCOMPLETE_BUDGET`, dll. `.env.example` tanpa nilai rahasia.

---

## 24. Privasi dan Keamanan

### 24.1 Privasi sejak desain
| Prinsip | Penerapan |
|---|---|
| Minimisasi data | Kandidat: nama/kode, kontak, domisili terpilih. Tanpa NIK, foto, tanggal lahir, alamat lengkap persis. |
| Presisi lokasi | Portal kandidat: simpan koordinat dibulatkan 3 desimal (± ratusan meter) — cukup untuk perbandingan jarak antar-DC; pencarian tunggal HR tidak wajib disimpan. **[PERLU PERSETUJUAN]** |
| Pembatasan tujuan | Data hanya dipakai untuk rekomendasi penempatan; tidak untuk tujuan lain. |
| Pemberitahuan | Privacy notice singkat bahasa Indonesia sebelum submit; teks final disetujui Legal. |
| Otorisasi | Persetujuan (consent) tercatat (`consent_at`, versi teks). |
| Retensi | Usulan: hapus/anonimkan data kandidat ≤ 90 hari setelah periode rekrutmen ditutup **[PERLU PERSETUJUAN]**; tugas terjadwal + tombol hapus manual untuk Admin. |
| Hak subjek data | Proses permintaan akses/hapus didokumentasikan di RUNBOOK. |
| Kepatuhan | Pertimbangkan UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi; **dokumen ini tidak membuat klaim kepatuhan hukum** — butuh review Legal. |
| Log | Tanpa nama, kontak, atau koordinat presisi; ip di-hash/dipotong. |
| Data uji | **Hanya data sintetis** di tes, dokumentasi, tangkapan layar, staging, dan portofolio. |

### 24.2 Kontrol keamanan
| Area | Persyaratan |
|---|---|
| HTTPS | Wajib untuk staging eksternal & produksi; HSTS; redirect HTTP→HTTPS |
| CSRF | Token per sesi pada **semua** request mengubah state; cek `Origin/Referer` tambahan |
| XSS | Escape output kontekstual; tanpa `innerHTML` dengan data pengguna; CSP ketat (`default-src 'self'` + allowlist tile/font bila perlu) |
| SQL injection | Hanya PDO prepared statements; dilarang interpolasi string pada query |
| Sesi | Cookie `HttpOnly; Secure; SameSite`, regenerasi saat login, timeout idle |
| Header | `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy` (geolocation hanya self), `X-Frame-Options`/`frame-ancestors` |
| Secret | `.env` di luar webroot & git; pindai riwayat git; **rotasi kunci jika pernah ter-commit** |
| Unggahan | Whitelist ekstensi+MIME+isi, batas ukuran/baris, nama acak, simpan di luar webroot, tanpa eksekusi, hapus setelah diproses |
| Rate limit | Per IP + per token + anggaran harian global (bukan hanya per-session) |
| Anti-abuse (portal) | Token undangan, honeypot, rate limit, idempotency key; Cloudflare Turnstile atau serupa = P1 **[PERLU PERSETUJUAN]** (pihak ketiga) |
| Backup | Harian + uji restore berkala; enkripsi at-rest/di penyimpanan backup bila memungkinkan |
| Akses data kandidat | Hanya role berwenang; tiap ekspor dicatat di `audit_log` |

### 24.3 Peran minimal (RBAC)
| Kemampuan | `hr_staff` | `hr_lead` | `it_admin` |
|---|:-:|:-:|:-:|
| Cari lokasi & lihat rekomendasi | ✔ | ✔ | ✔ |
| Lihat kandidat | ✔ | ✔ | ✖ (kecuali bantuan teknis tercatat) |
| Impor kandidat | ✔ | ✔ | ✖ |
| Ekspor | ✖ | ✔ | ✖ |
| Lihat master DC | ✔ | ✔ | ✔ |
| Ubah/verifikasi master DC | ✖ | ✔ | ✔ |
| Kelola pengguna & pengaturan | ✖ | ✖ | ✔ |
| Lihat audit log | ✖ | ✔ | ✔ |
Matriks ini usulan **[PERLU PERSETUJUAN]**; prinsipnya *least privilege*.

### 24.4 Anti formula injection
Pada ekspor CSV/XLSX, sel teks yang diawali `=`, `+`, `-`, `@`, tab, atau CR diawali `'` (atau dipaksa sebagai string). Berlaku juga saat membaca nilai impor sebelum disimpan/ditampilkan.

---

## 25. Penanganan Galat dan Fallback

Lihat tabel FR-10. Tambahan:
- **Pesan pengguna** menjelaskan penyebab dan langkah; **pesan teknis** hanya di log.
- **Fallback bertingkat lokasi:** autocomplete → pin di peta → koordinat → tempel URL Maps (pin eksplisit). Setiap jalur tetap melewati konfirmasi.
- **Pelabelan degradasi:** setiap hasil memuat `method` dan `warnings`; UI menampilkan lencana "Garis lurus saja", "Data lokasi belum lengkap", "Layanan peta terbatas".
- **Retry:** tombol manual; backoff eksponensial hanya untuk server→provider, maksimal 2 kali, tanpa menembus anggaran.

---

## 26. Kriteria Penerimaan Tingkat Rilis

| ID | Kriteria (Given/When/Then ringkas) | Prioritas |
|---|---|---|
| AC-01 | **Given** tanpa login, **When** membuka area HR/API HR, **Then** ditolak | P0 |
| AC-02 | **Given** HR login, **When** mencari alamat valid, **Then** 3 rekomendasi/peta tampil dengan label jarak benar | P0 |
| AC-03 | **Given** sebagian DC belum terverifikasi, **When** hasil tampil, **Then** banner cakupan muncul dan DC tak terverifikasi tidak ada di Top 3 | P0 |
| AC-04 | **Given** provider gagal, **When** mencari, **Then** fallback manual tersedia tanpa halaman galat buntu | P0 |
| AC-05 | **Given** repo, **When** `git grep` pola secret, **Then** nol temuan | P0 |
| AC-06 | **Given** migrasi, **When** dijalankan di salinan, **Then** jumlah DC dan koordinat terverifikasi identik | P0 |
| AC-07 | **Given** ekspor dengan sel `=...`, **When** dibuka, **Then** tidak dieksekusi | P0 |
| AC-08 | **Given** alur inti, **When** diuji keyboard-only & Lighthouse a11y, **Then** tidak ada blocker; skor dicatat apa adanya | P0/P1 |
| AC-09 | **Given** tautan undangan valid, **When** kandidat mengirim, **Then** tersimpan satu catatan dengan consent | P1 |
| AC-10 | **Given** `README`/`DEPLOY`, **When** orang lain mengikuti, **Then** instalasi lokal berhasil | P0 |

---

## 27. Strategi Pengujian

| Lapisan | Cakupan | Alat (usulan) |
|---|---|---|
| Unit | Haversine, ranking, parser koordinat/URL, normalisasi nama, sanitasi formula | PHPUnit |
| Integrasi | Repository+DB uji, endpoint rekomendasi, RBAC, CSRF, rate limit | PHPUnit + DB sementara |
| Kontrak provider | Mock Geoapify/OSRM: sukses, timeout, 429, 401, JSON rusak | PHPUnit + fixture |
| Keamanan | Akses tanpa login, IDOR, XSS payload, SQLi payload, unggah berbahaya, formula injection, brute-force login | Skrip + checklist manual |
| UI/UX | Debounce, pembatalan request, state galat, peta gagal | Uji manual terstruktur (+ Playwright bila waktu) |
| Aksesibilitas | Keyboard-only, pembaca layar sampel, kontras, zoom 200% | Axe/Lighthouse + manual |
| Migrasi | Dry-run, backup/restore, rollback | Skrip + bukti log |
| Data | Cek 32 DC: duplikat, rentang koordinat, status | Skrip validasi |
Aturan: **data sintetis saja**; hasil uji dicatat di `docs/TEST-REPORT.md` apa adanya (lulus/gagal). Tidak boleh menulis "lulus" untuk tes yang tidak dijalankan.

---

## 28. Strategi Deployment

| Lingkungan | Tujuan | Data | Syarat |
|---|---|---|---|
| **Lokal (Laragon)** | Pengembangan | Sintetis | `.env` lokal; tidak ada secret di git |
| **Staging privat** | Demo & UAT internal | **Sintetis saja** | HTTPS, auth aktif, akses dibatasi (IP/VPN/basic auth tambahan) |
| **Pilot internal terbatas** | Uji dengan HR sungguhan | Data nyata minimal | Persetujuan HR Lead + Legal, retensi & consent siap, DC terverifikasi, backup teruji |
| **Produksi** | Penggunaan penuh/publik | Nyata | **Semua gate Bagian 29 lulus** + persetujuan perusahaan |

Prinsip: pertahankan arsitektur PHP/MySQL; **jangan pindah hosting** hanya karena ada opsi gratis. Hosting final **[PERLU PERSETUJUAN]**.
Rollback: simpan rilis sebelumnya (tag git/arsip), backup DB pra-rilis, runbook langkah pulih.
Gate gagal ⇒ **rekomendasikan staging privat**, bukan klaim siap produksi.

---

## 29. Daftar Periksa Kesiapan Rilis (Release Gates)

| Gate | Syarat | Wajib untuk |
|---|---|---|
| G1 | SGM-001 selesai: kode dijalankan, audit tercatat | Semua |
| G2 | Nol secret di repo/riwayat; `.env.example` ada | Semua |
| G3 | Auth + RBAC + CSRF lulus tes (AC-01) | Staging+ |
| G4 | Migrasi dry-run & restore teruji (AC-06) | Staging+ |
| G5 | Tes unit mesin rekomendasi lulus (22.4) | Staging+ |
| G6 | Gating verifikasi & banner cakupan aktif (AC-03) | Staging+ |
| G7 | Fallback provider teruji (AC-04) | Staging+ |
| G8 | Smoke a11y & mobile 360 px lolos | Staging+ |
| G9 | Verifikasi geografi: **semua DC yang direkomendasikan terverifikasi** | Pilot+ |
| G10 | Persetujuan HR Lead + Legal (privasi, retensi, consent) | Pilot+ |
| G11 | Kuota/syarat penyedia dikonfirmasi ulang; atribusi benar | Produksi |
| G12 | Keputusan hosting, HTTPS, backup terjadwal, monitoring | Produksi |
| G13 | UAT tertandatangani HR | Produksi |
| G14 | Persetujuan perusahaan untuk penggunaan nyata | Produksi |

**Prediksi jujur malam ini:** G1–G8 dapat dicapai; G9–G14 hampir pasti **tidak** (butuh manusia). Maka target tepat: **staging privat dengan data sintetis**.

---

## 30. Peta Jalan Implementasi (Timebox 22:45 → 24:00 WIB)

| Waktu (WIB) | Blok | Tugas |
|---|---|---|
| 22:45–22:55 | Audit & baseline | SGM-001 |
| 22:55–23:10 | Fondasi aman | SGM-002, SGM-003 |
| 23:10–23:25 | Data & mesin | SGM-004, SGM-006, SGM-007 |
| 23:25–23:40 | Lokasi & UI inti | SGM-005, SGM-008 |
| 23:40–23:50 | Hardening I/O | SGM-009 |
| 23:50–23:58 | Gate & laporan | SGM-010 |
| 23:58 | **STOP** | Tidak ada fitur baru setelah ini |

**Aturan potong (jika waktu mepet):** korbankan dari belakang — polesan visual SGM-008 → peta rute → hardening impor tambahan. **Jangan pernah** memotong SGM-001, 002, 003, 004, 007 atau 010.

---

## 31. Risiko dan Mitigasi

| ID | Risiko | Peluang | Dampak | Mitigasi |
|---|---|---|---|---|
| R-01 | Koordinat DC belum terverifikasi → rekomendasi menyesatkan | Tinggi | Tinggi | Gating status verifikasi, banner cakupan, alur verifikasi (J-3) |
| R-02 | Kuota Geoapify habis | Sedang | Sedang | Anggaran harian internal, mode manual, jalur naik ke API 10 |
| R-03 | OSRM demo tidak boleh/tidak andal untuk produksi | Tinggi | Sedang | Hanya staging; produksi = self-host/berbayar; degradasi ke garis lurus |
| R-04 | Kebocoran data kandidat | Rendah–Sedang | Tinggi | Data minimum, RBAC, tanpa data nyata di non-prod, log aman |
| R-05 | Secret pernah ter-commit | Sedang | Tinggi | Pindai riwayat git, rotasi kunci |
| R-06 | Waktu 75 menit tidak cukup | Tinggi | Sedang | Prioritas P0, aturan potong, target staging |
| R-07 | Migrasi merusak data DC | Rendah | Tinggi | Aditif, backup teruji, dry-run, perbandingan checksum |
| R-08 | Penyalahgunaan portal publik (spam/bot) | Sedang | Sedang | Token undangan, rate limit, honeypot; Turnstile (P1) |
| R-09 | Persepsi "AI memutuskan nasib kandidat" | Sedang | Sedang | Label "rekomendasi", tanpa skor penilaian kandidat, keputusan manusia |
| R-10 | Penolakan berbasis usia tersirat | Rendah | Tinggi | Tidak menyimpan usia; BR-08 |
| R-11 | Ketentuan lisensi/penyimpanan data provider | Sedang | Sedang | Baca ToS sebelum cache jangka panjang; abstraksi provider |
| R-12 | Aset/logo dipakai tanpa izin | Sedang | Sedang | Inventaris aset, konfirmasi izin tertulis |

---

## 32. Metrik Keberhasilan dan Rencana Pengukuran

> **Tidak ada angka sebelum/sesudah yang dikarang.** Nilai target diisi **setelah baseline diukur**.

| Metrik | Definisi | Metode pengukuran | Baseline | Target |
|---|---|---|---|---|
| Waktu pencarian manual | Rata-rata menit per kandidat (Maps manual) | Time-and-motion pada ≥30 kandidat oleh ≥3 staf HR sebelum GeoMatch | **Belum diukur** | Ditetapkan setelah baseline |
| Waktu dengan GeoMatch | Menit dari buka form hingga rekomendasi | Pengukuran sampel yang sama + log durasi sesi | Belum diukur | Ditetapkan setelah baseline |
| % pencarian dengan lokasi valid terpilih | Pencarian dengan koordinat terkonfirmasi / total | Log event `location_confirmed` | — | Dipantau |
| Cakupan rekomendasi | DC terverifikasi / DC aktif | Query DB | Dihitung saat audit | 100% sebelum produksi |
| Adopsi HR | Staf aktif mingguan / staf HR target | Log login (agregat) | — | Dipantau selama pilot |
| Penyelesaian submit kandidat (P1) | Submit sukses / sesi dibuka | Event publik anonim | — | Dipantau |
| Tingkat galat | Request gagal / total, per provider | Log aplikasi | — | Dipantau |
| Waktu hemat per periode | (waktu manual − waktu GeoMatch) × jumlah kandidat | Dihitung dari dua metrik di atas | — | Dilaporkan hanya setelah ada data |
| Konsistensi keputusan | Persentase rekomendasi #1 yang dipilih HR | Opsi "DC dipilih" (P1) | — | Indikator kualitas, bukan KPI |

Aturan: telemetri hanya agregat, tanpa data kandidat. Laporan dampak menyebut ukuran sampel, periode, dan keterbatasan.

---

## 33. Strategi Presentasi Portofolio

**Kompetensi yang ditunjukkan:** pemecahan masalah bisnis nyata; product thinking (PRD ini); requirement gathering; otomasi proses; rekayasa geospasial (Haversine, routing, validasi koordinat); integrasi API & provider abstraction; desain database & migrasi aman; full-stack; UI/UX & design system; kesadaran keamanan & privasi; pengujian & QA; deployment; kolaborasi pemangku kepentingan; transformasi digital terukur.

**Versi portofolio publik (disanitasi):**
- Gunakan **data sintetis dan DC fiktif** pada lokasi umum non-internal; jangan tampilkan DC J&T asli, alamat internal, koordinat verifikasi, atau data kandidat.
- Ganti nama klien menjadi "Klien Logistik Contoh"; hapus logo klien; logo Shelter hanya jika diizinkan.
- Tampilkan: arsitektur, diagram alur, cuplikan UI data sintetis, hasil tes, studi kasus dampak **hanya jika ada data terukur dan disetujui**.
- Jangan sertakan `.env`, kunci, riwayat git yang berisi secret, atau data produksi.

**Persetujuan yang dibutuhkan sebelum dipublikasikan [PERLU PERSETUJUAN]:**
1. Manajemen Shelter (nama perusahaan, studi kasus, metrik dampak).
2. HR Lead (deskripsi proses internal).
3. Klien/J&T (nama, lokasi DC, logo) — atau anonimkan sepenuhnya.
4. Legal (kekayaan intelektual kode, privasi).
5. Pemeriksaan lisensi aset & dependensi.

---

## 34. Peta Jalan Produk Masa Depan

| Fase | Isi |
|---|---|
| v0.4 | Candidate Portal penuh + Turnstile, riwayat master DC, ekspor XLSX, pencatatan "DC dipilih" |
| v0.5 | Routing batch/`table`, laporan galat impor per baris, observabilitas dasar |
| v0.6 | Multi-klien & multi-posisi di UI, aturan per klien (radius, kapasitas) |
| v1.0 | Antrean impor asinkron, self-host OSRM, SSO/2FA, CI/CD, dashboard analitik |
| Lanjutan | Integrasi sistem HRIS/ATS, notifikasi WhatsApp resmi (butuh persetujuan), isochrone area layanan |

---

## 35. Pertanyaan Terbuka dan Asumsi

### Pertanyaan terbuka (butuh pemilik keputusan)
| # | Pertanyaan | Pemilik |
|---|---|---|
| Q1 | Apakah ada pedoman brand Shelter resmi (warna, font, logo)? | Manajemen/Marketing |
| Q2 | Apa bukti verifikasi koordinat yang sudah ada? Siapa verifikator resmi? | HR Lead |
| Q3 | Boleh menampilkan DC belum terverifikasi sebagai "Indikatif" untuk HR? | HR Lead |
| Q4 | Berapa ambang jarak "terlalu jauh"? | HR Lead |
| Q5 | Kebijakan retensi & teks consent final? | Legal + HR |
| Q6 | Portal kandidat publik atau hanya tautan undangan? | HR + Manajemen |
| Q7 | Hosting produksi (on-prem/cloud) dan domain? | IT + Manajemen |
| Q8 | Izin penggunaan nama/logo J&T? | Manajemen + klien |
| Q9 | Batas usia: apakah akan dikonfirmasi? (tetap tidak diimplementasikan sampai resmi) | HR + Legal |
| Q10 | Matriks peran RBAC final? | HR Lead + IT |
| Q11 | Apakah ToS Geoapify mengizinkan penyimpanan hasil geocoding di DB? | IT (baca ToS) |

### Asumsi
| # | Asumsi | Risiko jika salah |
|---|---|---|
| A1 | Kode baseline sesuai deskripsi (PHP native, PDO/mysqli) | Rencana teknis perlu disesuaikan di SGM-001 |
| A2 | Hosting mendukung PHP 8.x dan MySQL/MariaDB | Sesuaikan versi |
| A3 | HR memakai desktop; kandidat ponsel Android | Prioritas UI bisa berubah |
| A4 | Jumlah DC < 100 dalam 6–12 bulan | Haversine penuh tetap cukup |
| A5 | Volume kandidat harian ratusan, bukan ribuan | Kuota Geoapify perlu ditinjau |

---

## 36. Codex Implementation Handoff

### 36.1 Aturan kerja untuk Codex
1. **Mulai dengan SGM-001.** Jangan mengubah kode sebelum audit & menjalankan aplikasi.
2. Jangan rewrite, jangan hapus data, jangan migrasi destruktif tanpa persetujuan tertulis.
3. Jangan menaruh secret di kode/repo; jangan memakai data kandidat nyata.
4. Jangan mengarang koordinat/alamat/angka. Data uji = sintetis.
5. Satu tugas = satu commit/PR kecil dengan pesan jelas; jalankan tes sebelum lanjut.
6. Catat hasil nyata (lulus/gagal) di `docs/TEST-REPORT.md` dan `docs/AUDIT.md`. Jika sesuatu tidak bisa dijalankan, **tulis bahwa itu tidak dijalankan**.
7. Bila kode eksisting bertentangan dengan PRD, pilih opsi paling aman, catat di `docs/DECISIONS.md`, dan lanjutkan; berhenti hanya pada **STOP CONDITION**.

### 36.2 Tabel ringkas tugas

| ID | Judul | Prioritas | Dependensi | Estimasi |
|---|---|---|---|---|
| SGM-001 | Audit & jalankan kode eksisting | P0 | — | 10 mnt |
| SGM-002 | Baseline keamanan repo & konfigurasi | P0 | 001 | 7 mnt |
| SGM-003 | Autentikasi, RBAC, CSRF, sesi, rate limit | P0 | 002 | 12 mnt |
| SGM-004 | Migrasi DB aditif + status verifikasi + cakupan | P0 | 001, 002 | 10 mnt |
| SGM-005 | Provider abstraction + autocomplete hardened | P0 | 002, 003 | 10 mnt |
| SGM-006 | Parser koordinat & URL Maps | P0 | 001 | 6 mnt |
| SGM-007 | Mesin rekomendasi + gating + degradasi + tes emas | P0 | 004, 006 | 12 mnt |
| SGM-008 | UI HR inti + design tokens + peta | P0 | 003, 005, 007 | 15 mnt |
| SGM-009 | Hardening impor/ekspor (file, formula injection) | P0 | 003, 007 | 8 mnt |
| SGM-010 | Tes, dokumentasi, release gates, laporan | P0 | semua P0 | 8 mnt |
| SGM-011 | Candidate Portal + token undangan + consent | P1 | 003, 005, 007 | — |
| SGM-012 | Master DC: CRUD penuh + deteksi duplikat + riwayat | P1 | 004 | — |
| SGM-013 | Observabilitas: log terstruktur, `/health`, penghitung API | P1 | 002 | — |
| SGM-014 | Audit aksesibilitas & polesan design system | P1 | 008 | — |
| SGM-015 | Retensi & penghapusan data terjadwal | P1 | 011 | — |
| SGM-016 | Antrean impor, routing batch, self-host OSRM, SSO/2FA | P2 | — | — |

**Urutan eksekusi inkremental:** 001 → 002 → 003 → 004 → 006 → 007 → 005 → 008 → 009 → 010 → (P1 bila ada waktu: 012 → 013 → 014 → 011 → 015) → P2.
Catatan: 006 dan 007 tidak bergantung pada UI sehingga bisa diuji lebih awal; 005 dikerjakan setelah mesin siap agar UI dapat langsung menguji end-to-end.

### 36.3 Rincian tugas

#### SGM-001 — Audit & jalankan kode eksisting (P0)
- **Objective:** Mengganti hipotesis Bagian 10 dengan fakta; memastikan aplikasi berjalan lokal.
- **Dependencies:** —
- **Expected code changes:** Tidak ada perubahan fungsional. Tambah `docs/AUDIT.md` (temuan, daftar file, alur data, hasil H-01…H-13, jumlah DC), `docs/ASSETS.md` (inventaris aset nyata), `.gitignore` bila hilang. Inisialisasi git jika belum.
- **Acceptance criteria:** Aplikasi berjalan lokal (Laragon/`php -S`); `master.csv` dihitung (32 unik?) dan hasilnya dicatat; setiap H-xx ditandai Terbukti/Tidak terbukti/Tidak dapat diuji; pemeriksaan secret (`git grep`) dicatat; Bagian 10 & 18 siap diperbarui.
- **Testing requirements:** Jalankan `test.php` eksisting, catat hasil apa adanya; lakukan satu pencarian end-to-end dengan data sintetis.
- **Definition of Done:** `docs/AUDIT.md` & `docs/ASSETS.md` ter-commit; tidak ada klaim yang tidak dijalankan; daftar blocker dilaporkan.

#### SGM-002 — Baseline keamanan repo & konfigurasi (P0)
- **Objective:** Tidak ada secret di repo; konfigurasi via environment.
- **Dependencies:** SGM-001.
- **Expected code changes:** `.env.example`, `.gitignore` (`.env`, `storage/`, `vendor/`, unggahan), `config/config.php` membaca env; pindahkan secret literal; pisahkan webroot (`/public`) jika memungkinkan tanpa memecah aplikasi; dokumentasikan rotasi kunci bila ada kebocoran.
- **Acceptance criteria:** AC-05; aplikasi gagal-aman (pesan jelas) jika env wajib hilang; tidak ada kunci di JS.
- **Testing requirements:** `git grep` pola kunci/sandi; periksa sumber halaman & JS; uji jalan tanpa `.env` → pesan konfigurasi.
- **Definition of Done:** Nol secret; `docs/DEPLOY.md` kerangka awal; temuan riwayat git dicatat (rekomendasi rotasi jika perlu).

#### SGM-003 — Autentikasi, RBAC, CSRF, sesi, rate limit (P0)
- **Objective:** Menutup area HR & API internal.
- **Dependencies:** SGM-002.
- **Expected code changes:** Tabel `users`/`roles` (migrasi aditif); halaman `/login`, logout; middleware auth+role+CSRF untuk `/app/*` & `/api/hr/*`; `password_hash`; regenerasi sesi; cookie aman; rate limit berbasis IP (tabel `rate_limits`) untuk login & API; CLI/seed untuk membuat pengguna admin awal tanpa sandi default hardcode (sandi dari input/env sekali pakai); header keamanan dasar.
- **Acceptance criteria:** AC-01; FR-09 AC; uji matriks peran 24.3 untuk endpoint yang ada.
- **Testing requirements:** Tes integrasi: akses tanpa sesi (401/redirect), CSRF salah (403), brute-force (terkunci), peran tanpa izin ekspor (403), fiksasi sesi.
- **Definition of Done:** Tidak ada endpoint HR terbuka (daftar endpoint di AUDIT.md semuanya ✔); tes lulus dan dicatat.

#### SGM-004 — Migrasi DB aditif + status verifikasi + cakupan (P0)
- **Objective:** Menambah kemampuan data tanpa merusak data eksisting.
- **Dependencies:** SGM-001, SGM-002.
- **Expected code changes:** `/migrations/001…` (+down): `schema_migrations`, kolom verifikasi pada tabel DC (`verification_status`, `verified_by`, `verified_at`, `verification_note`, `is_active`, `name_normalized`, `client_id`), `clients`/`job_positions` + seed J&T/Kurir, `placement_recommendations`, `audit_log`; skrip runner migrasi; skrip backup/restore; query & endpoint cakupan (verified/aktif).
- **Acceptance criteria:** AC-06; semua baris & koordinat DC eksisting utuh; default status `unverified` kecuali ada bukti verifikasi eksisting; banner cakupan dapat dihitung.
- **Testing requirements:** Dry-run pada salinan; hitung baris & checksum koordinat sebelum/sesudah; uji `down`; uji restore dari backup.
- **Definition of Done:** Migrasi terdokumentasi di `docs/MIGRATION.md` dengan hasil dry-run; rollback teruji; tidak ada operasi destruktif.

#### SGM-005 — Provider abstraction + autocomplete hardened (P0)
- **Objective:** Autocomplete andal, hemat kuota, dan aman.
- **Dependencies:** SGM-002, SGM-003.
- **Expected code changes:** Antarmuka `GeocoderProvider`/`RoutingProvider`; `GeoapifyGeocoder` & `OsrmRouter`; endpoint proxy server; rate limit IP + anggaran harian; circuit breaker; JS: min 3 karakter, debounce 300 ms, `AbortController`, state loading/kosong/galat, fallback manual; atribusi.
- **Acceptance criteria:** FR-01 & FR-10 AC; kunci tidak muncul di Network tab browser.
- **Testing requirements:** Mock provider (sukses/timeout/429/401/JSON rusak); uji debounce & pembatalan; uji anggaran harian.
- **Definition of Done:** Semua kondisi FR-10 teruji; dokumentasi variabel env; tidak ada pemanggilan provider langsung dari frontend.

#### SGM-006 — Parser koordinat & URL Maps (P0)
- **Objective:** Ekstraksi koordinat benar dan gagal-aman.
- **Dependencies:** SGM-001.
- **Expected code changes:** Kelas `CoordinateParser` (server) + padanan JS minimal untuk umpan balik; validasi rentang; whitelist host Google Maps; pesan galat Indonesia.
- **Acceptance criteria:** Semua baris tabel 22.5 terpenuhi (khususnya `@lat,lng` ditolak sebagai pin; URL pendek ditolak dengan pesan jelas).
- **Testing requirements:** Tes unit dengan fixture sintetis (pola `!3d!4d`, `?q=`, `ll=`, `@…z`, short link, input sampah, di luar rentang, tipe non-numerik).
- **Definition of Done:** Tes unit lulus; tidak ada pemanggilan jaringan oleh parser.

#### SGM-007 — Mesin rekomendasi + gating + degradasi + tes emas (P0)
- **Objective:** Rekomendasi deterministik, jujur, dan teruji.
- **Dependencies:** SGM-004, SGM-006.
- **Expected code changes:** `Haversine`, `RecommendationService`, `Ranking` (22.1); gating `verified`+`active`; routing opsional dengan timeout; keluaran terstruktur (`straight_km`, `road_km|null`, `road_min|null`, `method`, `coverage`, `warnings`, `engine_version`); penyimpanan snapshot rekomendasi bila kandidat ada.
- **Acceptance criteria:** FR-03 AC; semua uji emas 22.4; tidak ada jarak/waktu rekaan.
- **Testing requirements:** PHPUnit uji emas; mock routing sukses/gagal; uji gating, nonaktif, <3 DC, tie-break.
- **Definition of Done:** Semua tes lulus; log durasi perhitungan; fungsi murni terpisah dari HTTP.

#### SGM-008 — UI HR inti + design tokens + peta (P0)
- **Objective:** Alur Cari → Rekomendasi → Peta yang rapi dan konsisten.
- **Dependencies:** SGM-003, SGM-005, SGM-007.
- **Expected code changes:** `assets/css/tokens.css` (token Bagian 19), komponen dasar (tombol, input, kartu rekomendasi, lencana, banner cakupan); halaman Cari Lokasi dua panel; Leaflet dengan marker berbeda bentuk, atribusi, daftar alternatif; tombol Google Maps; state loading/kosong/galat; layout responsif; font self-host dengan fallback; `prefers-reduced-motion`.
- **Acceptance criteria:** AC-02, AC-03, AC-04, FR-04; fokus terlihat; input ≥16 px; tidak ada scroll horizontal di 360 px.
- **Testing requirements:** Uji manual alur inti di desktop & 360 px; keyboard-only; Lighthouse (catat skor apa adanya); simulasi peta gagal.
- **Definition of Done:** Tangkapan layar **data sintetis** di `docs/`; tidak ada aset bermerek tanpa izin; hasil uji dicatat.

#### SGM-009 — Hardening impor/ekspor (P0)
- **Objective:** Impor/ekspor aman; fungsi lama tetap jalan.
- **Dependencies:** SGM-003, SGM-007.
- **Expected code changes:** Validasi berkas (ekstensi+MIME+isi, ukuran, jumlah baris), nama acak di luar webroot, galat per baris, penandaan alamat ambigu `needs_review`, netralisasi formula pada ekspor CSV, otorisasi ekspor + audit log.
- **Acceptance criteria:** FR-07, FR-08 AC; AC-07.
- **Testing requirements:** Berkas menyamar `.php`/`.csv`, sel `=…`, baris rusak, berkas besar, template valid; regresi impor lama.
- **Definition of Done:** Tes lulus; impor lama masih berfungsi dengan template eksisting; tidak ada data nyata di fixture.

#### SGM-010 — Tes, dokumentasi, release gates, laporan (P0)
- **Objective:** Bukti kesiapan yang jujur.
- **Dependencies:** semua P0.
- **Expected code changes:** `README.md`, `docs/DEPLOY.md`, `docs/RUNBOOK.md` (backup/restore/rollback/rotasi kunci), `docs/TEST-REPORT.md`, `docs/RELEASE-REPORT.md` (status G1–G14: Lulus/Gagal/Tidak diuji), `CHANGELOG.md` (v0.3.0), `docs/DECISIONS.md`.
- **Acceptance criteria:** AC-10; setiap gate memiliki status dan bukti; rekomendasi lingkungan rilis ditulis (staging privat bila G9–G14 belum).
- **Testing requirements:** Jalankan seluruh suite; ikuti README dari nol di direktori bersih.
- **Definition of Done:** Laporan rilis ter-commit; tag git `v0.3.0-staging` hanya bila G1–G8 lulus.

#### SGM-011 — Candidate Portal + token undangan + consent (P1)
- **Objective:** Portal kandidat mobile-first yang aman.
- **Dependencies:** SGM-003, SGM-005, SGM-007; **persetujuan consent/retensi**.
- **Expected code changes:** `/apply/{token}`; tabel `invitation_tokens` (hash, kedaluwarsa, maks pakai, cabut); formulir 1 kolom; privacy notice; konfirmasi pin; idempotency key; honeypot; endpoint `/api/public/*` terpisah; Admin membuat/mencabut token.
- **Acceptance criteria:** FR-06 AC; tidak ada kebocoran data internal; tampil baik di 360 px.
- **Testing requirements:** Token kedaluwarsa/dicabut/ganda; spam; submit ganda; XSS di nama; uji lintas ponsel.
- **Definition of Done:** Hanya diaktifkan di staging sintetis sampai gate persetujuan G10 lulus.

#### SGM-012 — Master DC: CRUD penuh + duplikat + riwayat (P1)
- **Objective:** Pengelolaan master lengkap.
- **Dependencies:** SGM-004.
- **Expected code changes:** Form buat/ubah/nonaktifkan; deteksi duplikat (nama ternormalisasi + radius); status otomatis `needs_review` saat koordinat berubah; audit log perubahan; filter & pencarian.
- **Acceptance criteria:** FR-05 AC.
- **Testing requirements:** Duplikat, ubah koordinat, nonaktifkan, otorisasi peran.
- **Definition of Done:** Tidak ada hapus fisik; riwayat terlihat.

#### SGM-013 — Observabilitas (P1)
- **Objective:** Mudah mendiagnosis tanpa membocorkan data.
- **Dependencies:** SGM-002.
- **Expected code changes:** Log JSON terstruktur (tanpa PII), `/health`, penghitung pemanggilan provider & anggaran sisa di Pengaturan.
- **Acceptance criteria:** Log tidak memuat nama/kontak/koordinat presisi; `/health` tidak membocorkan secret.
- **Testing requirements:** Tinjau sampel log; uji akses `/health`.
- **Definition of Done:** Dokumentasi di RUNBOOK.

#### SGM-014 — Audit aksesibilitas & polesan design system (P1)
- **Objective:** Mencapai target WCAG 2.2 AA pada alur inti.
- **Dependencies:** SGM-008.
- **Expected code changes:** Perbaikan kontras (verifikasi token), label/ARIA, urutan fokus, zoom 200%, ukuran target sentuh.
- **Acceptance criteria:** Tidak ada blocker a11y alur inti; temuan sisa dicatat.
- **Testing requirements:** Axe/Lighthouse + keyboard-only + pembaca layar sampel.
- **Definition of Done:** Laporan a11y di `docs/`.

#### SGM-015 — Retensi & penghapusan data (P1)
- **Objective:** Menegakkan kebijakan retensi.
- **Dependencies:** SGM-011; **kebijakan retensi disetujui**.
- **Expected code changes:** Tugas terjadwal/CLI menghapus atau menganonimkan data melewati `retention_until`; tombol hapus manual Admin; audit log.
- **Acceptance criteria:** Data kedaluwarsa terhapus; log tidak berisi PII.
- **Testing requirements:** Data sintetis kedaluwarsa; uji idempoten.
- **Definition of Done:** Prosedur di RUNBOOK.

#### SGM-016 — P2 (bukan untuk malam ini)
Antrean impor asinkron, routing batch, self-host OSRM, SSO/2FA, multi-klien UI, CI/CD, dashboard analitik. Butuh PRD tambahan sebelum dikerjakan.

### 36.4 Kondisi berhenti (Stop Condition)
Codex **berhenti menambah fitur** dan beralih ke SGM-010 jika **salah satu** terpenuhi:
1. Waktu mencapai **23:45 WIB**.
2. Semua tugas P0 selesai.
3. Ditemukan blocker yang membutuhkan keputusan pemangku kepentingan (mis. skema DB eksisting tidak dapat dimigrasi aditif; indikasi secret ter-commit yang butuh rotasi).
4. Satu tes keamanan P0 gagal dan tidak dapat diperbaiki dalam 10 menit → **jangan rilis**; laporkan.

Pada **23:58** laporan rilis harus final, lengkap dengan status gate yang jujur.

### 36.5 Keputusan rilis
- G1–G8 lulus → **Rilis ke staging privat (data sintetis)**. Label: `v0.3.0-staging`.
- Ada G1–G8 gagal → **tidak ada rilis**; laporkan perbaikan tersisa.
- **Pilot internal** hanya setelah G9–G10; **produksi** hanya setelah G11–G14.
- Dilarang menyatakan "siap produksi" tanpa seluruh gate lulus dan persetujuan tertulis.

### 36.6 Keluaran akhir yang diharapkan dari Codex
`docs/AUDIT.md`, `docs/ASSETS.md`, `docs/MIGRATION.md`, `docs/DEPLOY.md`, `docs/RUNBOOK.md`, `docs/TEST-REPORT.md`, `docs/RELEASE-REPORT.md`, `docs/DECISIONS.md`, `CHANGELOG.md`, `.env.example`, migrasi berversi, suite tes, dan kode v0.3.0 pada git dengan riwayat commit per tugas.

---
*Akhir dokumen. Versi 1.0 — dibuat 17 Desember 2026. Revisi berikutnya wajib memperbarui Bagian 10 & 18 setelah SGM-001 selesai.*
