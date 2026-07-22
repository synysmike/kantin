# PRD — Sistem Kantin Digital MIN 2 Bangkalan

| | |
|--|--|
| **Produk** | Sistem Kantin Digital |
| **Klien / pemilik** | MIN 2 Bangkalan |
| **Versi dokumen** | 1.0 |
| **Tanggal** | Juli 2026 |
| **Status** | Implementasi berjalan (MVP operasional) |
| **Dokumen terkait** | [`Readme.md`](Readme.md), [`DOKUMENTASI.txt`](DOKUMENTASI.txt), [`checklist.md`](checklist.md) |

---

## 1. Ringkasan produk

Sistem Kantin Digital adalah aplikasi web untuk mengelola **saldo kartu siswa**, **transaksi kasir (POS)**, **top up**, **master produk**, **keuangan modal**, dan **laporan pembukuan**, dengan portal **wali murid** untuk pantauan biodata dan belanja anak.

Identitas fisik kartu memakai **QR berisi NIS** (bukan UID RFID sebagai identitas utama). UID tetap dipakai sebagai kunci internal di database.

---

## 2. Masalah yang diselesaikan

| Sebelum | Sesudah |
|---------|---------|
| Pencatatan belanja & saldo tersebar / manual | Satu database terpusat (MySQL) |
| Sulit pantauan orang tua | Portal wali: biodata, top up, riwayat belanja |
| Laporan omzet/modal tidak terstruktur | Pembukuan tahunan + laporan minggu/bulan + PDF berkop |
| Akses tidak terkontrol | Login + RBAC Spatie (admin / kasir / wali) |

---

## 3. Tujuan & metrik sukses

### Tujuan

1. Mempercepat layanan kasir (scan SKU + scan NIS).
2. Mengendalikan belanja siswa (saldo + limit harian).
3. Memberi transparansi ke wali murid.
4. Menyediakan jejak audit (system log) dan kontrol admin (reset, verifikasi).

### Indikator sukses (operasional)

- Kasir menyelesaikan checkout tanpa input manual harga (produk dari master + SKU).
- Top up hanya bertambah setelah verifikasi admin (kecuali alur yang diizinkan).
- Wali hanya melihat data siswa yang tertaut ke akunnya.
- Laporan minggu/bulan dapat dicetak/disimpan PDF dengan kop institusi.

---

## 4. Pengguna & peran

| Peran | Persona | Kebutuhan utama |
|-------|---------|-----------------|
| **Admin** | Operator kantin / bendahara | Kelola siswa, user, produk, keuangan, verifikasi, laporan, branding, reset |
| **Kasir** | Petugas counter | Top up (ajukan), POS, kelola produk |
| **Wali murid** | Orang tua/wali | Biodata anak, ajukan top up, lihat riwayat belanja |

Satu akun wali tertaut ke **satu** siswa (`users.student_uid` → `students.uid`), biasanya diisi lewat NIS saat impor/tambah user.

---

## 5. Ruang lingkup

### 5.1 In scope (sudah / wajib ada)

- Autentikasi username/password + sesi browser.
- CRUD kartu siswa (termasuk NIS unik, impor Excel, filter kelas).
- CRUD user admin/kasir/wali (+ impor massal wali dengan kolom NIS).
- POS: keranjang, scan barcode/SKU, scan NIS, limit harian, potong stok & saldo, struk.
- Top up + verifikasi admin + bukti.
- Master kategori & produk (SKU wajib).
- Keuangan: dana masuk, bukti file, verifikasi, tautan modal produk.
- Pembukuan: ringkasan tahunan; laporan mingguan/bulanan; cetak PDF berkop.
- System log & reset sistem (biodata/user tidak ikut terhapus).
- Branding: unggah logo (header, dashboard, login, favicon, kop PDF, struk POS/top up).
- Slide background halaman login (CRUD file atau URL).

### 5.2 Out of scope (saat ini)

- Aplikasi mobile native.
- Pembayaran gateway online (QRIS bank, dll.) — top up tetap pencatatan + verifikasi internal.
- Multi-sekolah / multi-tenant.
- Integrasi absensi / akademik di luar biodata kartu kantin.
- Chat / notifikasi push ke wali.

---

## 6. Persyaratan fungsional

### 6.1 Autentikasi & akses

| ID | Persyaratan | Prioritas |
|----|-------------|-----------|
| F-AUTH-01 | Pengguna login dengan username & password | Must |
| F-AUTH-02 | Sesi disimpan di browser; server memvalidasi via `/api/session` | Must |
| F-AUTH-03 | Menu & API dibatasi per peran (admin/kasir/wali) | Must |
| F-AUTH-04 | Admin mengakses System Log, Reset, Edit Logo, Slide Login dari avatar | Must |

### 6.2 Kartu siswa

| ID | Persyaratan | Prioritas |
|----|-------------|-----------|
| F-SIS-01 | CRUD siswa: NIS, nama, kelas, saldo, limit harian, status, dll. | Must |
| F-SIS-02 | NIS unik; dipakai scan QR di POS/top up | Must |
| F-SIS-03 | Impor massal Excel dari template | Must |
| F-SIS-04 | Tabel searchable/sortable + filter kelas | Should |

### 6.3 User & wali

| ID | Persyaratan | Prioritas |
|----|-------------|-----------|
| F-USR-01 | CRUD akun admin & kasir | Must |
| F-USR-02 | CRUD akun wali wajib tertaut siswa | Must |
| F-USR-03 | Impor Excel wali: username, nama, password, nis | Must |
| F-USR-04 | Dropdown siswa wali dapat dicari (NIS/nama/kelas) | Should |

### 6.4 Top up

| ID | Persyaratan | Prioritas |
|----|-------------|-----------|
| F-TOP-01 | Ajukan top up dengan identitas NIS | Must |
| F-TOP-02 | Wali hanya untuk siswa tertaut | Must |
| F-TOP-03 | Admin verifikasi setuju/tolak; saldo bertambah jika disetujui | Must |
| F-TOP-04 | Bukti transfer dapat dilampirkan/disimpan | Should |

### 6.5 POS

| ID | Persyaratan | Prioritas |
|----|-------------|-----------|
| F-POS-01 | Ambil produk aktif dari DB; scan SKU ke keranjang | Must |
| F-POS-02 | Scan NIS → tampil nama, saldo, sisa limit harian | Must |
| F-POS-03 | Checkout mengurangi stok & saldo; catat transaksi | Must |
| F-POS-04 | Cetak struk setelah sukses | Should |
| F-POS-05 | Tolak belanja jika saldo/limit tidak cukup | Must |

### 6.6 Produk & kategori

| ID | Persyaratan | Prioritas |
|----|-------------|-----------|
| F-PRD-01 | CRUD kategori + format awalan faktur | Must |
| F-PRD-02 | CRUD produk: nama, harga jual/beli, stok, SKU unik | Must |
| F-PRD-03 | Opsional taut sumber modal ke entri keuangan | Should |

### 6.7 Keuangan & pembukuan

| ID | Persyaratan | Prioritas |
|----|-------------|-----------|
| F-KEU-01 | Catat dana masuk + unggah bukti + verifikasi | Must |
| F-KEU-02 | Lihat pemakaian modal per produk terkait | Should |
| F-PEM-01 | Ringkasan omzet/modal/laba per tahun | Must |
| F-PEM-02 | Laporan mingguan (Senin–Minggu) & bulanan | Must |
| F-PEM-03 | Cetak/PDF laporan dengan kop institusi + logo | Should |

### 6.8 Wali

| ID | Persyaratan | Prioritas |
|----|-------------|-----------|
| F-WAL-01 | Edit biodata siswa tertaut (NIS tidak diubah wali) | Must |
| F-WAL-02 | Lihat riwayat belanja siswa tertaut | Must |

### 6.9 Sistem & branding

| ID | Persyaratan | Prioritas |
|----|-------------|-----------|
| F-SYS-01 | Log aktivitas penting (login, CRUD, POS, reset, dll.) | Must |
| F-SYS-02 | Reset data operasional terpilih tanpa hapus siswa/user | Must |
| F-BRD-01 | Admin unggah logo; diterapkan ke header, dashboard, login, favicon, kop, struk POS/top up | Must |
| F-BRD-02 | Admin kelola slide background login (file atau URL) | Should |

---

## 7. Persyaratan non-fungsional

| ID | Kategori | Persyaratan |
|----|----------|-------------|
| NF-01 | Platform | Web responsive (desktop & mobile browser modern) |
| NF-02 | Stack | Laravel 11, MySQL 8, Blade, Bootstrap 5, Spatie Permission |
| NF-03 | Zona waktu | Asia/Jakarta (WIB) |
| NF-04 | Keamanan | Password di-hash; RBAC per endpoint; minimal 1 admin tersisa |
| NF-05 | Performa POS | Lookup siswa by NIS & produk by SKU responsif untuk antrian kasir |
| NF-06 | Audit | Aktivitas kritikal tercatat di `activity_logs` |
| NF-07 | Operasi | Dapat dijalankan Docker Compose atau PHP-FPM + nginx + MySQL |
| NF-08 | Branding | Logo & slide login di storage publik (`/storage/...`) agar `<img>`/favicon stabil |

---

## 8. Alur utama (user journey)

### 8.1 Belanja di kasir

```mermaid
sequenceDiagram
  participant K as Kasir
  participant POS as Halaman POS
  participant API as Laravel API
  participant DB as MySQL

  K->>POS: Scan SKU produk
  POS->>API: GET products / match SKU
  K->>POS: Scan QR NIS siswa
  POS->>API: GET students/by-nis/{nis}
  API->>DB: Cek siswa, saldo, limit
  K->>POS: Bayar / checkout
  POS->>API: POST sale-transactions
  API->>DB: Potong stok + saldo, simpan transaksi
  POS->>K: Struk sukses
```

### 8.2 Top up oleh wali

1. Wali login → Top Up.  
2. Sistem mengunci siswa tertaut.  
3. Wali isi nominal (+ bukti jika diminta).  
4. Admin buka Verifikasi Top Up → setujui.  
5. Saldo siswa bertambah; tercatat di pembukuan/top up.

### 8.3 Onboarding wali massal

1. Admin pastikan siswa (NIS) sudah di Kartu Siswa.  
2. Unduh template Excel wali.  
3. Isi username, nama, password, nis → impor.  
4. Akun wali otomatis tertaut `student_uid`.

---

## 9. Aturan bisnis penting

1. **NIS** unik; QR kartu = NIS.  
2. **Wali** wajib punya siswa tertaut; satu siswa sebaiknya satu wali aktif.  
3. **Limit harian** dihitung per hari kalender WIB.  
4. **Laba pembukuan POS** = omzet − modal (harga beli × qty).  
5. **Reset sistem** tidak menghapus biodata siswa & akun user.  
6. Tidak boleh menghapus / menurunkan role admin terakhir.  
7. Produk baru: stok & SKU wajib sesuai validasi form/API.

---

## 10. Antarmuka (halaman)

Ringkas sesuai [`checklist.md`](checklist.md):

- Login (brand + logo + slideshow)  
- Dashboard  
- Siswa, Users, Top Up, Verifikasi, POS  
- Produk, Kategori, Keuangan, Pembukuan  
- Log, Reset, Slide Login  
- Biodata, Riwayat Belanja (wali)

---

## 11. Data & integrasi

### Entitas utama

`users`, `students`, `products`, `product_categories`, `sale_transactions`, `topup_transactions`, `finance_entries`, `activity_logs`, `login_backgrounds`, roles/permissions Spatie, file branding di `storage/app/public/branding`.

### Integrasi eksternal

- Tidak ada payment gateway.  
- URL gambar slide login boleh eksternal (Unsplash, dll.) atau file lokal.

---

## 12. Asumsi & dependensi

- Sekolah menyediakan data NIS siswa yang konsisten.  
- Kasir punya scanner barcode/QR yang mengetik karakter + Enter.  
- Server dapat menulis `storage/` & `bootstrap/cache` (user PHP-FPM, biasanya `www-data`).  
- Setelah ubah permission config: jalankan ulang `RoleAndPermissionSeeder`.

---

## 13. Risiko

| Risiko | Mitigasi |
|--------|----------|
| Favicon/logo tidak muncul | Simpan di disk `public` + symlink `storage:link` |
| Impor wali gagal karena NIS belum ada | Validasi baris; daftar siswa dulu |
| Fokus dropdown di modal Bootstrap | Combobox custom (bukan library yang conflict focus trap) |
| CSRF dinonaktifkan untuk API Blade | Pertimbangkan Sanctum/session ketat sebelum produksi publik |

---

## 14. Roadmap (usulan)

| Fase | Isi |
|------|-----|
| **MVP (sekarang)** | Modul di bagian ruang lingkup §5.1 |
| **Fase 2** | Notifikasi wali (WA/email) saat belanja/top up; export Excel laporan |
| **Fase 3** | Multi-outlet / tahun ajaran; penguatan auth produksi |

---

## 15. Kriteria penerimaan (UAT ringkas)

- [ ] Admin, kasir, wali dapat login dengan akun seeder / akun yang dibuat.  
- [ ] Siswa diimpor; filter kelas & cari DataTables berfungsi.  
- [ ] Wali diimpor via Excel dengan NIS valid → login wali melihat anak yang benar.  
- [ ] POS: scan SKU + NIS → checkout → saldo & stok berkurang; muncul di pembukuan.  
- [ ] Top up wali → verifikasi admin → saldo naik.  
- [ ] Laporan minggu/bulan bisa dibuat dan dicetak PDF berkop + logo.  
- [ ] Edit logo mengubah header, login, favicon (setelah refresh).  
- [ ] Slide login dapat diganti via file/URL dan tampil di `/login`.  
- [ ] Reset sistem mengosongkan data terpilih tanpa menghapus siswa/user.

---

## 16. Glosarium

| Istilah | Arti |
|---------|------|
| NIS | Nomor Induk Siswa (`students.no_induk`) — isi QR kartu |
| UID | Kunci internal kartu di DB (`students.uid`) |
| SKU | Kode barcode produk |
| POS | Point of Sale / kasir |
| Kop | Kepala surat resmi di PDF laporan |
| RBAC | Role-Based Access Control (Spatie) |

---

*Dokumen ini mendeskripsikan produk sebagaimana diimplementasikan dan disepakati untuk operasional MIN 2 Bangkalan. Perubahan fitur material harus memperbarui PRD, checklist, dan Readme.*
