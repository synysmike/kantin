/**
 * Cetak struk top up saldo (setelah status Disetujui).
 * Header memakai logo institusi dari branding storage (jika ada).
 * @param {object} item - baris API: id, uid, namaSiswa, nominal, tanggalTransaksi, channelPembayaran, kodeReferensi, petugasVerifikator, status, createdAt
 */
async function printTopupStruk(item) {
    if (!item || item.status !== "Disetujui") {
        window.alert("Struk hanya dapat dicetak untuk top up yang sudah disetujui.");
        return;
    }

    const esc = (v) =>
        String(v ?? "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;");

    const nominal = (Number(item.nominal) || 0).toLocaleString("id-ID");
    const tglTransaksi = esc(item.tanggalTransaksi || "-");
    const dicetak = new Date().toLocaleString("id-ID", { dateStyle: "short", timeStyle: "short" });

    const logoDataUrl =
        typeof getInstitutionLogoDataUrl === "function" ? await getInstitutionLogoDataUrl() : null;
    const brandHeader = logoDataUrl
        ? `<div class="logo-wrap"><img class="logo" src="${logoDataUrl}" alt="Logo"></div>
  <h1>MIN 2 Bangkalan</h1>
  <p class="sub">Sistem Kantin Digital</p>`
        : `<h1>MIN 2 Bangkalan</h1>
  <p class="sub">Sistem Kantin Digital</p>`;

    const html = `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Struk Top Up #${esc(item.id)}</title>
  <style>
    * { box-sizing: border-box; }
    body {
      font-family: "Consolas", "DejaVu Sans Mono", ui-monospace, monospace;
      font-size: 12px;
      line-height: 1.35;
      color: #111;
      margin: 0;
      padding: 10mm 6mm;
      max-width: 72mm;
    }
    .logo-wrap { text-align: center; margin: 0 0 6px; }
    .logo {
      width: 42px;
      height: 42px;
      object-fit: contain;
      object-position: center;
      display: inline-block;
    }
    h1 {
      font-size: 13px;
      font-weight: 700;
      text-align: center;
      margin: 0 0 2px;
      letter-spacing: 0.02em;
    }
    .sub { text-align: center; font-size: 11px; color: #444; margin: 0 0 8px; }
    .title { text-align: center; font-weight: 700; margin: 8px 0 6px; border-top: 1px dashed #333; border-bottom: 1px dashed #333; padding: 6px 0; }
    .row { display: flex; justify-content: space-between; gap: 8px; margin: 4px 0; }
    .k { flex: 0 0 42%; color: #333; }
    .v { flex: 1; text-align: right; word-break: break-word; }
    .nominal { font-size: 14px; font-weight: 700; text-align: center; margin: 10px 0; padding: 8px 0; border: 2px solid #111; }
    .foot { text-align: center; margin-top: 12px; font-size: 10px; color: #555; border-top: 1px dashed #333; padding-top: 8px; }
    @page { size: auto; margin: 8mm; }
    @media print {
      body { padding: 0; }
      .no-print { display: none !important; }
    }
  </style>
</head>
<body>
  ${brandHeader}
  <div class="title">STRUK TOP UP SALDO</div>
  <div class="row"><span class="k">Kode transaksi</span><span class="v">${esc(item.kodeTransaksi || item.id)}</span></div>
  <div class="row"><span class="k">Tgl transaksi</span><span class="v">${tglTransaksi}</span></div>
  <div class="row"><span class="k">NIS</span><span class="v">${esc(item.nis || item.uid || "-")}</span></div>
  <div class="row"><span class="k">Nama siswa</span><span class="v">${esc(item.namaSiswa || "-")}</span></div>
  <div class="row"><span class="k">Channel</span><span class="v">${esc(item.channelPembayaran || "-")}</span></div>
  <div class="row"><span class="k">Referensi</span><span class="v">${esc(item.kodeReferensi || "-")}</span></div>
  <div class="row"><span class="k">Verifikator</span><span class="v">${esc(item.petugasVerifikator || "-")}</span></div>
  <div class="nominal">NOMINAL : Rp${nominal}</div>
  <div class="row"><span class="k">Status</span><span class="v">${esc(item.status)}</span></div>
  <p class="foot">Dicetak: ${esc(dicetak)}<br>Struk ini bukti setoran saldo kantin.</p>
  <script>
    window.onload = function () {
      var imgs = document.querySelectorAll("img.logo");
      var pending = 0;
      imgs.forEach(function (img) {
        if (!img.complete) {
          pending++;
          img.onload = img.onerror = function () {
            pending--;
            if (pending <= 0) { window.focus(); window.print(); }
          };
        }
      });
      if (pending === 0) { window.focus(); window.print(); }
    };
  <\/script>
</body>
</html>`;

    const w = window.open("", "_blank", "width=420,height=720");
    if (!w) {
        window.alert("Pop-up diblokir. Izinkan pop-up untuk mencetak struk.");
        return;
    }
    w.document.open();
    w.document.write(html);
    w.document.close();
}
