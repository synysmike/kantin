<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Siswa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="./header.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-4">
        <div id="app-header"></div>
        <div class="d-flex flex-wrap gap-2 mb-4 align-items-center">
            <button class="btn btn-primary" id="btn-add" type="button">Tambah Siswa</button>
            <button class="btn btn-outline-secondary" id="btn-download-template" type="button">Unduh Template Excel</button>
            <input type="file" id="bulk-file" class="d-none" accept=".xlsx,.xls,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
            <button class="btn btn-outline-primary" id="btn-import-bulk" type="button">Impor Excel (massal)</button>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>UID</th>
                                <th>Nama</th>
                                <th>Kelas</th>
                                <th>Status</th>
                                <th class="text-end">Saldo</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="student-table"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <div class="modal fade" id="studentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="student-modal-title">Tambah Siswa</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="reg-uid" class="form-label">ID Kartu (UID RFID)</label>
                            <input type="text" id="reg-uid" class="form-control" placeholder="Contoh: 1099283">
                        </div>
                        <div class="col-md-6">
                            <label for="reg-no-induk" class="form-label">Nomor Induk Siswa</label>
                            <input type="text" id="reg-no-induk" class="form-control" placeholder="Contoh: 20261234">
                        </div>
                    </div>
                    <div class="row g-3 mt-1">
                        <div class="col-md-6">
                            <label for="reg-nama" class="form-label">Nama Siswa</label>
                            <input type="text" id="reg-nama" class="form-control" placeholder="Nama Lengkap">
                        </div>
                        <div class="col-md-3">
                            <label for="reg-kelas" class="form-label">Kelas</label>
                            <input type="text" id="reg-kelas" class="form-control" placeholder="Contoh: 8A">
                        </div>
                        <div class="col-md-3">
                            <label for="reg-jenis-kelamin" class="form-label">Jenis Kelamin</label>
                            <select id="reg-jenis-kelamin" class="form-select">
                                <option value="">Pilih</option>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-3 mt-1">
                        <div class="col-md-4">
                            <label for="reg-tanggal-lahir" class="form-label">Tanggal Lahir</label>
                            <input type="date" id="reg-tanggal-lahir" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label for="reg-status-kartu" class="form-label">Status Kartu</label>
                            <select id="reg-status-kartu" class="form-select">
                                <option value="Aktif">Aktif</option>
                                <option value="Nonaktif">Nonaktif</option>
                                <option value="Diblokir">Diblokir</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="reg-limit-harian" class="form-label">Limit Harian (Rp)</label>
                            <input type="number" id="reg-limit-harian" class="form-control" min="0" placeholder="Contoh: 30000">
                            <div class="form-text">Maksimal belanja per hari kalender; sisa limit reset penuh setiap berganti hari.</div>
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label for="reg-alamat-rumah" class="form-label">Alamat Rumah</label>
                        <textarea id="reg-alamat-rumah" class="form-control" rows="2" placeholder="Alamat lengkap siswa"></textarea>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="reg-nama-wali" class="form-label">Nama Wali</label>
                            <input type="text" id="reg-nama-wali" class="form-control" placeholder="Nama orang tua/wali">
                        </div>
                        <div class="col-md-6">
                            <label for="reg-nohp-wali" class="form-label">No. HP Wali</label>
                            <input type="tel" id="reg-nohp-wali" class="form-control" placeholder="08xxxxxxxxxx">
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label for="reg-alergi-makanan" class="form-label">Alergi Makanan</label>
                        <input type="text" id="reg-alergi-makanan" class="form-control" placeholder="Contoh: Udang, kacang (opsional)">
                    </div>
                    <div class="mb-3">
                        <label for="reg-catatan-khusus" class="form-label">Catatan Khusus Transaksi</label>
                        <textarea id="reg-catatan-khusus" class="form-control" rows="2"
                            placeholder="Contoh: Batasi minuman manis (opsional)"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary" id="btn-daftar">Simpan Data</button>
                </div>
            </div>
        </div>
    </div>

    <script src="./auth.js"></script>
    <script src="./app.js"></script>
    <script src="./header.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        requireModuleAccess("siswa");
        renderAppHeader("app-header", {
            title: "Kartu Siswa",
            subtitle: "Kelola data kartu dan profil siswa",
            backHref: "./index"
        });
        let editingUid = "";
        let studentsCache = [];
        let studentModal = null;

        function getStudentModal() {
            if (!studentModal) {
                studentModal = new bootstrap.Modal(document.getElementById("studentModal"));
            }
            return studentModal;
        }

        function apiFetch(url, options = {}) {
            return fetch(url, typeof kantinFetchOpts === "function" ? kantinFetchOpts(options) : { credentials: "same-origin", ...options });
        }

        function formatRupiah(value) {
            return `Rp${(value || 0).toLocaleString("id-ID")}`;
        }

        function getFormDetail() {
            return {
                noInduk: document.getElementById("reg-no-induk").value.trim(),
                kelas: document.getElementById("reg-kelas").value.trim(),
                jenisKelamin: document.getElementById("reg-jenis-kelamin").value,
                tanggalLahir: document.getElementById("reg-tanggal-lahir").value,
                statusKartu: document.getElementById("reg-status-kartu").value,
                limitHarian: document.getElementById("reg-limit-harian").value,
                alamatRumah: document.getElementById("reg-alamat-rumah").value.trim(),
                namaWali: document.getElementById("reg-nama-wali").value.trim(),
                noHpWali: document.getElementById("reg-nohp-wali").value.trim(),
                alergiMakanan: document.getElementById("reg-alergi-makanan").value.trim(),
                catatanKhusus: document.getElementById("reg-catatan-khusus").value.trim()
            };
        }

        function clearForm() {
            [
                "reg-uid",
                "reg-no-induk",
                "reg-nama",
                "reg-kelas",
                "reg-tanggal-lahir",
                "reg-limit-harian",
                "reg-alamat-rumah",
                "reg-nama-wali",
                "reg-nohp-wali",
                "reg-alergi-makanan",
                "reg-catatan-khusus"
            ].forEach((id) => {
                document.getElementById(id).value = "";
            });
            document.getElementById("reg-jenis-kelamin").value = "";
            document.getElementById("reg-status-kartu").value = "Aktif";
        }

        function openCreateModal() {
            editingUid = "";
            document.getElementById("student-modal-title").textContent = "Tambah Siswa";
            document.getElementById("reg-uid").readOnly = false;
            clearForm();
            getStudentModal().show();
        }

        function findStudentByUid(uid) {
            return studentsCache.find((student) => student.uid === uid) || null;
        }

        async function fetchStudents() {
            if (typeof ensureApiToken === "function") {
                await ensureApiToken();
            }
            const response = await apiFetch("/api/students");
            if (response.status === 401) {
                window.location.href = "./login";
                throw new Error("Sesi habis. Silakan login ulang.");
            }
            let result;
            try {
                result = await response.json();
            } catch {
                throw new Error("Respons server tidak valid. Login ulang lalu coba lagi.");
            }
            if (response.status === 403) {
                throw new Error(formatApiErrorMessage(result, "Akses ditolak. Login ulang sebagai admin."));
            }
            if (!response.ok || !result.ok) {
                throw new Error(formatApiErrorMessage(result, "Gagal mengambil data siswa."));
            }
            if (!Array.isArray(result.data)) {
                throw new Error("Format data siswa tidak valid.");
            }

            studentsCache = result.data;
            return studentsCache;
        }

        async function createStudent(payload) {
            const response = await apiFetch("/api/students", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(payload)
            });
            const result = await readApiJson(response);
            if (!response.ok || !result.ok) {
                return { ok: false, message: result.message || "Gagal menyimpan data siswa." };
            }

            return { ok: true, data: result.data };
        }

        async function updateStudent(uid, payload) {
            const response = await apiFetch(`/api/students/${encodeURIComponent(uid)}`, {
                method: "PUT",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(payload)
            });
            const result = await readApiJson(response);
            if (!response.ok || !result.ok) {
                return { ok: false, message: result.message || "Gagal memperbarui data siswa." };
            }

            return { ok: true, data: result.data };
        }

        async function removeStudent(uid) {
            const response = await apiFetch(`/api/students/${encodeURIComponent(uid)}`, {
                method: "DELETE"
            });
            const result = await readApiJson(response);
            if (!response.ok || !result.ok) {
                return { ok: false, message: result.message || "Gagal menghapus data siswa." };
            }

            return { ok: true };
        }

        async function importStudentsBulk(file) {
            const body = new FormData();
            body.append("file", file);
            const response = await apiFetch("/api/students/import", {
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
                return { ok: false, message: formatApiErrorMessage(result, "Akses impor ditolak. Gunakan akun admin.") };
            }
            if (!response.ok || !result.ok) {
                return { ok: false, message: formatApiErrorMessage(result, "Gagal mengimpor berkas Excel.") };
            }

            return { ok: true, ...(result.data || {}) };
        }

        function openEditModal(uid) {
            const student = findStudentByUid(uid);
            if (!student) {
                alert("Data siswa tidak ditemukan.");
                return;
            }

            editingUid = uid;
            document.getElementById("student-modal-title").textContent = "Edit Siswa";
            document.getElementById("reg-uid").value = uid;
            document.getElementById("reg-uid").readOnly = true;
            document.getElementById("reg-no-induk").value = student.noInduk || "";
            document.getElementById("reg-nama").value = student.nama || "";
            document.getElementById("reg-kelas").value = student.kelas || "";
            document.getElementById("reg-jenis-kelamin").value = student.jenisKelamin || "";
            document.getElementById("reg-tanggal-lahir").value = student.tanggalLahir || "";
            document.getElementById("reg-status-kartu").value = student.statusKartu || "Aktif";
            document.getElementById("reg-limit-harian").value = student.limitHarian || 0;
            document.getElementById("reg-alamat-rumah").value = student.alamatRumah || "";
            document.getElementById("reg-nama-wali").value = student.namaWali || "";
            document.getElementById("reg-nohp-wali").value = student.noHpWali || "";
            document.getElementById("reg-alergi-makanan").value = student.alergiMakanan || "";
            document.getElementById("reg-catatan-khusus").value = student.catatanKhusus || "";
            getStudentModal().show();
        }

        function renderStudentTable() {
            const students = studentsCache;
            const tableBody = document.getElementById("student-table");

            if (!students.length) {
                tableBody.innerHTML = `<tr><td colspan="6" class="text-center text-secondary">Belum ada data siswa.</td></tr>`;
                return;
            }

            tableBody.innerHTML = students
                .sort((a, b) => String(a.nama || "").localeCompare(String(b.nama || ""), "id"))
                .map((student) => {
                    return `<tr>
                        <td>${student.uid}</td>
                        <td>${student.nama || "-"}</td>
                        <td>${student.kelas || "-"}</td>
                        <td>${student.statusKartu || "-"}</td>
                        <td class="text-end">${formatRupiah(student.saldo)}</td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-primary me-1" data-action="edit" data-uid="${student.uid}">Edit</button>
                            <button class="btn btn-sm btn-outline-danger" data-action="delete" data-uid="${student.uid}">Hapus</button>
                        </td>
                    </tr>`;
                })
                .join("");
        }

        async function reloadStudentTable() {
            const tableBody = document.getElementById("student-table");
            tableBody.innerHTML = `<tr><td colspan="6" class="text-center text-secondary">Memuat data siswa…</td></tr>`;
            try {
                await fetchStudents();
                renderStudentTable();
            } catch (error) {
                tableBody.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">${error.message || "Gagal memuat data siswa."}<br><small class="text-secondary">Logout, login ulang sebagai admin, lalu buka halaman ini lagi.</small></td></tr>`;
            }
        }

        document.getElementById("btn-add").addEventListener("click", openCreateModal);

        const bulkFileInput = document.getElementById("bulk-file");
        document.getElementById("btn-import-bulk").addEventListener("click", () => {
            bulkFileInput.click();
        });
        bulkFileInput.addEventListener("change", async () => {
            const file = bulkFileInput.files?.[0];
            bulkFileInput.value = "";
            if (!file) {
                return;
            }
            const ok = window.confirm(`Unggah "${file.name}" dan impor ke database? Baris dengan UID yang sama akan diperbarui.`);
            if (!ok) {
                return;
            }
            const result = await importStudentsBulk(file);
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
                console.warn("Import row errors:", result.errors);
            }
            alert(`Impor selesai. Baru: ${result.created ?? 0}, diperbarui: ${result.updated ?? 0}. Lewati baris kosong: ${result.skipped_empty_rows ?? 0}.${errNote}`);
            await reloadStudentTable();
        });

        document.getElementById("btn-download-template").addEventListener("click", async () => {
            try {
                const response = await apiFetch("/api/students/template");
                if (response.status === 401) {
                    window.location.href = "./login";
                    return;
                }
                if (!response.ok) {
                    const result = await readApiJson(response).catch(() => ({}));
                    alert(formatApiErrorMessage(result, "Gagal mengunduh template."));
                    return;
                }
                const blob = await response.blob();
                const url = URL.createObjectURL(blob);
                const a = document.createElement("a");
                a.href = url;
                a.download = "template_impor_siswa_kantin.xlsx";
                a.click();
                URL.revokeObjectURL(url);
            } catch (e) {
                alert(e.message || "Gagal mengunduh template.");
            }
        });

        document.getElementById("student-table").addEventListener("click", async (event) => {
            const button = event.target.closest("button[data-action]");
            if (!button) {
                return;
            }

            const { action, uid } = button.dataset;
            if (action === "edit") {
                openEditModal(uid);
                return;
            }

            if (action === "delete") {
                const confirmDelete = window.confirm(`Hapus data siswa UID ${uid}?`);
                if (!confirmDelete) {
                    return;
                }
                const result = await removeStudent(uid);
                if (!result.ok) {
                    alert(result.message);
                    return;
                }
                await reloadStudentTable();
            }
        });

        document.getElementById("btn-daftar").addEventListener("click", async () => {
            const uid = document.getElementById("reg-uid").value.trim();
            const nama = document.getElementById("reg-nama").value.trim();
            const detail = getFormDetail();

            if (!uid || !nama) {
                alert("Isi data lengkap!");
                return;
            }

            if (!editingUid && findStudentByUid(uid)) {
                alert("UID sudah terdaftar. Gunakan tombol Edit pada tabel.");
                return;
            }

            const payload = {
                uid,
                nama,
                no_induk: detail.noInduk,
                kelas: detail.kelas,
                jenis_kelamin: detail.jenisKelamin,
                tanggal_lahir: detail.tanggalLahir || null,
                status_kartu: detail.statusKartu,
                limit_harian: Number.parseInt(detail.limitHarian, 10) || 0,
                alamat_rumah: detail.alamatRumah,
                nama_wali: detail.namaWali,
                no_hp_wali: detail.noHpWali,
                alergi_makanan: detail.alergiMakanan,
                catatan_khusus: detail.catatanKhusus
            };

            const result = editingUid
                ? await updateStudent(editingUid, payload)
                : await createStudent(payload);

            if (!result.ok) {
                alert(result.message);
                return;
            }

            alert(editingUid ? "Data siswa berhasil diperbarui." : "Data siswa berhasil disimpan.");
            getStudentModal().hide();
            await reloadStudentTable();
        });

        (async () => {
            await reloadStudentTable();
        })();
    </script>
</body>
</html>
