<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Sistem</title>
    @include('partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="./header.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-4">
        <div id="app-header"></div>

        <div class="alert alert-danger border-danger shadow-sm" role="alert">
            <strong>Peringatan:</strong> Tindakan ini tidak dapat dibatalkan. Data siswa (biodata, kartu) dan akun pengguna tidak dihapus,
            tetapi transaksi, saldo, produk, dan keuangan yang dipilih akan dikosongkan.
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h2 class="h6 mb-0">Ringkasan data saat ini</h2>
            </div>
            <div class="card-body">
                <div class="row g-3 small" id="preview-counts">
                    <div class="col-6 col-md-4 text-secondary">Memuat…</div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary mt-3" id="btn-refresh-preview">Muat ulang</button>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h6 mb-3">Pilih area yang akan dikosongkan</h2>

                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="opt-topup" checked>
                    <label class="form-check-label" for="opt-topup">
                        <strong>Top up & saldo siswa</strong> — hapus semua permohonan/riwayat top up; saldo semua siswa menjadi 0.
                    </label>
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="opt-pos" checked>
                    <label class="form-check-label" for="opt-pos">
                        <strong>POS (penjualan)</strong> — hapus semua transaksi kasir.
                    </label>
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="opt-products" checked>
                    <label class="form-check-label" for="opt-products">
                        <strong>Kelola produk</strong> — hapus seluruh daftar produk kasir.
                    </label>
                </div>
                <div class="form-check mb-2 ms-4">
                    <input class="form-check-input" type="checkbox" id="opt-categories" checked>
                    <label class="form-check-label" for="opt-categories">
                        <strong>Master kategori produk</strong> — hapus kategori (wajib jika produk ikut dikosongkan).
                    </label>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="opt-finance" checked>
                    <label class="form-check-label" for="opt-finance">
                        <strong>Keuangan & pembukuan</strong> — hapus entri keuangan dan bukti; laporan pembukuan ikut kosong karena tidak ada transaksi.
                    </label>
                </div>

                <hr>

                <label class="form-label" for="confirm-phrase">
                    Ketik <code>RESET</code> untuk mengonfirmasi
                </label>
                <input type="text" class="form-control mb-3" id="confirm-phrase" autocomplete="off" placeholder="RESET">

                <button type="button" class="btn btn-danger" id="btn-execute-reset" disabled>
                    Jalankan reset
                </button>
            </div>
        </div>
    </main>

    <script src="./auth.js"></script>
    <script src="./header.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        (async () => {
        const session = await requireModuleAccessAsync("systemReset");
        if (!session) {
            return;
        }
        renderAppHeader("app-header", {
            title: "Reset Sistem",
            subtitle: "Kosongkan data operasional kantin (hanya administrator)",
            backHref: "./index"
        });

        const fetchOpts = () => {
            const base = typeof kantinFetchOpts === "function" ? kantinFetchOpts() : { credentials: "same-origin" };
            return {
                ...base,
                headers: {
                    ...(base.headers || {}),
                    "Content-Type": "application/json",
                    Accept: "application/json"
                }
            };
        };

        const previewEl = document.getElementById("preview-counts");
        const confirmInput = document.getElementById("confirm-phrase");
        const btnExecute = document.getElementById("btn-execute-reset");
        const optProducts = document.getElementById("opt-products");
        const optCategories = document.getElementById("opt-categories");

        const labels = {
            saleTransactions: "Transaksi POS",
            topupTransactions: "Transaksi top up",
            products: "Produk",
            categories: "Kategori produk",
            financeEntries: "Entri keuangan",
            studentsWithSaldo: "Siswa dengan saldo > 0",
            studentsTotal: "Total siswa (biodata tetap)"
        };

        function renderPreview(data) {
            if (!data) {
                previewEl.innerHTML = '<div class="text-danger">Gagal memuat ringkasan.</div>';
                return;
            }
            previewEl.innerHTML = Object.entries(labels).map(([key, label]) => {
                const val = data[key] ?? 0;
                return `<div class="col-6 col-md-4"><span class="text-secondary">${label}:</span> <strong>${val}</strong></div>`;
            }).join("");
        }

        async function loadPreview() {
            previewEl.innerHTML = '<div class="col-12 text-secondary">Memuat…</div>';
            try {
                const res = await fetch("/api/system-reset/preview", fetchOpts());
                const json = await readApiJson(res);
                if (!res.ok || !json.ok) {
                    throw new Error(formatApiErrorMessage(json, "Gagal memuat preview."));
                }
                renderPreview(json.data);
            } catch (e) {
                previewEl.innerHTML = `<div class="col-12 text-danger">${e.message || "Error"}</div>`;
            }
        }

        function syncCategoryCheckbox() {
            if (!optProducts.checked) {
                optCategories.checked = false;
                optCategories.disabled = true;
            } else {
                optCategories.disabled = false;
            }
        }

        function syncExecuteButton() {
            btnExecute.disabled = confirmInput.value.trim() !== "RESET";
        }

        optProducts.addEventListener("change", syncCategoryCheckbox);
        confirmInput.addEventListener("input", syncExecuteButton);
        document.getElementById("btn-refresh-preview").addEventListener("click", loadPreview);

        btnExecute.addEventListener("click", async () => {
            const flags = {
                resetTopup: document.getElementById("opt-topup").checked,
                resetPos: document.getElementById("opt-pos").checked,
                resetProducts: optProducts.checked,
                resetCategories: optCategories.checked,
                resetFinance: document.getElementById("opt-finance").checked
            };

            if (!Object.values(flags).some(Boolean)) {
                await Swal.fire({ icon: "warning", title: "Pilih area", text: "Centang minimal satu area reset." });
                return;
            }

            const confirm = await Swal.fire({
                icon: "warning",
                title: "Reset data sistem?",
                html: "Data yang dipilih akan dihapus permanen. Lanjutkan?",
                showCancelButton: true,
                confirmButtonText: "Ya, reset",
                cancelButtonText: "Batal",
                confirmButtonColor: "#dc3545"
            });
            if (!confirm.isConfirmed) {
                return;
            }

            btnExecute.disabled = true;
            try {
                const res = await fetch("/api/system-reset", {
                    ...fetchOpts(),
                    method: "POST",
                    body: JSON.stringify({
                        confirmPhrase: confirmInput.value.trim(),
                        ...flags
                    })
                });
                const json = await readApiJson(res);
                if (!res.ok || !json.ok) {
                    throw new Error(formatApiErrorMessage(json, "Reset gagal."));
                }
                await Swal.fire({
                    icon: "success",
                    title: "Selesai",
                    text: json.message || "Reset berhasil.",
                    confirmButtonText: "OK"
                });
                confirmInput.value = "";
                syncExecuteButton();
                await loadPreview();
            } catch (e) {
                await Swal.fire({ icon: "error", title: "Gagal", text: e.message || "Error" });
            } finally {
                syncExecuteButton();
            }
        });

        syncCategoryCheckbox();
        syncExecuteButton();
        await loadPreview();
        })();
    </script>
</body>
</html>
