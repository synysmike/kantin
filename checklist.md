# Checklist halaman & modul

**Pemeliharaan:** setiap modul/halaman baru atau perubahan integrasi backend, perbarui checklist ini (centang status, tambah baris, atau ubah kolom integrasi). Selaraskan juga [`Readme.md`](Readme.md), [`DOKUMENTASI.txt`](DOKUMENTASI.txt), dan [`prd.md`](prd.md).

Legenda integrasi backend:

- **DB** — data utama modul tersimpan di MySQL lewat Laravel API / Eloquent.
- **API** — autentikasi / endpoint JSON (boleh tanpa CRUD penuh di UI).
- **Public** — aset/endpoint tanpa login (logo, slide login, favicon).

---

## 1. Halaman UI (Blade)

| Path | Blade | Peran utama | Catatan singkat |
|------|-------|-------------|-----------------|
| `/`, `/login` | `login.blade.php` | Semua | Login API; slideshow background; logo brand; favicon |
| `/index` | `index.blade.php` | Semua | Dashboard kartu modul + statistik dari API |
| `/siswa` | `siswa.blade.php` | Admin | Kartu siswa: DataTables, filter kelas, impor Excel |
| `/users` | `users.blade.php` | Admin | User umum + wali; impor Excel wali (NIS); combobox cari siswa |
| `/topup` | `topup.blade.php` | Admin, Kasir, Wali | Ajukan/riwayat top up (NIS); wali hanya siswa tertaut |
| `/topup-verifikasi` | `topup-verifikasi.blade.php` | Admin | Setujui/tolak top up |
| `/pos` | `pos.blade.php` | Admin, Kasir | Scan SKU + QR NIS, limit harian, checkout DB, struk |
| `/produk` | `produk.blade.php` | Admin, Kasir | Master produk + SKU; sumber modal keuangan |
| `/kategori` | `kategori.blade.php` | Admin | Master kategori + awalan faktur |
| `/keuangan` | `keuangan.blade.php` | Admin | Dana masuk, bukti, verifikasi, detail pemakaian modal |
| `/pembukuan` | `pembukuan.blade.php` | Admin (, Wali baca POS) | Tahun + laporan minggu/bulan + cetak PDF berkop |
| `/log` | `log.blade.php` | Admin | System log aktivitas |
| `/reset-sistem` | `reset-sistem.blade.php` | Admin | Reset data operasional terpilih |
| `/login-backgrounds` | `login-backgrounds.blade.php` | Admin | CRUD slide background login (file / URL) |
| `/biodata` | `biodata.blade.php` | Admin, Wali | Edit biodata siswa tertaut (wali) |
| `/riwayat-belanja` | `riwayat-belanja.blade.php` | Wali | Riwayat belanja siswa tertaut |

Redirect: `/*.html` → path tanpa `.html`; `/tahun` → `/pembukuan`.

Favicon: `@include('partials.favicon')` di seluruh halaman modul (+ `/favicon.ico`).

---

## 2. Modul fungsional (checklist integrasi)

| Modul | Halaman | UI | Rute | Backend | Catatan |
|-------|---------|----|------|---------|---------|
| Login | login | [x] | `/login` | [x] API | `POST /api/login`, sesi `localStorage` + token |
| Slide login | login-backgrounds | [x] | `/login-backgrounds` | [x] DB + Public | CRUD file/URL; login baca `GET /api/login-backgrounds` |
| Branding logo | (dropdown avatar) | [x] | — | [x] Public storage | Header, dashboard, kop PDF, login brand, favicon |
| Dashboard | index | [x] | `/index` | [x] DB/API | Statistik siswa/produk/transaksi/topup |
| Kartu siswa | siswa | [x] | `/siswa` | [x] DB | CRUD + template/impor Excel + filter kelas |
| Kelola user | users | [x] | `/users` | [x] DB | CRUD + impor wali Excel (NIS) + cari siswa |
| Top up | topup | [x] | `/topup` | [x] DB | `/api/topup-transactions*` |
| Verifikasi top up | topup-verifikasi | [x] | `/topup-verifikasi` | [x] DB | Admin verify |
| Kasir POS | pos | [x] | `/pos` | [x] DB | Produk + by-nis + `sale-transactions` |
| Master kategori | kategori | [x] | `/kategori` | [x] DB | `/api/product-categories` |
| Kelola produk | produk | [x] | `/produk` | [x] DB | SKU unik; taut `finance_entry_id` |
| Keuangan | keuangan | [x] | `/keuangan` | [x] DB | Dana masuk + bukti + verify + detail |
| Pembukuan | pembukuan | [x] | `/pembukuan` | [x] DB | Tahun + `period` minggu/bulan + cetak PDF |
| System log | log | [x] | `/log` | [x] DB | `/api/activity-logs` |
| Reset sistem | reset-sistem | [x] | `/reset-sistem` | [x] DB | Preview + execute |
| Biodata | biodata | [x] | `/biodata` | [x] DB | Update siswa tertaut |
| Riwayat belanja | riwayat-belanja | [x] | `/riwayat-belanja` | [x] DB | Filter penjualan siswa tertaut |

---

## 3. Aset frontend bersama

| File | Rute | Keterangan |
|------|------|------------|
| `auth.js` | `/auth.js` | Sesi, login, `MODULE_ACCESS`, `ROLE_LABELS`, fetch opts |
| `header.js` | `/header.js` | Header modul, avatar menu, Edit Logo, apply logo |
| `header.css` | `/header.css` | Gaya header + avatar + logo |
| `app.js` | `/app.js` | Legacy (sebagian besar modul sudah tidak bergantung) |
| `pos-struk.js` | `/pos-struk.js` | Cetak struk POS |
| `topup-struk.js` | `/topup-struk.js` | Cetak struk top up |
| `partials/favicon.blade.php` | (include) | Favicon dari logo institusi |

---

## 4. Blade & routing Laravel

| Item | Status | Keterangan |
|------|--------|------------|
| View Blade per halaman | [x] | Semua di `resources/views/` |
| Partial favicon | [x] | Dipakai di halaman modul |
| Redirect `/*.html` | [x] | Bookmark lama |
| `welcome.blade.php` | [ ] opsional | Default Laravel; `/` → login |

---

## 5. API backend (ringkas)

| Area | Path | Status |
|------|------|--------|
| Auth | `POST /api/login`, `logout`, `GET /api/session` | [x] |
| Siswa | `/api/students*`, `by-nis`, `by-uid`, template, import | [x] |
| User | `/api/manage-users*`, wali template/import | [x] |
| Produk & kategori | `/api/products*`, `/api/product-categories*` | [x] |
| POS / penjualan | `/api/sale-transactions*` | [x] |
| Top up | `/api/topup-transactions*` | [x] |
| Keuangan | `/api/finance-entries*` | [x] |
| Pembukuan | `/api/pembukuan/years`, `summary`, `period` | [x] |
| Log | `GET/DELETE /api/activity-logs` | [x] |
| Reset | `/api/system-reset*` | [x] |
| Branding | `/api/branding`, logo upload/delete; `/favicon.ico` | [x] |
| Slide login | `GET /api/login-backgrounds` (publik), `/manage*` (admin) | [x] |

Detail: [`Readme.md`](Readme.md).

---

## 6. Fitur UI tambahan (sudah ada)

| Fitur | Status | Lokasi |
|-------|--------|--------|
| Filter kelas DataTables | [x] | `/siswa` |
| Impor Excel wali + NIS | [x] | `/users` |
| Combobox cari siswa (wali) | [x] | Modal user wali |
| Laporan minggu/bulan + PDF berkop | [x] | `/pembukuan` |
| Edit logo institusi | [x] | Avatar admin |
| Logo di header / dashboard / login / favicon / kop PDF | [x] | Global |
| Logo di struk POS & top up | [x] | `pos-struk.js`, `topup-struk.js` |
| Slide background login (file/URL) | [x] | `/login-backgrounds` |

---

## 7. Catatan backlog (opsional)

- Ganti alamat resmi di kop surat pembukuan jika berbeda dari placeholder.
- Penguatan CSRF/Sanctum untuk produksi (saat ini grup API tanpa CSRF untuk `fetch` Blade).

---

*Terakhir diperbarui: Juli 2026 — branding struk POS/top up diselaraskan dengan logo storage; slide login, pembukuan period, impor wali, integrasi DB penuh.*
