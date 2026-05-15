function renderAppHeader(targetId, options = {}) {
    const target = document.getElementById(targetId);
    if (!target) {
        return;
    }

    const title = options.title || "MIN 2 Bangkalan";
    const subtitle = options.subtitle || "Sistem Kantin Digital";
    const showBack = options.showBack !== false;
    const backHref = options.backHref || "./index.html";
    const backLabel = options.backLabel || "Kembali";
    const extraButtons = options.extraButtons || [];

    const session = typeof getSession === "function" ? getSession() : null;
    const roleLabel = session && typeof ROLE_LABELS !== "undefined" ? (ROLE_LABELS[session.role] || session.role) : "-";
    const sessionName = session ? `${session.nama || "-"} (${roleLabel})` : "-";

    const extraButtonsHtml = extraButtons.map((item) => {
        return `<a class="${item.className || "btn btn-primary"}" href="${item.href}">${item.label}</a>`;
    }).join("");

    target.innerHTML = `
        <div class="app-shell-header rounded-4 shadow-sm p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h1 class="app-shell-title h3 fw-bold mb-1">${title}</h1>
                    <p class="app-shell-subtitle mb-0">${subtitle}</p>
                </div>
                <div class="text-end">
                    <div class="small text-secondary">Login sebagai</div>
                    <div class="fw-semibold">${sessionName}</div>
                    <div class="d-flex gap-2 justify-content-end mt-2">
                        ${extraButtonsHtml}
                        ${showBack ? `<a class="btn btn-sm btn-outline-secondary" href="${backHref}">${backLabel}</a>` : ""}
                        <button class="btn btn-sm btn-outline-danger" id="header-logout-btn">Logout</button>
                    </div>
                </div>
            </div>
        </div>
    `;

    const logoutBtn = document.getElementById("header-logout-btn");
    if (logoutBtn && typeof logout === "function") {
        logoutBtn.addEventListener("click", () => {
            logout();
            window.location.href = "./login.html";
        });
    }
}
