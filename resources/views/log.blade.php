<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Log</title>
    @include('partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="./header.css" rel="stylesheet">
    <style>
        #system-log {
            max-height: 65vh;
            overflow-y: auto;
            font-size: 0.8rem;
            line-height: 1.45;
        }

        .log-line {
            padding: 0.35rem 0;
            border-bottom: 1px solid rgba(34, 197, 94, 0.12);
            word-break: break-word;
        }

        .log-line:last-child {
            border-bottom: none;
        }

        .log-level-info { color: #4ade80; }
        .log-level-warning { color: #fbbf24; }
        .log-level-error { color: #f87171; }
    </style>
</head>
<body class="bg-light">
    <main class="container py-4">
        <div id="app-header"></div>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                    <select id="filter-action" class="form-select form-select-sm" style="max-width: 220px;">
                        <option value="">Semua aktivitas</option>
                        <option value="auth">Login / Logout</option>
                        <option value="student">Kartu siswa</option>
                        <option value="user">Pengguna</option>
                        <option value="product">Produk</option>
                        <option value="category">Kategori</option>
                        <option value="pos">POS</option>
                        <option value="topup">Top up</option>
                        <option value="finance">Keuangan</option>
                        <option value="logs">System log</option>
                    </select>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="btn-refresh-log">Muat ulang</button>
                    <button type="button" class="btn btn-sm btn-outline-danger" id="clear-log">Kosongkan log</button>
                    <span class="small text-secondary ms-auto" id="log-count">0 entri</span>
                </div>
                <div class="bg-dark text-success rounded p-3 font-monospace" style="min-height: 300px;">
                    <div id="system-log">
                        <div class="text-secondary">Memuat log…</div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="./auth.js"></script>
    <script src="./header.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (async () => {
        const session = await requireModuleAccessAsync("log");
        if (!session) {
            return;
        }
        renderAppHeader("app-header", {
            title: "System Log",
            subtitle: "Riwayat aktivitas server (login, POS, top up, master data, dll.)",
            backHref: "./index"
        });

        const fetchOpts = () => (typeof kantinFetchOpts === "function" ? kantinFetchOpts() : { credentials: "same-origin" });

        function formatTime(iso) {
            if (!iso) {
                return "-";
            }
            try {
                return new Date(iso).toLocaleString("id-ID");
            } catch {
                return iso;
            }
        }

        function levelClass(level) {
            if (level === "warning") {
                return "log-level-warning";
            }
            if (level === "error") {
                return "log-level-error";
            }
            return "log-level-info";
        }

        function renderLogs(rows) {
            const logEl = document.getElementById("system-log");
            document.getElementById("log-count").textContent = `${rows.length} entri`;

            if (!rows.length) {
                logEl.innerHTML = '<div class="text-secondary">Belum ada aktivitas tercatat.</div>';
                return;
            }

            logEl.innerHTML = rows
                .map((row) => {
                    const actor = row.username
                        ? `${row.username}${row.role ? ` (${row.role})` : ""}`
                        : "sistem";
                    const ctx = row.context && Object.keys(row.context).length
                        ? ` <span class="text-secondary">| ${JSON.stringify(row.context)}</span>`
                        : "";
                    return `<div class="log-line ${levelClass(row.level)}">
                        <span class="text-secondary">[${formatTime(row.createdAt)}]</span>
                        <span class="badge text-bg-dark border border-secondary ms-1">${row.action || "-"}</span>
                        <strong class="text-info">${actor}</strong>
                        ${row.ipAddress ? `<span class="text-secondary"> @ ${row.ipAddress}</span>` : ""}
                        <div class="mt-1">${row.message || ""}${ctx}</div>
                    </div>`;
                })
                .join("");
        }

        async function loadLogs() {
            const logEl = document.getElementById("system-log");
            logEl.innerHTML = '<div class="text-secondary">Memuat log…</div>';
            const action = document.getElementById("filter-action").value;
            const qs = action ? `?action=${encodeURIComponent(action)}&limit=300` : "?limit=300";
            try {
                const response = await fetch(`/api/activity-logs${qs}`, fetchOpts());
                const result = typeof readApiJson === "function"
                    ? await readApiJson(response)
                    : await response.json();
                if (!response.ok || !result.ok) {
                    throw new Error(formatApiErrorMessage?.(result, "Gagal memuat system log.") || result.message);
                }
                renderLogs(result.data || []);
            } catch (e) {
                logEl.innerHTML = `<div class="text-danger">${e.message || "Gagal memuat."}</div>`;
            }
        }

        document.getElementById("btn-refresh-log").addEventListener("click", loadLogs);
        document.getElementById("filter-action").addEventListener("change", loadLogs);

        document.getElementById("clear-log").addEventListener("click", async () => {
            if (!window.confirm("Kosongkan seluruh system log? Tindakan ini tidak dapat dibatalkan.")) {
                return;
            }
            try {
                const response = await fetch("/api/activity-logs", { method: "DELETE", ...fetchOpts() });
                const result = typeof readApiJson === "function"
                    ? await readApiJson(response)
                    : await response.json();
                if (!response.ok || !result.ok) {
                    alert(formatApiErrorMessage?.(result, "Gagal mengosongkan log.") || result.message);
                    return;
                }
                await loadLogs();
                alert(result.message || "Log dikosongkan.");
            } catch (e) {
                alert(e.message || "Gagal mengosongkan log.");
            }
        });

        await loadLogs();
        })();
    </script>
</body>
</html>
