# Checklist halaman HTML & modul

**Pemeliharaan:** setiap modul/halaman baru atau perubahan integrasi backend, perbarui checklist ini (centang status, tambah baris, atau ubah kolom integrasi).

Legenda integrasi backend:

- **DB** — data utama modul tersimpan di MySQL lewat Laravel API / Eloquent.
- **LS** — masih memakai `localStorage` / logika di `app.js` (belum dipindah ke DB).
- **API** — hanya bagian tertentu lewat API (mis. login).

---

## 1. File HTML di root proyek

| File | Rute Laravel | Blade (`resources/views/`) | Catatan singkat |
|------|--------------|---------------------------|-----------------|
| `login` | `/`, `/login` | `login.blade.php` | Login → **API** (`POST /api/login`), sesi di `localStorage` |
| `index.html` | `/index` | `index.blade.php` | Dashboard menu modul |
| `siswa.html` | `/siswa` | `siswa.blade.php` | Kartu siswa |
| `users.html` | `/users` | `users.blade.php` | Kelola user |
| `topup.html` | `/topup` | `topup.blade.php` | Top up saldo |
| `pos.html` | `/pos` | `pos.blade.php` | Kasir POS |
| `produk.html` | `/produk` | `produk.blade.php` | Master produk; opsional taut ke entri Keuangan |
| `kategori.html` | `/kategori` | `kategori.blade.php` | Master kategori produk |
| `pembukuan.html` | `/pembukuan` | `pembukuan.blade.php` | Pembukuan + (admin) dana masuk dari Keuangan |
| `keuangan.html` | `/keuangan` | `keuangan.blade.php` | Dana masuk, bukti, verifikasi; terhubung produk & pembukuan |
| `log.html` | `/log` | `log.blade.php` | System log |
| `topup-verifikasi.html` | `/topup-verifikasi` | `topup-verifikasi.blade.php` | Verifikasi top up (jika dipakai) |
| `biodata.html` | `/biodata` | `biodata.blade.php` | Edit biodata (wali) |

Tautan UI memakai path tanpa `.html` (mis. `/login`, `/index`). Redirect lama `/*.html` tetap ada di `routes/web.php`; `/tahun` → `/pembukuan`.

---

## 2. Modul fungsional (checklist integrasi)

Centang kolom yang sudah selesai (`[x]`) / belum (`[ ]`).

| Modul | Halaman | UI ada | Rute | Integrasi backend | Catatan |
|-------|---------|--------|------|-------------------|---------|
| Login | `login.html` | [x] | `/login` | [x] API | `auth.js` → `POST /api/login` |
| Dashboard | `index.html` | [x] | `/index` | [ ] LS | Statistik & menu; sesi dari login API |
| Kartu siswa | `siswa.html` | [x] | `/siswa` | [x] DB | CRUD + template/impor Excel (`/api/students*`) |
| Kelola user | `users.html` | [x] | `/users` | [x] DB | CRUD (`/api/manage-users*`) |
| Top up | `topup.html` | [x] | `/topup` | [ ] LS | `app.js` + siswa lokal (perlu sinkron DB siswa) |
| Kasir POS | `pos.html` | [x] | `/pos` | [ ] LS + [x] API catat jual | Checkout & stok di `app.js`; sukses → `POST /api/sale-transactions` |
| Master kategori | `kategori.html` | [x] | `/kategori` | [x] DB | `/api/product-categories` |
| Kelola produk | `produk.html` | [x] | `/produk` | [x] DB | CRUD `/api/products*`; sumber modal opsional `financeEntryId` → `/api/finance-entries` |
| Keuangan | `keuangan.html` | [x] | `/keuangan` | [x] DB | Dana masuk + bukti + verifikasi (`/api/finance-entries*`); admin; kasir baca daftar untuk dropdown produk |
| Pembukuan | `pembukuan.html` | [x] | `/pembukuan` | [x] DB | Ringkasan `sale_transactions` + top up (`/api/pembukuan/*`); admin: blok **dana masuk** dari `finance_entries`; tidak memuat `app.js` |
| System log | `log.html` | [x] | `/log` | [ ] LS | |
| Tahun transaksi | _(redirect)_ | — | `/tahun` → `/pembukuan` | — | Pemilihan tahun di `pembukuan.html` |
| Biodata siswa | `biodata.html` | [x] | `/biodata` | [ ] LS | Bisa dialihkan ke API siswa |

---

## 3. Aset frontend bersama

| File | Dilayani lewat rute | Keterangan |
|------|---------------------|------------|
| `auth.js` | `/auth.js` | Sesi, login API, `ROLE_LABELS`, `MODULE_ACCESS` (termasuk modul `keuangan`), `requireModuleAccess` |
| `app.js` | `/app.js` | Data siswa lama (LS), produk, transaksi, topup, pembukuan, dll. |
| `header.js` | `/header.js` | Header modul |
| `header.css` | `/header.css` | Gaya header |

---

## 4. Blade & routing Laravel

| Item | Status | Keterangan |
|------|--------|------------|
| View Blade per halaman (`resources/views/*.blade.php`) | [x] | File `.html` di root sudah dihapus; isi di Blade |
| `welcome.blade.php` | [ ] opsional | Default Laravel; landing utama memakai `/` → login |

---

## 5. API backend (ringkas)

| Area | Base path | Status |
|------|-----------|--------|
| Login | `POST /api/login` | [x] |
| Siswa | `/api/students`, template, import | [x] |
| Kelola user | `/api/manage-users` | [x] |
| Pembukuan | `GET /api/pembukuan/years`, `GET /api/pembukuan/summary` (summary menyertakan `danaMasuk` untuk admin) | [x] |
| Keuangan | `GET/POST /api/finance-entries`, `POST .../verify`, `GET .../bukti` | [x] |
| Produk | `GET/POST/PUT/DELETE /api/products`, kategori `/api/product-categories` | [x] |
| Penjualan (sink ke pembukuan) | `POST /api/sale-transactions` | [x] |

Detail request/response: lihat [`Readme.md`](Readme.md).

---

## 6. Halaman / fitur yang belum punya file HTML khusus

_(Tambah baris di sini jika ada modul baru tanpa pasangan `.html`.)_

- Semua modul utama punya view di `resources/views/`.

---

*Terakhir diselaraskan dengan struktur repositori (file HTML di root + rute di `web.php`, termasuk Keuangan & integrasi produk/pembukuan).*
