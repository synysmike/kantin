<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Slide Background Login</title>
    @include('partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="./header.css" rel="stylesheet">
    <style>
        .slide-thumb {
            width: 120px;
            height: 72px;
            object-fit: cover;
            border-radius: 0.5rem;
            border: 1px solid rgba(148, 163, 184, 0.35);
            background: #f1f5f9;
        }
        .slide-thumb-placeholder {
            width: 120px;
            height: 72px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 0.5rem;
            border: 1px dashed rgba(148, 163, 184, 0.5);
            color: #94a3b8;
            font-size: 0.75rem;
        }
    </style>
</head>
<body class="bg-light">
    <main class="container py-4">
        <div id="app-header"></div>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h2 class="h5 mb-1">Slide background halaman login</h2>
                        <p class="small text-secondary mb-0">Tambah gambar lewat unggah file atau URL. Hanya slide aktif yang diputar di login.</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-slide">Tambah slide</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Pratinjau</th>
                                <th>Judul</th>
                                <th>Sumber</th>
                                <th>Urutan</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="slide-table-body">
                            <tr><td colspan="6" class="text-center text-secondary">Memuat…</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <div class="modal fade" id="slideModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="slide-modal-title">Tambah slide</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="slide-judul" class="form-label">Judul (opsional)</label>
                        <input type="text" id="slide-judul" class="form-control" placeholder="Contoh: Gedung sekolah">
                    </div>
                    <div class="mb-3">
                        <label class="form-label d-block">Sumber gambar</label>
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="slide-source" id="source-file" value="file" checked>
                            <label class="btn btn-outline-primary" for="source-file">Unggah file</label>
                            <input type="radio" class="btn-check" name="slide-source" id="source-url" value="url">
                            <label class="btn btn-outline-primary" for="source-url">Link URL</label>
                        </div>
                    </div>
                    <div class="mb-3" id="wrap-file">
                        <label for="slide-file" class="form-label">Berkas gambar</label>
                        <input type="file" id="slide-file" class="form-control" accept="image/png,image/jpeg,image/webp,image/gif,.png,.jpg,.jpeg,.webp,.gif">
                        <div class="form-text" id="slide-file-hint">PNG/JPG/WEBP/GIF · maks. 8 MB.</div>
                    </div>
                    <div class="mb-3 d-none" id="wrap-url">
                        <label for="slide-url" class="form-label">URL gambar</label>
                        <input type="url" id="slide-url" class="form-control" placeholder="https://…">
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label for="slide-order" class="form-label">Urutan</label>
                            <input type="number" id="slide-order" class="form-control" min="0" max="9999" value="0">
                        </div>
                        <div class="col-6 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="slide-active" checked>
                                <label class="form-check-label" for="slide-active">Aktif di login</label>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 text-center">
                        <img id="slide-preview" class="slide-thumb d-none" alt="Pratinjau">
                        <div id="slide-preview-empty" class="slide-thumb-placeholder mx-auto">Pratinjau</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="btn-save-slide">Simpan</button>
                </div>
            </div>
        </div>
    </div>

    <script src="./auth.js"></script>
    <script src="./header.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        requireModuleAccess("loginBackgrounds");
        renderAppHeader("app-header", {
            title: "Slide Background Login",
            subtitle: "Kelola gambar slideshow halaman login",
            backHref: "./index"
        });

        const modalEl = document.getElementById("slideModal");
        const modal = new bootstrap.Modal(modalEl);
        let editingId = null;
        let slidesCache = [];

        function fetchOpts(overrides = {}) {
            return typeof kantinFetchOpts === "function" ? kantinFetchOpts(overrides) : { credentials: "same-origin", ...overrides };
        }

        function esc(v) {
            return String(v ?? "")
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;");
        }

        function currentSourceType() {
            return document.querySelector('input[name="slide-source"]:checked')?.value || "file";
        }

        function syncSourceUi() {
            const isFile = currentSourceType() === "file";
            document.getElementById("wrap-file").classList.toggle("d-none", !isFile);
            document.getElementById("wrap-url").classList.toggle("d-none", isFile);
        }

        function setPreview(url) {
            const img = document.getElementById("slide-preview");
            const empty = document.getElementById("slide-preview-empty");
            if (url) {
                img.src = url;
                img.classList.remove("d-none");
                empty.classList.add("d-none");
            } else {
                img.removeAttribute("src");
                img.classList.add("d-none");
                empty.classList.remove("d-none");
            }
        }

        function openCreate() {
            editingId = null;
            document.getElementById("slide-modal-title").textContent = "Tambah slide";
            document.getElementById("slide-judul").value = "";
            document.getElementById("source-file").checked = true;
            document.getElementById("slide-file").value = "";
            document.getElementById("slide-url").value = "";
            document.getElementById("slide-order").value = String((slidesCache.length || 0) + 1);
            document.getElementById("slide-active").checked = true;
            document.getElementById("slide-file-hint").textContent = "PNG/JPG/WEBP/GIF · maks. 8 MB.";
            syncSourceUi();
            setPreview("");
            modal.show();
        }

        function openEdit(id) {
            const row = slidesCache.find((s) => s.id === id);
            if (!row) {
                alert("Slide tidak ditemukan.");
                return;
            }
            editingId = id;
            document.getElementById("slide-modal-title").textContent = "Edit slide";
            document.getElementById("slide-judul").value = row.judul || "";
            if (row.sourceType === "url") {
                document.getElementById("source-url").checked = true;
                document.getElementById("slide-url").value = row.imageUrl || row.url || "";
                document.getElementById("slide-file").value = "";
                document.getElementById("slide-file-hint").textContent = "Kosongkan file jika hanya mengubah URL/metadata.";
            } else {
                document.getElementById("source-file").checked = true;
                document.getElementById("slide-url").value = "";
                document.getElementById("slide-file").value = "";
                document.getElementById("slide-file-hint").textContent = "Kosongkan untuk mempertahankan file yang ada; unggah file baru untuk mengganti.";
            }
            document.getElementById("slide-order").value = String(row.sortOrder ?? 0);
            document.getElementById("slide-active").checked = !!row.isActive;
            syncSourceUi();
            setPreview(row.url || "");
            modal.show();
        }

        function renderTable() {
            const body = document.getElementById("slide-table-body");
            if (!slidesCache.length) {
                body.innerHTML = `<tr><td colspan="6" class="text-center text-secondary">Belum ada slide. Tambahkan file atau URL.</td></tr>`;
                return;
            }
            body.innerHTML = slidesCache
                .map((row) => {
                    const thumb = row.url
                        ? `<img class="slide-thumb" src="${esc(row.url)}" alt="">`
                        : `<div class="slide-thumb-placeholder">—</div>`;
                    const sumber = row.sourceType === "file"
                        ? `<span class="badge text-bg-secondary">File</span>`
                        : `<span class="badge text-bg-info">URL</span>`;
                    const status = row.isActive
                        ? `<span class="badge text-bg-success">Aktif</span>`
                        : `<span class="badge text-bg-secondary">Nonaktif</span>`;
                    return `<tr>
                        <td>${thumb}</td>
                        <td>${esc(row.judul || "—")}</td>
                        <td>${sumber}<div class="small text-muted text-truncate" style="max-width:14rem" title="${esc(row.url)}">${esc(row.url || "")}</div></td>
                        <td>${esc(row.sortOrder)}</td>
                        <td>${status}</td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary me-1" data-action="edit" data-id="${row.id}">Edit</button>
                            <button type="button" class="btn btn-sm btn-outline-danger" data-action="delete" data-id="${row.id}">Hapus</button>
                        </td>
                    </tr>`;
                })
                .join("");
        }

        async function reloadSlides() {
            const response = await fetch("/api/login-backgrounds/manage", fetchOpts());
            const result = await readApiJson(response);
            if (!response.ok || !result.ok) {
                throw new Error(result.message || "Gagal memuat slide.");
            }
            slidesCache = result.data || [];
            renderTable();
        }

        document.querySelectorAll('input[name="slide-source"]').forEach((el) => {
            el.addEventListener("change", syncSourceUi);
        });

        document.getElementById("slide-file").addEventListener("change", () => {
            const file = document.getElementById("slide-file").files?.[0];
            if (file) {
                setPreview(URL.createObjectURL(file));
            }
        });

        document.getElementById("slide-url").addEventListener("change", () => {
            const url = document.getElementById("slide-url").value.trim();
            if (url) {
                setPreview(url);
            }
        });

        document.getElementById("btn-add-slide").addEventListener("click", openCreate);

        document.getElementById("slide-table-body").addEventListener("click", async (event) => {
            const btn = event.target.closest("button[data-action]");
            if (!btn) return;
            const id = Number(btn.dataset.id);
            if (btn.dataset.action === "edit") {
                openEdit(id);
                return;
            }
            if (btn.dataset.action === "delete") {
                if (!window.confirm("Hapus slide ini?")) return;
                const response = await fetch(`/api/login-backgrounds/manage/${id}`, fetchOpts({ method: "DELETE" }));
                const result = await readApiJson(response);
                if (!response.ok || !result.ok) {
                    alert(result.message || "Gagal menghapus.");
                    return;
                }
                await reloadSlides();
            }
        });

        document.getElementById("btn-save-slide").addEventListener("click", async () => {
            const sourceType = currentSourceType();
            const judul = document.getElementById("slide-judul").value.trim();
            const sortOrder = Number(document.getElementById("slide-order").value || 0);
            const isActive = document.getElementById("slide-active").checked;
            const file = document.getElementById("slide-file").files?.[0];
            const imageUrl = document.getElementById("slide-url").value.trim();

            if (sourceType === "file" && !editingId && !file) {
                alert("Pilih berkas gambar.");
                return;
            }
            if (sourceType === "url" && !imageUrl) {
                alert("Isi URL gambar.");
                return;
            }

            let response;
            if (sourceType === "file" || file) {
                const body = new FormData();
                body.append("judul", judul);
                body.append("sourceType", sourceType);
                body.append("sortOrder", String(sortOrder));
                body.append("isActive", isActive ? "1" : "0");
                if (sourceType === "url") {
                    body.append("imageUrl", imageUrl);
                }
                if (file) {
                    body.append("file", file);
                }
                const url = editingId
                    ? `/api/login-backgrounds/manage/${editingId}`
                    : "/api/login-backgrounds/manage";
                // Laravel: PUT via method spoof for FormData
                if (editingId) {
                    body.append("_method", "PUT");
                    response = await fetch(url, fetchOpts({ method: "POST", body }));
                } else {
                    response = await fetch(url, fetchOpts({ method: "POST", body }));
                }
            } else {
                const payload = { judul, sourceType, imageUrl, sortOrder, isActive };
                if (editingId) {
                    response = await fetch(`/api/login-backgrounds/manage/${editingId}`, fetchOpts({
                        method: "PUT",
                        headers: { "Content-Type": "application/json" },
                        body: JSON.stringify(payload)
                    }));
                } else {
                    response = await fetch("/api/login-backgrounds/manage", fetchOpts({
                        method: "POST",
                        headers: { "Content-Type": "application/json" },
                        body: JSON.stringify(payload)
                    }));
                }
            }

            // Fix typo application.jason if I accidentally typed it
            let result;
            try {
                result = await readApiJson(response);
            } catch (e) {
                alert(e.message || "Respons tidak valid.");
                return;
            }
            if (!response.ok || !result.ok) {
                alert(formatApiErrorMessage(result, "Gagal menyimpan slide."));
                return;
            }
            modal.hide();
            await reloadSlides();
        });

        (async () => {
            try {
                await reloadSlides();
            } catch (e) {
                alert(e.message || "Gagal memuat data.");
            }
        })();
    </script>
</body>
</html>
