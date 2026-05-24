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
                        <a class="app-header-logo" href="/index" title="Dashboard" aria-label="Ke dashboard">🏫</a>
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
}
