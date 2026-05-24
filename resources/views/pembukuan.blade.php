<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembukuan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="./header.css" rel="stylesheet">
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
                                <th>UID</th>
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
                    const jenisLabel = row.jenis === "topup" ? "Top up saldo" : "Penjualan (POS)";
                    const extra = row.keterangan ? `<div class="small text-muted">${row.keterangan}</div>` : "";
                    const labaCell = row.jenis === "topup" ? "—" : formatRupiah(row.laba);
                    const saldoCell =
                        row.akumulasiSaldoSiswa === null || row.akumulasiSaldoSiswa === undefined
                            ? "—"
                            : formatRupiah(row.akumulasiSaldoSiswa);
                    return `<tr>
                    <td><code class="small">${row.kodeTransaksi || "-"}</code></td>
                    <td>${new Date(row.tanggal).toLocaleString("id-ID")}</td>
                    <td><span class="badge ${row.jenis === "topup" ? "text-bg-info" : "text-bg-success"}">${jenisLabel}</span></td>
                    <td>${row.uid}</td>
                    <td>${(row.namaSiswa || "-")}${extra}</td>
                    <td class="text-end">${formatRupiah(row.omzet)}</td>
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
                    tblDana.innerHTML = `<tr><td colspan="5" class="text-center text-secondary">Belum ada dana masuk pada tahun ${summary.year}. Tambah di <a href="./keuangan">Keuangan</a>.</td></tr>`;
                } else {
                    tblDana.innerHTML = rows
                        .map(
                            (r) => `<tr>
                        <td><code>${r.kodeReferensi}</code></td>
                        <td>${new Date(r.tanggal).toLocaleDateString("id-ID")}</td>
                        <td class="text-end">${formatRupiah(r.nominal)}</td>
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

        (async () => {
            try {
                await buildYearOptions();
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
