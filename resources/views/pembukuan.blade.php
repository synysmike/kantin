<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembukuan</title>
    @include('partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="./header.css" rel="stylesheet">
    <style>
        .report-kop {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding-bottom: 0.75rem;
            margin-bottom: 1rem;
            border-bottom: 3px double #1e293b;
        }
        .report-kop-emblem {
            flex: 0 0 auto;
            width: 64px;
            height: 64px;
            border: 2px solid #1e293b;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 700;
            text-align: center;
            line-height: 1.15;
            color: #1e293b;
            overflow: hidden;
            background: #fff;
        }
        .report-kop-emblem.has-custom-logo {
            border-radius: 50%;
            padding: 0.3rem;
            font-size: 0;
        }
        .report-kop-emblem .institution-logo-img {
            width: 100%;
            height: 100%;
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            object-position: center;
            display: block;
        }
        .report-kop-text {
            flex: 1;
            text-align: center;
            min-width: 0;
        }
        .report-kop-text .kop-line-1 {
            font-size: 0.8rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            margin: 0;
            color: #334155;
        }
        .report-kop-text .kop-line-2 {
            font-size: 1.15rem;
            font-weight: 700;
            margin: 0.15rem 0;
            text-transform: uppercase;
            color: #0f172a;
        }
        .report-kop-text .kop-line-3 {
            font-size: 0.78rem;
            margin: 0;
            color: #475569;
        }
        .report-kop-text .kop-line-4 {
            font-size: 0.72rem;
            margin: 0.15rem 0 0;
            color: #64748b;
        }
        .report-doc-meta {
            text-align: center;
            margin-bottom: 1.25rem;
        }
        .report-doc-meta h2 {
            font-size: 1.05rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            margin: 0 0 0.25rem;
        }
        .report-doc-meta .periode {
            margin: 0;
            color: #475569;
            font-size: 0.9rem;
        }
        .report-doc-meta .dicetak {
            margin: 0.35rem 0 0;
            font-size: 0.75rem;
            color: #94a3b8;
        }
        .report-sign-block {
            display: none;
        }
        @media print {
            body * { visibility: hidden; }
            #period-report-printable, #period-report-printable * { visibility: visible; }
            #period-report-card {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                box-shadow: none !important;
                border: none !important;
            }
            .no-print { display: none !important; }
            .report-kop { border-bottom-color: #000; }
            .report-sign-block { display: block !important; }
            @page { margin: 12mm 14mm; }
        }
    </style>
</head>
<body class="bg-light">
    <main class="container py-4">
        <div id="app-header"></div>

        <div id="wali-hint" class="alert alert-secondary small d-none" role="note">
            Anda melihat pembukuan penjualan POS saja (tanpa riwayat top up saldo).
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label for="book-year" class="form-label">Pilih Tahun</label>
                        <select id="book-year" class="form-select"></select>
                    </div>
                    <div class="col-md-6">
                        <button class="btn btn-primary w-100" id="btn-load-book">Tampilkan Pembukuan</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="card shadow-sm h-100 border-primary border-opacity-25">
                    <div class="card-body">
                        <h2 class="h5">Laporan mingguan</h2>
                        <p class="small text-secondary mb-3">Ringkasan POS (dan top up untuk admin) Senin–Minggu. Pilih tanggal di minggu yang diinginkan.</p>
                        <label for="report-week-date" class="form-label">Tanggal di minggu tersebut</label>
                        <input type="date" id="report-week-date" class="form-control mb-3">
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-primary" id="btn-report-week">Buat laporan minggu</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow-sm h-100 border-info border-opacity-25">
                    <div class="card-body">
                        <h2 class="h5">Laporan bulanan</h2>
                        <p class="small text-secondary mb-3">Ringkasan transaksi satu bulan kalender: omzet, modal, laba, dan rincian.</p>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="report-month-year" class="form-label">Tahun</label>
                                <select id="report-month-year" class="form-select"></select>
                            </div>
                            <div class="col-6">
                                <label for="report-month" class="form-label">Bulan</label>
                                <select id="report-month" class="form-select">
                                    <option value="1">Januari</option>
                                    <option value="2">Februari</option>
                                    <option value="3">Maret</option>
                                    <option value="4">April</option>
                                    <option value="5">Mei</option>
                                    <option value="6">Juni</option>
                                    <option value="7">Juli</option>
                                    <option value="8">Agustus</option>
                                    <option value="9">September</option>
                                    <option value="10">Oktober</option>
                                    <option value="11">November</option>
                                    <option value="12">Desember</option>
                                </select>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-info text-white" id="btn-report-month">Buat laporan bulan</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4 d-none" id="period-report-card">
            <div class="card-body" id="period-report-printable">
                <header class="report-kop" aria-label="Kop surat">
                    <div class="report-kop-emblem" aria-hidden="true"
                         data-institution-logo="kop"
                         data-logo-fallback="MIN 2"
                         data-logo-html-fallback="MIN<br>2">MIN<br>2</div>
                    <div class="report-kop-text">
                        <p class="kop-line-1">Kementerian Agama Republik Indonesia</p>
                        <p class="kop-line-2">Madrasah Ibtidaiyah Negeri 2 Bangkalan</p>
                        <p class="kop-line-3">Jl. Pendidikan, Bangkalan, Jawa Timur</p>
                        <p class="kop-line-4">Sistem Kantin Digital · Laporan Pembukuan</p>
                    </div>
                </header>

                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <div class="report-doc-meta flex-grow-1">
                        <h2 id="period-report-title">Laporan periode</h2>
                        <p class="periode" id="period-report-range"></p>
                        <p class="dicetak no-print" id="period-report-printed-at"></p>
                    </div>
                    <div class="d-flex flex-wrap gap-2 no-print">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-print-period">Cetak / PDF</button>
                        <button type="button" class="btn btn-outline-dark btn-sm" id="btn-close-period">Tutup</button>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6 col-md-3">
                        <div class="border rounded p-3 h-100">
                            <small class="text-secondary">Transaksi POS</small>
                            <div class="h5 mb-0" id="period-pos-tx">0</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="border rounded p-3 h-100">
                            <small class="text-secondary">Omzet POS</small>
                            <div class="h6 mb-0" id="period-pos-omzet">Rp0</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="border rounded p-3 h-100">
                            <small class="text-secondary">Modal POS</small>
                            <div class="h6 mb-0" id="period-pos-modal">Rp0</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="border rounded p-3 h-100 border-success">
                            <small class="text-secondary">Laba POS</small>
                            <div class="h6 mb-0 text-success" id="period-pos-laba">Rp0</div>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>NIS</th>
                                <th>Siswa / ket.</th>
                                <th class="text-end">Omzet</th>
                                <th class="text-end">Modal</th>
                                <th class="text-end">Laba</th>
                            </tr>
                        </thead>
                        <tbody id="period-report-table"></tbody>
                    </table>
                </div>
                <footer class="mt-4 pt-3 border-top small text-secondary report-sign-block">
                    <div class="row">
                        <div class="col-6">Dicetak: <span id="period-print-stamp"></span></div>
                        <div class="col-6 text-end">Mengetahui,<br><br><br><br>________________________</div>
                    </div>
                </footer>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6 col-lg-3">
                <div class="card shadow-sm border-success border-opacity-25 h-100">
                    <div class="card-body">
                        <small class="text-secondary">POS · Jumlah transaksi</small>
                        <div class="h4 mb-0" id="pos-tx-count">0</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card shadow-sm border-success border-opacity-25 h-100">
                    <div class="card-body">
                        <small class="text-secondary">POS · Total omzet</small>
                        <div class="h5 mb-0" id="pos-omzet">Rp0</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card shadow-sm border-success border-opacity-25 h-100">
                    <div class="card-body">
                        <small class="text-secondary">POS · Total modal</small>
                        <div class="h5 mb-0" id="pos-modal">Rp0</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card shadow-sm border-success border-opacity-25 h-100">
                    <div class="card-body">
                        <small class="text-secondary">POS · Total laba</small>
                        <div class="h5 mb-0" id="pos-laba">Rp0</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3 mb-4">
            <div class="col">
                <div class="card shadow-sm h-100"><div class="card-body"><small class="text-secondary">Total Transaksi</small><div class="h4 mb-0" id="sum-tx">0</div></div></div>
            </div>
            <div class="col">
                <div class="card shadow-sm h-100"><div class="card-body"><small class="text-secondary">Total Omzet</small><div class="h5 mb-0" id="sum-omzet">Rp0</div><div class="small text-muted mt-1">POS + top up</div></div></div>
            </div>
            <div class="col">
                <div class="card shadow-sm h-100"><div class="card-body"><small class="text-secondary">Total Modal</small><div class="h5 mb-0" id="sum-modal">Rp0</div><div class="small text-muted mt-1">Harga pokok POS</div></div></div>
            </div>
            <div class="col">
                <div class="card shadow-sm h-100 border-success border-opacity-25"><div class="card-body"><small class="text-secondary">Total Laba</small><div class="h5 mb-0 text-success" id="sum-laba">Rp0</div><div class="small text-muted mt-1">Margin POS saja</div></div></div>
            </div>
            <div class="col">
                <div class="card shadow-sm h-100 border-primary border-opacity-25"><div class="card-body"><small class="text-secondary" id="sum-saldo-label">Akumulasi saldo siswa</small><div class="h5 mb-0" id="sum-saldo-siswa">Rp0</div><div class="small text-muted mt-1" id="sum-saldo-hint">Total saldo di kartu (kini)</div></div></div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5 mb-3">Rincian transaksi <span class="text-secondary fw-normal fs-6">(sesuai tahun di atas)</span></h2>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Kode transaksi</th>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>NIS</th>
                                <th>Siswa</th>
                                <th class="text-end">Omzet</th>
                                <th class="text-end">Modal</th>
                                <th class="text-end">Laba</th>
                                <th class="text-end">Akum. saldo siswa</th>
                            </tr>
                        </thead>
                        <tbody id="book-table"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mt-4 d-none" id="card-dana-masuk">
            <div class="card-body">
                <h2 class="h5 mb-3">Dana masuk (modal) <span class="text-secondary fw-normal fs-6">dari menu Keuangan</span></h2>
                <p class="small text-secondary">Hanya admin: pencatatan dana dengan kode referensi, verifikasi, dan tautan ke produk.</p>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Tanggal</th>
                                <th class="text-end">Nominal</th>
                                <th class="text-end">Terpakai</th>
                                <th class="text-end">Sisa saldo</th>
                                <th>Sumber</th>
                                <th class="text-end">Produk terkait</th>
                            </tr>
                        </thead>
                        <tbody id="dana-masuk-table"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script src="./auth.js"></script>
    <script src="./header.js"></script>
    <script>
        requireModuleAccess("pembukuan");
        if (getSession()?.role === "wali") {
            document.getElementById("wali-hint").classList.remove("d-none");
        }
        renderAppHeader("app-header", {
            title: "Pembukuan",
            subtitle: "Pilih tahun — omzet/modal gabungan; laba = margin POS; saldo siswa terpisah",
            backHref: "./index"
        });

        const fetchOpts = { credentials: "same-origin" };

        function formatRupiah(value) {
            return `Rp${(value || 0).toLocaleString("id-ID")}`;
        }

        async function fetchPembukuanYears() {
            const response = await fetch("/api/pembukuan/years", fetchOpts);
            const result = await readApiJson(response);
            if (response.status === 401) {
                window.location.href = "./login";
                const err = new Error("unauthenticated");
                err.name = "AuthRedirect";
                throw err;
            }
            if (!response.ok || !result.ok) {
                throw new Error(result.message || "Gagal memuat daftar tahun.");
            }
            return result.data.years || [];
        }

        async function fetchPembukuanSummary(year) {
            const response = await fetch(`/api/pembukuan/summary?year=${encodeURIComponent(year)}`, fetchOpts);
            const result = await readApiJson(response);
            if (response.status === 401) {
                window.location.href = "./login";
                const err = new Error("unauthenticated");
                err.name = "AuthRedirect";
                throw err;
            }
            if (!response.ok || !result.ok) {
                throw new Error(result.message || "Gagal memuat ringkasan pembukuan.");
            }
            return result.data;
        }

        async function buildYearOptions() {
            let years;
            try {
                years = await fetchPembukuanYears();
            } catch (e) {
                if (e.name === "AuthRedirect") {
                    throw e;
                }
                console.warn(e);
                years = [new Date().getFullYear()];
            }
            if (!years.length) {
                years = [new Date().getFullYear()];
            }
            const select = document.getElementById("book-year");
            select.innerHTML = years.map((y) => `<option value="${y}">${y}</option>`).join("");
            select.value = String(Math.max(...years));
        }

        async function renderPembukuan() {
            const year = document.getElementById("book-year").value;
            let summary;
            try {
                summary = await fetchPembukuanSummary(year);
            } catch (e) {
                if (e.name === "AuthRedirect") {
                    return;
                }
                alert(e.message || "Gagal memuat pembukuan.");
                return;
            }

            document.getElementById("sum-tx").textContent = summary.totalTransaksi;
            document.getElementById("sum-omzet").textContent = formatRupiah(summary.totalOmzet);
            document.getElementById("sum-modal").textContent = formatRupiah(summary.totalModal);
            document.getElementById("sum-laba").textContent = formatRupiah(summary.totalLaba);
            document.getElementById("sum-saldo-siswa").textContent = formatRupiah(summary.totalAkumulasiSaldoSiswa ?? 0);
            const wali = getSession()?.role === "wali";
            document.getElementById("sum-saldo-label").textContent = wali ? "Saldo siswa (kini)" : "Akumulasi saldo siswa";
            document.getElementById("sum-saldo-hint").textContent = wali
                ? "Saldo kartu yang dipantau akun wali ini."
                : "Jumlah saldo di semua kartu siswa (posisi saat ini).";

            const pos = summary.ringkasanPos || { transaksi: 0, omzet: 0, modal: 0, laba: 0 };
            document.getElementById("pos-tx-count").textContent = String(pos.transaksi ?? 0);
            document.getElementById("pos-omzet").textContent = formatRupiah(pos.omzet ?? 0);
            document.getElementById("pos-modal").textContent = formatRupiah(pos.modal ?? 0);
            document.getElementById("pos-laba").textContent = formatRupiah(pos.laba ?? 0);

            const body = document.getElementById("book-table");
            if (!summary.rincian.length) {
                body.innerHTML = `<tr><td colspan="9" class="text-center text-secondary">Belum ada data pembukuan pada tahun ${summary.year}</td></tr>`;
            } else {
                body.innerHTML = summary.rincian.map((row) => {
                    let jenisLabel = "Penjualan (POS)";
                    let badge = "text-bg-success";
                    if (row.jenis === "topup") {
                        jenisLabel = "Top up saldo";
                        badge = "text-bg-info";
                    } else if (row.jenis === "modal") {
                        jenisLabel = "Modal produk";
                        badge = "text-bg-warning";
                    }
                    const extra = row.keterangan ? `<div class="small text-muted">${row.keterangan}</div>` : "";
                    const labaCell = row.jenis === "topup" || row.jenis === "modal" ? "—" : formatRupiah(row.laba);
                    const omzetCell = row.jenis === "modal" ? "—" : formatRupiah(row.omzet);
                    const nisCell = row.jenis === "modal" ? "—" : `<code>${row.nis || row.uid || "-"}</code>`;
                    const saldoCell =
                        row.akumulasiSaldoSiswa === null || row.akumulasiSaldoSiswa === undefined
                            ? "—"
                            : formatRupiah(row.akumulasiSaldoSiswa);
                    return `<tr>
                    <td><code class="small">${row.kodeTransaksi || "-"}</code></td>
                    <td>${new Date(row.tanggal).toLocaleString("id-ID")}</td>
                    <td><span class="badge ${badge}">${jenisLabel}</span></td>
                    <td>${nisCell}</td>
                    <td>${(row.namaSiswa || "-")}${extra}</td>
                    <td class="text-end">${omzetCell}</td>
                    <td class="text-end">${formatRupiah(row.modal)}</td>
                    <td class="text-end">${labaCell}</td>
                    <td class="text-end">${saldoCell}</td>
                </tr>`;
                }).join("");
            }

            const cardDana = document.getElementById("card-dana-masuk");
            const tblDana = document.getElementById("dana-masuk-table");
            const adm = getSession()?.role === "admin";
            if (adm) {
                cardDana.classList.remove("d-none");
                const rows = summary.danaMasuk || [];
                if (!rows.length) {
                    tblDana.innerHTML = `<tr><td colspan="7" class="text-center text-secondary">Belum ada dana masuk pada tahun ${summary.year}. Tambah di <a href="./keuangan">Keuangan</a>.</td></tr>`;
                } else {
                    tblDana.innerHTML = rows
                        .map(
                            (r) => `<tr>
                        <td><code>${r.kodeReferensi}</code></td>
                        <td>${new Date(r.tanggal).toLocaleDateString("id-ID")}</td>
                        <td class="text-end">${formatRupiah(r.nominal)}</td>
                        <td class="text-end text-danger">${formatRupiah(r.totalTerpakai ?? 0)}</td>
                        <td class="text-end ${((r.sisaSaldo ?? 0) < 0) ? "text-danger" : "text-success"}"><strong>${formatRupiah(r.sisaSaldo ?? r.nominal)}</strong></td>
                        <td>${r.sumberDana}</td>
                        <td class="text-end">${r.produkTerkait ?? 0}</td>
                    </tr>`
                        )
                        .join("");
                }
            } else {
                cardDana.classList.add("d-none");
            }
        }

        document.getElementById("book-year").addEventListener("change", () => {
            renderPembukuan();
        });

        document.getElementById("btn-load-book").addEventListener("click", () => {
            renderPembukuan();
        });

        function todayInputValue() {
            const d = new Date();
            const m = String(d.getMonth() + 1).padStart(2, "0");
            const day = String(d.getDate()).padStart(2, "0");
            return `${d.getFullYear()}-${m}-${day}`;
        }

        function fillMonthReportSelectors(years) {
            const yearSel = document.getElementById("report-month-year");
            const list = years?.length ? years : [new Date().getFullYear()];
            yearSel.innerHTML = list.map((y) => `<option value="${y}">${y}</option>`).join("");
            const now = new Date();
            yearSel.value = String(list.includes(now.getFullYear()) ? now.getFullYear() : Math.max(...list));
            document.getElementById("report-month").value = String(now.getMonth() + 1);
            document.getElementById("report-week-date").value = todayInputValue();
        }

        async function fetchPeriodReport(params) {
            const qs = new URLSearchParams(params).toString();
            const response = await fetch(`/api/pembukuan/period?${qs}`, fetchOpts);
            const result = await readApiJson(response);
            if (response.status === 401) {
                window.location.href = "./login";
                const err = new Error("unauthenticated");
                err.name = "AuthRedirect";
                throw err;
            }
            if (!response.ok || !result.ok) {
                throw new Error(result.message || "Gagal memuat laporan periode.");
            }
            return result.data;
        }

        let lastPeriodReport = null;

        function escapeHtml(value) {
            return String(value ?? "")
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;");
        }

        function renderPeriodReport(data) {
            lastPeriodReport = data;
            const card = document.getElementById("period-report-card");
            card.classList.remove("d-none");
            const title = data.type === "week" ? "Laporan mingguan" : "Laporan bulanan";
            document.getElementById("period-report-title").textContent = title;
            document.getElementById("period-report-range").textContent = data.label || "";
            const printed = new Date().toLocaleString("id-ID", { dateStyle: "long", timeStyle: "short" });
            document.getElementById("period-report-printed-at").textContent = `Siap dicetak · ${printed}`;
            document.getElementById("period-print-stamp").textContent = printed;

            const pos = data.ringkasanPos || {};
            document.getElementById("period-pos-tx").textContent = String(pos.transaksi ?? 0);
            document.getElementById("period-pos-omzet").textContent = formatRupiah(pos.omzet ?? 0);
            document.getElementById("period-pos-modal").textContent = formatRupiah(pos.modal ?? 0);
            document.getElementById("period-pos-laba").textContent = formatRupiah(pos.laba ?? 0);

            const body = document.getElementById("period-report-table");
            const rows = data.rincian || [];
            if (!rows.length) {
                body.innerHTML = `<tr><td colspan="8" class="text-center text-secondary">Tidak ada transaksi pada periode ini.</td></tr>`;
            } else {
                body.innerHTML = rows
                    .map((row) => {
                        const isTopup = row.jenis === "topup";
                        const jenisLabel = isTopup ? "Top up saldo" : "Penjualan (POS)";
                        const badge = isTopup ? "text-bg-info" : "text-bg-success";
                        const extra = row.keterangan ? `<div class="small text-muted">${escapeHtml(row.keterangan)}</div>` : "";
                        return `<tr>
                            <td><code class="small">${escapeHtml(row.kodeTransaksi || "-")}</code></td>
                            <td>${new Date(row.tanggal).toLocaleString("id-ID")}</td>
                            <td><span class="badge ${badge}">${jenisLabel}</span></td>
                            <td><code>${escapeHtml(row.nis || row.uid || "-")}</code></td>
                            <td>${escapeHtml(row.namaSiswa || "-")}${extra}</td>
                            <td class="text-end">${formatRupiah(row.omzet)}</td>
                            <td class="text-end">${isTopup ? "—" : formatRupiah(row.modal)}</td>
                            <td class="text-end">${isTopup ? "—" : formatRupiah(row.laba)}</td>
                        </tr>`;
                    })
                    .join("");
            }

            card.scrollIntoView({ behavior: "smooth", block: "start" });
        }

        function printPeriodReportPdf() {
            if (!lastPeriodReport) {
                alert("Buat laporan terlebih dahulu.");
                return;
            }
            const data = lastPeriodReport;
            const title = data.type === "week" ? "LAPORAN PEMBUKUAN MINGGUAN" : "LAPORAN PEMBUKUAN BULANAN";
            const printed = new Date().toLocaleString("id-ID", { dateStyle: "long", timeStyle: "short" });
            const pos = data.ringkasanPos || {};
            const rows = data.rincian || [];
            const rowHtml = rows.length
                ? rows
                      .map((row) => {
                          const isTopup = row.jenis === "topup";
                          return `<tr>
                <td>${escapeHtml(row.kodeTransaksi || "-")}</td>
                <td>${escapeHtml(new Date(row.tanggal).toLocaleString("id-ID"))}</td>
                <td>${isTopup ? "Top up" : "POS"}</td>
                <td>${escapeHtml(row.nis || row.uid || "-")}</td>
                <td>${escapeHtml(row.namaSiswa || "-")}${row.keterangan ? `<div class="muted">${escapeHtml(row.keterangan)}</div>` : ""}</td>
                <td class="r">${formatRupiah(row.omzet)}</td>
                <td class="r">${isTopup ? "—" : formatRupiah(row.modal)}</td>
                <td class="r">${isTopup ? "—" : formatRupiah(row.laba)}</td>
              </tr>`;
                      })
                      .join("")
                : `<tr><td colspan="8" class="c">Tidak ada transaksi pada periode ini.</td></tr>`;

            (async () => {
            const logoDataUrl =
                typeof getInstitutionLogoDataUrl === "function" ? await getInstitutionLogoDataUrl() : null;
            const emblemHtml = logoDataUrl
                ? `<img src="${logoDataUrl}" alt="Logo" style="width:100%;height:100%;object-fit:contain;object-position:center;display:block;">`
                : "MIN<br>2";

            const html = `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>${escapeHtml(title)}</title>
  <style>
    * { box-sizing: border-box; }
    body { font-family: "Times New Roman", Times, serif; color: #111; margin: 0; padding: 12mm 14mm; font-size: 11pt; }
    .kop { display: flex; align-items: center; gap: 14px; padding-bottom: 10px; border-bottom: 3px double #000; margin-bottom: 14px; }
    .emblem { width: 72px; height: 72px; border: 2px solid #000; border-radius: 50%; display: flex; align-items: center; justify-content: center; text-align: center; font-size: 11px; font-weight: 700; line-height: 1.15; flex: 0 0 auto; overflow: hidden; background: #fff; padding: 4px; box-sizing: border-box; }
    .kop-text { flex: 1; text-align: center; }
    .kop-text .l1 { margin: 0; font-size: 11pt; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
    .kop-text .l2 { margin: 2px 0; font-size: 16pt; font-weight: 700; text-transform: uppercase; }
    .kop-text .l3, .kop-text .l4 { margin: 1px 0; font-size: 9.5pt; }
    .doc-title { text-align: center; margin: 0 0 4px; font-size: 13pt; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; }
    .doc-sub { text-align: center; margin: 0 0 14px; font-size: 10.5pt; }
    .cards { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
    .cards td { border: 1px solid #333; padding: 8px 10px; width: 25%; vertical-align: top; }
    .cards small { display: block; color: #444; font-size: 8.5pt; margin-bottom: 2px; }
    .cards strong { font-size: 12pt; }
    table.data { width: 100%; border-collapse: collapse; font-size: 9.5pt; }
    table.data th, table.data td { border: 1px solid #333; padding: 5px 6px; vertical-align: top; }
    table.data th { background: #f3f3f3; text-align: left; }
    .r { text-align: right; white-space: nowrap; }
    .c { text-align: center; }
    .muted { color: #555; font-size: 8.5pt; }
    .sign { margin-top: 28px; display: flex; justify-content: space-between; font-size: 10pt; }
    .sign .box { width: 42%; }
    .sign .space { height: 64px; }
    @page { size: A4; margin: 12mm; }
  </style>
</head>
<body>
  <header class="kop">
    <div class="emblem">${emblemHtml}</div>
    <div class="kop-text">
      <p class="l1">Kementerian Agama Republik Indonesia</p>
      <p class="l2">Madrasah Ibtidaiyah Negeri 2 Bangkalan</p>
      <p class="l3">Jl. Pendidikan, Bangkalan, Jawa Timur</p>
      <p class="l4">Sistem Kantin Digital</p>
    </div>
  </header>
  <h1 class="doc-title">${escapeHtml(title)}</h1>
  <p class="doc-sub">${escapeHtml(data.label || "")}</p>
  <table class="cards">
    <tr>
      <td><small>Transaksi POS</small><strong>${pos.transaksi ?? 0}</strong></td>
      <td><small>Omzet POS</small><strong>${formatRupiah(pos.omzet ?? 0)}</strong></td>
      <td><small>Modal POS</small><strong>${formatRupiah(pos.modal ?? 0)}</strong></td>
      <td><small>Laba POS</small><strong>${formatRupiah(pos.laba ?? 0)}</strong></td>
    </tr>
  </table>
  <table class="data">
    <thead>
      <tr>
        <th>Kode</th><th>Tanggal</th><th>Jenis</th><th>NIS</th>
        <th>Siswa / ket.</th><th class="r">Omzet</th><th class="r">Modal</th><th class="r">Laba</th>
      </tr>
    </thead>
    <tbody>${rowHtml}</tbody>
  </table>
  <div class="sign">
    <div class="box">Dicetak:<br>${escapeHtml(printed)}</div>
    <div class="box" style="text-align:center">Mengetahui,<div class="space"></div>________________________</div>
  </div>
  <script>
    window.onload = function () {
      window.focus();
      window.print();
    };
  <\/script>
</body>
</html>`;

            const win = window.open("", "_blank", "noopener,noreferrer,width=900,height=700");
            if (!win) {
                alert("Popup diblokir. Izinkan popup lalu coba lagi, atau gunakan cetak halaman (Ctrl+P).");
                window.print();
                return;
            }
            win.document.open();
            win.document.write(html);
            win.document.close();
            })();
        }

        document.getElementById("btn-report-week").addEventListener("click", async () => {
            const date = document.getElementById("report-week-date").value;
            if (!date) {
                alert("Pilih tanggal terlebih dahulu.");
                return;
            }
            try {
                const data = await fetchPeriodReport({ type: "week", date });
                renderPeriodReport(data);
            } catch (e) {
                if (e.name === "AuthRedirect") return;
                alert(e.message || "Gagal membuat laporan minggu.");
            }
        });

        document.getElementById("btn-report-month").addEventListener("click", async () => {
            const year = document.getElementById("report-month-year").value;
            const month = document.getElementById("report-month").value;
            try {
                const data = await fetchPeriodReport({ type: "month", year, month });
                renderPeriodReport(data);
            } catch (e) {
                if (e.name === "AuthRedirect") return;
                alert(e.message || "Gagal membuat laporan bulan.");
            }
        });

        document.getElementById("btn-print-period").addEventListener("click", () => {
            printPeriodReportPdf();
        });

        document.getElementById("btn-close-period").addEventListener("click", () => {
            document.getElementById("period-report-card").classList.add("d-none");
        });

        (async () => {
            try {
                await buildYearOptions();
                const years = [...document.getElementById("book-year").options].map((o) => Number(o.value));
                fillMonthReportSelectors(years);
                await renderPembukuan();
            } catch (e) {
                if (e.name === "AuthRedirect") {
                    return;
                }
                alert(e.message || "Gagal memuat pembukuan.");
            }
        })();
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
