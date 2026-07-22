<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Top Up</title>
    @include('partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="./header.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-4">
        <div id="app-header"></div>
        <p class="text-secondary mb-4">Hanya admin. Setujui atau tolak permohonan berstatus <strong>Diproses</strong>. Setelah disetujui, nominal masuk ke saldo siswa dan tercatat di pembukuan.</p>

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
                                <th>Channel</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="verify-table"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <div class="modal fade" id="verifyModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5">Verifikasi permohonan top up</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="verify-summary" class="small text-secondary mb-3"></div>
                    <div class="mb-3">
                        <label class="form-label d-block">Keputusan</label>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="verify-decision" id="verify-approve" value="Disetujui" checked>
                            <label class="form-check-label" for="verify-approve">Setujui — saldo siswa ditambahkan</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="verify-decision" id="verify-reject" value="Dibatalkan">
                            <label class="form-check-label" for="verify-reject">Tolak — tidak ada perubahan saldo</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="verify-verifier" class="form-label">Petugas verifikator</label>
                        <input type="text" class="form-control" id="verify-verifier" placeholder="Nama petugas">
                    </div>
                    <div class="mb-0">
                        <label for="verify-notes" class="form-label">Catatan keamanan (opsional)</label>
                        <textarea class="form-control" id="verify-notes" rows="2" placeholder="Misal: cocok dengan mutasi rekening"></textarea>
                    </div>
                    <div class="mt-3" id="verify-proof-wrap"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="btn-submit-verify">Simpan keputusan</button>
                </div>
            </div>
        </div>
    </div>

    <script src="./auth.js"></script>
    <script src="./header.js"></script>
    <script src="/topup-struk.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (async function () {
        const session = await requireModuleAccessAsync("topupVerifikasi");
        if (!session) {
            return;
        }
        if (typeof ensureApiToken === "function") {
            await ensureApiToken();
        }
        renderAppHeader("app-header", {
            title: "Verifikasi Top Up",
            subtitle: "Keputusan admin untuk permohonan saldo",
            backHref: "./index"
        });

        const fetchOpts = () => (typeof kantinFetchOpts === "function" ? kantinFetchOpts() : { credentials: "same-origin" });
        let pendingRows = [];
        let selectedId = null;
        let selectedDetail = null;
        const verifyModal = new bootstrap.Modal(document.getElementById("verifyModal"));

        function formatRupiah(value) {
            return `Rp${(value || 0).toLocaleString("id-ID")}`;
        }

        function renderProof(item) {
            const wrap = document.getElementById("verify-proof-wrap");
            const bukti = item.buktiTransaksi;
            if (!bukti || !bukti.dataUrl) {
                wrap.innerHTML = "<p class=\"small text-warning mb-0\">Tidak ada bukti lampiran.</p>";
                return;
            }
            const isImg = String(bukti.type || "").startsWith("image/") || String(bukti.dataUrl).startsWith("data:image/");
            if (isImg) {
                wrap.innerHTML = `<p class="small text-secondary mb-1">Bukti: ${bukti.name || "lampiran"}</p><img src="${bukti.dataUrl}" alt="Bukti" class="img-fluid rounded border" style="max-height: 280px;">`;
            } else {
                wrap.innerHTML = `<p class="small text-secondary mb-1">Bukti: ${bukti.name || "file"}</p><a href="${bukti.dataUrl}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">Buka bukti di tab baru</a>`;
            }
        }

        async function loadPending() {
            const response = await fetch("/api/topup-transactions?status=Diproses", fetchOpts());
            const result = typeof readApiJson === "function" ? await readApiJson(response) : await response.json();
            if (!response.ok || !result.ok) {
                throw new Error(formatApiErrorMessage?.(result, "Gagal memuat antrian verifikasi.") || result.message || "Gagal memuat antrian verifikasi.");
            }
            pendingRows = result.data || [];
            renderTable();
        }

        async function loadTopupDetail(id) {
            const response = await fetch(`/api/topup-transactions/${encodeURIComponent(id)}`, fetchOpts());
            const result = typeof readApiJson === "function" ? await readApiJson(response) : await response.json();
            if (!response.ok || !result.ok) {
                throw new Error(formatApiErrorMessage?.(result, "Gagal memuat detail permohonan.") || result.message || "Gagal memuat detail permohonan.");
            }
            return result.data;
        }

        function renderTable() {
            const body = document.getElementById("verify-table");
            if (!pendingRows.length) {
                body.innerHTML = `<tr><td colspan="8" class="text-center text-secondary">Tidak ada permohonan menunggu verifikasi.</td></tr>`;
                return;
            }
            body.innerHTML = pendingRows.map((row) => `<tr>
                <td><code class="small">${row.kodeTransaksi || "-"}</code></td>
                <td>${row.tanggalTransaksi || "-"}</td>
                <td><code>${row.nis || row.uid || "-"}</code></td>
                <td>${row.namaSiswa || "-"}</td>
                <td>${row.kodeReferensi || "-"}</td>
                <td class="text-end">${formatRupiah(row.nominal)}</td>
                <td>${row.channelPembayaran || "-"}</td>
                <td class="text-end">
                    <button type="button" class="btn btn-sm btn-primary" data-action="open" data-id="${row.id}">Verifikasi</button>
                </td>
            </tr>`).join("");
        }

        document.getElementById("verify-table").addEventListener("click", async (event) => {
            const btn = event.target.closest("button[data-action=\"open\"]");
            if (!btn) {
                return;
            }
            const id = Number.parseInt(btn.dataset.id, 10);
            const item = pendingRows.find((r) => r.id === id);
            if (!item) {
                return;
            }
            selectedId = id;
            selectedDetail = null;
            document.getElementById("verify-proof-wrap").innerHTML = "<p class=\"small text-secondary mb-0\">Memuat bukti…</p>";
            document.getElementById("verify-summary").innerHTML =
                `<code>${item.kodeTransaksi || "-"}</code><br><strong>${item.nis || item.uid}</strong> — ${item.namaSiswa || "-"} · ${formatRupiah(item.nominal)} · ${item.channelPembayaran || "-"}`;
            document.getElementById("verify-approve").checked = true;
            document.getElementById("verify-verifier").value = session?.nama || "";
            document.getElementById("verify-notes").value = item.catatanKeamanan || "";
            verifyModal.show();
            try {
                selectedDetail = await loadTopupDetail(id);
                renderProof(selectedDetail);
            } catch (e) {
                document.getElementById("verify-proof-wrap").innerHTML =
                    `<p class="small text-danger mb-0">${e.message || "Gagal memuat bukti."}</p>`;
            }
        });

        document.getElementById("btn-submit-verify").addEventListener("click", async () => {
            if (!selectedId) {
                return;
            }
            const status = document.querySelector("input[name=\"verify-decision\"]:checked")?.value;
            if (!status) {
                return;
            }
            const body = {
                status,
                petugasVerifikator: document.getElementById("verify-verifier").value.trim(),
                catatanKeamanan: document.getElementById("verify-notes").value.trim()
            };
            const response = await fetch(`/api/topup-transactions/${encodeURIComponent(selectedId)}/verify`, {
                method: "POST",
                ...fetchOpts(),
                headers: {
                    ...(fetchOpts().headers || {}),
                    "Content-Type": "application/json"
                },
                body: JSON.stringify(body)
            });
            const result = typeof readApiJson === "function" ? await readApiJson(response) : await response.json();
            if (!response.ok || !result.ok) {
                alert(result.message || "Gagal menyimpan verifikasi.");
                return;
            }
            verifyModal.hide();
            const approvedRow = body.status === "Disetujui" ? result.data : null;
            selectedId = null;
            await loadPending();
            if (approvedRow && typeof printTopupStruk === "function") {
                printTopupStruk(approvedRow);
            }
        });

        loadPending().catch((e) => alert(e.message || "Gagal memuat data."));
        })();
    </script>
</body>
</html>
