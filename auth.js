const AUTH_KEY = "kantinSession";
const API_TOKEN_KEY = "kantinApiToken";
const LOGIN_URL = "/login";

let redirectingToLogin = false;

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

function isLoginPage() {
    const path = window.location.pathname || "";
    return path === "/" || path.endsWith("/login") || path.endsWith("/login/");
}

/** Hapus sesi lokal dan arahkan ke halaman login. */
function redirectToLogin() {
    if (redirectingToLogin || isLoginPage()) {
        return;
    }
    redirectingToLogin = true;
    localStorage.removeItem(AUTH_KEY);
    clearApiToken();
    window.location.replace(LOGIN_URL);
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

/**
 * Fetch API kantin; jika 401 (sesi habis) langsung ke login.
 * @returns {Promise<Response>}
 */
async function kantinFetch(url, overrides = {}) {
    const response = await fetch(url, kantinFetchOpts(overrides));
    if (response.status === 401 && String(url).includes("/api/")) {
        redirectToLogin();
    }
    return response;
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
    kategoriProduk: ["admin"],
    pembukuan: ["admin"],
    keuangan: ["admin"],
    topup: ["admin", "kasir", "wali"],
    topupVerifikasi: ["admin"],
    pos: ["admin", "kasir"],
    log: ["admin"],
    systemReset: ["admin"],
    loginBackgrounds: ["admin"],
    biodata: ["admin", "wali"],
    riwayatBelanja: ["wali"],
    dashboard: ["admin", "kasir", "wali"]
};

/** Modul yang ditampilkan di dashboard per peran. */
const DASHBOARD_MODULES_BY_ROLE = {
    wali: ["biodata", "topup", "riwayatBelanja"],
    kasir: ["topup", "pos", "produk"]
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

/** Ambil / perbarui token API dari server; gagal jika sesi habis. */
async function ensureApiToken() {
    const live = await verifyServerSession();
    return live !== null && getApiToken() !== "";
}

/** Validasi sesi ke server; null + redirect jika tidak valid. */
async function verifyServerSession() {
    const local = getSession();
    if (!local) {
        return null;
    }

    try {
        const response = await fetch("/api/session", kantinFetchOpts());
        if (response.status === 401) {
            redirectToLogin();
            return null;
        }
        const data = await readApiJson(response);
        if (!response.ok || !data.ok || !data.session) {
            redirectToLogin();
            return null;
        }
        localStorage.setItem(AUTH_KEY, JSON.stringify(data.session));
        if (data.apiToken) {
            saveApiToken(data.apiToken);
        }
        return data.session;
    } catch {
        redirectToLogin();
        return null;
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

        redirectingToLogin = false;
        localStorage.setItem(AUTH_KEY, JSON.stringify(data.session));
        if (data.apiToken) {
            saveApiToken(data.apiToken);
        }
        return { ok: true, session: data.session };
    } catch {
        return { ok: false, message: "Gagal terhubung ke server login." };
    }
}

/** Akhiri sesi server + hapus data lokal, lalu ke halaman login. */
async function logout() {
    try {
        await fetch("/api/logout", kantinFetchOpts({ method: "POST" }));
    } catch {
        /* tetap lanjut ke login meski request gagal */
    }
    localStorage.removeItem(AUTH_KEY);
    clearApiToken();
    redirectingToLogin = true;
    window.location.replace(LOGIN_URL);
}

function canAccess(role, moduleKey) {
    if (isAdminRole(role)) {
        return true;
    }
    const allowed = MODULE_ACCESS[moduleKey] || [];
    return allowed.includes(role);
}

function canAccessDashboardModule(role, moduleKey) {
    if (moduleKey === "riwayatBelanja" || moduleKey === "biodata") {
        return role === "wali";
    }
    if (role === "wali" || role === "kasir") {
        const menus = DASHBOARD_MODULES_BY_ROLE[role] || [];
        return menus.includes(moduleKey);
    }
    return canAccess(role, moduleKey);
}

/** Cek akses modul + sesi server (gunakan sebelum memuat data halaman). */
async function requireModuleAccessAsync(moduleKey) {
    const local = getSession();
    if (!local) {
        redirectToLogin();
        return null;
    }

    if (!canAccess(local.role, moduleKey)) {
        alert("Role Anda tidak punya akses ke halaman ini.");
        window.location.href = "/index";
        return null;
    }

    const live = await verifyServerSession();
    if (!live) {
        return null;
    }

    if (!canAccess(live.role, moduleKey)) {
        alert("Role Anda tidak punya akses ke halaman ini.");
        window.location.href = "/index";
        return null;
    }

    return live;
}

function requireModuleAccess(moduleKey) {
    const session = getSession();
    if (!session) {
        redirectToLogin();
        return null;
    }

    if (!canAccess(session.role, moduleKey)) {
        alert("Role Anda tidak punya akses ke halaman ini.");
        window.location.href = "/index";
        return null;
    }

    verifyServerSession();

    return session;
}

/** Semua fetch ke /api/ yang mengembalikan 401 mengarahkan ke login (sesi habis). */
(function installApiFetchGuard() {
    if (isLoginPage()) {
        return;
    }
    const nativeFetch = window.fetch.bind(window);
    window.fetch = async function (input, init) {
        const response = await nativeFetch(input, init);
        try {
            const url = typeof input === "string" ? input : input && input.url ? input.url : "";
            if (
                url.includes("/api/") &&
                !url.includes("/api/login") &&
                !url.includes("/api/logout") &&
                response.status === 401
            ) {
                redirectToLogin();
            }
        } catch {
            /* abaikan */
        }
        return response;
    };
})();

/** Saat halaman diload: tanpa sesi lokal atau sesi server invalid → login. */
(function guardPageSessionOnLoad() {
    if (isLoginPage()) {
        return;
    }
    if (!getSession()) {
        redirectToLogin();
        return;
    }
    verifyServerSession();
})();
