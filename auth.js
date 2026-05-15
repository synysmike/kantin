const AUTH_KEY = "kantinSession";

const ROLE_LABELS = {
    admin: "Admin",
    wali: "Wali Murid",
    kasir: "Kasir"
};

const MODULE_ACCESS = {
    siswa: ["admin"],
    users: ["admin"],
    produk: ["admin", "kasir"],
    pembukuan: ["admin"],
    topup: ["admin", "kasir", "wali"],
    topupVerifikasi: ["admin"],
    pos: ["admin", "kasir"],
    log: ["admin", "kasir"],
    tahun: ["admin", "wali"],
    biodata: ["wali"],
    dashboard: ["admin", "kasir", "wali"]
};

function getSession() {
    return JSON.parse(localStorage.getItem(AUTH_KEY)) || null;
}

async function authenticateUser(username, password) {
        try {
            const response = await fetch("/api/login", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                credentials: "same-origin",
                body: JSON.stringify({ username, password })
            });

        const data = await response.json();
        if (!response.ok || !data.ok) {
            return { ok: false, message: data.message || "Username atau password salah." };
        }

        localStorage.setItem(AUTH_KEY, JSON.stringify(data.session));
        return { ok: true, session: data.session };
    } catch (error) {
        return { ok: false, message: "Gagal terhubung ke server login." };
    }
}

function logout() {
    fetch("/api/logout", { method: "POST", credentials: "same-origin" }).catch(() => {});
    localStorage.removeItem(AUTH_KEY);
}

function canAccess(role, moduleKey) {
    const allowed = MODULE_ACCESS[moduleKey] || [];
    return allowed.includes(role);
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
