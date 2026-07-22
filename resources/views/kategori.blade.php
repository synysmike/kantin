<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Kategori Produk</title>
    @include('partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="./header.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-4">
        <div id="app-header"></div>
        <div class="alert alert-info small" role="alert">
            Isi hanya <strong>3 huruf atau angka</strong> sebagai awalan nomor faktur (misalnya <code>MKN</code>).
            Bagian setelahnya—tanggal, jam, dan kode unik—<strong>dibuat otomatis oleh sistem</strong> ketika kasir menyimpan produk.
        </div>
        <div class="d-flex flex-wrap gap-2 mb-4">
            <button class="btn btn-primary" id="btn-add-category" type="button">Tambah Kategori</button>
            <a class="btn btn-outline-secondary" href="./produk">Kelola Produk</a>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Awalan faktur (3)</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="category-table"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <div class="modal fade" id="categoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="category-modal-title">Tambah Kategori</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="category-name" class="form-label">Nama kategori</label>
                        <input type="text" id="category-name" class="form-control" maxlength="120">
                    </div>
                    <div class="mb-3">
                        <label for="category-prefix" class="form-label">Awalan nomor faktur (tepat 3 karakter)</label>
                        <input type="text" id="category-prefix" class="form-control text-uppercase font-monospace" maxlength="3" minlength="3" pattern="[A-Za-z0-9]{3}" inputmode="text" autocomplete="off" placeholder="MKN">
                        <div class="form-text">Contoh nomor lengkap saat simpan produk: <span id="category-format-sample" class="font-monospace">—</span></div>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="category-active" checked>
                        <label class="form-check-label" for="category-active">Kategori aktif</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Batal</button>
                    <button class="btn btn-primary" id="btn-save-category" type="button">Simpan</button>
                </div>
            </div>
        </div>
    </div>

    <script src="./auth.js"></script>
    <script src="./header.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        requireModuleAccess("kategoriProduk");
        renderAppHeader("app-header", {
            title: "Master Kategori Produk",
            subtitle: "Awalan 3 karakter per kategori — sisa nomor faktur otomatis saat simpan produk",
            backHref: "./index"
        });

        const fetchOpts = { credentials: "same-origin" };
        let categoriesCache = [];
        let editingCategoryId = "";
        const categoryModal = new bootstrap.Modal(document.getElementById("categoryModal"));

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

        function previewFullNoFaktur(prefixRaw) {
            const now = new Date();
            const Y = String(now.getFullYear());
            const m = pad2(now.getMonth() + 1);
            const d = pad2(now.getDate());
            const Ymd = Y + m + d;
            const His = pad2(now.getHours()) + pad2(now.getMinutes()) + pad2(now.getSeconds());
            const p = normalizePrefix3(prefixRaw);
            return `${p}-${Ymd}-${His}-AB12`;
        }

        function updateFormatSample() {
            const prefix = document.getElementById("category-prefix").value;
            document.getElementById("category-format-sample").textContent = previewFullNoFaktur(prefix);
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

        function clearCategoryForm() {
            document.getElementById("category-name").value = "";
            document.getElementById("category-prefix").value = "";
            document.getElementById("category-active").checked = true;
            updateFormatSample();
        }

        function getPayload() {
            return {
                nama: document.getElementById("category-name").value.trim(),
                prefixFaktur: document.getElementById("category-prefix").value.trim().toUpperCase(),
                aktif: document.getElementById("category-active").checked
            };
        }

        function openCreateModal() {
            editingCategoryId = "";
            document.getElementById("category-modal-title").textContent = "Tambah Kategori";
            clearCategoryForm();
            categoryModal.show();
        }

        function openEditModal(id) {
            const row = categoriesCache.find((c) => String(c.id) === String(id));
            if (!row) {
                alert("Kategori tidak ditemukan.");
                return;
            }
            editingCategoryId = String(row.id);
            document.getElementById("category-modal-title").textContent = "Edit Kategori";
            document.getElementById("category-name").value = row.nama || "";
            document.getElementById("category-prefix").value = row.prefixFaktur || "";
            document.getElementById("category-active").checked = row.aktif !== false;
            updateFormatSample();
            categoryModal.show();
        }

        function renderCategoryTable() {
            const tableBody = document.getElementById("category-table");
            if (!categoriesCache.length) {
                tableBody.innerHTML = `<tr><td colspan="4" class="text-center text-secondary">Belum ada kategori.</td></tr>`;
                return;
            }

            tableBody.innerHTML = [...categoriesCache]
                .sort((a, b) => String(a.nama).localeCompare(String(b.nama), "id"))
                .map((item) => {
                    return `<tr>
                        <td>${item.nama}</td>
                        <td><code class="small">${item.prefixFaktur || ""}</code></td>
                        <td>${item.aktif === false ? "Nonaktif" : "Aktif"}</td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary me-1" data-action="edit" data-id="${item.id}">Edit</button>
                            <button type="button" class="btn btn-sm btn-outline-danger" data-action="delete" data-id="${item.id}">Hapus</button>
                        </td>
                    </tr>`;
                })
                .join("");
        }

        document.getElementById("category-name").addEventListener("input", updateFormatSample);
        document.getElementById("category-prefix").addEventListener("input", () => {
            const el = document.getElementById("category-prefix");
            el.value = el.value.replace(/[^a-zA-Z0-9]/g, "").toUpperCase().slice(0, 3);
            updateFormatSample();
        });

        document.getElementById("btn-add-category").addEventListener("click", openCreateModal);

        document.getElementById("category-table").addEventListener("click", async (event) => {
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
                const ok = window.confirm("Hapus kategori ini? (Hanya jika tidak dipakai produk.)");
                if (!ok) {
                    return;
                }
                const response = await fetch(`/api/product-categories/${encodeURIComponent(id)}`, { method: "DELETE", ...fetchOpts });
                const result = await response.json();
                if (!response.ok || !result.ok) {
                    alert(result.message || "Gagal menghapus.");
                    return;
                }
                await fetchCategories();
                renderCategoryTable();
            }
        });

        document.getElementById("btn-save-category").addEventListener("click", async () => {
            const payload = getPayload();
            if (!payload.nama) {
                alert("Nama kategori wajib diisi.");
                return;
            }
            if (!/^[A-Za-z0-9]{3}$/.test(payload.prefixFaktur)) {
                alert("Awalan faktur wajib tepat 3 huruf atau angka (contoh: MKN).");
                return;
            }

            let response;
            if (editingCategoryId) {
                response = await fetch(`/api/product-categories/${encodeURIComponent(editingCategoryId)}`, {
                    method: "PUT",
                    headers: { "Content-Type": "application/json" },
                    ...fetchOpts,
                    body: JSON.stringify(payload)
                });
            } else {
                response = await fetch("/api/product-categories", {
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

            categoryModal.hide();
            await fetchCategories();
            renderCategoryTable();
        });

        (async () => {
            try {
                await fetchCategories();
                renderCategoryTable();
            } catch (e) {
                alert(e.message || "Gagal memuat kategori. Pastikan sudah login sebagai admin/kasir.");
            }
        })();
    </script>
</body>
</html>
