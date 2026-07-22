<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir (POS)</title>
    @include('partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="./header.css" rel="stylesheet">
    <style>
        .pos-card {
            border: 1px solid rgba(148, 163, 184, 0.2);
        }

        .product-btn {
            border-radius: 0.85rem;
            border: 1px solid rgba(59, 130, 246, 0.22);
            background: #fff;
            transition: all 0.2s ease;
        }

        .product-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(15, 23, 42, 0.08);
            border-color: rgba(59, 130, 246, 0.45);
        }

        .product-btn:disabled {
            opacity: 0.6;
        }

        .student-info-card {
            border: 1px solid rgba(59, 130, 246, 0.25);
            background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
        }

        .student-info-card .info-label {
            font-size: 0.75rem;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .student-info-card .info-value {
            font-weight: 600;
            color: #0f172a;
        }
    </style>
</head>
<body class="bg-light">
    <main class="container py-4">
        <div id="app-header"></div>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card shadow-sm h-100 pos-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h5 mb-0">Daftar Produk</h2>
                            <span class="badge text-bg-light border" id="product-count">0 item</span>
                        </div>
                        <div class="mb-3">
                            <label for="scan-sku" class="form-label small mb-1">Scan barcode / SKU</label>
                            <input type="text" id="scan-sku" class="form-control form-control-sm font-monospace"
                                placeholder="Arahkan scanner ke sini…" autocomplete="off">
                            <div class="form-text">Scanner otomatis mengetik kode dan Enter — item langsung masuk keranjang.</div>
                        </div>
                        <div class="d-grid gap-2" id="product-list"></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card shadow-sm pos-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h5 mb-0">Keranjang</h2>
                            <span class="badge text-bg-light border" id="cart-count">0 item</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Qty</th>
                                        <th class="text-end">Subtotal</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="cart-list"></tbody>
                            </table>
                        </div>

                        <div class="bg-light border rounded-3 p-3 mb-3">
                            <p class="text-secondary small mb-1">Total Pembayaran</p>
                            <p class="fw-bold fs-4 mb-0" id="total-price">Rp0</p>
                            <p class="small text-secondary mb-0 d-none" id="limit-hint"></p>
                        </div>

                        <div class="mb-3">
                            <label for="pay-nis" class="form-label">Scan QR kartu siswa (NIS)</label>
                            <input type="text" id="pay-nis" class="form-control border-warning-subtle bg-warning-subtle font-monospace"
                                placeholder="Scan QR atau ketik NIS..." autocomplete="off">
                            <div class="form-text">Scanner QR mengisi NIS lalu Enter — data siswa muncul otomatis.</div>
                            <div id="student-card-wrap" class="d-none mt-3">
                                <div class="card student-info-card shadow-sm">
                                    <div class="card-body py-3">
                                        <div class="row g-3">
                                            <div class="col-sm-6">
                                                <div class="info-label">Nama siswa</div>
                                                <div class="info-value" id="card-nama">—</div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="info-label">Kelas</div>
                                                <div class="info-value" id="card-kelas">—</div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="info-label">Sisa saldo</div>
                                                <div class="info-value text-primary" id="card-saldo">—</div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="info-label">Sisa limit</div>
                                                <div class="info-value" id="card-limit">—</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div id="student-card-loading" class="form-text text-secondary d-none mt-2">Memuat data kartu…</div>
                            <div id="student-card-error" class="form-text text-danger d-none mt-2"></div>
                        </div>
                        <button class="btn btn-success w-100" id="btn-bayar" type="button">Bayar Sekarang</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mt-4 pos-card">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h5 mb-0">Riwayat Transaksi POS</h2>
                    <button class="btn btn-sm btn-outline-primary" id="btn-refresh-pos-history" type="button">Muat ulang</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Kode transaksi</th>
                                <th>Waktu</th>
                                <th>NIS</th>
                                <th>Nama siswa</th>
                                <th class="text-end">Item</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="pos-history-table">
                            <tr>
                                <td colspan="7" class="text-center text-secondary">Memuat riwayat…</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script src="./auth.js"></script>
    <script src="./header.js"></script>
    <script src="/pos-struk.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        (async () => {
        const session = await requireModuleAccessAsync("pos");
        if (!session) {
            return;
        }
        const posHeaderExtras = [
            { href: "./produk", label: "Kelola Produk", className: "btn btn-sm btn-primary" }
        ];
        if (session.role === "admin") {
            posHeaderExtras.unshift({
                href: "./kategori",
                label: "Master Kategori",
                className: "btn btn-sm btn-outline-primary"
            });
        }
        renderAppHeader("app-header", {
            title: "Kasir (POS)",
            subtitle: "Checkout ke database (saldo siswa, stok, pembukuan)",
            backHref: "./index",
            extraButtons: posHeaderExtras
        });

        const fetchOpts = typeof kantinFetchOpts === "function" ? kantinFetchOpts() : { credentials: "same-origin" };
        let productsCache = [];
        let posHistoryCache = [];
        let linkedStudent = null;
        const cart = [];
        let totalBayar = 0;

        function formatRupiah(value) {
            return `Rp${(value || 0).toLocaleString("id-ID")}`;
        }

        function swalAlert(title, text, icon = "info") {
            return Swal.fire({ icon, title, text, confirmButtonText: "OK" });
        }

        function swalHtml(title, html, icon = "warning") {
            return Swal.fire({ icon, title, html, confirmButtonText: "Mengerti" });
        }

        function buildPaymentConfirmHtml(uid, items) {
            const nisShow = (linkedStudent && linkedStudent.noInduk) ? linkedStudent.noInduk : uid;
            const siswaBaris = linkedStudent
                ? `<p class="small mb-2 text-start"><strong>${linkedStudent.nama || "-"}</strong> · ${linkedStudent.kelas || "-"} · NIS <code>${nisShow}</code></p>`
                : `<p class="small mb-2 text-start">NIS: <code>${uid}</code></p>`;
            const rows = items
                .map(
                    (item, i) => `<tr>
                        <td class="text-start">${i + 1}</td>
                        <td class="text-start">${item.nama}</td>
                        <td class="text-end">${formatRupiah(item.harga)}</td>
                    </tr>`
                )
                .join("");
            const total = items.reduce((sum, item) => sum + (Number(item.harga) || 0), 0);
            const saldoInfo = linkedStudent
                ? `<p class="small text-secondary text-start mb-0">Saldo setelah bayar (perkiraan): <strong>${formatRupiah(Math.max(0, (Number(linkedStudent.saldo) || 0) - total))}</strong></p>`
                : "";

            return `${siswaBaris}
                <div class="table-responsive text-start">
                    <table class="table table-sm table-bordered mb-2">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Produk</th>
                                <th class="text-end">Harga</th>
                            </tr>
                        </thead>
                        <tbody>${rows}</tbody>
                        <tfoot>
                            <tr class="table-light">
                                <th colspan="2" class="text-end">Total</th>
                                <th class="text-end">${formatRupiah(total)}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                ${saldoInfo}`;
        }

        async function confirmPaymentDialog(uid, items) {
            const result = await Swal.fire({
                icon: "question",
                title: "Konfirmasi pembayaran",
                html: buildPaymentConfirmHtml(uid, items),
                showCancelButton: true,
                confirmButtonText: "Lanjut",
                cancelButtonText: "Tidak",
                reverseButtons: true,
                focusCancel: true,
                customClass: {
                    confirmButton: "btn btn-success mx-1",
                    cancelButton: "btn btn-secondary mx-1"
                },
                buttonsStyling: false
            });

            return result.isConfirmed;
        }

        async function loadProducts() {
            const response = await fetch("/api/products", fetchOpts);
            const result = await response.json();
            if (!response.ok || !result.ok) {
                throw new Error(result.message || "Gagal memuat produk.");
            }
            productsCache = result.data || [];
            return productsCache;
        }

        function getProductById(id) {
            return productsCache.find((p) => p.id === id) || null;
        }

        function getProductBySku(code) {
            const scanned = String(code || "").trim();
            if (!scanned) {
                return null;
            }
            return productsCache.find((p) => String(p.sku || "").trim() === scanned) || null;
        }

        function addProductToCart(product) {
            if (!product) {
                swalAlert("Produk", "Produk tidak ditemukan.", "error");
                return false;
            }
            const stok = Number.parseInt(product.stokAwal, 10) || 0;
            if (stok <= 0) {
                swalAlert("Stok habis", `${product.nama} tidak tersedia.`, "warning");
                return false;
            }
            cart.push({
                productId: product.id,
                nama: product.nama,
                harga: Number.parseInt(product.harga, 10),
                hargaBeli: Number.parseInt(product.hargaBeli, 10) || 0
            });
            renderCart();
            return true;
        }

        function handleSkuScan(rawCode) {
            const code = String(rawCode || "").trim();
            if (!code) {
                return;
            }
            const product = getProductBySku(code);
            if (!product) {
                swalAlert("SKU tidak dikenal", `Kode "${code}" tidak cocok dengan produk manapun.`, "warning");
                return;
            }
            if (product.aktif === false) {
                swalAlert("Produk nonaktif", `${product.nama} tidak dapat dijual.`, "warning");
                return;
            }
            addProductToCart(product);
        }

        function getSisaLimitHarian() {
            if (!linkedStudent) {
                return null;
            }
            const limit = Number(linkedStudent.limitHarian) || 0;
            if (limit <= 0) {
                return null;
            }
            if (linkedStudent.sisaLimitHariIni != null && linkedStudent.sisaLimitHariIni !== "") {
                return Math.max(0, Number(linkedStudent.sisaLimitHariIni) || 0);
            }
            const spent = Number(linkedStudent.belanjaHariIni) || 0;
            return Math.max(0, limit - spent);
        }

        function updateLimitHint() {
            const el = document.getElementById("limit-hint");
            const sisa = getSisaLimitHarian();
            if (!linkedStudent || sisa === null) {
                el.classList.add("d-none");
                el.textContent = "";
                return;
            }
            el.classList.remove("d-none");
            const over = totalBayar > sisa;
            el.className = `small mb-0 ${over ? "text-danger fw-semibold" : "text-secondary"}`;
            const tgl = linkedStudent.tanggalLimit
                ? ` (${linkedStudent.tanggalLimit})`
                : "";
            el.textContent =
                `Limit harian${tgl}: ${formatRupiah(linkedStudent.limitHarian)} · Belanja hari ini: ${formatRupiah(linkedStudent.belanjaHariIni)} · Sisa: ${formatRupiah(sisa)}` +
                " · Reset penuh besok" +
                (over ? " (keranjang melebihi sisa limit)" : "");
        }

        function renderCart() {
            const list = document.getElementById("cart-list");
            totalBayar = 0;

            if (!cart.length) {
                list.innerHTML = `<tr><td colspan="4" class="text-center text-secondary">Keranjang masih kosong.</td></tr>`;
            } else {
                list.innerHTML = cart
                    .map((item, index) => {
                        totalBayar += item.harga;
                        return `<tr>
                        <td>${item.nama}</td>
                        <td>1</td>
                        <td class="text-end">${formatRupiah(item.harga)}</td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-danger" data-cart-remove="${index}" title="Hapus dari keranjang">Hapus</button>
                        </td>
                    </tr>`;
                    })
                    .join("");
            }

            document.getElementById("total-price").textContent = formatRupiah(totalBayar);
            document.getElementById("cart-count").textContent = `${cart.length} item`;
            if (linkedStudent) {
                renderStudentCard();
            } else {
                updateLimitHint();
            }
        }

        function removeCartItem(index) {
            if (index < 0 || index >= cart.length) {
                return;
            }
            cart.splice(index, 1);
            renderCart();
        }

        function renderProductButtons() {
            const list = document.getElementById("product-list");
            const products = productsCache.filter((item) => item.aktif !== false);
            document.getElementById("product-count").textContent = `${products.length} item`;
            if (!products.length) {
                list.innerHTML = `<p class="text-secondary mb-0">Belum ada produk aktif. <a href="./produk">Kelola produk</a></p>`;
                return;
            }

            list.innerHTML = products.map((item) => {
                const stok = Number.parseInt(item.stokAwal, 10) || 0;
                return `<button type="button" class="btn product-btn text-start p-3" data-product-id="${item.id}" ${stok <= 0 ? "disabled" : ""}>
                    <div class="fw-semibold">${item.nama}</div>
                    <div class="small text-secondary">${item.kategori || "Umum"}${item.sku ? " · SKU " + item.sku : ""}</div>
                    <div class="d-flex justify-content-between mt-2">
                        <span class="fw-semibold text-primary">${formatRupiah(item.harga)}</span>
                        <span class="badge ${stok > 10 ? "text-bg-success" : stok > 0 ? "text-bg-warning" : "text-bg-danger"}">Stok: ${stok}</span>
                    </div>
                </button>`;
            }).join("");
        }

        async function loadLinkedStudent(uid) {
            const response = await fetch(`/api/students/by-nis/${encodeURIComponent(uid)}`, fetchOpts);
            const result = await response.json();
            if (!response.ok || !result.ok) {
                linkedStudent = null;
                throw new Error(result.message || "NIS tidak ditemukan di data siswa.");
            }
            linkedStudent = result.data;
            return linkedStudent;
        }

        function clearStudentCard() {
            linkedStudent = null;
            document.getElementById("student-card-wrap").classList.add("d-none");
            document.getElementById("student-card-loading").classList.add("d-none");
            document.getElementById("student-card-error").classList.add("d-none");
            document.getElementById("student-card-error").textContent = "";
            updateLimitHint();
        }

        function renderStudentCard() {
            const wrap = document.getElementById("student-card-wrap");
            const errEl = document.getElementById("student-card-error");
            const loadingEl = document.getElementById("student-card-loading");

            loadingEl.classList.add("d-none");
            errEl.classList.add("d-none");
            errEl.textContent = "";

            if (!linkedStudent) {
                wrap.classList.add("d-none");
                return;
            }

            const sisaLimit = getSisaLimitHarian();
            const limitHarian = Number(linkedStudent.limitHarian) || 0;
            const saldo = Number(linkedStudent.saldo) || 0;

            document.getElementById("card-nama").textContent = linkedStudent.nama || "—";
            document.getElementById("card-kelas").textContent = linkedStudent.kelas?.trim() || "—";
            document.getElementById("card-saldo").textContent = formatRupiah(saldo);

            const limitEl = document.getElementById("card-limit");
            if (limitHarian <= 0) {
                limitEl.textContent = "Tanpa limit harian";
                limitEl.className = "info-value text-secondary";
            } else {
                limitEl.textContent = formatRupiah(sisaLimit);
                const over = totalBayar > sisaLimit;
                limitEl.className = `info-value ${over ? "text-danger" : "text-success"}`;
            }

            const saldoEl = document.getElementById("card-saldo");
            saldoEl.className = `info-value ${totalBayar > saldo ? "text-danger" : "text-primary"}`;

            wrap.classList.remove("d-none");
            updateLimitHint();
        }

        let uidLookupTimer = null;

        async function refreshStudentCard() {
            const uid = document.getElementById("pay-nis").value.trim();
            const loadingEl = document.getElementById("student-card-loading");
            const errEl = document.getElementById("student-card-error");

            if (!uid) {
                clearStudentCard();
                return;
            }

            loadingEl.classList.remove("d-none");
            document.getElementById("student-card-wrap").classList.add("d-none");
            errEl.classList.add("d-none");

            try {
                await loadLinkedStudent(uid);
                renderStudentCard();
            } catch (e) {
                linkedStudent = null;
                document.getElementById("student-card-wrap").classList.add("d-none");
                errEl.textContent = e.message || "NIS tidak ditemukan.";
                errEl.classList.remove("d-none");
                updateLimitHint();
            } finally {
                loadingEl.classList.add("d-none");
            }
        }

        function scheduleStudentCardLookup() {
            const uid = document.getElementById("pay-nis").value.trim();
            if (uidLookupTimer) {
                clearTimeout(uidLookupTimer);
            }
            if (!uid) {
                clearStudentCard();
                return;
            }
            if (uid.length < 3) {
                clearStudentCard();
                return;
            }
            uidLookupTimer = setTimeout(() => refreshStudentCard(), 400);
        }

        async function validateCheckout(uid) {
            try {
                await loadLinkedStudent(uid);
            } catch (e) {
                await swalAlert("Kartu tidak valid", e.message || "NIS tidak ditemukan.", "error");
                return false;
            }

            if ((Number(linkedStudent.saldo) || 0) < totalBayar) {
                await swalHtml(
                    "Saldo tidak cukup",
                    `Saldo siswa: <strong>${formatRupiah(linkedStudent.saldo)}</strong><br>` +
                        `Total keranjang: <strong>${formatRupiah(totalBayar)}</strong><br><br>` +
                        "Kurangi item di keranjang atau top up saldo terlebih dahulu.",
                    "error"
                );
                return false;
            }

            const sisaLimit = getSisaLimitHarian();
            if (sisaLimit !== null && totalBayar > sisaLimit) {
                await swalHtml(
                    "Melebihi limit harian",
                    `Limit harian kartu: <strong>${formatRupiah(linkedStudent.limitHarian)}</strong><br>` +
                        `Sudah belanja hari ini: <strong>${formatRupiah(linkedStudent.belanjaHariIni)}</strong><br>` +
                        `Sisa limit: <strong>${formatRupiah(sisaLimit)}</strong><br>` +
                        `Total keranjang: <strong>${formatRupiah(totalBayar)}</strong><br><br>` +
                        "Hapus beberapa item di keranjang agar total tidak melebihi sisa limit.",
                    "warning"
                );
                return false;
            }

            return true;
        }

        async function loadPosHistory() {
            const body = document.getElementById("pos-history-table");
            body.innerHTML = `<tr><td colspan="7" class="text-center text-secondary">Memuat riwayat…</td></tr>`;
            try {
                const response = await fetch("/api/sale-transactions?recent=50", fetchOpts);
                const result = await response.json();
                if (!response.ok || !result.ok) {
                    throw new Error(formatApiErrorMessage(result, "Gagal memuat riwayat transaksi."));
                }
                posHistoryCache = result.data || [];
                renderPosHistoryTable();
            } catch (e) {
                body.innerHTML = `<tr><td colspan="7" class="text-center text-danger">${e.message || "Gagal memuat."}</td></tr>`;
            }
        }

        function renderPosHistoryTable() {
            const body = document.getElementById("pos-history-table");
            if (!posHistoryCache.length) {
                body.innerHTML = `<tr><td colspan="7" class="text-center text-secondary">Belum ada transaksi POS.</td></tr>`;
                return;
            }
            body.innerHTML = posHistoryCache
                .map(
                    (row) => `<tr>
                    <td><code class="small">${row.kodeTransaksi || "-"}</code></td>
                    <td>${new Date(row.tanggal).toLocaleString("id-ID")}</td>
                    <td><code>${row.nis || row.uid || "-"}</code></td>
                    <td>${row.namaSiswa || "-"}</td>
                    <td class="text-end">${row.itemCount ?? 0}</td>
                    <td class="text-end">${formatRupiah(row.nominal)}</td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-action="print-struk" data-id="${row.id}" title="Cetak struk">Struk</button>
                    </td>
                </tr>`
                )
                .join("");
        }

        async function printPosStrukById(id) {
            if (typeof printPosStruk !== "function") {
                swalAlert("Struk", "Skrip struk tidak dimuat. Muat ulang halaman.", "error");
                return;
            }
            const response = await fetch(`/api/sale-transactions/${encodeURIComponent(id)}`, fetchOpts);
            const result = await response.json();
            if (!response.ok || !result.ok) {
                swalAlert("Struk", formatApiErrorMessage(result, "Gagal memuat detail transaksi untuk struk."), "error");
                return;
            }
            printPosStruk(result.data);
        }

        document.getElementById("pos-history-table").addEventListener("click", async (event) => {
            const btn = event.target.closest("button[data-action=\"print-struk\"]");
            if (!btn) {
                return;
            }
            const id = btn.dataset.id;
            if (!id) {
                return;
            }
            btn.disabled = true;
            try {
                await printPosStrukById(id);
            } finally {
                btn.disabled = false;
            }
        });

        document.getElementById("btn-refresh-pos-history").addEventListener("click", loadPosHistory);

        document.getElementById("cart-list").addEventListener("click", (event) => {
            const btn = event.target.closest("button[data-cart-remove]");
            if (!btn) {
                return;
            }
            const index = Number.parseInt(btn.dataset.cartRemove, 10);
            removeCartItem(index);
        });

        document.getElementById("pay-nis").addEventListener("blur", refreshStudentCard);
        document.getElementById("pay-nis").addEventListener("input", scheduleStudentCardLookup);
        document.getElementById("pay-nis").addEventListener("keydown", (event) => {
            if (event.key !== "Enter") {
                return;
            }
            event.preventDefault();
            refreshStudentCard();
        });

        document.getElementById("product-list").addEventListener("click", (event) => {
            const button = event.target.closest("button[data-product-id]");
            if (!button) {
                return;
            }

            const product = getProductById(button.dataset.productId);
            addProductToCart(product);
        });

        document.getElementById("scan-sku").addEventListener("keydown", (event) => {
            if (event.key !== "Enter") {
                return;
            }
            event.preventDefault();
            const input = event.target;
            handleSkuScan(input.value);
            input.value = "";
            input.focus();
        });

        document.getElementById("btn-bayar").addEventListener("click", async () => {
            const uid = document.getElementById("pay-nis").value.trim();
            if (!uid) {
                await swalAlert("NIS kartu", "Scan / masukkan NIS kartu terlebih dahulu.", "warning");
                return;
            }

            if (totalBayar <= 0) {
                await swalAlert("Keranjang kosong", "Tambahkan produk ke keranjang terlebih dahulu.", "info");
                return;
            }

            if (!(await validateCheckout(uid))) {
                return;
            }

            const cartSnapshot = [...cart];
            if (!(await confirmPaymentDialog(uid, cartSnapshot))) {
                return;
            }

            const response = await fetch("/api/sale-transactions", {
                method: "POST",
                ...fetchOpts,
                headers: {
                    ...(fetchOpts.headers || {}),
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    nis: uid,
                    items: cartSnapshot.map((item) => ({
                        productId: String(item.productId),
                        qty: 1
                    }))
                })
            });
            const result = await response.json();
            if (!response.ok || !result.ok) {
                const msg = formatApiErrorMessage(result, "Pembayaran gagal.");
                if (msg.toLowerCase().includes("limit harian")) {
                    await swalHtml("Melebihi limit harian", msg.replace(/\n/g, "<br>"), "warning");
                } else {
                    await swalAlert("Pembayaran gagal", msg, "error");
                }
                return;
            }

            const saleId = result.data?.id;
            const kode = result.data?.kodeTransaksi;
            const swalDone = await Swal.fire({
                icon: "success",
                title: "Pembayaran berhasil",
                html:
                    (result.message || "Transaksi tersimpan.") +
                    (kode ? `<br><small>Kode: <code>${kode}</code></small>` : "") +
                    (result.data?.namaSiswa ? `<br><small class="text-secondary">${result.data.namaSiswa} · ${formatRupiah(result.data.nominal)}</small>` : ""),
                showCancelButton: true,
                confirmButtonText: "Cetak struk",
                cancelButtonText: "Tutup",
                reverseButtons: true,
                customClass: {
                    confirmButton: "btn btn-primary mx-1",
                    cancelButton: "btn btn-secondary mx-1"
                },
                buttonsStyling: false
            });

            if (swalDone.isConfirmed && saleId) {
                await printPosStrukById(saleId);
            }

            cart.length = 0;
            renderCart();
            try {
                await loadProducts();
                renderProductButtons();
            } catch (e) {
                console.warn(e);
            }
            document.getElementById("pay-nis").value = "";
            clearStudentCard();
            await loadPosHistory();
        });

        try {
            await Promise.all([loadProducts(), loadPosHistory()]);
            renderCart();
            renderProductButtons();
            document.getElementById("scan-sku")?.focus();
        } catch (e) {
            if (!redirectingToLogin) {
                swalAlert("Gagal memuat", e.message || "Gagal memuat produk. Pastikan sudah login sebagai admin/kasir.", "error");
            }
        }
        })();
    </script>
</body>
</html>
