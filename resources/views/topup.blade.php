<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Top Up</title>
    @include('partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="./header.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-4">
        <div id="app-header"></div>

        <div class="alert alert-info" id="topup-flow-notice">
            Permohonan top up tercatat sebagai status <strong>Diproses</strong> hingga diverifikasi admin.
            Setelah <strong>Disetujui</strong>, saldo siswa bertambah dan masuk ke <strong>Pembukuan</strong>.
        </div>

        <div class="alert alert-secondary d-none mb-3" id="admin-verify-link-wrap">
            <span class="me-2">Antrian verifikasi untuk admin:</span>
            <a class="btn btn-sm btn-primary" href="./topup-verifikasi">Buka Verifikasi Top Up</a>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-4">
            <button class="btn btn-primary" id="btn-add-topup" type="button">Tambah Top Up</button>
            <button class="btn btn-outline-primary d-none" id="btn-dump-topup" type="button">Dump Dummy Top Up</button>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Kode transaksi</th>
                                <th>Tanggal</th>
                                <th>NIS</th>
                                <th>Nama siswa</th>
                                <th>Referensi</th>
                                <th class="text-end">Nominal</th>
                                <th>Status</th>
                                <th>Verifikator</th>
                                <th class="text-end">Aksi / struk</th>
                            </tr>
                        </thead>
                        <tbody id="topup-table"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <div class="modal fade" id="topupModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="topup-modal-title">Tambah Top Up</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-secondary" id="topup-modal-status-hint"></p>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="topup-nis" class="form-label">NIS / QR Kartu</label>
                            <input type="text" id="topup-nis" class="form-control" placeholder="Scan QR atau ketik NIS" autocomplete="off">
                            <div class="form-text d-none" id="topup-nis-wali-hint">NIS siswa tertaut — tidak dapat diubah.</div>
                        </div>
                        <div class="col-md-4">
                            <label for="topup-amount" class="form-label">Nominal Top Up (Rp)</label>
                            <input type="number" id="topup-amount" class="form-control" min="1" placeholder="0">
                        </div>
                        <div class="col-md-4">
                            <label for="topup-date" class="form-label">Tanggal Transaksi</label>
                            <input type="date" id="topup-date" class="form-control">
                        </div>
                        <div class="col-12">
                            <div class="small text-secondary d-none" id="topup-student-loading">Mencari data siswa…</div>
                            <div class="alert alert-warning py-2 px-3 mb-0 small d-none" id="topup-student-error" role="alert"></div>
                            <div class="border rounded-3 bg-body-tertiary p-3 d-none" id="topup-student-card">
                                <div class="row g-2 align-items-end">
                                    <div class="col-sm-4">
                                        <div class="text-secondary small">Nama siswa</div>
                                        <div class="fw-semibold" id="topup-preview-nama">—</div>
                                    </div>
                                    <div class="col-sm-2">
                                        <div class="text-secondary small">Kelas</div>
                                        <div class="fw-semibold" id="topup-preview-kelas">—</div>
                                    </div>
                                    <div class="col-sm-3">
                                        <div class="text-secondary small">Status kartu</div>
                                        <div class="fw-semibold" id="topup-preview-status">—</div>
                                    </div>
                                    <div class="col-sm-3">
                                        <div class="text-secondary small">Sisa saldo</div>
                                        <div class="fw-bold text-primary fs-5" id="topup-preview-saldo">—</div>
                                    </div>
                                </div>
                                <div class="small text-secondary mt-2 d-none" id="topup-preview-after-wrap">
                                    Saldo setelah top up (perkiraan):
                                    <strong class="text-success" id="topup-preview-after">—</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row g-3 mt-1">
                        <div class="col-md-6">
                            <label for="topup-channel" class="form-label">Channel Pembayaran</label>
                            <select id="topup-channel" class="form-select">
                                <option value="Tunai">Tunai</option>
                                <option value="Transfer">Transfer</option>
                                <option value="QRIS">QRIS</option>
                                <option value="VA">Virtual Account</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="topup-reference" class="form-label">Kode Referensi</label>
                            <input type="text" id="topup-reference" class="form-control" placeholder="Contoh: REF-2026-0001">
                        </div>
                    </div>
                    <div class="row g-3 mt-1">
                        <div class="col-12">
                            <label for="topup-proof" class="form-label">Bukti Transaksi (Unggah File)</label>
                            <input type="file" id="topup-proof" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                            <div class="form-text" id="topup-proof-info">Belum ada file dipilih</div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label for="topup-security-notes" class="form-label">Catatan (opsional)</label>
                        <textarea id="topup-security-notes" class="form-control" rows="2"
                            placeholder="Catatan tambahan untuk admin verifikator"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Batal</button>
                    <button class="btn btn-primary" id="btn-save-topup" type="button">Simpan</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="rejectReasonModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header border-danger border-opacity-25">
                    <h2 class="modal-title fs-5 text-danger">Pengajuan Top Up Ditolak</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <dl class="row small mb-3" id="reject-reason-meta"></dl>
                    <p class="fw-semibold mb-1">Keterangan penolakan</p>
                    <div class="border rounded bg-light p-3" id="reject-reason-text">—</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="./auth.js"></script>
    <script src="./header.js"></script>
    <script src="/topup-struk.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const session = requireModuleAccess("topup");
        renderAppHeader("app-header", {
            title: "Top Up Saldo",
            subtitle: "Catat permohonan pengisian saldo (verifikasi oleh admin)",
            backHref: "./index"
        });

        const fetchOpts = { credentials: "same-origin" };
        const isWali = session?.role === "wali";
        const isAdmin = session?.role === "admin";
        const linkedUid = session?.studentUid || "";
        const linkedNis = session?.studentNoInduk || "";

        if (isAdmin) {
            document.getElementById("admin-verify-link-wrap").classList.remove("d-none");
            document.getElementById("btn-dump-topup").classList.remove("d-none");
        }

        let editingTopupId = null;
        let editingItem = null;
        let topupsCache = [];
        let uploadedProof = null;
        let previewStudent = null;
        let nisLookupTimer = null;
        let nisLookupSeq = 0;
        const topupModal = new bootstrap.Modal(document.getElementById("topupModal"));
        const rejectReasonModal = new bootstrap.Modal(document.getElementById("rejectReasonModal"));

        function isTopupRejected(item) {
            return item.status === "Dibatalkan";
        }

        function openRejectReasonModal(item) {
            const meta = document.getElementById("reject-reason-meta");
            meta.innerHTML = `
                <dt class="col-4 text-secondary">Kode transaksi</dt><dd class="col-8"><code>${item.kodeTransaksi || "-"}</code></dd>
                <dt class="col-4 text-secondary">NIS</dt><dd class="col-8"><code>${item.nis || item.uid || "-"}</code></dd>
                <dt class="col-4 text-secondary">Nama siswa</dt><dd class="col-8">${item.namaSiswa || "-"}</dd>
                <dt class="col-4 text-secondary">Nominal</dt><dd class="col-8">${formatRupiah(item.nominal)}</dd>
                <dt class="col-4 text-secondary">Tanggal</dt><dd class="col-8">${item.tanggalTransaksi || "-"}</dd>
                <dt class="col-4 text-secondary">Referensi</dt><dd class="col-8">${item.kodeReferensi || "-"}</dd>
                <dt class="col-4 text-secondary">Verifikator</dt><dd class="col-8">${item.petugasVerifikator || "-"}</dd>
            `;
            const alasan = (item.catatanKeamanan || "").trim();
            document.getElementById("reject-reason-text").textContent = alasan
                ? alasan
                : "Admin tidak mencantumkan keterangan penolakan.";
            rejectReasonModal.show();
        }

        async function fetchTopups() {
            const url = isWali && linkedUid ? `/api/topup-transactions?uid=${encodeURIComponent(linkedUid)}` : "/api/topup-transactions";
            const response = await fetch(url, fetchOpts);
            const result = await response.json();
            if (!response.ok || !result.ok) {
                throw new Error(result.message || "Gagal memuat data top up.");
            }
            topupsCache = result.data || [];
            return topupsCache;
        }

        function findTopupById(id) {
            const num = Number.parseInt(id, 10);
            return topupsCache.find((row) => row.id === num) || null;
        }

        function formatRupiah(value) {
            return `Rp${(value || 0).toLocaleString("id-ID")}`;
        }

        function canEdit(item) {
            if (isAdmin) {
                return true;
            }
            if (item.status !== "Diproses") {
                return false;
            }
            if (isWali) {
                return item.uid === linkedUid;
            }
            return true;
        }

        function canDelete(item) {
            if (isAdmin) {
                return true;
            }
            if (item.status !== "Diproses") {
                return false;
            }
            if (isWali) {
                return item.uid === linkedUid;
            }
            return true;
        }

        function setModalStatusHint(item) {
            const el = document.getElementById("topup-modal-status-hint");
            if (!item) {
                el.textContent = "Status awal: Diproses. Verifikasi dilakukan di menu khusus admin.";
                return;
            }
            el.innerHTML = `Status saat ini: <strong>${item.status}</strong>.` +
                (item.status === "Diproses"
                    ? " Mengubah status verifikasi hanya melalui menu Verifikasi Top Up (admin)."
                    : "");
        }

        function applyTopupUidFieldState(uidValue) {
            const uidEl = document.getElementById("topup-nis");
            const hintEl = document.getElementById("topup-nis-wali-hint");
            if (isWali) {
                uidEl.value = linkedNis || linkedUid || uidValue || "";
                uidEl.disabled = true;
                uidEl.classList.add("bg-light");
                hintEl.classList.remove("d-none");
            } else {
                uidEl.disabled = false;
                uidEl.classList.remove("bg-light");
                hintEl.classList.add("d-none");
                if (uidValue !== undefined) {
                    uidEl.value = uidValue;
                }
            }
        }

        function clearStudentPreview() {
            previewStudent = null;
            document.getElementById("topup-student-loading").classList.add("d-none");
            document.getElementById("topup-student-error").classList.add("d-none");
            document.getElementById("topup-student-error").textContent = "";
            document.getElementById("topup-student-card").classList.add("d-none");
            document.getElementById("topup-preview-after-wrap").classList.add("d-none");
        }

        function updateTopupAfterPreview() {
            const wrap = document.getElementById("topup-preview-after-wrap");
            if (!previewStudent) {
                wrap.classList.add("d-none");
                return;
            }
            const nominal = Number(document.getElementById("topup-amount").value) || 0;
            if (nominal < 1) {
                wrap.classList.add("d-none");
                return;
            }
            const after = (Number(previewStudent.saldo) || 0) + nominal;
            document.getElementById("topup-preview-after").textContent = formatRupiah(after);
            wrap.classList.remove("d-none");
        }

        function renderStudentPreview(student) {
            previewStudent = student;
            document.getElementById("topup-student-loading").classList.add("d-none");
            document.getElementById("topup-student-error").classList.add("d-none");
            if (!student) {
                document.getElementById("topup-student-card").classList.add("d-none");
                return;
            }
            document.getElementById("topup-preview-nama").textContent = student.nama || "—";
            document.getElementById("topup-preview-kelas").textContent = (student.kelas || "").trim() || "—";
            document.getElementById("topup-preview-status").textContent = student.statusKartu || "—";
            document.getElementById("topup-preview-saldo").textContent = formatRupiah(student.saldo);
            document.getElementById("topup-student-card").classList.remove("d-none");
            updateTopupAfterPreview();
        }

        async function refreshStudentPreview() {
            const nis = document.getElementById("topup-nis").value.trim();
            const loadingEl = document.getElementById("topup-student-loading");
            const errEl = document.getElementById("topup-student-error");

            if (!nis) {
                clearStudentPreview();
                return;
            }

            const seq = ++nisLookupSeq;
            loadingEl.classList.remove("d-none");
            document.getElementById("topup-student-card").classList.add("d-none");
            errEl.classList.add("d-none");

            try {
                const response = await fetch(`/api/students/by-nis/${encodeURIComponent(nis)}`, fetchOpts);
                const result = await response.json();
                if (seq !== nisLookupSeq) {
                    return;
                }
                if (!response.ok || !result.ok) {
                    previewStudent = null;
                    document.getElementById("topup-student-card").classList.add("d-none");
                    errEl.textContent = result.message || "NIS tidak ditemukan di data siswa.";
                    errEl.classList.remove("d-none");
                    return;
                }
                renderStudentPreview(result.data);
            } catch (e) {
                if (seq !== nisLookupSeq) {
                    return;
                }
                previewStudent = null;
                document.getElementById("topup-student-card").classList.add("d-none");
                errEl.textContent = e.message || "Gagal memuat data siswa.";
                errEl.classList.remove("d-none");
            } finally {
                if (seq === nisLookupSeq) {
                    loadingEl.classList.add("d-none");
                }
            }
        }

        function scheduleStudentPreviewLookup() {
            if (nisLookupTimer) {
                clearTimeout(nisLookupTimer);
            }
            const nis = document.getElementById("topup-nis").value.trim();
            if (!nis) {
                clearStudentPreview();
                return;
            }
            if (nis.length < 3) {
                clearStudentPreview();
                return;
            }
            nisLookupTimer = setTimeout(() => refreshStudentPreview(), 350);
        }

        function clearTopupForm() {
            applyTopupUidFieldState(isWali ? (linkedNis || linkedUid) : "");
            document.getElementById("topup-amount").value = "";
            document.getElementById("topup-date").value = new Date().toISOString().slice(0, 10);
            document.getElementById("topup-channel").value = "Tunai";
            document.getElementById("topup-reference").value = "";
            document.getElementById("topup-proof").value = "";
            document.getElementById("topup-proof-info").textContent = "Belum ada file dipilih";
            document.getElementById("topup-security-notes").value = "";
            uploadedProof = null;
            clearStudentPreview();
            setModalStatusHint(null);
        }

        function escHtml(value) {
            return String(value ?? "")
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;");
        }

        function buildTopupConfirmHtml(payload, isEdit) {
            const buktiBaru = payload.buktiTransaksi?.name;
            const buktiLama = editingItem?.buktiTransaksi?.name;
            const buktiTeks = buktiBaru
                ? buktiBaru
                : isEdit && buktiLama
                  ? `Tetap memakai: ${buktiLama}`
                  : "—";
            const catatan = (payload.catatanKeamanan || "").trim();

            const namaPreview = previewStudent?.nama
                ? `<dt class="col-5 text-secondary">Nama siswa</dt><dd class="col-7">${escHtml(previewStudent.nama)}</dd>`
                : "";
            const saldoPreview = previewStudent
                ? `<dt class="col-5 text-secondary">Sisa saldo</dt><dd class="col-7">${formatRupiah(previewStudent.saldo)}</dd>`
                : "";

            return `<dl class="row small text-start mb-0">
                <dt class="col-5 text-secondary">Aksi</dt><dd class="col-7">${isEdit ? "Ubah permohonan" : "Tambah permohonan"}</dd>
                <dt class="col-5 text-secondary">NIS</dt><dd class="col-7"><code>${payload.nis || payload.uid || "-"}</code></dd>
                ${namaPreview}
                ${saldoPreview}
                <dt class="col-5 text-secondary">Nominal</dt><dd class="col-7 fw-semibold text-primary">${formatRupiah(payload.nominal)}</dd>
                <dt class="col-5 text-secondary">Tanggal</dt><dd class="col-7">${payload.tanggalTransaksi || "-"}</dd>
                <dt class="col-5 text-secondary">Channel</dt><dd class="col-7">${payload.channelPembayaran || "-"}</dd>
                <dt class="col-5 text-secondary">Referensi</dt><dd class="col-7">${payload.kodeReferensi || "—"}</dd>
                <dt class="col-5 text-secondary">Status</dt><dd class="col-7"><span class="badge text-bg-warning">${payload.status || "Diproses"}</span></dd>
                <dt class="col-5 text-secondary">Bukti</dt><dd class="col-7">${buktiTeks}</dd>
                ${catatan ? `<dt class="col-5 text-secondary">Catatan</dt><dd class="col-7">${escHtml(catatan)}</dd>` : ""}
            </dl>
            <p class="small text-secondary text-start mb-0 mt-2">Setelah diproses, permohonan menunggu verifikasi admin.</p>`;
        }

        async function confirmTopupSave(payload, isEdit) {
            const result = await Swal.fire({
                icon: "question",
                title: isEdit ? "Konfirmasi ubah top up" : "Konfirmasi top up",
                html: buildTopupConfirmHtml(payload, isEdit),
                showCancelButton: true,
                confirmButtonText: "Proses",
                cancelButtonText: "Batal",
                reverseButtons: true,
                focusCancel: true,
                customClass: {
                    confirmButton: "btn btn-primary mx-1",
                    cancelButton: "btn btn-secondary mx-1"
                },
                buttonsStyling: false
            });

            return result.isConfirmed;
        }

        function apiJsonOpts(method, body) {
            const base = typeof kantinFetchOpts === "function" ? kantinFetchOpts() : { credentials: "same-origin" };
            return {
                method,
                ...base,
                headers: {
                    ...(base.headers || {}),
                    "Content-Type": "application/json"
                },
                body: JSON.stringify(body)
            };
        }

        function getTopupPayload() {
            const payload = {
                nis: isWali ? (linkedNis || linkedUid) : document.getElementById("topup-nis").value.trim(),
                nominal: document.getElementById("topup-amount").value,
                tanggalTransaksi: document.getElementById("topup-date").value,
                channelPembayaran: document.getElementById("topup-channel").value,
                kodeReferensi: document.getElementById("topup-reference").value.trim(),
                buktiTransaksi: uploadedProof,
                catatanKeamanan: document.getElementById("topup-security-notes").value.trim()
            };
            if (editingTopupId && editingItem) {
                payload.status = editingItem.status;
                payload.petugasVerifikator = editingItem.petugasVerifikator || "";
            } else {
                payload.status = "Diproses";
                payload.petugasVerifikator = "";
            }
            return payload;
        }

        function openCreateTopupModal() {
            editingTopupId = null;
            editingItem = null;
            document.getElementById("topup-modal-title").textContent = "Tambah Top Up";
            clearTopupForm();
            topupModal.show();
        }

        function openEditTopupModal(id) {
            const item = findTopupById(id);
            if (!item) {
                alert("Transaksi tidak ditemukan.");
                return;
            }
            if (!canEdit(item)) {
                alert("Anda tidak dapat mengubah transaksi ini.");
                return;
            }
            editingTopupId = item.id;
            editingItem = { ...item };
            document.getElementById("topup-modal-title").textContent = "Edit Top Up";
            applyTopupUidFieldState(isWali ? (linkedNis || linkedUid) : (item.nis || item.uid || ""));
            document.getElementById("topup-amount").value = item.nominal || "";
            document.getElementById("topup-date").value = item.tanggalTransaksi || "";
            document.getElementById("topup-channel").value = item.channelPembayaran || "Tunai";
            document.getElementById("topup-reference").value = item.kodeReferensi || "";
            document.getElementById("topup-proof").value = "";
            if (item.buktiTransaksi?.name) {
                document.getElementById("topup-proof-info").textContent = `File saat ini: ${item.buktiTransaksi.name}`;
            } else {
                document.getElementById("topup-proof-info").textContent = "Belum ada file";
            }
            uploadedProof = null;
            document.getElementById("topup-security-notes").value = item.catatanKeamanan || "";
            setModalStatusHint(item);
            clearStudentPreview();
            topupModal.show();
        }

        function renderTopupTable() {
            const rows = topupsCache
                .filter((item) => !isWali || item.uid === linkedUid)
                .sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt));
            const tableBody = document.getElementById("topup-table");
            if (!rows.length) {
                tableBody.innerHTML = `<tr><td colspan="9" class="text-center text-secondary">Belum ada transaksi top up.</td></tr>`;
                return;
            }

            tableBody.innerHTML = rows.map((item) => {
                const editBtn = canEdit(item)
                    ? `<button type="button" class="btn btn-sm btn-outline-primary me-1" data-action="edit" data-id="${item.id}">Edit</button>`
                    : "";
                const delBtn = canDelete(item)
                    ? `<button type="button" class="btn btn-sm btn-outline-danger ms-1" data-action="delete" data-id="${item.id}">Hapus</button>`
                    : "";
                const strukBtn = item.status === "Disetujui"
                    ? `<button type="button" class="btn btn-sm btn-outline-secondary ms-1" data-action="print" data-id="${item.id}" title="Cetak struk">Struk</button>`
                    : "";
                const rejectBtn = isTopupRejected(item)
                    ? `<button type="button" class="btn btn-sm btn-outline-danger ms-1" data-action="reject-info" data-id="${item.id}" title="Lihat keterangan penolakan">Keterangan ditolak</button>`
                    : "";
                const statusCell = isTopupRejected(item)
                    ? `<span class="badge text-bg-danger">Ditolak</span>`
                    : item.status;
                return `<tr>
                    <td><code class="small">${item.kodeTransaksi || "-"}</code></td>
                    <td>${item.tanggalTransaksi || "-"}</td>
                    <td><code>${item.nis || item.uid || "-"}</code></td>
                    <td>${item.namaSiswa || "-"}</td>
                    <td>${item.kodeReferensi || "-"}</td>
                    <td class="text-end">${formatRupiah(item.nominal)}</td>
                    <td>${statusCell}</td>
                    <td>${item.petugasVerifikator || "-"}</td>
                    <td class="text-end">${editBtn}${delBtn}${strukBtn}${rejectBtn}</td>
                </tr>`;
            }).join("");
        }

        async function reloadTopups() {
            try {
                await fetchTopups();
                renderTopupTable();
            } catch (e) {
                alert(e.message || "Gagal memuat top up.");
            }
        }

        document.getElementById("btn-add-topup").addEventListener("click", openCreateTopupModal);

        const topupNisEl = document.getElementById("topup-nis");
        topupNisEl.addEventListener("input", scheduleStudentPreviewLookup);
        topupNisEl.addEventListener("blur", () => {
            if (nisLookupTimer) {
                clearTimeout(nisLookupTimer);
            }
            refreshStudentPreview();
        });
        topupNisEl.addEventListener("keydown", (event) => {
            if (event.key === "Enter") {
                event.preventDefault();
                if (nisLookupTimer) {
                    clearTimeout(nisLookupTimer);
                }
                refreshStudentPreview();
            }
        });
        document.getElementById("topup-amount").addEventListener("input", updateTopupAfterPreview);
        document.getElementById("topupModal").addEventListener("shown.bs.modal", () => {
            const nis = topupNisEl.value.trim();
            if (nis) {
                refreshStudentPreview();
            }
            if (!isWali) {
                topupNisEl.focus();
            }
        });

        document.getElementById("topup-proof").addEventListener("change", async (event) => {
            const file = event.target.files?.[0];
            if (!file) {
                uploadedProof = null;
                document.getElementById("topup-proof-info").textContent = "Belum ada file dipilih";
                return;
            }

            const dataUrl = await new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = () => resolve(reader.result);
                reader.onerror = () => reject(new Error("Gagal membaca file."));
                reader.readAsDataURL(file);
            });

            uploadedProof = {
                name: file.name,
                type: file.type,
                size: file.size,
                dataUrl
            };
            document.getElementById("topup-proof-info").textContent = `File dipilih: ${file.name}`;
        });
        document.getElementById("btn-dump-topup").addEventListener("click", async () => {
            const ok = window.confirm("Generate data dummy transaksi top up? (Hanya UID yang ada di database siswa.)");
            if (!ok) {
                return;
            }
            const response = await fetch("/api/topup-transactions/dump", { method: "POST", ...fetchOpts });
            const result = await response.json();
            if (!response.ok || !result.ok) {
                alert(result.message || "Gagal dump data.");
                return;
            }
            alert(`Dump selesai. Data baru: ${result.data.inserted} dari ${result.data.total}.`);
            await reloadTopups();
        });

        document.getElementById("topup-table").addEventListener("click", async (event) => {
            const button = event.target.closest("button[data-action]");
            if (!button) {
                return;
            }

            const id = button.dataset.id;
            const action = button.dataset.action;
            const selectedItem = findTopupById(id);
            if (!selectedItem || (isWali && selectedItem.uid !== linkedUid)) {
                alert("Anda tidak punya akses ke transaksi ini.");
                return;
            }
            if (action === "edit") {
                openEditTopupModal(id);
                return;
            }

            if (action === "print") {
                if (typeof printTopupStruk !== "function") {
                    alert("Skrip struk tidak dimuat. Muat ulang halaman.");
                    return;
                }
                printTopupStruk(selectedItem);
                return;
            }

            if (action === "reject-info") {
                if (!isTopupRejected(selectedItem)) {
                    return;
                }
                openRejectReasonModal(selectedItem);
                return;
            }

            if (action === "delete") {
                if (!canDelete(selectedItem)) {
                    alert("Anda tidak dapat menghapus transaksi ini.");
                    return;
                }
                const ok = window.confirm("Hapus transaksi top up ini?");
                if (!ok) {
                    return;
                }
                const response = await fetch(`/api/topup-transactions/${encodeURIComponent(id)}`, { method: "DELETE", ...fetchOpts });
                const result = await response.json();
                if (!response.ok || !result.ok) {
                    alert(result.message || "Gagal menghapus.");
                    return;
                }
                await reloadTopups();
            }
        });

        document.getElementById("btn-save-topup").addEventListener("click", async () => {
            const payload = getTopupPayload();
            if (isWali) {
                if (!linkedUid) {
                    alert("Akun wali murid belum ditautkan ke siswa (NIS).");
                    return;
                }
                payload.nis = linkedNis || linkedUid;
            }
            if (!editingTopupId && !payload.buktiTransaksi) {
                alert("Bukti transaksi wajib diunggah.");
                return;
            }

            if (!payload.nis) {
                alert("NIS kartu wajib diisi.");
                return;
            }
            if (!payload.nominal || Number(payload.nominal) < 1) {
                alert("Nominal top up wajib diisi (minimal Rp1).");
                return;
            }
            if (!payload.tanggalTransaksi) {
                alert("Tanggal transaksi wajib diisi.");
                return;
            }

            const isEdit = Boolean(editingTopupId);
            if (!(await confirmTopupSave(payload, isEdit))) {
                return;
            }

            let response;
            if (editingTopupId) {
                response = await fetch(
                    `/api/topup-transactions/${encodeURIComponent(editingTopupId)}`,
                    apiJsonOpts("PUT", payload)
                );
            } else {
                response = await fetch("/api/topup-transactions", apiJsonOpts("POST", payload));
            }

            const result = await response.json();
            if (!response.ok || !result.ok) {
                const msg = result.message || (result.errors ? Object.values(result.errors).flat().join(" ") : "Gagal menyimpan.");
                alert(msg);
                return;
            }

            topupModal.hide();
            await reloadTopups();
            await Swal.fire({
                icon: "success",
                title: isEdit ? "Perubahan tersimpan" : "Permohonan tercatat",
                text: result.message || "Data top up berhasil disimpan.",
                confirmButtonText: "OK"
            });
        });

        if (isWali && !linkedUid) {
            alert("Akun wali murid belum ditautkan ke siswa (NIS). Hubungi admin.");
        }

        clearTopupForm();
        reloadTopups();
    </script>
</body>
</html>
