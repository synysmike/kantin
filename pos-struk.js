/**
 * Cetak struk pembelian POS.
 * @param {object} item - detail API: kodeTransaksi, tanggal, uid, namaSiswa, nominal, items[]
 */
function printPosStruk(item) {
    if (!item || !Array.isArray(item.items) || !item.items.length) {
        window.alert("Data struk tidak lengkap.");
        return;
    }

    const esc = (v) =>
        String(v ?? "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;");

    const formatRp = (n) => `Rp${(Number(n) || 0).toLocaleString("id-ID")}`;
    const tgl = item.tanggal
        ? new Date(item.tanggal).toLocaleString("id-ID", { dateStyle: "short", timeStyle: "short" })
        : "-";
    const dicetak = new Date().toLocaleString("id-ID", { dateStyle: "short", timeStyle: "short" });

    const itemRows = item.items
        .map((row) => {
            const qty = row.qty ?? 1;
            const sub = row.subtotal ?? (row.harga || 0) * qty;
            return `<tr>
        <td>${esc(row.nama || "-")}</td>
        <td class="c">${qty}</td>
        <td class="c">${formatRp(row.harga)}</td>
        <td class="c">${formatRp(sub)}</td>
      </tr>`;
        })
        .join("");

    const html = `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Struk POS ${esc(item.kodeTransaksi || item.id)}</title>
  <style>
    * { box-sizing: border-box; }
    body {
      font-family: "Consolas", "DejaVu Sans Mono", ui-monospace, monospace;
      font-size: 11px;
      line-height: 1.35;
      color: #111;
      margin: 0;
      padding: 10mm 6mm;
      max-width: 72mm;
    }
    h1 { font-size: 13px; font-weight: 700; text-align: center; margin: 0 0 2px; }
    .sub { text-align: center; font-size: 10px; color: #444; margin: 0 0 8px; }
    .title { text-align: center; font-weight: 700; margin: 8px 0 6px; border-top: 1px dashed #333; border-bottom: 1px dashed #333; padding: 6px 0; font-size: 12px; }
    .row { display: flex; justify-content: space-between; gap: 6px; margin: 3px 0; }
    .k { color: #333; }
    .v { text-align: right; word-break: break-word; }
    table { width: 100%; border-collapse: collapse; margin: 8px 0; font-size: 10px; }
    th, td { padding: 3px 0; vertical-align: top; }
    th { border-bottom: 1px solid #333; text-align: left; }
    td.c { text-align: right; white-space: nowrap; }
    .total { font-size: 13px; font-weight: 700; text-align: center; margin: 10px 0; padding: 8px 0; border: 2px solid #111; }
    .foot { text-align: center; margin-top: 10px; font-size: 9px; color: #555; border-top: 1px dashed #333; padding-top: 6px; }
    @page { size: auto; margin: 8mm; }
  </style>
</head>
<body>
  <h1>MIN 2 Bangkalan</h1>
  <p class="sub">Sistem Kantin Digital</p>
  <div class="title">STRUK PEMBELIAN KANTIN</div>
  <div class="row"><span class="k">Kode</span><span class="v">${esc(item.kodeTransaksi || item.id)}</span></div>
  <div class="row"><span class="k">Waktu</span><span class="v">${esc(tgl)}</span></div>
  <div class="row"><span class="k">UID</span><span class="v">${esc(item.uid)}</span></div>
  <div class="row"><span class="k">Siswa</span><span class="v">${esc(item.namaSiswa || "-")}</span></div>
  <table>
    <thead><tr><th>Item</th><th class="c">Qty</th><th class="c">Harga</th><th class="c">Sub</th></tr></thead>
    <tbody>${itemRows}</tbody>
  </table>
  <div class="total">TOTAL : ${formatRp(item.nominal)}</div>
  <p class="foot">Dicetak: ${esc(dicetak)}<br>Terima kasih.</p>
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
    setTimeout(() => {
        w.focus();
        w.print();
    }, 200);
}
