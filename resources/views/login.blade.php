<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Sistem Kantin</title>
    @include('partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        .bg-layer {
            position: fixed;
            inset: 0;
            z-index: -2;
            background-size: cover;
            background-position: center;
            opacity: 0;
            transition: opacity 1.2s ease;
        }

        .bg-layer.active {
            opacity: 1;
        }

        .bg-overlay {
            position: fixed;
            inset: 0;
            z-index: -1;
            background:
                linear-gradient(rgba(15, 23, 42, 0.45), rgba(15, 23, 42, 0.45)),
                radial-gradient(circle at top right, rgba(219, 234, 254, 0.4) 0%, rgba(238, 242, 255, 0.3) 35%, rgba(248, 250, 252, 0.3) 100%);
        }

        .login-shell {
            min-height: calc(100vh - 3rem);
        }

        .login-card {
            background: rgba(255, 255, 255, 0.82);
            border: 1px solid rgba(148, 163, 184, 0.25);
            backdrop-filter: blur(8px);
        }

        .brand-row {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }

        .brand-row .brand-pill {
            margin-bottom: 0 !important;
        }

        .login-brand-logo {
            width: 3rem;
            height: 3rem;
            border-radius: 0.75rem;
            border: 1px solid rgba(148, 163, 184, 0.35);
            background: #fff;
            overflow: hidden;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 0.25rem;
            flex-shrink: 0;
            box-shadow: 0 0.25rem 0.65rem rgba(15, 23, 42, 0.08);
        }

        .login-brand-logo.is-visible {
            display: flex;
        }

        .login-brand-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            object-position: center;
            display: block;
        }

        .brand-pill {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            border-radius: 999px;
            padding: 0.3rem 0.85rem;
            font-size: 0.8rem;
            display: inline-block;
        }

        .hero-text-box {
            background: rgba(255, 255, 255, 0.64);
            border: 1px solid rgba(148, 163, 184, 0.28);
            backdrop-filter: blur(10px);
            border-radius: 1rem;
            padding: 1.25rem;
            box-shadow: 0 0.5rem 1.25rem rgba(15, 23, 42, 0.12);
        }

        .hero-text-box h1 {
            color: rgba(15, 23, 42, 0.9);
        }

        .hero-text-box p {
            color: rgba(71, 85, 105, 0.92) !important;
        }
    </style>
</head>

<body>
    <div class="bg-layer active" id="bg-layer-a"></div>
    <div class="bg-layer" id="bg-layer-b"></div>
    <div class="bg-overlay"></div>
    <main class="container login-shell py-4 d-flex align-items-center">
        <div class="row g-4 align-items-center w-100">
            <div class="col-lg-6">
                <div class="hero-text-box">
                    <div class="brand-row">
                        <div class="login-brand-logo" id="login-brand-logo" aria-hidden="true"></div>
                        <span class="brand-pill">MIN 2 Bangkalan</span>
                    </div>
                    <h1 class="display-6 fw-bold mb-2">Sistem Manajemen Kantin Digital</h1>
                    <p class="text-secondary mb-0">Masuk untuk mengakses dashboard sesuai peran: admin, kasir, atau wali
                        murid.</p>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card login-card shadow-sm">
                    <div class="card-body p-4 p-lg-5">
                        <h2 class="h4 mb-1">Login</h2>
                        <p class="text-secondary mb-4">Role ditentukan otomatis dari kredensial yang valid.</p>

                        <div class="mb-3">
                            <label for="login-username" class="form-label">Username</label>
                            <input type="text" id="login-username" class="form-control" placeholder="Masukkan username">
                        </div>

                        <div class="mb-3">
                            <label for="login-password" class="form-label">Password</label>
                            <input type="password" id="login-password" class="form-control"
                                placeholder="Masukkan password">
                        </div>

                        <button class="btn btn-primary w-100" id="btn-login">Masuk</button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="./auth.js"></script>
    <script>
        const DEFAULT_BACKGROUNDS = [
            "https://images.unsplash.com/photo-1577896851231-70ef18881754?auto=format&fit=crop&w=1800&q=80",
            "https://images.unsplash.com/photo-1580582932707-520aed937b7b?auto=format&fit=crop&w=1800&q=80",
            "https://images.unsplash.com/photo-1588072432836-e10032774350?auto=format&fit=crop&w=1800&q=80"
        ];
        let BACKGROUNDS = [...DEFAULT_BACKGROUNDS];
        let currentBgIndex = 0;
        let activeLayer = "a";
        const layerA = document.getElementById("bg-layer-a");
        const layerB = document.getElementById("bg-layer-b");
        let rotateTimer = null;

        function setLayerBackground(layer, imageUrl) {
            layer.style.backgroundImage = `url("${String(imageUrl).replace(/"/g, "%22")}")`;
        }

        function rotateBackground() {
            if (!BACKGROUNDS.length) {
                return;
            }
            currentBgIndex = (currentBgIndex + 1) % BACKGROUNDS.length;
            const nextLayer = activeLayer === "a" ? layerB : layerA;
            const prevLayer = activeLayer === "a" ? layerA : layerB;

            setLayerBackground(nextLayer, BACKGROUNDS[currentBgIndex]);
            nextLayer.classList.add("active");
            prevLayer.classList.remove("active");
            activeLayer = activeLayer === "a" ? "b" : "a";
        }

        function startSlideshow(urls) {
            BACKGROUNDS = urls.length ? urls : [...DEFAULT_BACKGROUNDS];
            currentBgIndex = 0;
            activeLayer = "a";
            layerA.classList.add("active");
            layerB.classList.remove("active");
            setLayerBackground(layerA, BACKGROUNDS[0]);
            if (rotateTimer) {
                window.clearInterval(rotateTimer);
            }
            if (BACKGROUNDS.length > 1) {
                rotateTimer = window.setInterval(rotateBackground, 15000);
            }
        }

        async function loadLoginBackgrounds() {
            try {
                const response = await fetch("/api/login-backgrounds", { credentials: "same-origin" });
                const result = await response.json();
                if (response.ok && result.ok && Array.isArray(result.data) && result.data.length) {
                    startSlideshow(result.data.map((row) => row.url).filter(Boolean));
                    return;
                }
            } catch {
                /* pakai default */
            }
            startSlideshow(DEFAULT_BACKGROUNDS);
        }

        loadLoginBackgrounds();

        async function loadLoginBrandLogo() {
            const box = document.getElementById("login-brand-logo");
            if (!box) {
                return;
            }
            try {
                const response = await fetch("/api/branding", { credentials: "same-origin" });
                const result = await response.json();
                const url = result?.data?.logoUrl;
                if (!response.ok || !result.ok || !url) {
                    return;
                }
                box.innerHTML = `<img src="${String(url).replace(/"/g, "&quot;")}" alt="Logo MIN 2 Bangkalan">`;
                box.classList.add("is-visible");
                box.setAttribute("aria-hidden", "false");
            } catch {
                /* tanpa logo jika gagal */
            }
        }

        loadLoginBrandLogo();

        (async () => {
            const existingSession = getSession();
            if (!existingSession) {
                return;
            }
            const live = await verifyServerSession();
            if (live) {
                window.location.href = "/index";
            }
        })();

        document.getElementById("btn-login").addEventListener("click", async () => {
            const username = document.getElementById("login-username").value.trim();
            const password = document.getElementById("login-password").value;

            if (!username || !password) {
                alert("Username dan password wajib diisi.");
                return;
            }

            const result = await authenticateUser(username, password);
            if (!result.ok) {
                alert(result.message);
                return;
            }

            window.location.href = "/index";
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>