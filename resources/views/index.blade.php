<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Informasi Kantin Digital MIN 2 Bangkalan</title>
    @include('partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="./header.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #eef2ff 0%, #f8fafc 40%, #f0fdfa 100%);
            min-height: 100vh;
        }

        .hero-card {
            position: relative;
            z-index: 1030;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.97) 0%, rgba(248, 250, 252, 0.94) 100%);
            border: 1px solid rgba(148, 163, 184, 0.22);
            border-radius: 1rem;
            box-shadow: 0 0.35rem 1.5rem rgba(15, 23, 42, 0.07);
            backdrop-filter: blur(10px);
            overflow: visible;
            transition: box-shadow 0.25s ease;
        }

        .hero-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #2563eb, #06b6d4, #22c55e);
        }

        .hero-card-inner {
            padding: 1.15rem 1.25rem 1.25rem;
        }

        .hero-top {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .hero-brand {
            display: flex;
            align-items: flex-start;
            gap: 0.85rem;
            min-width: 0;
            flex: 1 1 200px;
        }

        .hero-logo {
            flex-shrink: 0;
            width: 3.25rem;
            height: 3.25rem;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 0.85rem;
            background: linear-gradient(145deg, #2563eb, #1d4ed8);
            color: #fff;
            font-size: 1.5rem;
            box-shadow: 0 0.4rem 1rem rgba(37, 99, 235, 0.35);
            overflow: hidden;
        }

        .hero-logo.has-custom-logo {
            background: #fff;
            border: 1px solid rgba(148, 163, 184, 0.35);
            box-shadow: 0 0.25rem 0.65rem rgba(15, 23, 42, 0.08);
            padding: 0.3rem;
        }

        .hero-logo .institution-logo-img {
            width: 100%;
            height: 100%;
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            object-position: center;
            display: block;
        }

        .hero-titles .hero-badge-dash {
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #2563eb;
            background: #eff6ff;
            border: 1px solid rgba(37, 99, 235, 0.15);
            padding: 0.2rem 0.55rem;
            border-radius: 999px;
            display: inline-block;
            margin-bottom: 0.4rem;
        }

        .hero-title {
            font-size: clamp(1.35rem, 4.5vw, 1.75rem);
            font-weight: 800;
            line-height: 1.2;
            margin: 0 0 0.15rem;
            color: #0f172a;
        }

        .hero-subtitle {
            margin: 0;
            color: #64748b;
            font-size: clamp(0.85rem, 2.5vw, 0.95rem);
        }

        .hero-clock {
            flex-shrink: 0;
            text-align: center;
            padding: 0.65rem 1rem;
            min-width: 10.5rem;
            background: linear-gradient(145deg, #0f172a, #1e293b);
            color: #f8fafc;
            border-radius: 0.85rem;
            box-shadow: 0 0.5rem 1.25rem rgba(15, 23, 42, 0.2);
        }

        .hero-clock-time {
            font-size: clamp(1.35rem, 5vw, 1.65rem);
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            letter-spacing: 0.06em;
            line-height: 1.1;
        }

        .hero-clock-date {
            font-size: 0.72rem;
            color: #94a3b8;
            margin-top: 0.35rem;
            line-height: 1.35;
            text-transform: capitalize;
        }

        .hero-clock-tz {
            display: inline-block;
            margin-top: 0.35rem;
            font-size: 0.65rem;
            font-weight: 600;
            letter-spacing: 0.08em;
            color: #38bdf8;
        }

        .hero-stats {
            margin-top: 0;
        }

        .stat-tile {
            display: flex;
            align-items: flex-start;
            gap: 0.65rem;
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
            border: 1px solid rgba(148, 163, 184, 0.2) !important;
            background: #fff !important;
        }

        .stat-tile-icon {
            flex-shrink: 0;
            width: 2.35rem;
            height: 2.35rem;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 0.65rem;
            font-size: 1.1rem;
            background: #f1f5f9;
        }

        .stat-tile-body {
            min-width: 0;
        }

        .stat-tile-body small {
            display: block;
            font-size: 0.72rem;
            color: #64748b;
            margin-bottom: 0.15rem;
        }

        .stat-tile-body .stat-value {
            font-weight: 700;
            line-height: 1.2;
            color: #0f172a;
        }

        @media (max-width: 575.98px) {
            .hero-clock {
                width: 100%;
                order: -1;
            }

            .hero-top {
                flex-direction: column;
            }
        }

        .module-card .card {
            border: 1px solid rgba(148, 163, 184, 0.2);
            border-radius: 1rem;
            overflow: hidden;
            transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
        }

        .module-card .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 1rem 2rem rgba(15, 23, 42, 0.1);
            border-color: rgba(59, 130, 246, 0.35);
        }

        .module-card .card-body {
            position: relative;
        }

        .module-card .card-body::after {
            content: "→";
            position: absolute;
            top: 1.15rem;
            right: 1.15rem;
            font-size: 1.1rem;
            color: #94a3b8;
            opacity: 0;
            transform: translateX(-4px);
            transition: opacity 0.2s ease, transform 0.2s ease;
        }

        .module-card .card:hover .card-body::after {
            opacity: 1;
            transform: translateX(0);
            color: #3b82f6;
        }

        .module-card-header {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            margin-bottom: 0.75rem;
        }

        .module-icon {
            flex-shrink: 0;
            width: 3rem;
            height: 3rem;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 0.85rem;
            font-size: 1.45rem;
            line-height: 1;
            transition: transform 0.22s ease, box-shadow 0.22s ease;
        }

        .module-card .card:hover .module-icon {
            transform: scale(1.06);
            box-shadow: 0 0.35rem 0.85rem rgba(15, 23, 42, 0.08);
        }

        .module-card[data-module="siswa"] .module-icon { background: linear-gradient(135deg, #dbeafe, #eff6ff); }
        .module-card[data-module="users"] .module-icon { background: linear-gradient(135deg, #e0e7ff, #eef2ff); }
        .module-card[data-module="topup"] .module-icon { background: linear-gradient(135deg, #ccfbf1, #f0fdfa); }
        .module-card[data-module="topupVerifikasi"] .module-icon { background: linear-gradient(135deg, #d1fae5, #ecfdf5); }
        .module-card[data-module="pos"] .module-icon { background: linear-gradient(135deg, #dcfce7, #f0fdf4); }
        .module-card[data-module="kategoriProduk"] .module-icon { background: linear-gradient(135deg, #fef3c7, #fffbeb); }
        .module-card[data-module="produk"] .module-icon { background: linear-gradient(135deg, #ffedd5, #fff7ed); }
        .module-card[data-module="pembukuan"] .module-icon { background: linear-gradient(135deg, #e0f2fe, #f0f9ff); }
        .module-card[data-module="keuangan"] .module-icon { background: linear-gradient(135deg, #fef9c3, #fefce8); }
        .module-card[data-module="biodata"] .module-icon { background: linear-gradient(135deg, #cffafe, #ecfeff); }
        .module-card[data-module="riwayatBelanja"] .module-icon { background: linear-gradient(135deg, #fce7f3, #fdf2f8); }

        .module-card .card-text {
            font-size: 0.9rem;
            line-height: 1.5;
        }

        .module-card .btn {
            transition: transform 0.15s ease;
        }

        .module-card .card:hover .btn {
            transform: translateY(-1px);
        }

        .stat-tile {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .stat-tile:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(15, 23, 42, 0.06);
        }

        .module-card.module-card-visible {
            animation: moduleFadeIn 0.45s ease backwards;
        }

        @keyframes moduleFadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body>
    <main class="container py-5">
        <section class="hero-card mb-4" id="dashboard-hero" aria-label="Ringkasan dashboard">
            <div class="hero-card-inner">
                <div class="hero-top">
                    <div class="hero-brand">
                        <div class="hero-logo" aria-hidden="true" data-institution-logo="hero" data-logo-fallback="🏫">🏫</div>
                        <div class="hero-titles">
                            <span class="hero-badge-dash">Dashboard Utama</span>
                            <h1 class="hero-title">MIN 2 Bangkalan</h1>
                            <p class="hero-subtitle">Sistem Kantin Digital</p>
                        </div>
                    </div>
                    <div class="hero-top-end">
                        <div class="hero-clock" aria-live="polite" aria-atomic="true">
                            <div class="hero-clock-time" id="live-clock-time">--:--:--</div>
                            <div class="hero-clock-date" id="live-clock-date">Memuat…</div>
                            <span class="hero-clock-tz">WIB · Asia/Jakarta</span>
                        </div>
                        <div class="hero-user-menu-slot" id="hero-user-menu"></div>
                    </div>
                </div>

                <div class="hero-stats row g-3" id="stats-admin-row">
                    <div class="col-6 col-md-3">
                        <div class="rounded-3 p-3 h-100 stat-tile">
                            <div class="stat-tile-icon" aria-hidden="true">🎓</div>
                            <div class="stat-tile-body">
                                <small>Total Siswa</small>
                                <div class="stat-value h4 mb-0" id="stat-siswa">0</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="rounded-3 p-3 h-100 stat-tile">
                            <div class="stat-tile-icon" aria-hidden="true">📦</div>
                            <div class="stat-tile-body">
                                <small>Produk Aktif</small>
                                <div class="stat-value h4 mb-0" id="stat-produk">0</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3" id="stat-card-topup">
                        <div class="rounded-3 p-3 h-100 stat-tile">
                            <div class="stat-tile-icon" aria-hidden="true">💳</div>
                            <div class="stat-tile-body">
                                <small>Top Up Tercatat</small>
                                <div class="stat-value h4 mb-0" id="stat-topup">0</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3" id="stat-card-pos">
                        <div class="rounded-3 p-3 h-100 stat-tile">
                            <div class="stat-tile-icon" aria-hidden="true">🧾</div>
                            <div class="stat-tile-body">
                                <small>Transaksi POS</small>
                                <div class="stat-value h4 mb-0" id="stat-pos">0</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="hero-stats row g-3 d-none" id="stats-wali-row">
                    <div class="col-6 col-md-4">
                        <div class="rounded-3 p-3 h-100 stat-tile">
                            <div class="stat-tile-icon" aria-hidden="true">💰</div>
                            <div class="stat-tile-body">
                                <small>Saldo siswa tertaut</small>
                                <div class="stat-value h5 mb-0" id="wali-stat-saldo">—</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="rounded-3 p-3 h-100 stat-tile">
                            <div class="stat-tile-icon" aria-hidden="true">🛒</div>
                            <div class="stat-tile-body">
                                <small>Belanja tahun ini</small>
                                <div class="stat-value h5 mb-0" id="wali-stat-belanja">—</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="rounded-3 p-3 h-100 stat-tile">
                            <div class="stat-tile-icon" aria-hidden="true">💳</div>
                            <div class="stat-tile-body">
                                <small>Top up siswa tertaut</small>
                                <div class="stat-value h4 mb-0" id="wali-stat-topup">0</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="d-flex align-items-center justify-content-between mb-3">
            <h2 class="h5 mb-0" id="menu-heading">Menu Aplikasi</h2>
            <small class="text-secondary">Klik kartu untuk membuka halaman</small>
        </div>

        <div class="row g-4 justify-content-center">
            <div class="col-md-6 col-lg-4 module-card" data-module="siswa">
                <div class="card shadow-sm h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="module-card-header">
                            <div class="module-icon" aria-hidden="true">🎓</div>
                            <h2 class="h5 card-title mb-0">Kartu Siswa</h2>
                        </div>
                        <p class="card-text text-secondary">Daftarkan siswa baru dan kelola data kartu siswa (QR NIS).</p>
                        <a class="btn btn-primary mt-auto" href="./siswa">Buka Halaman</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4 module-card" data-module="users">
                <div class="card shadow-sm h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="module-card-header">
                            <div class="module-icon" aria-hidden="true">👥</div>
                            <h2 class="h5 card-title mb-0">Kelola User</h2>
                        </div>
                        <p class="card-text text-secondary">Atur akun login admin, kasir, dan wali murid.</p>
                        <a class="btn btn-primary mt-auto" href="./users">Kelola User</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4 module-card" data-module="topup">
                <div class="card shadow-sm h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="module-card-header">
                            <div class="module-icon" aria-hidden="true">💳</div>
                            <h2 class="h5 card-title mb-0" data-wali-title="Top Up Saldo Siswa">Top Up</h2>
                        </div>
                        <p class="card-text text-secondary" data-wali-text="Ajukan isi saldo untuk siswa yang tertaut pada akun wali Anda.">Catat permohonan isi saldo (menunggu verifikasi admin).</p>
                        <a class="btn btn-primary mt-auto" href="./topup">Buka Halaman</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4 module-card" data-module="topupVerifikasi">
                <div class="card shadow-sm h-100 border-primary border-opacity-25">
                    <div class="card-body d-flex flex-column">
                        <div class="module-card-header">
                            <div class="module-icon" aria-hidden="true">✅</div>
                            <h2 class="h5 card-title mb-0">Verifikasi Top Up</h2>
                        </div>
                        <p class="card-text text-secondary">Setujui atau tolak permohonan saldo (hanya admin).</p>
                        <a class="btn btn-primary mt-auto" href="./topup-verifikasi">Buka Verifikasi</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4 module-card" data-module="pos">
                <div class="card shadow-sm h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="module-card-header">
                            <div class="module-icon" aria-hidden="true">🧾</div>
                            <h2 class="h5 card-title mb-0">Kasir (POS)</h2>
                        </div>
                        <p class="card-text text-secondary">Pilih menu, hitung total, lalu proses pembayaran kartu.</p>
                        <a class="btn btn-success mt-auto" href="./pos">Buka Halaman</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4 module-card" data-module="kategoriProduk">
                <div class="card shadow-sm h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="module-card-header">
                            <div class="module-icon" aria-hidden="true">🏷️</div>
                            <h2 class="h5 card-title mb-0">Master Kategori</h2>
                        </div>
                        <p class="card-text text-secondary">Tentukan 3 huruf/angka awalan faktur per kategori; sisanya otomatis.</p>
                        <a class="btn btn-primary mt-auto" href="./kategori">Kelola Kategori</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4 module-card" data-module="produk">
                <div class="card shadow-sm h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="module-card-header">
                            <div class="module-icon" aria-hidden="true">📦</div>
                            <h2 class="h5 card-title mb-0">Kelola Produk</h2>
                        </div>
                        <p class="card-text text-secondary">Tambah, ubah, dan hapus daftar produk kasir.</p>
                        <a class="btn btn-primary mt-auto" href="./produk">Kelola Produk</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4 module-card" data-module="pembukuan">
                <div class="card shadow-sm h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="module-card-header">
                            <div class="module-icon" aria-hidden="true">📊</div>
                            <h2 class="h5 card-title mb-0">Pembukuan</h2>
                        </div>
                        <p class="card-text text-secondary">Omzet, modal, laba, dan rincian per tahun (POS &amp; top up untuk admin).</p>
                        <a class="btn btn-primary mt-auto" href="./pembukuan">Buka Pembukuan</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4 module-card" data-module="keuangan">
                <div class="card shadow-sm h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="module-card-header">
                            <div class="module-icon" aria-hidden="true">💰</div>
                            <h2 class="h5 card-title mb-0">Keuangan</h2>
                        </div>
                        <p class="card-text text-secondary">Dana masuk, bukti, verifikasi — taut ke stok produk &amp; ringkasan pembukuan.</p>
                        <a class="btn btn-success mt-auto" href="./keuangan">Buka Keuangan</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4 module-card" data-module="biodata">
                <div class="card shadow-sm h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="module-card-header">
                            <div class="module-icon" aria-hidden="true">📝</div>
                            <h2 class="h5 card-title mb-0" data-wali-title="Edit Biodata Murid Tertaut">Edit Biodata Siswa</h2>
                        </div>
                        <p class="card-text text-secondary" data-wali-text="Perbarui biodata siswa yang tertaut pada akun wali Anda.">Perbarui biodata siswa sesuai kebutuhan wali murid.</p>
                        <a class="btn btn-info mt-auto" href="./biodata">Edit Biodata</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4 module-card" data-module="riwayatBelanja">
                <div class="card shadow-sm h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="module-card-header">
                            <div class="module-icon" aria-hidden="true">🛒</div>
                            <h2 class="h5 card-title mb-0">Riwayat Belanja</h2>
                        </div>
                        <p class="card-text text-secondary">Lihat daftar transaksi belanja kantin siswa yang tertaut.</p>
                        <a class="btn btn-primary mt-auto" href="./riwayat-belanja">Buka Riwayat</a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="./auth.js"></script>
    <script src="./header.js"></script>
    <script>
        let session = null;

        function formatRupiah(value) {
            return `Rp${(value || 0).toLocaleString("id-ID")}`;
        }

        function startLiveClock() {
            const timeEl = document.getElementById("live-clock-time");
            const dateEl = document.getElementById("live-clock-date");
            if (!timeEl || !dateEl) {
                return;
            }
            const fmtDate = new Intl.DateTimeFormat("id-ID", {
                timeZone: "Asia/Jakarta",
                weekday: "long",
                day: "numeric",
                month: "long",
                year: "numeric"
            });

            function formatJamColon(date) {
                const parts = new Intl.DateTimeFormat("en-GB", {
                    timeZone: "Asia/Jakarta",
                    hour: "2-digit",
                    minute: "2-digit",
                    second: "2-digit",
                    hour12: false
                }).formatToParts(date);
                const pick = (type) => parts.find((p) => p.type === type)?.value ?? "00";
                return `${pick("hour")}:${pick("minute")}:${pick("second")}`;
            }

            function tick() {
                const now = new Date();
                timeEl.textContent = formatJamColon(now);
                dateEl.textContent = fmtDate.format(now);
            }
            tick();
            window.setInterval(tick, 1000);
        }

        startLiveClock();

        (async () => {
        session = await requireModuleAccessAsync("dashboard");
        if (!session) {
            return;
        }

        renderUserAvatarMenu("hero-user-menu");
        if (typeof refreshInstitutionLogo === "function") {
            refreshInstitutionLogo();
        }

        document.querySelectorAll(".module-card").forEach((card, index) => {
            const moduleName = card.dataset.module;
            if (!canAccessDashboardModule(session.role, moduleName)) {
                card.classList.add("d-none");
            } else {
                card.style.animationDelay = `${index * 45}ms`;
                card.classList.add("module-card-visible");
            }
        });

        if (session.role === "wali") {
            document.getElementById("stats-admin-row").classList.add("d-none");
            document.getElementById("stats-wali-row").classList.remove("d-none");
            document.getElementById("menu-heading").textContent = "Menu Wali Murid";
            document.querySelectorAll("[data-wali-title]").forEach((el) => {
                el.textContent = el.dataset.waliTitle;
            });
            document.querySelectorAll("[data-wali-text]").forEach((el) => {
                el.textContent = el.dataset.waliText;
            });
        }

        document.getElementById("stat-siswa").textContent = "—";
        document.getElementById("stat-produk").textContent = "—";
        document.getElementById("stat-pos").textContent = "—";

            const opts = typeof kantinFetchOpts === "function" ? kantinFetchOpts() : { credentials: "same-origin" };
            const currentSession = getSession();
            const year = new Date().getFullYear();

            if (currentSession?.role === "wali") {
                const uid = (currentSession.studentUid || "").trim();
                if (!uid) {
                    document.getElementById("wali-stat-saldo").textContent = "Belum tertaut";
                    return;
                }
                try {
                    const [stRes, saRes, tuRes] = await Promise.all([
                        fetch(`/api/students/by-uid/${encodeURIComponent(uid)}`, opts),
                        fetch(`/api/sale-transactions?year=${year}`, opts),
                        fetch("/api/topup-transactions", opts)
                    ]);
                    const st = await stRes.json();
                    const sa = await saRes.json();
                    const tu = await tuRes.json();

                    if (stRes.ok && st.ok && st.data) {
                        document.getElementById("wali-stat-saldo").textContent = formatRupiah(st.data.saldo ?? 0);
                    }
                    if (saRes.ok && sa.ok && sa.data) {
                        document.getElementById("wali-stat-belanja").textContent = formatRupiah(sa.data.totalNominal ?? 0);
                    }
                    if (tuRes.ok && tu.ok && Array.isArray(tu.data)) {
                        const n = tu.data.filter((t) => String(t.uid || "") === uid).length;
                        document.getElementById("wali-stat-topup").textContent = String(n);
                    }
                } catch {
                    /* abaikan */
                }
                return;
            }

            try {
                const [stRes, prRes, saRes, tuRes] = await Promise.all([
                    fetch("/api/students", opts),
                    fetch("/api/products", opts),
                    fetch("/api/sale-transactions", opts),
                    fetch("/api/topup-transactions", opts)
                ]);
                const st = await stRes.json();
                const pr = await prRes.json();
                const sa = await saRes.json();
                const tu = await tuRes.json();

                if (stRes.ok && st.ok && Array.isArray(st.data)) {
                    document.getElementById("stat-siswa").textContent = String(st.data.length);
                }
                if (prRes.ok && pr.ok && Array.isArray(pr.data)) {
                    const n = pr.data.filter((p) => p.aktif !== false).length;
                    document.getElementById("stat-produk").textContent = String(n);
                } else {
                    document.getElementById("stat-produk").textContent = "0";
                }
                if (saRes.ok && sa.ok && sa.data && typeof sa.data.count === "number") {
                    document.getElementById("stat-pos").textContent = String(sa.data.count);
                } else {
                    document.getElementById("stat-pos").textContent = "0";
                }
                if (tuRes.ok && tu.ok && Array.isArray(tu.data)) {
                    document.getElementById("stat-topup").textContent = String(tu.data.length);
                } else {
                    document.getElementById("stat-topup").textContent = "0";
                }
            } catch {
                document.getElementById("stat-siswa").textContent = "0";
                document.getElementById("stat-produk").textContent = "0";
                document.getElementById("stat-pos").textContent = "0";
                document.getElementById("stat-topup").textContent = "0";
            }

        })();
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
