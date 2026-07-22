<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User</title>
    @include('partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="./header.css" rel="stylesheet">
    <style>
        #student-select-wrap.is-disabled {
            opacity: 0.65;
            pointer-events: none;
        }
        .student-combo {
            position: relative;
        }
        .student-combo-toggle {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            width: 100%;
            text-align: left;
            background: #fff;
        }
        .student-combo-toggle .combo-label {
            flex: 1;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .student-combo-panel {
            position: absolute;
            left: 0;
            right: 0;
            top: calc(100% + 4px);
            z-index: 5;
            background: #fff;
            border: 1px solid rgba(148, 163, 184, 0.45);
            border-radius: 0.5rem;
            box-shadow: 0 0.5rem 1.25rem rgba(15, 23, 42, 0.12);
            display: none;
            overflow: hidden;
        }
        .student-combo.is-open .student-combo-panel {
            display: block;
        }
        .student-combo-search {
            border: 0;
            border-bottom: 1px solid rgba(148, 163, 184, 0.35);
            border-radius: 0;
            box-shadow: none !important;
        }
        .student-combo-list {
            max-height: 220px;
            overflow-y: auto;
            margin: 0;
            padding: 0.25rem 0;
            list-style: none;
        }
        .student-combo-list button {
            display: block;
            width: 100%;
            border: 0;
            background: transparent;
            text-align: left;
            padding: 0.45rem 0.85rem;
            font-size: 0.9rem;
        }
        .student-combo-list button:hover,
        .student-combo-list button:focus {
            background: #eff6ff;
            outline: none;
        }
        .student-combo-list button.is-selected {
            background: #dbeafe;
            font-weight: 600;
        }
        .student-combo-empty {
            padding: 0.65rem 0.85rem;
            color: #64748b;
            font-size: 0.85rem;
        }
    </style>
</head>
<body class="bg-light">
    <main class="container py-4">
        <div id="app-header"></div>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 mb-0">User Umum (Admin & Kasir)</h2>
                    <button class="btn btn-primary btn-sm" id="btn-add-user-general">Tambah User Umum</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Nama</th>
                                <th>Role</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="user-table-general"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h5 mb-0">User Wali Murid</h2>
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-outline-secondary btn-sm" id="btn-download-wali-template" type="button">Unduh Template Excel</button>
                        <input type="file" id="wali-bulk-file" class="d-none" accept=".xlsx,.xls,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
                        <button class="btn btn-outline-primary btn-sm" id="btn-import-wali-bulk" type="button">Impor Excel Wali</button>
                        <button class="btn btn-info btn-sm" id="btn-add-user-wali" type="button">Tambah User Wali</button>
                    </div>
                </div>
                <p class="small text-secondary mb-3 mb-md-3">Impor massal: kolom <code>username</code>, <code>nama</code>, <code>password</code>, dan <code>nis</code> (NIS siswa sudah terdaftar di Kartu Siswa agar akun otomatis tertaut).</p>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Nama</th>
                                <th>Siswa tertaut (NIS &amp; nama)</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="user-table-wali"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true" data-bs-focus="false">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="user-modal-title">Tambah User</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="user-username" class="form-label">Username</label>
                        <input type="text" id="user-username" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="user-nama" class="form-label">Nama</label>
                        <input type="text" id="user-nama" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="user-password" class="form-label">Password</label>
                        <input type="password" autocomplete="new-password" id="user-password" class="form-control">
                        <div class="form-text" id="user-password-help"></div>
                    </div>
                    <div class="mb-3">
                        <label for="user-role" class="form-label">Role</label>
                        <select id="user-role" class="form-select">
                            <option value="admin">Admin</option>
                            <option value="kasir">Kasir</option>
                            <option value="wali">Wali Murid</option>
                        </select>
                    </div>
                    <div class="mb-0" id="student-select-wrap">
                        <label class="form-label" for="student-combo-toggle">Siswa tertaut (khusus wali)</label>
                        <input type="hidden" id="user-student-uid" value="">
                        <div class="student-combo" id="student-combo">
                            <button type="button" class="form-select student-combo-toggle" id="student-combo-toggle" aria-expanded="false" aria-haspopup="listbox">
                                <span class="combo-label text-secondary" id="student-combo-label">— Pilih siswa —</span>
                                <span aria-hidden="true">▾</span>
                            </button>
                            <div class="student-combo-panel" id="student-combo-panel" role="listbox" hidden>
                                <input type="search" class="form-control student-combo-search" id="student-combo-search" placeholder="Cari NIS / nama / kelas…" autocomplete="off">
                                <ul class="student-combo-list" id="student-combo-list"></ul>
                            </div>
                        </div>
                        <div class="form-text">Ketik untuk mencari NIS / nama. Siswa yang sudah tertaut ke akun wali lain tidak ditampilkan (kecuali saat mengedit akun wali yang sama).</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary" id="btn-save-user">Simpan</button>
                </div>
            </div>
        </div>
    </div>

    <script src="./auth.js"></script>
    <script src="./header.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        requireModuleAccess("users");
        renderAppHeader("app-header", {
            title: "Kelola User",
            subtitle: "Manajemen akun admin, kasir, dan wali murid",
            backHref: "./index"
        });

        let editingUserId = null;
        let formCategory = "general";
        let usersCache = [];
        let studentsCache = [];
        let studentOptions = [];
        const userModalEl = document.getElementById("userModal");
        const userModal = new bootstrap.Modal(userModalEl);
        const roleSelect = document.getElementById("user-role");
        const studentUidInput = document.getElementById("user-student-uid");
        const studentSelectWrap = document.getElementById("student-select-wrap");
        const studentCombo = document.getElementById("student-combo");
        const studentComboToggle = document.getElementById("student-combo-toggle");
        const studentComboLabel = document.getElementById("student-combo-label");
        const studentComboPanel = document.getElementById("student-combo-panel");
        const studentComboSearch = document.getElementById("student-combo-search");
        const studentComboList = document.getElementById("student-combo-list");
        const passwordInput = document.getElementById("user-password");
        const passwordHelp = document.getElementById("user-password-help");

        async function fetchStudents() {
            const response = await fetch("/api/students");
            const result = await response.json();
            if (!response.ok || !result.ok) {
                throw new Error(result.message || "Gagal memuat daftar siswa.");
            }
            studentsCache = result.data || [];
            return studentsCache;
        }

        function getStudentUidsTakenByOtherWali(excludeUserId) {
            const taken = new Set();
            for (const u of usersCache) {
                if (u.role !== "wali" || !u.studentUid) {
                    continue;
                }
                if (excludeUserId != null && u.id === excludeUserId) {
                    continue;
                }
                taken.add(u.studentUid);
            }
            return taken;
        }

        function getSelectedStudentUid() {
            return String(studentUidInput.value || "").trim();
        }

        function setStudentComboOpen(open) {
            studentCombo.classList.toggle("is-open", open);
            studentComboPanel.hidden = !open;
            studentComboToggle.setAttribute("aria-expanded", open ? "true" : "false");
            if (open) {
                studentComboSearch.value = "";
                renderStudentComboList("");
                setTimeout(() => studentComboSearch.focus(), 0);
            }
        }

        function closeStudentCombo() {
            setStudentComboOpen(false);
        }

        function studentLabel(student, fallbackUid) {
            if (!student) {
                return fallbackUid ? `${fallbackUid} — (tidak terdaftar di kartu siswa)` : "— Pilih siswa —";
            }
            const nis = student.noInduk || student.uid || fallbackUid || "-";
            const nama = student.nama || "-";
            const kelas = student.kelas ? ` · ${student.kelas}` : "";
            return `${nis} — ${nama}${kelas}`;
        }

        function setSelectedStudent(uid, labelText) {
            const value = uid ? String(uid) : "";
            studentUidInput.value = value;
            if (!value) {
                studentComboLabel.textContent = "— Pilih siswa —";
                studentComboLabel.classList.add("text-secondary");
                return;
            }
            studentComboLabel.textContent = labelText || value;
            studentComboLabel.classList.remove("text-secondary");
        }

        function renderStudentComboList(query) {
            const q = String(query || "").trim().toLowerCase();
            const selected = getSelectedStudentUid();
            const filtered = !q
                ? studentOptions
                : studentOptions.filter((opt) => opt.search.includes(q));

            if (!filtered.length) {
                studentComboList.innerHTML = `<li class="student-combo-empty">Tidak ada siswa yang cocok.</li>`;
                return;
            }

            studentComboList.innerHTML = filtered
                .map((opt) => {
                    const selectedCls = opt.uid === selected ? " is-selected" : "";
                    return `<li>
                        <button type="button" class="${selectedCls.trim()}" data-uid="${escapeAttr(opt.uid)}" role="option">
                            ${escapeHtml(opt.label)}
                        </button>
                    </li>`;
                })
                .join("");
        }

        function escapeHtml(value) {
            return String(value ?? "")
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;");
        }

        function escapeAttr(value) {
            return escapeHtml(value).replace(/'/g, "&#39;");
        }

        function rebuildStudentUidSelect(selectedUid) {
            const selected = selectedUid ? String(selectedUid) : "";
            const isWaliRole = roleSelect.value === "wali";
            const takenByOther = isWaliRole ? getStudentUidsTakenByOtherWali(editingUserId) : new Set();

            closeStudentCombo();

            studentOptions = [...studentsCache]
                .filter((s) => !takenByOther.has(s.uid))
                .sort((a, b) => String(a.nama || "").localeCompare(String(b.nama || ""), "id"))
                .map((s) => {
                    const label = studentLabel(s);
                    return {
                        uid: String(s.uid),
                        label,
                        search: `${s.noInduk || ""} ${s.nama || ""} ${s.kelas || ""} ${s.uid || ""}`.toLowerCase()
                    };
                });

            if (selected && !studentOptions.some((o) => o.uid === selected)) {
                const orphanLabel = studentLabel(null, selected);
                studentOptions.unshift({
                    uid: selected,
                    label: orphanLabel,
                    search: selected.toLowerCase()
                });
            }

            if (selected) {
                const match = studentOptions.find((o) => o.uid === selected);
                setSelectedStudent(selected, match ? match.label : studentLabel(null, selected));
            } else {
                setSelectedStudent("", "");
            }

            if (isWaliRole) {
                studentSelectWrap.classList.remove("is-disabled");
                studentComboToggle.disabled = false;
                studentComboSearch.disabled = false;
            } else {
                studentSelectWrap.classList.add("is-disabled");
                studentComboToggle.disabled = true;
                studentComboSearch.disabled = true;
                setSelectedStudent("", "");
            }

            renderStudentComboList("");
        }

        function formatSiswaTertaut(uid) {
            if (!uid) {
                return "-";
            }
            const row = studentsCache.find((s) => s.uid === uid);
            return row ? `${row.noInduk || row.uid} — ${row.nama || "-"}` : uid;
        }

        function syncRoleFormState() {
            const isWali = roleSelect.value === "wali";
            if (!isWali) {
                rebuildStudentUidSelect("");
            } else {
                rebuildStudentUidSelect(getSelectedStudentUid() || "");
            }
        }

        studentComboToggle.addEventListener("click", (event) => {
            event.preventDefault();
            if (studentComboToggle.disabled) {
                return;
            }
            setStudentComboOpen(!studentCombo.classList.contains("is-open"));
        });

        studentComboSearch.addEventListener("input", () => {
            renderStudentComboList(studentComboSearch.value);
        });

        studentComboSearch.addEventListener("keydown", (event) => {
            if (event.key === "Escape") {
                event.preventDefault();
                closeStudentCombo();
                studentComboToggle.focus();
            }
        });

        studentComboList.addEventListener("click", (event) => {
            const btn = event.target.closest("button[data-uid]");
            if (!btn) {
                return;
            }
            const uid = btn.dataset.uid || "";
            const opt = studentOptions.find((o) => o.uid === uid);
            setSelectedStudent(uid, opt ? opt.label : uid);
            closeStudentCombo();
        });

        document.addEventListener("click", (event) => {
            if (!studentCombo.contains(event.target)) {
                closeStudentCombo();
            }
        });

        userModalEl.addEventListener("hidden.bs.modal", () => {
            closeStudentCombo();
        });

        function clearUserForm() {
            document.getElementById("user-username").value = "";
            document.getElementById("user-nama").value = "";
            passwordInput.value = "";
            roleSelect.value = "admin";
            rebuildStudentUidSelect("");
            syncRoleFormState();
        }

        async function fetchUsers() {
            const response = await fetch("/api/manage-users");
            const result = await response.json();
            if (!response.ok || !result.ok) {
                throw new Error(result.message || "Gagal memuat data user.");
            }
            usersCache = result.data || [];
            return usersCache;
        }

        function findUserById(id) {
            return usersCache.find((user) => user.id === id) || null;
        }

        function renderUserTables() {
            const users = usersCache;
            const generalUsers = users.filter((user) => user.role !== "wali");
            const waliUsers = users.filter((user) => user.role === "wali");

            const generalBody = document.getElementById("user-table-general");
            const waliBody = document.getElementById("user-table-wali");

            generalBody.innerHTML = generalUsers.length
                ? generalUsers.map((user) => {
                    return `<tr>
                    <td>${user.username}</td>
                    <td>${user.nama || "-"}</td>
                    <td>${ROLE_LABELS[user.role] || user.role}</td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-outline-primary me-1" data-action="edit-general" data-user-id="${user.id}">Edit</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-action="delete" data-user-id="${user.id}" data-username="${user.username}">Hapus</button>
                    </td>
                </tr>`;
                }).join("")
                : `<tr><td colspan="4" class="text-center text-secondary">Belum ada user umum.</td></tr>`;

            waliBody.innerHTML = waliUsers.length
                ? waliUsers.map((user) => {
                    return `<tr>
                    <td>${user.username}</td>
                    <td>${user.nama || "-"}</td>
                    <td>${formatSiswaTertaut(user.studentUid)}</td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-outline-primary me-1" data-action="edit-wali" data-user-id="${user.id}">Edit</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-action="delete" data-user-id="${user.id}" data-username="${user.username}">Hapus</button>
                    </td>
                </tr>`;
                }).join("")
                : `<tr><td colspan="4" class="text-center text-secondary">Belum ada user wali.</td></tr>`;
        }

        async function reloadUserTables() {
            try {
                await fetchUsers();
                renderUserTables();
            } catch (e) {
                alert(e.message || "Gagal memuat user.");
            }
        }

        function openCreateUserModal(category) {
            editingUserId = null;
            formCategory = category;
            document.getElementById("user-modal-title").textContent = category === "wali" ? "Tambah User Wali" : "Tambah User Umum";
            document.getElementById("user-username").readOnly = false;
            passwordInput.placeholder = "";
            passwordHelp.textContent = "Wajib diisi untuk akun baru.";
            clearUserForm();
            if (category === "wali") {
                roleSelect.value = "wali";
                roleSelect.disabled = true;
            } else {
                roleSelect.value = "admin";
                roleSelect.disabled = false;
            }
            rebuildStudentUidSelect("");
            syncRoleFormState();
            userModal.show();
        }

        function openEditUserModal(userId, category) {
            const user = findUserById(userId);
            if (!user) {
                alert("User tidak ditemukan.");
                return;
            }
            editingUserId = user.id;
            formCategory = category;
            document.getElementById("user-modal-title").textContent = "Edit User";
            document.getElementById("user-username").value = user.username;
            document.getElementById("user-username").readOnly = false;
            document.getElementById("user-nama").value = user.nama || "";
            passwordInput.value = "";
            passwordInput.placeholder = "";
            passwordHelp.textContent = "Kosongkan jika tidak ingin mengubah password.";
            roleSelect.value = user.role || "kasir";
            rebuildStudentUidSelect(user.studentUid || "");
            roleSelect.disabled = category === "wali";
            if (category === "wali") {
                roleSelect.value = "wali";
            }
            syncRoleFormState();
            userModal.show();
        }

        roleSelect.addEventListener("change", syncRoleFormState);
        document.getElementById("btn-add-user-general").addEventListener("click", () => openCreateUserModal("general"));
        document.getElementById("btn-add-user-wali").addEventListener("click", () => openCreateUserModal("wali"));

        function apiFetch(url, options = {}) {
            return fetch(url, typeof kantinFetchOpts === "function" ? kantinFetchOpts(options) : { credentials: "same-origin", ...options });
        }

        async function importWaliBulk(file) {
            const body = new FormData();
            body.append("file", file);
            const response = await apiFetch("/api/manage-users/wali/import", {
                method: "POST",
                body
            });
            let result;
            try {
                result = await readApiJson(response);
            } catch (e) {
                return { ok: false, message: e.message || "Respons impor tidak valid. Login ulang lalu coba lagi." };
            }
            if (response.status === 401) {
                window.location.href = "./login";
                return { ok: false, message: "Sesi habis." };
            }
            if (response.status === 403) {
                return { ok: false, message: (result && result.message) || "Akses impor ditolak. Gunakan akun admin." };
            }
            if (!response.ok || !result.ok) {
                return { ok: false, message: (result && result.message) || "Gagal mengimpor berkas Excel." };
            }
            return { ok: true, ...(result.data || {}) };
        }

        const waliBulkFileInput = document.getElementById("wali-bulk-file");
        document.getElementById("btn-import-wali-bulk").addEventListener("click", () => {
            waliBulkFileInput.click();
        });
        waliBulkFileInput.addEventListener("change", async () => {
            const file = waliBulkFileInput.files?.[0];
            waliBulkFileInput.value = "";
            if (!file) {
                return;
            }
            const ok = window.confirm(
                `Unggah "${file.name}" dan impor akun wali?\n\n` +
                    "Baris dengan username yang sama akan diperbarui (termasuk tautan NIS). " +
                    "NIS harus sudah ada di Kartu Siswa."
            );
            if (!ok) {
                return;
            }
            const result = await importWaliBulk(file);
            if (!result.ok) {
                alert(result.message);
                return;
            }
            const errCount = result.errors?.length || 0;
            if ((result.created ?? 0) === 0 && (result.updated ?? 0) === 0 && errCount > 0) {
                const sample = result.errors
                    .slice(0, 5)
                    .map((e) => `Baris ${e.row}: ${e.message}`)
                    .join("\n");
                alert(`Tidak ada baris yang berhasil diimpor.\n\n${sample}${errCount > 5 ? "\n..." : ""}`);
                return;
            }
            const errNote = errCount ? ` Galat baris: ${errCount} (cek konsol).` : "";
            if (errCount && Array.isArray(result.errors)) {
                console.warn("Import wali errors:", result.errors);
            }
            alert(
                `Impor selesai. Baru: ${result.created ?? 0}, diperbarui: ${result.updated ?? 0}. ` +
                    `Lewati baris kosong: ${result.skipped_empty_rows ?? 0}.${errNote}`
            );
            await reloadUserTables();
        });

        document.getElementById("btn-download-wali-template").addEventListener("click", async () => {
            try {
                const response = await apiFetch("/api/manage-users/wali/template");
                if (response.status === 401) {
                    window.location.href = "./login";
                    return;
                }
                if (!response.ok) {
                    let result = {};
                    try {
                        result = await readApiJson(response);
                    } catch {
                        /* ignore */
                    }
                    alert((result && result.message) || "Gagal mengunduh template.");
                    return;
                }
                const blob = await response.blob();
                const url = URL.createObjectURL(blob);
                const a = document.createElement("a");
                a.href = url;
                a.download = "template_impor_wali_murid.xlsx";
                a.click();
                URL.revokeObjectURL(url);
            } catch (e) {
                alert(e.message || "Gagal mengunduh template.");
            }
        });

        document.body.addEventListener("click", async (event) => {
            const button = event.target.closest("button[data-action]");
            if (!button) {
                return;
            }
            const action = button.dataset.action;
            const userId = Number.parseInt(button.dataset.userId, 10);

            if (action === "edit-general") {
                openEditUserModal(userId, "general");
                return;
            }

            if (action === "edit-wali") {
                openEditUserModal(userId, "wali");
                return;
            }

            if (action === "delete") {
                const username = button.dataset.username || "";
                const ok = window.confirm(`Hapus user ${username}?`);
                if (!ok) {
                    return;
                }
                const response = await fetch(`/api/manage-users/${userId}`, {
                    method: "DELETE"
                });
                const result = await response.json();
                if (!response.ok || !result.ok) {
                    alert(result.message || "Gagal menghapus user.");
                    return;
                }
                await reloadUserTables();
            }
        });

        document.getElementById("btn-save-user").addEventListener("click", async () => {
            const username = document.getElementById("user-username").value.trim();
            const nama = document.getElementById("user-nama").value.trim();
            const password = passwordInput.value;
            const role = roleSelect.value;
            const studentUid = getSelectedStudentUid();

            if (formCategory === "general" && role === "wali") {
                alert("User umum tidak boleh menggunakan role wali.");
                return;
            }
            if (formCategory === "wali" && role !== "wali") {
                alert("Form wali murid harus menggunakan role wali.");
                return;
            }

            if (role === "wali" && !studentUid) {
                alert("Pilih siswa (NIS dan nama) untuk akun wali murid.");
                return;
            }

            if (!username || !nama) {
                alert("Username dan nama wajib diisi.");
                return;
            }

            if (!editingUserId && !password) {
                alert("Password wajib diisi untuk user baru.");
                return;
            }

            const body = { username, nama, role, studentUid };
            if (password) {
                body.password = password;
            }

            let response;
            if (editingUserId) {
                response = await fetch(`/api/manage-users/${editingUserId}`, {
                    method: "PUT",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(body)
                });
            } else {
                if (!password) {
                    alert("Password wajib diisi untuk user baru.");
                    return;
                }
                response = await fetch("/api/manage-users", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({
                        username,
                        nama,
                        password,
                        role,
                        studentUid
                    })
                });
            }

            const result = await response.json();
            if (!response.ok || !result.ok) {
                alert(result.message || "Gagal menyimpan user.");
                return;
            }

            userModal.hide();
            await reloadUserTables();
        });

        (async () => {
            try {
                await fetchStudents();
            } catch (e) {
                alert(e.message || "Gagal memuat daftar siswa; tautan wali hanya bisa dipilih setelah data siswa tersedia.");
            }
            await reloadUserTables();
        })();
    </script>
</body>
</html>
