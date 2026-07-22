<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Belanja</title>
    @include('partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="./header.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-4">
        <div id="app-header"></div>
        <div id="wali-hint" class="alert alert-secondary small d-none" role="note">
            Menampilkan transaksi belanja kantin untuk siswa yang tertaut pada akun wali Anda.
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label for="shop-year" class="form-label">Pilih Tahun</label>
                        <select id="shop-year" class="form-select"></select>
                    </div>
                    <div class="col-md-6">
                        <button class="btn btn-primary w-100" id="btn-load-shop" type="button">Tampilkan Riwayat</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <small class="text-secondary">Total transaksi</small>
                        <div class="h4 mb-0" id="sum-tx">0</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <small class="text-secondary">Total belanja</small>
                        <div class="h5 mb-0" id="sum-nominal">Rp0</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <small class="text-secondary">Siswa</small>
                        <div class="h6 mb-0" id="sum-siswa">—</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5 mb-3">Daftar belanja</h2>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Kode transaksi</th>
                                <th>Tanggal</th>
                                <th>NIS</th>
                                <th class="text-end">Item</th>
                                <th class="text-end">Nominal</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="shop-table"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <div class="modal fade" id="detailBelanjaModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5">Detail Belanja</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <dl class="row small mb-3" id="detail-meta"></dl>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th class="text-end">Qty</th>
                                    <th class="text-end">Harga</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody id="detail-items-table">
                                <tr>
                                    <td colspan="4" class="text-center text-secondary">Memuat…</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="table-light fw-semibold">
                                    <td colspan="3" class="text-end">Total</td>
                                    <td class="text-end" id="detail-total">Rp0</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="./auth.js"></script>
    <script src="./header.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let session = null;
        (async () => {
        session = await requireModuleAccessAsync("riwayatBelanja");
        if (!session) {
            return;
        }
        if (session?.role === "wali") {
            document.getElementById("wali-hint").classList.remove("d-none");
        }
        renderAppHeader("app-header", {
            title: "Riwayat Belanja",
            subtitle: "Transaksi POS siswa yang tertaut pada akun wali",
            backHref: "./index"
        });

        function formatRupiah(value) {
            return `Rp${(value || 0).toLocaleString("id-ID")}`;
        }

        function apiFetch(url, options = {}) {
            return fetch(url, typeof kantinFetchOpts === "function" ? kantinFetchOpts(options) : { credentials: "same-origin", ...options });
        }

        async function fetchRiwayat(year) {
            if (typeof ensureApiToken === "function") {
                await ensureApiToken();
            }
            const response = await apiFetch(`/api/sale-transactions?year=${encodeURIComponent(year)}`);
            if (response.status === 401) {
                redirectToLogin();
                throw new Error("Sesi habis. Silakan login ulang.");
            }
            const result = await response.json();
            if (response.status === 403) {
                throw new Error(
                    formatApiErrorMessage(
                        result,
                        "Akses ditolak. Logout lalu login ulang sebagai wali murid, atau hubungi admin untuk izin riwayat belanja."
                    )
                );
            }
            if (!response.ok || !result.ok) {
                throw new Error(formatApiErrorMessage(result, "Gagal memuat riwayat belanja."));
            }
            return result.data;
        }

        const detailModal = new bootstrap.Modal(document.getElementById("detailBelanjaModal"));

        function renderTable(data) {
            const body = document.getElementById("shop-table");
            const rows = data.transaksi || [];
            document.getElementById("sum-tx").textContent = String(data.totalTransaksi ?? 0);
            document.getElementById("sum-nominal").textContent = formatRupiah(data.totalNominal ?? 0);
            const first = rows[0];
            const linkedUid = getSession()?.studentUid || "";
            document.getElementById("sum-siswa").textContent = first
                ? `${first.namaSiswa || "-"} (${first.nis || first.uid || "-"})`
                : (linkedUid || "—");

            if (!rows.length) {
                body.innerHTML = `<tr><td colspan="6" class="text-center text-secondary">Belum ada belanja pada tahun ${data.year}</td></tr>`;
                return;
            }

            body.innerHTML = rows
                .map(
                    (r) => `<tr>
                    <td><code class="small">${r.kodeTransaksi || "-"}</code></td>
                    <td>${new Date(r.tanggal).toLocaleString("id-ID")}</td>
                    <td><code>${r.nis || r.uid || "-"}</code></td>
                    <td class="text-end">${r.itemCount ?? 0}</td>
                    <td class="text-end">${formatRupiah(r.nominal)}</td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-outline-primary" data-action="detail" data-id="${r.id}">Detail</button>
                    </td>
                </tr>`
                )
                .join("");
        }

        function fillDetailModal(detail) {
            document.getElementById("detail-meta").innerHTML = `
                <dt class="col-sm-4 text-secondary">Kode transaksi</dt>
                <dd class="col-sm-8"><code>${detail.kodeTransaksi || "-"}</code></dd>
                <dt class="col-sm-4 text-secondary">Waktu</dt>
                <dd class="col-sm-8">${new Date(detail.tanggal).toLocaleString("id-ID")}</dd>
                <dt class="col-sm-4 text-secondary">Siswa</dt>
                <dd class="col-sm-8">${detail.namaSiswa || "-"} (<code>${detail.nis || detail.uid || "-"}</code>)</dd>
            `;
            const itemsBody = document.getElementById("detail-items-table");
            const items = detail.items || [];
            if (!items.length) {
                itemsBody.innerHTML = `<tr><td colspan="4" class="text-center text-secondary">Tidak ada rincian item.</td></tr>`;
            } else {
                itemsBody.innerHTML = items
                    .map(
                        (row) => `<tr>
                        <td>${row.nama || "-"}</td>
                        <td class="text-end">${row.qty ?? 1}</td>
                        <td class="text-end">${formatRupiah(row.harga)}</td>
                        <td class="text-end">${formatRupiah(row.subtotal ?? (row.harga || 0) * (row.qty || 1))}</td>
                    </tr>`
                    )
                    .join("");
            }
            document.getElementById("detail-total").textContent = formatRupiah(detail.nominal ?? 0);
        }

        async function openDetailBelanja(id) {
            const itemsBody = document.getElementById("detail-items-table");
            document.getElementById("detail-meta").innerHTML = "";
            itemsBody.innerHTML = `<tr><td colspan="4" class="text-center text-secondary">Memuat…</td></tr>`;
            document.getElementById("detail-total").textContent = "—";
            detailModal.show();

            try {
                const response = await apiFetch(`/api/sale-transactions/${encodeURIComponent(id)}`);
                const result = await response.json();
                if (response.status === 401) {
                    redirectToLogin();
                    return;
                }
                if (!response.ok || !result.ok) {
                    throw new Error(formatApiErrorMessage(result, "Gagal memuat detail belanja."));
                }
                fillDetailModal(result.data);
            } catch (e) {
                itemsBody.innerHTML = `<tr><td colspan="4" class="text-center text-danger">${e.message || "Gagal memuat."}</td></tr>`;
            }
        }

        function buildYearOptions(years, selectedYear) {
            if (!years.length) {
                years = [new Date().getFullYear()];
            }
            const select = document.getElementById("shop-year");
            select.innerHTML = years.map((y) => `<option value="${y}">${y}</option>`).join("");
            select.value = String(selectedYear || Math.max(...years));
        }

        async function renderRiwayat() {
            const year = document.getElementById("shop-year").value || new Date().getFullYear();
            const body = document.getElementById("shop-table");
            body.innerHTML = `<tr><td colspan="6" class="text-center text-secondary">Memuat…</td></tr>`;
            try {
                const data = await fetchRiwayat(year);
                buildYearOptions(data.years || [year], data.year);
                renderTable(data);
            } catch (e) {
                body.innerHTML = `<tr><td colspan="6" class="text-center text-danger">${e.message || "Gagal memuat."}</td></tr>`;
            }
        }

        document.getElementById("shop-table").addEventListener("click", (event) => {
            const btn = event.target.closest("button[data-action=\"detail\"]");
            if (!btn || !btn.dataset.id) {
                return;
            }
            openDetailBelanja(btn.dataset.id);
        });

        document.getElementById("shop-year").addEventListener("change", renderRiwayat);
        document.getElementById("btn-load-shop").addEventListener("click", renderRiwayat);

        buildYearOptions([new Date().getFullYear()], new Date().getFullYear());
        await renderRiwayat();
        })();
    </script>
</body>
</html>
