function escapeHeaderHtml(value) {
    return String(value ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;");
}

function headerUserInitials(name) {
    const parts = String(name || "?")
        .trim()
        .split(/\s+/)
        .filter(Boolean);
    if (!parts.length) {
        return "?";
    }
    if (parts.length === 1) {
        return parts[0].slice(0, 2).toUpperCase();
    }
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
}

function roleBadgeClass(role) {
    if (role === "admin" || role === "kasir" || role === "wali") {
        return `role-${role}`;
    }
    return "role-default";
}

function avatarMenuShowsAdminItems(role) {
    return role === "admin" || (typeof isAdminRole === "function" && isAdminRole(role));
}

/**
 * @returns {{ type: string, href?: string, label: string, icon?: string, danger?: boolean }[]}
 */
function buildAvatarMenuItems(role) {
    const items = [];
    if (avatarMenuShowsAdminItems(role)) {
        items.push({ type: "action", action: "edit-logo", label: "Edit Logo", icon: "🖼️" });
        items.push({ type: "link", href: "./login-backgrounds", label: "Slide Login", icon: "🎞️" });
        items.push({ type: "link", href: "./log", label: "System Log", icon: "🧠" });
        items.push({ type: "link", href: "./reset-sistem", label: "Reset", icon: "⚠️", danger: true });
    }
    items.push({ type: "logout", label: "Logout", icon: "⎋", danger: true });
    return items;
}

function buildAvatarMenuHtml(session) {
    const role = session?.role || "";
    const roleLabel =
        session && typeof ROLE_LABELS !== "undefined" ? ROLE_LABELS[session.role] || session.role : "-";
    const displayName = session?.nama || "-";
    const initials = headerUserInitials(displayName);
    const items = buildAvatarMenuItems(role);

    const itemsHtml = items
        .map((item) => {
            if (item.type === "link") {
                const cls = item.danger ? "user-avatar-dropdown-item user-avatar-dropdown-item-danger" : "user-avatar-dropdown-item";
                return `<a class="${cls}" href="${escapeHeaderHtml(item.href)}" role="menuitem">
                    <span class="user-avatar-dropdown-icon" aria-hidden="true">${escapeHeaderHtml(item.icon || "")}</span>
                    <span>${escapeHeaderHtml(item.label)}</span>
                </a>`;
            }
            if (item.type === "action") {
                return `<button type="button" class="user-avatar-dropdown-item user-avatar-menu-action" data-action="${escapeHeaderHtml(item.action)}" role="menuitem">
                    <span class="user-avatar-dropdown-icon" aria-hidden="true">${escapeHeaderHtml(item.icon || "")}</span>
                    <span>${escapeHeaderHtml(item.label)}</span>
                </button>`;
            }
            return `<button type="button" class="user-avatar-dropdown-item user-avatar-dropdown-item-danger user-avatar-menu-logout" role="menuitem">
                <span class="user-avatar-dropdown-icon" aria-hidden="true">${escapeHeaderHtml(item.icon || "")}</span>
                <span>${escapeHeaderHtml(item.label)}</span>
            </button>`;
        })
        .join("");

    return `
        <div class="user-avatar-menu">
            <button type="button" class="user-avatar-btn" aria-haspopup="true" aria-expanded="false" aria-label="Menu akun">
                <span class="user-avatar-circle" aria-hidden="true">${escapeHeaderHtml(initials)}</span>
                <span class="user-avatar-chevron" aria-hidden="true"></span>
            </button>
            <div class="user-avatar-dropdown" role="menu" hidden>
                <div class="user-avatar-dropdown-header">
                    <div class="user-avatar-dropdown-name" title="${escapeHeaderHtml(displayName)}">${escapeHeaderHtml(displayName)}</div>
                    <span class="user-avatar-role-badge ${roleBadgeClass(role)}">${escapeHeaderHtml(roleLabel)}</span>
                </div>
                <div class="user-avatar-dropdown-divider" role="separator"></div>
                <div class="user-avatar-dropdown-body">
                    ${itemsHtml}
                </div>
            </div>
        </div>
    `;
}

function bindUserAvatarMenu(root) {
    const menu = root.querySelector(".user-avatar-menu");
    if (!menu) {
        return;
    }

    const btn = menu.querySelector(".user-avatar-btn");
    const dropdown = menu.querySelector(".user-avatar-dropdown");
    if (!btn || !dropdown) {
        return;
    }

    function positionDropdown() {
        const rect = btn.getBoundingClientRect();
        const dropdownWidth = dropdown.offsetWidth || dropdown.getBoundingClientRect().width;

        const gap = 6;
        const padding = 8;
        let left = Math.round(rect.right - dropdownWidth);

        if (left < padding) {
            left = padding;
        }
        if (left + dropdownWidth > window.innerWidth - padding) {
            left = Math.max(padding, window.innerWidth - padding - dropdownWidth);
        }

        dropdown.style.position = "fixed";
        dropdown.style.top = `${Math.round(rect.bottom + gap)}px`;
        dropdown.style.left = `${left}px`;
        dropdown.style.right = "auto";
        dropdown.style.bottom = "auto";
        dropdown.style.zIndex = "1060";
    }

    function resetDropdownPosition() {
        dropdown.style.position = "";
        dropdown.style.top = "";
        dropdown.style.left = "";
        dropdown.style.right = "";
        dropdown.style.bottom = "";
        dropdown.style.zIndex = "";
    }

    function setOpen(open) {
        btn.setAttribute("aria-expanded", open ? "true" : "false");
        menu.classList.toggle("is-open", open);
        if (open) {
            dropdown.hidden = false;
            positionDropdown();
        } else {
            dropdown.hidden = true;
            resetDropdownPosition();
        }
    }

    function close() {
        setOpen(false);
    }

    function onReposition() {
        if (btn.getAttribute("aria-expanded") === "true") {
            positionDropdown();
        }
    }

    window.addEventListener("resize", onReposition);
    window.addEventListener("scroll", onReposition, true);

    btn.addEventListener("click", (event) => {
        event.stopPropagation();
        const next = btn.getAttribute("aria-expanded") !== "true";
        setOpen(next);
    });

    document.addEventListener("click", (event) => {
        if (!menu.contains(event.target)) {
            close();
        }
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape") {
            close();
        }
    });

    menu.querySelectorAll(".user-avatar-menu-logout").forEach((el) => {
        el.addEventListener("click", () => {
            close();
            if (typeof logout === "function") {
                logout();
            }
        });
    });

    menu.querySelectorAll(".user-avatar-menu-action").forEach((el) => {
        el.addEventListener("click", () => {
            const action = el.dataset.action;
            close();
            if (action === "edit-logo") {
                openInstitutionLogoEditor();
            }
        });
    });

    dropdown.querySelectorAll("a.user-avatar-dropdown-item").forEach((link) => {
        link.addEventListener("click", () => close());
    });
}

/**
 * Render menu avatar (dashboard hero atau kontainer lain).
 * @param {string} targetId
 */
function renderUserAvatarMenu(targetId) {
    const target = document.getElementById(targetId);
    if (!target) {
        return;
    }

    const session = typeof getSession === "function" ? getSession() : null;
    if (!session) {
        return;
    }

    target.innerHTML = buildAvatarMenuHtml(session);
    bindUserAvatarMenu(target);
}

function institutionLogoFetchOpts(overrides = {}) {
    return typeof kantinFetchOpts === "function"
        ? kantinFetchOpts(overrides)
        : { credentials: "same-origin", ...overrides };
}

/** @type {string|null} */
window.__kantinLogoUrl = window.__kantinLogoUrl ?? null;

async function fetchInstitutionBranding() {
    const response = await fetch("/api/branding", institutionLogoFetchOpts());
    if (response.status === 401) {
        return { hasLogo: false, logoUrl: null };
    }
    let result = {};
    try {
        result = await response.json();
    } catch {
        return { hasLogo: false, logoUrl: null };
    }
    if (!response.ok || !result.ok) {
        return { hasLogo: false, logoUrl: null };
    }
    return result.data || { hasLogo: false, logoUrl: null };
}

function applyInstitutionLogo(logoUrl) {
    window.__kantinLogoUrl = logoUrl || null;
    const targets = document.querySelectorAll("[data-institution-logo]");
    targets.forEach((el) => {
        const fallback = el.dataset.logoFallback || "🏫";
        if (logoUrl) {
            el.classList.add("has-custom-logo");
            el.innerHTML = `<img src="${escapeHeaderHtml(logoUrl)}" alt="Logo institusi" class="institution-logo-img" width="128" height="128" decoding="async">`;
        } else {
            el.classList.remove("has-custom-logo");
            if (el.dataset.logoHtmlFallback) {
                el.innerHTML = el.dataset.logoHtmlFallback;
            } else {
                el.textContent = fallback;
            }
        }
    });
}

async function refreshInstitutionLogo() {
    try {
        const data = await fetchInstitutionBranding();
        applyInstitutionLogo(data.logoUrl || null);
        return data;
    } catch {
        applyInstitutionLogo(null);
        return { hasLogo: false, logoUrl: null };
    }
}

/** Resize ke kotak maxSize×maxSize (aspect ratio tetap), output PNG. */
function fitInstitutionLogoFile(file, maxSize = 512) {
    return new Promise((resolve, reject) => {
        if (!file || !file.type || !file.type.startsWith("image/")) {
            reject(new Error("Berkas harus berupa gambar."));
            return;
        }
        const objectUrl = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            URL.revokeObjectURL(objectUrl);
            const srcW = img.naturalWidth || img.width;
            const srcH = img.naturalHeight || img.height;
            if (!srcW || !srcH) {
                reject(new Error("Tidak dapat membaca dimensi gambar."));
                return;
            }
            const scale = Math.min(1, maxSize / srcW, maxSize / srcH);
            const width = Math.max(1, Math.round(srcW * scale));
            const height = Math.max(1, Math.round(srcH * scale));
            const canvas = document.createElement("canvas");
            canvas.width = width;
            canvas.height = height;
            const ctx = canvas.getContext("2d");
            if (!ctx) {
                reject(new Error("Canvas tidak tersedia di browser ini."));
                return;
            }
            ctx.clearRect(0, 0, width, height);
            ctx.drawImage(img, 0, 0, width, height);
            canvas.toBlob(
                (blob) => {
                    if (!blob) {
                        reject(new Error("Gagal menyesuaikan gambar."));
                        return;
                    }
                    resolve({
                        blob,
                        width,
                        height,
                        filename: "institution-logo.png",
                    });
                },
                "image/png",
                0.92
            );
        };
        img.onerror = () => {
            URL.revokeObjectURL(objectUrl);
            reject(new Error("Gagal memuat gambar untuk disesuaikan."));
        };
        img.src = objectUrl;
    });
}

function ensureLogoEditorModal() {
    let modalEl = document.getElementById("institutionLogoModal");
    if (modalEl) {
        return modalEl;
    }

    modalEl = document.createElement("div");
    modalEl.id = "institutionLogoModal";
    modalEl.className = "modal fade";
    modalEl.tabIndex = -1;
    modalEl.setAttribute("aria-hidden", "true");
    modalEl.innerHTML = `
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5">Edit Logo Institusi</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-secondary mb-3">
                        Logo dipakai di <strong>tombol home</strong> (nav header / dashboard) dan <strong>kop laporan PDF</strong> pembukuan.
                        Gambar berukuran apa pun akan <strong>otomatis disesuaikan</strong> agar pas di ruang logo (rasio aspek tetap).
                        Format: PNG, JPG, WEBP, atau GIF · maks. 8&nbsp;MB.
                    </p>
                    <div class="text-center mb-3">
                        <div class="institution-logo-preview" id="logo-editor-preview" data-institution-logo="preview" data-logo-fallback="🏫" aria-label="Pratinjau logo">🏫</div>
                    </div>
                    <input type="file" id="logo-editor-file" class="form-control" accept="image/png,image/jpeg,image/webp,image/gif,.png,.jpg,.jpeg,.webp,.gif">
                    <div class="form-text" id="logo-editor-status"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-danger me-auto" id="logo-editor-reset">Hapus logo</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="logo-editor-save">Simpan logo</button>
                </div>
            </div>
        </div>
    `;
    document.body.appendChild(modalEl);

    const fileInput = modalEl.querySelector("#logo-editor-file");
    const statusEl = modalEl.querySelector("#logo-editor-status");
    const preview = modalEl.querySelector("#logo-editor-preview");

    fileInput.addEventListener("change", async () => {
        const file = fileInput.files?.[0];
        statusEl.textContent = "";
        if (!file) {
            return;
        }
        if (file.size > 8 * 1024 * 1024) {
            statusEl.textContent = "Ukuran berkas terlalu besar (maks. 8 MB sebelum disesuaikan).";
            fileInput.value = "";
            return;
        }
        try {
            const fitted = await fitInstitutionLogoFile(file, 512);
            statusEl.textContent = `Pratinjau disesuaikan ke ruang logo (${fitted.width}×${fitted.height} px).`;
            const url = URL.createObjectURL(fitted.blob);
            preview.classList.add("has-custom-logo");
            preview.innerHTML = `<img src="${url}" alt="Pratinjau" class="institution-logo-img" width="128" height="128">`;
            fileInput._fittedLogo = fitted;
        } catch (e) {
            statusEl.textContent = e.message || "Gagal memproses gambar.";
            fileInput.value = "";
            fileInput._fittedLogo = null;
        }
    });

    modalEl.querySelector("#logo-editor-save").addEventListener("click", async () => {
        const file = fileInput.files?.[0];
        if (!file && !fileInput._fittedLogo) {
            statusEl.textContent = "Pilih berkas logo terlebih dahulu.";
            return;
        }
        statusEl.textContent = "Menyesuaikan & mengunggah…";
        try {
            const fitted = fileInput._fittedLogo || (await fitInstitutionLogoFile(file, 512));
            const body = new FormData();
            body.append("logo", fitted.blob, fitted.filename);
            const response = await fetch("/api/branding/logo", institutionLogoFetchOpts({ method: "POST", body }));
            const result = await response.json();
            if (!response.ok || !result.ok) {
                statusEl.textContent = result.message || "Gagal mengunggah logo.";
                return;
            }
            applyInstitutionLogo(result.data?.logoUrl || null);
            statusEl.textContent = result.message || "Logo tersimpan.";
            fileInput.value = "";
            fileInput._fittedLogo = null;
            if (window.bootstrap?.Modal) {
                window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            }
        } catch (e) {
            statusEl.textContent = e.message || "Gagal mengunggah logo.";
        }
    });

    modalEl.querySelector("#logo-editor-reset").addEventListener("click", async () => {
        const ok = window.confirm("Hapus logo kustom dan kembali ke ikon bawaan?");
        if (!ok) {
            return;
        }
        statusEl.textContent = "Menghapus…";
        try {
            const response = await fetch("/api/branding/logo", institutionLogoFetchOpts({ method: "DELETE" }));
            const result = await response.json();
            if (!response.ok || !result.ok) {
                statusEl.textContent = result.message || "Gagal menghapus logo.";
                return;
            }
            applyInstitutionLogo(null);
            fileInput.value = "";
            fileInput._fittedLogo = null;
            statusEl.textContent = result.message || "Logo dikembalikan ke bawaan.";
            if (window.bootstrap?.Modal) {
                window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            }
        } catch (e) {
            statusEl.textContent = e.message || "Gagal menghapus logo.";
        }
    });

    return modalEl;
}

async function openInstitutionLogoEditor() {
    const modalEl = ensureLogoEditorModal();
    const data = await refreshInstitutionLogo();
    const preview = modalEl.querySelector("#logo-editor-preview");
    if (preview) {
        if (data.logoUrl) {
            preview.classList.add("has-custom-logo");
            preview.innerHTML = `<img src="${escapeHeaderHtml(data.logoUrl)}" alt="Pratinjau" class="institution-logo-img">`;
        } else {
            preview.classList.remove("has-custom-logo");
            preview.textContent = "🏫";
        }
    }
    modalEl.querySelector("#logo-editor-file").value = "";
    modalEl.querySelector("#logo-editor-file")._fittedLogo = null;
    modalEl.querySelector("#logo-editor-status").textContent = "";

    if (window.bootstrap?.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    } else {
        alert("Bootstrap belum termuat; tidak dapat membuka dialog. Muat ulang halaman.");
    }
}

/** Ambil data URL logo untuk disematkan di HTML cetak/PDF (tanpa ketergantungan cookie popup). */
async function getInstitutionLogoDataUrl() {
    const url = window.__kantinLogoUrl;
    if (!url) {
        const data = await fetchInstitutionBranding();
        if (!data.logoUrl) {
            return null;
        }
        window.__kantinLogoUrl = data.logoUrl;
    }
    const logoUrl = window.__kantinLogoUrl;
    if (!logoUrl) {
        return null;
    }
    try {
        const response = await fetch(logoUrl, institutionLogoFetchOpts());
        if (!response.ok) {
            return null;
        }
        const blob = await response.blob();
        return await new Promise((resolve) => {
            const reader = new FileReader();
            reader.onload = () => resolve(typeof reader.result === "string" ? reader.result : null);
            reader.onerror = () => resolve(null);
            reader.readAsDataURL(blob);
        });
    } catch {
        return null;
    }
}

function renderAppHeader(targetId, options = {}) {
    const target = document.getElementById(targetId);
    if (!target) {
        return;
    }

    const title = options.title || "MIN 2 Bangkalan";
    const subtitle = options.subtitle || "Sistem Kantin Digital";
    const showBack = options.showBack !== false;
    const backHref = options.backHref || "/index";
    const backLabel = options.backLabel || "Kembali";
    const extraButtons = options.extraButtons || [];

    const extraButtonsHtml = extraButtons
        .map(
            (item) =>
                `<a class="${escapeHeaderHtml(item.className || "btn btn-primary btn-sm")}" href="${escapeHeaderHtml(item.href)}">${escapeHeaderHtml(item.label)}</a>`
        )
        .join("");

    const actionsHtml =
        showBack || extraButtonsHtml
            ? `
        <div class="app-header-actions-row">
            ${extraButtonsHtml}
            ${showBack ? `<a class="btn btn-sm btn-outline-secondary" href="${escapeHeaderHtml(backHref)}">${escapeHeaderHtml(backLabel)}</a>` : ""}
        </div>`
            : "";

    target.innerHTML = `
        <header class="app-shell-header" role="banner">
            <div class="app-header-inner">
                <div class="app-header-top">
                    <div class="app-header-brand">
                        <a class="app-header-logo" href="/index" title="Dashboard" aria-label="Ke dashboard"
                           data-institution-logo="home" data-logo-fallback="🏫">🏫</a>
                        <div class="app-header-titles">
                            <h1 class="app-shell-title">${escapeHeaderHtml(title)}</h1>
                            <p class="app-shell-subtitle">${escapeHeaderHtml(subtitle)}</p>
                        </div>
                    </div>
                    <div id="app-header-avatar-menu" class="app-header-avatar-slot"></div>
                </div>
                ${actionsHtml ? `<div class="app-header-actions">${actionsHtml}</div>` : ""}
            </div>
        </header>
    `;

    const headerRoot = target.querySelector(".app-shell-header");
    if (headerRoot) {
        window.addEventListener(
            "scroll",
            () => {
                headerRoot.classList.toggle("is-scrolled", window.scrollY > 8);
            },
            { passive: true }
        );
        headerRoot.classList.toggle("is-scrolled", window.scrollY > 8);
    }

    renderUserAvatarMenu("app-header-avatar-menu");
    refreshInstitutionLogo();
}
