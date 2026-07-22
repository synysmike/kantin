<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk</title>
    @include('partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="./header.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-4">
        <div id="app-header"></div>
        <div class="d-flex flex-wrap gap-2 mb-4">
            <button class="btn btn-primary" id="btn-add-product" type="button">Tambah Produk</button>
            <a class="btn btn-outline-secondary d-none" id="btn-master-kategori" href="./kategori">Master Kategori</a>
            <a class="btn btn-outline-success d-none" id="btn-keuangan-link" href="./keuangan">Keuangan</a>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>SKU / Barcode</th>
                                <th>Nama Produk</th>
                                <th>Kategori</th>
                                <th>Sumber modal</th>
                                <th>No Faktur</th>
                                <th>Tanggal Transaksi</th>
                                <th>Supplier</th>
                                <th class="text-end">Stok</th>
                                <th class="text-end">Harga Beli/Grosir</th>
                                <th class="text-end">Harga</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="product-table"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <div class="modal fade" id="productModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="product-modal-title">Tambah Produk</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="product-sku" class="form-label">SKU / Kode Barcode</label>
                        <input type="text" id="product-sku" class="form-control font-monospace" maxlength="64"
                            placeholder="Contoh: 8991234567890" autocomplete="off">
                        <div class="form-text">Kode unik pada kemasan; dipakai scanner barcode di POS. Huruf, angka, tanda - _ .</div>
                    </div>
                    <div class="mb-3">
                        <label for="product-name" class="form-label">Nama Produk</label>
                        <input type="text" id="product-name" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="product-category-select" class="form-label">Kategori</label>
                        <select id="product-category-select" class="form-select"></select>
                        <div class="form-text">Nomor faktur: 3 huruf/angka dari master + tanggal, jam, dan kode unik (otomatis saat simpan).</div>
                    </div>
                    <div class="mb-3">
                        <label for="product-finance-select" class="form-label">Sumber modal / arus kas <span class="text-danger">*</span></label>
                        <select id="product-finance-select" class="form-select" required></select>
                        <div class="form-text">Wajib. Saat simpan, pembukuan mencatat pengurangan saldo sumber dana = harga grosir × stok. Kelola di <a href="./keuangan">Keuangan</a>.</div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <span class="form-label d-block">No Faktur</span>
                            <div id="product-invoice-info" class="border rounded bg-light px-3 py-2 small text-secondary font-monospace">
                                Dibuat otomatis saat simpan.
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label for="product-date" class="form-label">Tanggal Transaksi</label>
                            <input type="date" id="product-date" class="form-control">
                        </div>
                    </div>
                    <div class="row g-3 mt-1">
                        <div class="col-md-8">
                            <label for="product-supplier" class="form-label">Supplier</label>
                            <input type="text" id="product-supplier" class="form-control" placeholder="Nama pemasok">
                        </div>
                        <div class="col-md-4">
                            <label for="product-stock" class="form-label">Stok <span class="text-danger">*</span></label>
                            <input type="number" id="product-stock" class="form-control" min="1" step="1" value="1" required>
                            <div class="form-text">Wajib &gt; 0. Modal = harga grosir × stok.</div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="product-cost-price" class="form-label">Harga Beli/Grosir <span class="text-danger">*</span></label>
                        <input type="number" id="product-cost-price" class="form-control" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label for="product-price" class="form-label">Harga</label>
                        <input type="number" id="product-price" class="form-control" min="1">
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="product-active" checked>
                        <label class="form-check-label" for="product-active">Produk aktif</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Batal</button>
                    <button class="btn btn-primary" id="btn-save-product" type="button">Simpan</button>
                </div>
            </div>
        </div>
    </div>

    <script src="./auth.js"></script>
    <script src="./header.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        requireModuleAccess("produk");
        renderAppHeader("app-header", {
            title: "Kelola Produk",
            subtitle: "Master produk tersimpan di database (POS & pembukuan)",
            backHref: "./index"
        });

        const fetchOpts = { credentials: "same-origin" };
        let productsCache = [];
        let categoriesCache = [];
        let financeEntriesCache = [];
        let editingProductId = "";
        const productModal = new bootstrap.Modal(document.getElementById("productModal"));
        const sessionRole = getSession()?.role || "";
        const canLinkFinance = ["admin", "kasir"].includes(sessionRole);
        if (sessionRole === "admin") {
            document.getElementById("btn-master-kategori").classList.remove("d-none");
            document.getElementById("btn-keuangan-link").classList.remove("d-none");
        }

        function pad2(n) {
            return String(n).padStart(2, "0");
        }

        function normalizePrefix3(raw) {
            const clean = String(raw || "")
                .replace(/[^a-zA-Z0-9]/g, "")
                .toUpperCase()
                .slice(0, 3);
            return clean.padEnd(3, "X");
        }

        function previewNoFakturFromPrefix(prefixRaw) {
            const now = new Date();
            const Y = String(now.getFullYear());
            const m = pad2(now.getMonth() + 1);
            const d = pad2(now.getDate());
            const Ymd = Y + m + d;
            const His = pad2(now.getHours()) + pad2(now.getMinutes()) + pad2(now.getSeconds());
            const p = normalizePrefix3(prefixRaw);
            return `${p}-${Ymd}-${His}-AB12`;
        }

        function refreshInvoiceHint() {
            const sel = document.getElementById("product-category-select");
            const invEl = document.getElementById("product-invoice-info");
            const id = sel.value;
            if (!id) {
                invEl.textContent = "Pilih kategori — contoh nomor faktur mengikuti format master.";
                invEl.classList.remove("text-dark");
                invEl.classList.add("text-secondary");
                return;
            }
            const cat = categoriesCache.find((c) => String(c.id) === String(id));
            if (!cat) {
                return;
            }
            if (editingProductId) {
                const p = productsCache.find((x) => x.id === editingProductId);
                if (p && p.noFaktur) {
                    invEl.textContent = p.noFaktur;
                    invEl.classList.remove("text-secondary");
                    invEl.classList.add("text-dark");
                    return;
                }
            }
            const prefix = cat.prefixFaktur || (cat.formatKodeFaktur || "").slice(0, 3);
            const sample = previewNoFakturFromPrefix(prefix);
            invEl.textContent = `Contoh (otomatis): ${sample}`;
            invEl.classList.remove("text-dark");
            invEl.classList.add("text-secondary");
        }

        async function fetchCategories() {
            const response = await fetch("/api/product-categories", fetchOpts);
            const result = await response.json();
            if (!response.ok || !result.ok) {
                throw new Error(result.message || "Gagal memuat kategori.");
            }
            categoriesCache = result.data || [];
            return categoriesCache;
        }

        function fillCategorySelect(selectedId) {
            const sel = document.getElementById("product-category-select");
            const active = categoriesCache.filter((c) => c.aktif !== false);
            sel.innerHTML =
                `<option value="">— Pilih kategori —</option>` +
                active
                    .sort((a, b) => String(a.nama).localeCompare(String(b.nama), "id"))
                    .map((c) => `<option value="${c.id}">${c.nama}</option>`)
                    .join("");
            if (selectedId) {
                sel.value = String(selectedId);
            }
            if (selectedId && sel.value !== String(selectedId)) {
                const row = categoriesCache.find((c) => String(c.id) === String(selectedId));
                if (row) {
                    sel.insertAdjacentHTML("beforeend", `<option value="${row.id}">${row.nama} (nonaktif)</option>`);
                    sel.value = String(selectedId);
                }
            }
        }

        function formatRupiah(value) {
            return `Rp${(value || 0).toLocaleString("id-ID")}`;
        }

        async function fetchFinanceEntries() {
            if (!canLinkFinance) {
                financeEntriesCache = [];
                return financeEntriesCache;
            }
            const response = await fetch("/api/finance-entries", fetchOpts);
            const result = await readApiJson(response);
            if (!response.ok || !result.ok) {
                throw new Error(result.message || "Gagal memuat arus kas.");
            }
            financeEntriesCache = result.data || [];
            return financeEntriesCache;
        }

        function fillFinanceSelect(selectedId) {
            const sel = document.getElementById("product-finance-select");
            if (!canLinkFinance) {
                sel.innerHTML = `<option value="">— Hanya admin/kasir —</option>`;
                sel.disabled = true;
                return;
            }
            sel.disabled = false;
            sel.innerHTML =
                `<option value="">— Pilih sumber modal —</option>` +
                [...financeEntriesCache]
                    .sort((a, b) => String(b.tanggalTransaksi).localeCompare(String(a.tanggalTransaksi)))
                    .map((e) => {
                        const sisa = e.sisaSaldo != null ? e.sisaSaldo : e.nominal;
                        return `<option value="${e.id}">${e.kodeReferensi} · masuk ${formatRupiah(e.nominal)} · sisa ${formatRupiah(sisa)} · ${e.sumberDana}</option>`;
                    })
                    .join("");
            if (selectedId) {
                sel.value = String(selectedId);
            }
            if (selectedId && sel.value !== String(selectedId)) {
                const row = financeEntriesCache.find((x) => String(x.id) === String(selectedId));
                if (row) {
                    sel.insertAdjacentHTML(
                        "beforeend",
                        `<option value="${row.id}">${row.kodeReferensi} (arsip)</option>`
                    );
                    sel.value = String(selectedId);
                }
            }
        }

        async function fetchProducts() {
            const response = await fetch("/api/products", fetchOpts);
            const result = await response.json();
            if (!response.ok || !result.ok) {
                throw new Error(result.message || "Gagal memuat produk.");
            }
            productsCache = result.data || [];
            return productsCache;
        }

        function clearProductForm() {
            document.getElementById("product-sku").value = "";
            document.getElementById("product-name").value = "";
            document.getElementById("product-category-select").value = "";
            document.getElementById("product-finance-select").value = "";
            document.getElementById("product-invoice-info").textContent = "Pilih kategori — contoh nomor faktur mengikuti format master.";
            document.getElementById("product-invoice-info").classList.remove("text-dark");
            document.getElementById("product-invoice-info").classList.add("text-secondary");
            document.getElementById("product-date").value = new Date().toISOString().slice(0, 10);
            document.getElementById("product-supplier").value = "";
            document.getElementById("product-stock").value = "1";
            document.getElementById("product-cost-price").value = "";
            document.getElementById("product-price").value = "";
            document.getElementById("product-active").checked = true;
        }

        function getPayload() {
            const payload = {
                sku: document.getElementById("product-sku").value.trim(),
                nama: document.getElementById("product-name").value.trim(),
                categoryId: document.getElementById("product-category-select").value,
                tanggalTransaksi: document.getElementById("product-date").value,
                supplier: document.getElementById("product-supplier").value.trim(),
                stokAwal: document.getElementById("product-stock").value,
                hargaBeli: document.getElementById("product-cost-price").value,
                harga: document.getElementById("product-price").value,
                aktif: document.getElementById("product-active").checked
            };
            const fin = document.getElementById("product-finance-select").value;
            if (fin) {
                payload.financeEntryId = parseInt(fin, 10);
            }
            return payload;
        }

        function openCreateModal() {
            editingProductId = "";
            document.getElementById("product-modal-title").textContent = "Tambah Produk";
            clearProductForm();
            fillCategorySelect("");
            fillFinanceSelect("");
            refreshInvoiceHint();
            productModal.show();
            window.setTimeout(() => document.getElementById("product-sku").focus(), 200);
        }

        function openEditModal(id) {
            const product = productsCache.find((p) => p.id === id);
            if (!product) {
                alert("Produk tidak ditemukan.");
                return;
            }
            editingProductId = id;
            document.getElementById("product-modal-title").textContent = "Edit Produk";
            document.getElementById("product-sku").value = product.sku || "";
            document.getElementById("product-name").value = product.nama || "";
            fillCategorySelect(product.categoryId || "");
            fillFinanceSelect(product.financeEntryId || "");
            refreshInvoiceHint();
            document.getElementById("product-date").value = product.tanggalTransaksi || "";
            document.getElementById("product-supplier").value = product.supplier || "";
            document.getElementById("product-stock").value = product.stokAwal ?? 0;
            document.getElementById("product-cost-price").value = product.hargaBeli ?? 0;
            document.getElementById("product-price").value = product.harga ?? 0;
            document.getElementById("product-active").checked = product.aktif !== false;
            productModal.show();
        }

        function renderProductTable() {
            const tableBody = document.getElementById("product-table");
            if (!productsCache.length) {
                tableBody.innerHTML = `<tr><td colspan="12" class="text-center text-secondary">Belum ada produk.</td></tr>`;
                return;
            }

            tableBody.innerHTML = [...productsCache]
                .sort((a, b) => String(a.nama).localeCompare(String(b.nama), "id"))
                .map((item) => {
                    return `<tr>
                        <td><code class="small">${item.sku || "—"}</code></td>
                        <td>${item.nama}</td>
                        <td>${item.kategori || "-"}</td>
                        <td class="small">${item.financeKodeReferensi ? `<code>${item.financeKodeReferensi}</code><div class="text-muted">${item.financeSumberDana || ""}</div>` : "—"}</td>
                        <td>${item.noFaktur || "-"}</td>
                        <td>${item.tanggalTransaksi || "-"}</td>
                        <td>${item.supplier || "-"}</td>
                        <td class="text-end">${item.stokAwal ?? 0}</td>
                        <td class="text-end">${formatRupiah(item.hargaBeli || 0)}</td>
                        <td class="text-end">${formatRupiah(item.harga)}</td>
                        <td>${item.aktif === false ? "Nonaktif" : "Aktif"}</td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary me-1" data-action="edit" data-id="${item.id}">Edit</button>
                            <button type="button" class="btn btn-sm btn-outline-danger" data-action="delete" data-id="${item.id}">Hapus</button>
                        </td>
                    </tr>`;
                }).join("");
        }

        document.getElementById("btn-add-product").addEventListener("click", openCreateModal);

        document.getElementById("product-table").addEventListener("click", async (event) => {
            const button = event.target.closest("button[data-action]");
            if (!button) {
                return;
            }
            const id = button.dataset.id;
            const action = button.dataset.action;

            if (action === "edit") {
                openEditModal(id);
                return;
            }

            if (action === "delete") {
                const ok = window.confirm("Hapus produk ini?");
                if (!ok) {
                    return;
                }
                const response = await fetch(`/api/products/${encodeURIComponent(id)}`, { method: "DELETE", ...fetchOpts });
                const result = await response.json();
                if (!response.ok || !result.ok) {
                    alert(result.message || "Gagal menghapus.");
                    return;
                }
                await fetchProducts();
                renderProductTable();
            }
        });

        document.getElementById("product-category-select").addEventListener("change", () => {
            refreshInvoiceHint();
        });

        document.getElementById("btn-save-product").addEventListener("click", async () => {
            const payload = getPayload();
            if (!payload.sku) {
                alert("SKU / kode barcode wajib diisi.");
                return;
            }
            if (!payload.categoryId) {
                alert("Pilih kategori produk.");
                return;
            }
            const stok = Number.parseInt(payload.stokAwal, 10);
            if (!Number.isFinite(stok) || stok < 1) {
                alert("Stok wajib diisi dan harus lebih dari 0.");
                return;
            }
            const hargaBeli = Number.parseInt(payload.hargaBeli, 10);
            if (!Number.isFinite(hargaBeli) || hargaBeli < 1) {
                alert("Harga beli/grosir wajib diisi (minimal Rp1).");
                return;
            }
            if (!payload.financeEntryId) {
                alert("Pilih sumber modal / arus kas. Diperlukan agar pembukuan mencatat pengurangan dana.");
                return;
            }
            payload.categoryId = parseInt(payload.categoryId, 10);
            payload.stokAwal = stok;
            payload.hargaBeli = hargaBeli;
            let response;
            if (editingProductId) {
                response = await fetch(`/api/products/${encodeURIComponent(editingProductId)}`, {
                    method: "PUT",
                    headers: { "Content-Type": "application/json" },
                    ...fetchOpts,
                    body: JSON.stringify(payload)
                });
            } else {
                response = await fetch("/api/products", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    ...fetchOpts,
                    body: JSON.stringify(payload)
                });
            }
            const result = await response.json();
            if (!response.ok || !result.ok) {
                alert(result.message || (result.errors ? Object.values(result.errors).flat().join(" ") : "Gagal menyimpan."));
                return;
            }

            productModal.hide();
            await fetchProducts();
            renderProductTable();
        });

        (async () => {
            try {
                await fetchCategories();
                await fetchFinanceEntries();
                await fetchProducts();
                renderProductTable();
            } catch (e) {
                alert(e.message || "Gagal memuat produk. Pastikan sudah login sebagai admin/kasir.");
            }
        })();
    </script>
</body>
</html>
