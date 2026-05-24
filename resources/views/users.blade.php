<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="./header.css" rel="stylesheet">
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
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 mb-0">User Wali Murid</h2>
                    <button class="btn btn-info btn-sm" id="btn-add-user-wali">Tambah User Wali</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Nama</th>
                                <th>Siswa tertaut (UID &amp; nama)</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="user-table-wali"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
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
                    <div class="mb-0">
                        <label for="user-student-uid" class="form-label">Siswa tertaut (khusus wali)</label>
                        <select id="user-student-uid" class="form-select">
                            <option value="">— Pilih siswa —</option>
                        </select>
                        <div class="form-text">Pilih dari daftar UID dan nama siswa. Siswa yang sudah tertaut ke akun wali lain tidak ditampilkan (kecuali saat mengedit akun wali yang sama).</div>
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
        const userModal = new bootstrap.Modal(document.getElementById("userModal"));
        const roleSelect = document.getElementById("user-role");
        const uidSelect = document.getElementById("user-student-uid");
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

        function rebuildStudentUidSelect(selectedUid) {
            const selected = selectedUid ? String(selectedUid) : "";
            const isWaliRole = roleSelect.value === "wali";
            const takenByOther = isWaliRole ? getStudentUidsTakenByOtherWali(editingUserId) : new Set();

            uidSelect.replaceChildren();
            const placeholder = document.createElement("option");
            placeholder.value = "";
            placeholder.textContent = "— Pilih siswa —";
            uidSelect.appendChild(placeholder);
            const sorted = [...studentsCache]
                .filter((s) => !takenByOther.has(s.uid))
                .sort((a, b) => String(a.nama || "").localeCompare(String(b.nama || ""), "id"));
            for (const s of sorted) {
                const opt = document.createElement("option");
                opt.value = s.uid;
                opt.textContent = `${s.uid} — ${s.nama || "-"}`;
                uidSelect.appendChild(opt);
            }
            if (selected && !sorted.some((s) => s.uid === selected)) {
                const opt = document.createElement("option");
                opt.value = selected;
                opt.textContent = `${selected} — (tidak terdaftar di kartu siswa)`;
                uidSelect.appendChild(opt);
            }
            uidSelect.value = selected;
        }

        function formatSiswaTertaut(uid) {
            if (!uid) {
                return "-";
            }
            const row = studentsCache.find((s) => s.uid === uid);
            return row ? `${row.uid} — ${row.nama || "-"}` : uid;
        }

        function syncRoleFormState() {
            const isWali = roleSelect.value === "wali";
            uidSelect.disabled = !isWali;
            uidSelect.required = isWali;
            if (!isWali) {
                rebuildStudentUidSelect("");
            } else {
                rebuildStudentUidSelect(uidSelect.value || "");
            }
        }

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
            const studentUid = uidSelect.value.trim();

            if (formCategory === "general" && role === "wali") {
                alert("User umum tidak boleh menggunakan role wali.");
                return;
            }
            if (formCategory === "wali" && role !== "wali") {
                alert("Form wali murid harus menggunakan role wali.");
                return;
            }

            if (role === "wali" && !studentUid) {
                alert("Pilih siswa (UID dan nama) untuk akun wali murid.");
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
