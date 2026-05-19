const AUTH_KEY = "kantinSession";
const API_TOKEN_KEY = "kantinApiToken";

function getApiToken() {
    return localStorage.getItem(API_TOKEN_KEY) || "";
}

function saveApiToken(token) {
    if (token && String(token).trim()) {
        localStorage.setItem(API_TOKEN_KEY, String(token).trim());
    }
}

function clearApiToken() {
    localStorage.removeItem(API_TOKEN_KEY);
}

/** Opsi fetch + header JSON + token API (cadangan jika cookie sesi tidak ikut). */
function kantinFetchOpts(overrides = {}) {
    const headers = {
        Accept: "application/json",
        "X-Requested-With": "XMLHttpRequest",
        ...(overrides.headers || {})
    };
    const token = getApiToken();
    if (token) {
        headers["X-Kantin-Token"] = token;
    }

    return {
        credentials: "same-origin",
        ...overrides,
        headers
    };
}

const ROLE_LABELS = {
    admin: "Admin",
    wali: "Wali Murid",
    kasir: "Kasir"
};

const MODULE_ACCESS = {
    siswa: ["admin"],
    users: ["admin"],
    produk: ["admin", "kasir"],
    kategoriProduk: ["admin", "kasir"],
    pembukuan: ["admin"],
    keuangan: ["admin"],
    topup: ["admin", "kasir", "wali"],
    topupVerifikasi: ["admin"],
    pos: ["admin", "kasir"],
    log: ["admin", "kasir"],
    biodata: ["admin", "wali"],
    riwayatBelanja: ["wali"],
    dashboard: ["admin", "kasir", "wali"]
};

/** Modul yang ditampilkan di dashboard per peran (wali hanya tiga menu). */
const DASHBOARD_MODULES_BY_ROLE = {
    wali: ["biodata", "topup", "riwayatBelanja"]
};

/** Peran admin mengakses semua modul UI (selaras dengan peran Spatie `admin` = semua izin API). */
function isAdminRole(role) {
    return role === "admin";
}

function getSession() {
    try {
        const raw = localStorage.getItem(AUTH_KEY);
        if (!raw || !raw.trim()) {
            return null;
        }
        return JSON.parse(raw) || null;
    } catch {
        return null;
    }
}

/** Baca body respons sebagai JSON; lempar Error jika bukan JSON (mis. halaman error HTML). */
async function readApiJson(response) {
    const text = await response.text();
    const trimmed = text.trim();
    if (!trimmed) {
        const err = new Error("Respons server kosong.");
        err.status = response.status;
        throw err;
    }
    const first = trimmed[0];
    if (first !== "{" && first !== "[") {
        const err = new Error(
            response.status >= 500
                ? "Server error (bukan JSON). Coba lagi atau hubungi admin."
                : "Respons tidak valid. Pastikan Anda membuka aplikasi lewat URL yang benar dan sudah login."
        );
        err.status = response.status;
        throw err;
    }
    try {
        return JSON.parse(trimmed);
    } catch {
        const err = new Error("Gagal membaca JSON dari server.");
        err.status = response.status;
        throw err;
    }
}

function formatApiErrorMessage(result, fallback) {
    if (result && result.errors && typeof result.errors === "object") {
        const flat = Object.values(result.errors).flat();
        if (flat.length) {
            return flat.join(" ");
        }
    }

    return (result && result.message) || fallback;
}

/** Ambil token API dari server jika belum ada (tanpa logout agresif). */
async function ensureApiToken() {
    if (getApiToken()) {
        return true;
    }
    const local = getSession();
    if (!local) {
        return false;
    }
    try {
        const response = await fetch("/api/session", kantinFetchOpts());
        if (!response.ok) {
            return false;
        }
        const data = await response.json();
        if (data.ok && data.apiToken) {
            saveApiToken(data.apiToken);
            return true;
        }
    } catch {
        /* abaikan */
    }
    return false;
}

async function verifyServerSession() {
    const local = getSession();
    if (!local) {
        return null;
    }

    await ensureApiToken();

    try {
        const response = await fetch("/api/session", kantinFetchOpts());
        if (response.status === 401) {
            logout();
            window.location.href = "./login.html";
            return null;
        }
        const data = await response.json();
        if (!response.ok || !data.ok || !data.session) {
            logout();
            window.location.href = "./login.html";
            return null;
        }
        localStorage.setItem(AUTH_KEY, JSON.stringify(data.session));
        if (data.apiToken) {
            saveApiToken(data.apiToken);
        }
        return data.session;
    } catch {
        return local;
    }
}

async function authenticateUser(username, password) {
        try {
            const response = await fetch("/api/login", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest"
                },
                credentials: "same-origin",
                body: JSON.stringify({ username, password })
            });

        let data;
        try {
            data = await readApiJson(response);
        } catch {
            return { ok: false, message: "Respons login tidak valid. Periksa URL server." };
        }
        if (!response.ok || !data.ok) {
            return { ok: false, message: data.message || "Username atau password salah." };
        }

        localStorage.setItem(AUTH_KEY, JSON.stringify(data.session));
        if (data.apiToken) {
            saveApiToken(data.apiToken);
        }
        return { ok: true, session: data.session };
    } catch (error) {
        return { ok: false, message: "Gagal terhubung ke server login." };
    }
}

function logout() {
    fetch("/api/logout", kantinFetchOpts({ method: "POST" })).catch(() => {});
    localStorage.removeItem(AUTH_KEY);
    clearApiToken();
}

function canAccess(role, moduleKey) {
    if (isAdminRole(role)) {
        return true;
    }
    const allowed = MODULE_ACCESS[moduleKey] || [];
    return allowed.includes(role);
}

function canAccessDashboardModule(role, moduleKey) {
    if (role === "wali") {
        const waliMenus = DASHBOARD_MODULES_BY_ROLE.wali || [];
        return waliMenus.includes(moduleKey);
    }
    return canAccess(role, moduleKey);
}

function requireModuleAccess(moduleKey) {
    const session = getSession();
    if (!session) {
        window.location.href = "./login.html";
        return null;
    }

    if (!canAccess(session.role, moduleKey)) {
        alert("Role Anda tidak punya akses ke halaman ini.");
        window.location.href = "./index.html";
        return null;
    }

    return session;
}
