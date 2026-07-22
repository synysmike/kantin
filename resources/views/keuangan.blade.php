<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keuangan</title>
    @include('partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="./header.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-4">
        <div id="app-header"></div>
        <div class="alert alert-info small" role="alert">
            Catat <strong>dana masuk</strong> beserta sumber, metode, referensi bank, dan unggah bukti (gambar/PDF).
            <strong>Konfirmasi nominal</strong> wajib sama untuk mengurangi kesalahan input. Setiap entri mendapat <strong>kode referensi</strong> unik, IP pencatat, dan hash berkas bukti (SHA-256).
            Admin lain dapat menekan <strong>Verifikasi</strong> sebagai langkah kedua. Di <strong>Kelola Produk</strong>, pilih entri keuangan sebagai sumber modal stok.
        </div>
        <div class="d-flex flex-wrap gap-2 mb-4">
            <button class="btn btn-primary" id="btn-add-finance" type="button">Catat Dana Masuk</button>
            <a class="btn btn-outline-secondary" href="./produk">Kelola Produk</a>
            <a class="btn btn-outline-secondary" href="./pembukuan">Pembukuan</a>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-body row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="filter-year" class="form-label">Filter tahun</label>
                    <select id="filter-year" class="form-select"></select>
                </div>
                <div class="col-md-4">
                    <button class="btn btn-outline-primary w-100" id="btn-apply-filter" type="button">Terapkan</button>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Tanggal</th>
                                <th class="text-end">Nominal</th>
                                <th>Sumber</th>
                                <th>Metode / Ref.</th>
                                <th>Bukti</th>
                                <th>Verifikasi</th>
                                <th>Produk</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="finance-table"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <div class="modal fade" id="financeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5">Catat Dana Masuk</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="fin-nominal" class="form-label">Nominal (Rp)</label>
                            <input type="number" id="fin-nominal" class="form-control" min="1" step="1">
                        </div>
                        <div class="col-md-6">
                            <label for="fin-konfirmasi" class="form-label">Ulangi nominal (konfirmasi)</label>
                            <input type="number" id="fin-konfirmasi" class="form-control" min="1" step="1">
                        </div>
                        <div class="col-md-6">
                            <label for="fin-tanggal" class="form-label">Tanggal transaksi</label>
                            <input type="date" id="fin-tanggal" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label for="fin-sumber" class="form-label">Sumber dana</label>
                            <input type="text" id="fin-sumber" class="form-control" maxlength="255" placeholder="Mis. Kas yayasan, orang tua, donasi">
                        </div>
                        <div class="col-md-6">
                            <label for="fin-metode" class="form-label">Metode setor</label>
                            <input type="text" id="fin-metode" class="form-control" maxlength="64" placeholder="Transfer / tunai / e-wallet">
                        </div>
                        <div class="col-md-6">
                            <label for="fin-pengirim" class="form-label">Nama pengirim / rekening</label>
                            <input type="text" id="fin-pengirim" class="form-control" maxlength="191">
                        </div>
                        <div class="col-md-6">
                            <label for="fin-refbank" class="form-label">No. referensi bank / mutasi</label>
                            <input type="text" id="fin-refbank" class="form-control" maxlength="191">
                        </div>
                        <div class="col-12">
                            <label for="fin-keterangan" class="form-label">Keterangan</label>
                            <textarea id="fin-keterangan" class="form-control" rows="2" maxlength="2000"></textarea>
                        </div>
                        <div class="col-12">
                            <label for="fin-catatan" class="form-label">Catatan keamanan / audit (internal)</label>
                            <textarea id="fin-catatan" class="form-control" rows="2" maxlength="2000" placeholder="Mis. cocokkan dengan slip bank fisik no. ..."></textarea>
                        </div>
                        <div class="col-12">
                            <label for="fin-bukti" class="form-label">Bukti transaksi (JPG, PNG, WebP, PDF — maks. 5 MB)</label>
                            <input type="file" id="fin-bukti" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Batal</button>
                    <button class="btn btn-primary" id="btn-save-finance" type="button">Simpan</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="financeDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="finance-detail-title">Detail Sumber Dana</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="finance-detail-summary" class="mb-3"></div>
                    <h3 class="h6">Riwayat penggunaan (produk terkait)</h3>
                    <p class="small text-secondary mb-2">
                        Nilai pakai = harga beli × (stok saat ini + qty terjual POS). Kolom <strong>Sisa saldo</strong> menunjukkan sisa dana sumber setelah baris tersebut.
                    </p>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Produk</th>
                                    <th class="text-end">Stok</th>
                                    <th class="text-end">Terjual</th>
                                    <th class="text-end">Nominal pakai</th>
                                    <th class="text-end">Sisa saldo</th>
                                </tr>
                            </thead>
                            <tbody id="finance-detail-usage"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer flex-wrap justify-content-between">
                    <div id="finance-detail-totals" class="text-start small"></div>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="./auth.js"></script>
    <script src="./header.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        requireModuleAccess("keuangan");
        renderAppHeader("app-header", {
            title: "Keuangan",
            subtitle: "Dana masuk, bukti, verifikasi — terhubung produk & pembukuan",
            backHref: "./index"
        });

        const fetchOpts = () => (typeof kantinFetchOpts === "function" ? kantinFetchOpts() : { credentials: "same-origin" });
        let entriesCache = [];
        const financeModal = new bootstrap.Modal(document.getElementById("financeModal"));
        const financeDetailModal = new bootstrap.Modal(document.getElementById("financeDetailModal"));

        function escapeHtml(value) {
            return String(value ?? "")
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;");
        }

        function formatRupiah(value) {
            return `Rp${(value || 0).toLocaleString("id-ID")}`;
        }

        async function fetchEntries(year) {
            const q = year ? `?year=${encodeURIComponent(year)}` : "";
            const response = await fetch(`/api/finance-entries${q}`, fetchOpts());
            const result = await readApiJson(response);
            if (response.status === 401) {
                window.location.href = "./login";
                throw new Error("unauth");
            }
            if (!response.ok || !result.ok) {
                throw new Error(result.message || "Gagal memuat data.");
            }
            entriesCache = result.data || [];
            return entriesCache;
        }

        function renderTable() {
            const body = document.getElementById("finance-table");
            if (!entriesCache.length) {
                body.innerHTML = `<tr><td colspan="9" class="text-center text-secondary">Belum ada pencatatan.</td></tr>`;
                return;
            }
            body.innerHTML = entriesCache
                .map((row) => {
                    const verified = row.verifiedAt
                        ? `<span class="badge text-bg-success">Sudah</span><div class="small text-muted">${row.verifiedByNama || ""}</div>`
                        : `<span class="badge text-bg-warning text-dark">Belum</span>`;
                    const bukti = row.hasBukti
                        ? `<button type="button" class="btn btn-sm btn-outline-secondary" data-action="bukti" data-id="${row.id}">Unduh</button><div class="small text-muted text-truncate" style="max-width:8rem" title="${row.buktiSha256 || ""}">${(row.buktiSha256 || "").slice(0, 12)}…</div>`
                        : `<span class="text-secondary">—</span>`;
                    const ref = [row.metodeSetor, row.noReferensiBank].filter(Boolean).join(" · ") || "—";
                    return `<tr>
                        <td><code class="small">${row.kodeReferensi}</code></td>
                        <td>${row.tanggalTransaksi}</td>
                        <td class="text-end">${formatRupiah(row.nominal)}</td>
                        <td>${row.sumberDana}</td>
                        <td class="small">${ref}</td>
                        <td>${bukti}</td>
                        <td>${verified}</td>
                        <td>${row.produkTerkait ?? 0}</td>
                        <td class="text-end">
                            <div class="d-flex flex-wrap gap-1 justify-content-end">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-action="detail" data-id="${row.id}">Detail</button>
                                ${row.verifiedAt ? "" : `<button type="button" class="btn btn-sm btn-primary" data-action="verify" data-id="${row.id}">Verifikasi</button>`}
                            </div>
                        </td>
                    </tr>`;
                })
                .join("");
        }

        function clearForm() {
            document.getElementById("fin-nominal").value = "";
            document.getElementById("fin-konfirmasi").value = "";
            document.getElementById("fin-tanggal").value = new Date().toISOString().slice(0, 10);
            document.getElementById("fin-sumber").value = "";
            document.getElementById("fin-metode").value = "";
            document.getElementById("fin-pengirim").value = "";
            document.getElementById("fin-refbank").value = "";
            document.getElementById("fin-keterangan").value = "";
            document.getElementById("fin-catatan").value = "";
            document.getElementById("fin-bukti").value = "";
        }

        document.getElementById("btn-add-finance").addEventListener("click", () => {
            clearForm();
            financeModal.show();
        });

        async function openFinanceDetail(id) {
            const summaryEl = document.getElementById("finance-detail-summary");
            const usageEl = document.getElementById("finance-detail-usage");
            const totalsEl = document.getElementById("finance-detail-totals");
            summaryEl.innerHTML = `<div class="text-secondary">Memuat…</div>`;
            usageEl.innerHTML = "";
            totalsEl.innerHTML = "";
            financeDetailModal.show();

            try {
                const response = await fetch(`/api/finance-entries/${encodeURIComponent(id)}`, fetchOpts());
                const result = await readApiJson(response);
                if (response.status === 401) {
                    window.location.href = "./login";
                    return;
                }
                if (!response.ok || !result.ok) {
                    throw new Error(result.message || "Gagal memuat detail.");
                }

                const { entry, penggunaan, totalTerpakai, sisaSaldo } = result.data;
                document.getElementById("finance-detail-title").textContent = `Detail · ${entry.kodeReferensi}`;

                summaryEl.innerHTML = `
                    <div class="row g-2 small">
                        <div class="col-sm-6"><span class="text-secondary">Kode:</span> <code>${escapeHtml(entry.kodeReferensi)}</code></div>
                        <div class="col-sm-6"><span class="text-secondary">Tanggal:</span> ${escapeHtml(entry.tanggalTransaksi)}</div>
                        <div class="col-sm-6"><span class="text-secondary">Sumber dana:</span> ${escapeHtml(entry.sumberDana)}</div>
                        <div class="col-sm-6"><span class="text-secondary">Nominal masuk:</span> <strong>${formatRupiah(entry.nominal)}</strong></div>
                        <div class="col-12"><span class="text-secondary">Keterangan:</span> ${escapeHtml(entry.keterangan || "—")}</div>
                    </div>`;

                if (!penggunaan || !penggunaan.length) {
                    usageEl.innerHTML = `<tr><td colspan="6" class="text-center text-secondary">Belum ada produk yang memakai sumber dana ini.</td></tr>`;
                } else {
                    usageEl.innerHTML = penggunaan
                        .map((row) => {
                            const sisaClass = row.sisaSaldo < 0 ? "text-danger" : "";
                            const produkLabel = [row.nama, row.noFaktur ? `Faktur ${row.noFaktur}` : "", row.kategori ? `Kat. ${row.kategori}` : ""]
                                .filter(Boolean)
                                .join(" · ");
                            return `<tr>
                                <td>${escapeHtml(row.tanggal || "—")}</td>
                                <td>
                                    <div>${escapeHtml(row.nama)}</div>
                                    <div class="small text-muted">${escapeHtml(produkLabel !== row.nama ? produkLabel.replace(row.nama + " · ", "") : row.productId || "")}</div>
                                </td>
                                <td class="text-end">${row.stok}</td>
                                <td class="text-end">${row.qtyTerjual}</td>
                                <td class="text-end">${formatRupiah(row.nominalPakai)}</td>
                                <td class="text-end ${sisaClass}"><strong>${formatRupiah(row.sisaSaldo)}</strong></td>
                            </tr>`;
                        })
                        .join("");
                }

                const sisaClass = sisaSaldo < 0 ? "text-danger" : "text-success";
                totalsEl.innerHTML = `
                    <div><span class="text-secondary">Total terpakai:</span> <strong>${formatRupiah(totalTerpakai)}</strong></div>
                    <div><span class="text-secondary">Sisa saldo sumber dana:</span> <strong class="${sisaClass}">${formatRupiah(sisaSaldo)}</strong></div>`;
            } catch (e) {
                summaryEl.innerHTML = `<div class="alert alert-danger mb-0">${escapeHtml(e.message || "Gagal memuat.")}</div>`;
            }
        }

        document.getElementById("btn-save-finance").addEventListener("click", async () => {
            const nominal = parseInt(document.getElementById("fin-nominal").value, 10);
            const konf = parseInt(document.getElementById("fin-konfirmasi").value, 10);
            if (!nominal || nominal !== konf) {
                alert("Nominal dan konfirmasi nominal harus sama dan valid.");
                return;
            }
            const sumber = document.getElementById("fin-sumber").value.trim();
            if (!sumber) {
                alert("Sumber dana wajib diisi.");
                return;
            }
            const fd = new FormData();
            fd.append("nominal", String(nominal));
            fd.append("konfirmasiNominal", String(konf));
            fd.append("sumberDana", sumber);
            fd.append("tanggalTransaksi", document.getElementById("fin-tanggal").value);
            fd.append("keterangan", document.getElementById("fin-keterangan").value.trim());
            fd.append("metodeSetor", document.getElementById("fin-metode").value.trim());
            fd.append("namaPengirim", document.getElementById("fin-pengirim").value.trim());
            fd.append("noReferensiBank", document.getElementById("fin-refbank").value.trim());
            fd.append("catatanKeamanan", document.getElementById("fin-catatan").value.trim());
            const fileInput = document.getElementById("fin-bukti");
            if (fileInput.files && fileInput.files[0]) {
                fd.append("bukti", fileInput.files[0]);
            }
            const response = await fetch("/api/finance-entries", { method: "POST", ...fetchOpts(), body: fd });
            const result = await readApiJson(response);
            if (response.status === 401) {
                window.location.href = "./login";
                return;
            }
            if (!response.ok || !result.ok) {
                alert(result.message || (result.errors ? Object.values(result.errors).flat().join(" ") : "Gagal menyimpan."));
                return;
            }
            financeModal.hide();
            const y = document.getElementById("filter-year").value;
            await fetchEntries(y);
            renderTable();
        });

        document.getElementById("finance-table").addEventListener("click", async (event) => {
            const btn = event.target.closest("button[data-action]");
            if (!btn) {
                return;
            }
            const id = btn.dataset.id;
            const action = btn.dataset.action;
            if (action === "detail") {
                await openFinanceDetail(id);
                return;
            }
            if (action === "verify") {
                if (!window.confirm("Tandai entri ini sebagai sudah diverifikasi?")) {
                    return;
                }
                const response = await fetch(`/api/finance-entries/${encodeURIComponent(id)}/verify`, {
                    method: "POST",
                    headers: { "Content-Type": "application/json", ...(fetchOpts().headers || {}) },
                    ...fetchOpts(),
                    body: "{}"
                });
                const result = await readApiJson(response);
                if (!response.ok || !result.ok) {
                    alert(result.message || "Gagal verifikasi.");
                    return;
                }
                const y = document.getElementById("filter-year").value;
                await fetchEntries(y);
                renderTable();
                return;
            }
            if (action === "bukti") {
                const response = await fetch(`/api/finance-entries/${encodeURIComponent(id)}/bukti`, fetchOpts());
                if (!response.ok) {
                    const t = await response.text();
                    let msg = "Gagal mengunduh bukti.";
                    try {
                        const j = JSON.parse(t);
                        msg = j.message || msg;
                    } catch {
                        /* ignore */
                    }
                    alert(msg);
                    return;
                }
                const blob = await response.blob();
                const url = URL.createObjectURL(blob);
                const a = document.createElement("a");
                a.href = url;
                a.download = `bukti-${id}`;
                document.body.appendChild(a);
                a.click();
                a.remove();
                URL.revokeObjectURL(url);
            }
        });

        document.getElementById("btn-apply-filter").addEventListener("click", async () => {
            try {
                await fetchEntries(document.getElementById("filter-year").value);
                renderTable();
            } catch (e) {
                if (e.message !== "unauth") {
                    alert(e.message || "Gagal memuat.");
                }
            }
        });

        (async () => {
            const y = new Date().getFullYear();
            const years = [];
            for (let i = 0; i < 6; i++) {
                years.push(y - i);
            }
            document.getElementById("filter-year").innerHTML = years.map((yy) => `<option value="${yy}">${yy}</option>`).join("");
            document.getElementById("filter-year").value = String(y);
            try {
                await fetchEntries(y);
                renderTable();
            } catch (e) {
                if (e.message !== "unauth") {
                    alert(e.message || "Gagal memuat keuangan.");
                }
            }
        })();
    </script>
</body>
</html>
