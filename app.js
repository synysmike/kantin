const DB_KEY = "dbSiswa";
const LOG_KEY = "systemLog";
const TX_KEY = "transaksiKantin";
const TOPUP_KEY = "topupTransaksi";
const PRODUCT_KEY = "kantinProduk";
const DEFAULT_PRODUCTS = [
    { id: "PRD-001", nama: "Nasi Goreng", harga: 15000, hargaBeli: 11000, kategori: "Makanan", noFaktur: "FKT-PRD-001", tanggalTransaksi: "2026-04-01", supplier: "CV Pangan Sejahtera", stokAwal: 50, aktif: true },
    { id: "PRD-002", nama: "Es Teh Manis", harga: 5000, hargaBeli: 3200, kategori: "Minuman", noFaktur: "FKT-PRD-002", tanggalTransaksi: "2026-04-01", supplier: "CV Segar Abadi", stokAwal: 120, aktif: true },
    { id: "PRD-003", nama: "Gorengan", harga: 2000, hargaBeli: 1200, kategori: "Snack", noFaktur: "FKT-PRD-003", tanggalTransaksi: "2026-04-02", supplier: "UMKM Jajan Nusantara", stokAwal: 200, aktif: true },
    { id: "PRD-004", nama: "Ayam Bakar", harga: 20000, hargaBeli: 15000, kategori: "Makanan", noFaktur: "FKT-PRD-004", tanggalTransaksi: "2026-04-02", supplier: "PT Protein Prima", stokAwal: 40, aktif: true }
];

function getDbSiswa() {
    return JSON.parse(localStorage.getItem(DB_KEY)) || {};
}

function saveDbSiswa(db) {
    localStorage.setItem(DB_KEY, JSON.stringify(db));
}

function getStudentByUid(uid) {
    const db = getDbSiswa();
    return db[uid] || null;
}

function getAllStudents() {
    const db = getDbSiswa();
    return Object.entries(db).map(([uid, student]) => ({ uid, ...student }));
}

function getLogs() {
    return JSON.parse(localStorage.getItem(LOG_KEY)) || ["[SYSTEM] Menunggu aktivitas..."];
}

function addLog(message) {
    const logs = getLogs();
    logs.push(`> ${message}`);
    localStorage.setItem(LOG_KEY, JSON.stringify(logs));
}

function getProducts() {
    return JSON.parse(localStorage.getItem(PRODUCT_KEY)) || [];
}

function saveProducts(products) {
    localStorage.setItem(PRODUCT_KEY, JSON.stringify(products));
}

function ensureProductsSeeded() {
    const products = getProducts();
    if (products.length === 0) {
        saveProducts(DEFAULT_PRODUCTS);
    }
}

function getProductById(id) {
    ensureProductsSeeded();
    return getProducts().find((item) => item.id === id) || null;
}

function createProduct(payload = {}) {
    ensureProductsSeeded();
    const id = `PRD-${Date.now()}`;
    const nama = (payload.nama || "").trim();
    const harga = Number.parseInt(payload.harga, 10);
    const hargaBeli = Number.parseInt(payload.hargaBeli, 10);
    if (!nama || !Number.isFinite(harga) || harga <= 0 || !Number.isFinite(hargaBeli) || hargaBeli < 0) {
        return { ok: false, message: "Nama, harga jual, dan harga beli produk wajib valid." };
    }

    const products = getProducts();
    const exists = products.some((item) => item.nama.toLowerCase() === nama.toLowerCase());
    if (exists) {
        return { ok: false, message: "Nama produk sudah terdaftar." };
    }

    const product = {
        id,
        nama,
        harga,
        hargaBeli,
        kategori: (payload.kategori || "Lainnya").trim(),
        noFaktur: (payload.noFaktur || "").trim(),
        tanggalTransaksi: payload.tanggalTransaksi || new Date().toISOString().slice(0, 10),
        supplier: (payload.supplier || "").trim(),
        stokAwal: Number.parseInt(payload.stokAwal, 10) || 0,
        aktif: payload.aktif !== false
    };
    products.push(product);
    saveProducts(products);
    addLog(`Produk ditambahkan: ${nama} (${formatRupiahForLog(harga)})`);
    return { ok: true, product };
}

function updateProduct(id, payload = {}) {
    ensureProductsSeeded();
    const products = getProducts();
    const index = products.findIndex((item) => item.id === id);
    if (index < 0) {
        return { ok: false, message: "Produk tidak ditemukan." };
    }

    const current = products[index];
    const nama = (payload.nama || current.nama).trim();
    const harga = Number.parseInt(payload.harga ?? current.harga, 10);
    const hargaBeli = Number.parseInt(payload.hargaBeli ?? current.hargaBeli ?? 0, 10);
    if (!nama || !Number.isFinite(harga) || harga <= 0 || !Number.isFinite(hargaBeli) || hargaBeli < 0) {
        return { ok: false, message: "Nama, harga jual, dan harga beli produk wajib valid." };
    }

    const duplicate = products.some((item, idx) => idx !== index && item.nama.toLowerCase() === nama.toLowerCase());
    if (duplicate) {
        return { ok: false, message: "Nama produk sudah dipakai." };
    }

    products[index] = {
        ...current,
        nama,
        harga,
        hargaBeli,
        kategori: (payload.kategori ?? current.kategori ?? "Lainnya").trim(),
        noFaktur: (payload.noFaktur ?? current.noFaktur ?? "").trim(),
        tanggalTransaksi: payload.tanggalTransaksi ?? current.tanggalTransaksi ?? "",
        supplier: (payload.supplier ?? current.supplier ?? "").trim(),
        stokAwal: Number.parseInt(payload.stokAwal ?? current.stokAwal, 10) || 0,
        aktif: payload.aktif ?? current.aktif
    };
    saveProducts(products);
    addLog(`Produk diperbarui: ${products[index].nama} (${formatRupiahForLog(products[index].harga)})`);
    return { ok: true, product: products[index] };
}

function deleteProduct(id) {
    ensureProductsSeeded();
    const products = getProducts();
    const target = products.find((item) => item.id === id);
    if (!target) {
        return { ok: false, message: "Produk tidak ditemukan." };
    }
    const next = products.filter((item) => item.id !== id);
    saveProducts(next);
    addLog(`Produk dihapus: ${target.nama}`);
    return { ok: true };
}

function formatRupiahForLog(value) {
    return `Rp${(value || 0).toLocaleString("id-ID")}`;
}

function applyProductCheckout(items = []) {
    if (!Array.isArray(items) || items.length === 0) {
        return { ok: true };
    }

    ensureProductsSeeded();
    const products = getProducts();
    const qtyMap = {};
    items.forEach((item) => {
        const productId = item.productId;
        if (!productId) {
            return;
        }
        qtyMap[productId] = (qtyMap[productId] || 0) + 1;
    });

    const nextProducts = products.map((item) => ({ ...item }));
    for (const [productId, qty] of Object.entries(qtyMap)) {
        const index = nextProducts.findIndex((item) => item.id === productId);
        if (index < 0) {
            return { ok: false, message: `Produk dengan ID ${productId} tidak ditemukan.` };
        }

        const currentStock = Number.parseInt(nextProducts[index].stokAwal, 10) || 0;
        if (currentStock < qty) {
            return { ok: false, message: `Stok produk ${nextProducts[index].nama} tidak mencukupi.` };
        }
        nextProducts[index].stokAwal = currentStock - qty;
    }

    saveProducts(nextProducts);
    return { ok: true };
}

function getTransactions() {
    return JSON.parse(localStorage.getItem(TX_KEY)) || [];
}

function saveTransactions(transactions) {
    localStorage.setItem(TX_KEY, JSON.stringify(transactions));
}

function getTopupTransactions() {
    return JSON.parse(localStorage.getItem(TOPUP_KEY)) || [];
}

function saveTopupTransactions(transactions) {
    localStorage.setItem(TOPUP_KEY, JSON.stringify(transactions));
}

function getTopupById(id) {
    return getTopupTransactions().find((item) => item.id === id) || null;
}

function normalizeBuktiTransaksi(value) {
    if (!value) {
        return null;
    }

    if (typeof value === "string") {
        const trimmed = value.trim();
        if (!trimmed) {
            return null;
        }
        return { name: "bukti-transaksi", dataUrl: trimmed, type: "", size: 0 };
    }

    if (typeof value === "object" && value.dataUrl) {
        return {
            name: value.name || "bukti-transaksi",
            dataUrl: value.dataUrl,
            type: value.type || "",
            size: Number.parseInt(value.size, 10) || 0
        };
    }

    return null;
}

function isApprovedTopup(item) {
    return item.status === "Disetujui";
}

function applyTopupEffect(db, item, direction) {
    if (!isApprovedTopup(item)) {
        return { ok: true };
    }

    if (!db[item.uid]) {
        return { ok: false, message: `ID Kartu ${item.uid} tidak ditemukan.` };
    }

    const nextSaldo = (db[item.uid].saldo || 0) + (item.nominal * direction);
    if (nextSaldo < 0) {
        return { ok: false, message: `Perubahan top up membuat saldo ${item.uid} menjadi minus.` };
    }
    db[item.uid].saldo = nextSaldo;
    return { ok: true };
}

function createTopupTransaction(payload = {}) {
    const uid = (payload.uid || "").trim();
    const nominal = Number.parseInt(payload.nominal, 10);

    if (!uid || !Number.isFinite(nominal) || nominal <= 0) {
        return { ok: false, message: "UID dan nominal top up wajib valid." };
    }

    const db = getDbSiswa();
    if (!db[uid]) {
        return { ok: false, message: "ID Kartu tidak ditemukan!" };
    }

    const topup = {
        id: `TU-${Date.now()}-${Math.floor(Math.random() * 10000)}`,
        uid,
        nominal,
        tanggalTransaksi: payload.tanggalTransaksi || new Date().toISOString().slice(0, 10),
        buktiTransaksi: normalizeBuktiTransaksi(payload.buktiTransaksi),
        kodeReferensi: (payload.kodeReferensi || "").trim(),
        petugasVerifikator: (payload.petugasVerifikator || "").trim(),
        channelPembayaran: (payload.channelPembayaran || "Tunai").trim(),
        status: payload.status || "Disetujui",
        catatanKeamanan: (payload.catatanKeamanan || "").trim(),
        createdAt: new Date().toISOString()
    };

    const applied = applyTopupEffect(db, topup, +1);
    if (!applied.ok) {
        return applied;
    }

    saveDbSiswa(db);
    const tx = getTopupTransactions();
    tx.push(topup);
    saveTopupTransactions(tx);

    addLog(`TopUp tercatat: ${db[uid].nama} (UID: ${uid}) Rp${nominal.toLocaleString("id-ID")} | Status: ${topup.status}`);
    return { ok: true, transaction: topup, student: db[uid] };
}

function updateTopupTransaction(id, payload = {}) {
    const transactions = getTopupTransactions();
    const index = transactions.findIndex((item) => item.id === id);
    if (index < 0) {
        return { ok: false, message: "Transaksi top up tidak ditemukan." };
    }

    const current = transactions[index];
    const next = {
        ...current,
        uid: (payload.uid || current.uid).trim(),
        nominal: Number.parseInt(payload.nominal ?? current.nominal, 10),
        tanggalTransaksi: payload.tanggalTransaksi || current.tanggalTransaksi,
        buktiTransaksi: normalizeBuktiTransaksi(payload.buktiTransaksi ?? current.buktiTransaksi),
        kodeReferensi: (payload.kodeReferensi ?? current.kodeReferensi ?? "").trim(),
        petugasVerifikator: (payload.petugasVerifikator ?? current.petugasVerifikator ?? "").trim(),
        channelPembayaran: (payload.channelPembayaran ?? current.channelPembayaran ?? "Tunai").trim(),
        status: payload.status || current.status,
        catatanKeamanan: (payload.catatanKeamanan ?? current.catatanKeamanan ?? "").trim()
    };

    if (!next.uid || !Number.isFinite(next.nominal) || next.nominal <= 0) {
        return { ok: false, message: "UID dan nominal top up wajib valid." };
    }

    const db = getDbSiswa();
    const rollback = applyTopupEffect(db, current, -1);
    if (!rollback.ok) {
        return rollback;
    }
    const applyNext = applyTopupEffect(db, next, +1);
    if (!applyNext.ok) {
        applyTopupEffect(db, current, +1);
        return applyNext;
    }

    transactions[index] = next;
    saveDbSiswa(db);
    saveTopupTransactions(transactions);
    addLog(`TopUp diperbarui: ${next.id} | UID ${next.uid} | Status: ${next.status}`);
    return { ok: true, transaction: next, student: db[next.uid] };
}

function deleteTopupTransaction(id) {
    const transactions = getTopupTransactions();
    const index = transactions.findIndex((item) => item.id === id);
    if (index < 0) {
        return { ok: false, message: "Transaksi top up tidak ditemukan." };
    }

    const target = transactions[index];
    const db = getDbSiswa();
    const rollback = applyTopupEffect(db, target, -1);
    if (!rollback.ok) {
        return rollback;
    }

    const next = transactions.filter((item) => item.id !== id);
    saveDbSiswa(db);
    saveTopupTransactions(next);
    addLog(`TopUp dihapus: ${id} | UID ${target.uid}`);
    return { ok: true };
}

function dumpDummyTopupTransactions() {
    const dummy = [
        { uid: "1099283", nominal: 50000, status: "Disetujui", channelPembayaran: "Transfer", petugasVerifikator: "Kasir A", daysAgo: 9 },
        { uid: "1099284", nominal: 30000, status: "Disetujui", channelPembayaran: "Tunai", petugasVerifikator: "Kasir B", daysAgo: 8 },
        { uid: "1099285", nominal: 40000, status: "Diproses", channelPembayaran: "QRIS", petugasVerifikator: "Kasir A", daysAgo: 7 },
        { uid: "1099286", nominal: 25000, status: "Disetujui", channelPembayaran: "VA", petugasVerifikator: "Kasir C", daysAgo: 6 },
        { uid: "1099287", nominal: 45000, status: "Disetujui", channelPembayaran: "Transfer", petugasVerifikator: "Kasir B", daysAgo: 5 },
        { uid: "1099288", nominal: 20000, status: "Dibatalkan", channelPembayaran: "Tunai", petugasVerifikator: "Kasir A", daysAgo: 4 },
        { uid: "1099289", nominal: 35000, status: "Disetujui", channelPembayaran: "QRIS", petugasVerifikator: "Kasir C", daysAgo: 3 },
        { uid: "1099290", nominal: 50000, status: "Disetujui", channelPembayaran: "VA", petugasVerifikator: "Kasir B", daysAgo: 2 }
    ];

    let inserted = 0;
    dummy.forEach((item, index) => {
        if (!getStudentByUid(item.uid)) {
            return;
        }

        const txDate = new Date();
        txDate.setDate(txDate.getDate() - item.daysAgo);
        const tanggalTransaksi = txDate.toISOString().slice(0, 10);
        const kodeReferensi = `DUMMY-TU-${index + 1}-${item.uid}`;

        const existed = getTopupTransactions().some((tx) => tx.kodeReferensi === kodeReferensi);
        if (existed) {
            return;
        }

        const result = createTopupTransaction({
            uid: item.uid,
            nominal: item.nominal,
            tanggalTransaksi,
            status: item.status,
            channelPembayaran: item.channelPembayaran,
            petugasVerifikator: item.petugasVerifikator,
            kodeReferensi,
            buktiTransaksi: `https://dummy-bukti.local/${kodeReferensi}`,
            catatanKeamanan: "Data dummy untuk kebutuhan demo"
        });
        if (result.ok) {
            inserted += 1;
        }
    });

    addLog(`Dump top up dummy dijalankan. Data baru: ${inserted}`);
    return { inserted, total: dummy.length };
}

function createPaymentTransaction(payload) {
    const transactions = getTransactions();
    transactions.push(payload);
    saveTransactions(transactions);
}

function getTransactionSummaryByYear(year) {
    const selectedYear = Number.parseInt(year, 10);
    const transactions = getTransactions().filter((tx) => {
        const txYear = new Date(tx.tanggal).getFullYear();
        return txYear === selectedYear;
    });

    const totalNominal = transactions.reduce((sum, tx) => sum + tx.nominal, 0);
    return {
        year: selectedYear,
        totalNominal,
        totalTransaksi: transactions.length,
        transaksi: transactions
    };
}

function getPembukuanSummaryByYear(year) {
    const selectedYear = Number.parseInt(year, 10);
    const transactions = getTransactions().filter((tx) => {
        const txYear = new Date(tx.tanggal).getFullYear();
        return txYear === selectedYear;
    });

    let totalOmzet = 0;
    let totalModal = 0;
    const rincian = transactions.map((tx) => {
        const omzet = Number.parseInt(tx.nominal, 10) || 0;
        const modal = (tx.items || []).reduce((sum, item) => {
            return sum + (Number.parseInt(item.hargaBeli, 10) || 0);
        }, 0);
        const laba = omzet - modal;
        totalOmzet += omzet;
        totalModal += modal;
        return {
            tanggal: tx.tanggal,
            uid: tx.uid,
            namaSiswa: tx.namaSiswa,
            omzet,
            modal,
            laba
        };
    });

    return {
        year: selectedYear,
        totalTransaksi: transactions.length,
        totalOmzet,
        totalModal,
        totalLaba: totalOmzet - totalModal,
        rincian
    };
}

function daftarSiswa(uid, nama, detail = {}) {
    const db = getDbSiswa();
    const existing = db[uid] || {};
    db[uid] = {
        ...existing,
        nama,
        saldo: existing.saldo || 0,
        kelas: detail.kelas || "",
        tanggalLahir: detail.tanggalLahir || "",
        alamatRumah: detail.alamatRumah || "",
        noInduk: detail.noInduk || "",
        jenisKelamin: detail.jenisKelamin || "",
        namaWali: detail.namaWali || "",
        noHpWali: detail.noHpWali || "",
        statusKartu: detail.statusKartu || "Aktif",
        limitHarian: Number.parseInt(detail.limitHarian, 10) || 0,
        alergiMakanan: detail.alergiMakanan || "",
        catatanKhusus: detail.catatanKhusus || ""
    };
    saveDbSiswa(db);
    addLog(`Siswa didaftarkan: ${nama} (ID: ${uid}, Kelas: ${db[uid].kelas || "-"})`);
    return db[uid];
}

function deleteSiswa(uid) {
    const db = getDbSiswa();
    if (!db[uid]) {
        return { ok: false, message: "Data siswa tidak ditemukan." };
    }

    const nama = db[uid].nama || uid;
    delete db[uid];
    saveDbSiswa(db);
    addLog(`Data siswa dihapus: ${nama} (ID: ${uid})`);
    return { ok: true };
}

function dump10Siswa() {
    const dummyStudents = [
        { uid: "1099283", nama: "Aulia Rahma", kelas: "7A", jenisKelamin: "P", tanggalLahir: "2012-03-12", namaWali: "Rina", noHpWali: "081234567801" },
        { uid: "1099284", nama: "Bagas Pratama", kelas: "7B", jenisKelamin: "L", tanggalLahir: "2012-07-01", namaWali: "Dedi", noHpWali: "081234567802" },
        { uid: "1099285", nama: "Citra Lestari", kelas: "8A", jenisKelamin: "P", tanggalLahir: "2011-01-19", namaWali: "Sari", noHpWali: "081234567803" },
        { uid: "1099286", nama: "Dimas Saputra", kelas: "8B", jenisKelamin: "L", tanggalLahir: "2011-11-09", namaWali: "Bambang", noHpWali: "081234567804" },
        { uid: "1099287", nama: "Eka Putri", kelas: "9A", jenisKelamin: "P", tanggalLahir: "2010-05-22", namaWali: "Yuni", noHpWali: "081234567805" },
        { uid: "1099288", nama: "Fajar Hidayat", kelas: "9B", jenisKelamin: "L", tanggalLahir: "2010-09-30", namaWali: "Hadi", noHpWali: "081234567806" },
        { uid: "1099289", nama: "Gita Maharani", kelas: "7C", jenisKelamin: "P", tanggalLahir: "2012-02-15", namaWali: "Rudi", noHpWali: "081234567807" },
        { uid: "1099290", nama: "Hafiz Maulana", kelas: "8C", jenisKelamin: "L", tanggalLahir: "2011-06-10", namaWali: "Anita", noHpWali: "081234567808" },
        { uid: "1099291", nama: "Intan Permata", kelas: "9C", jenisKelamin: "P", tanggalLahir: "2010-12-03", namaWali: "Wawan", noHpWali: "081234567809" },
        { uid: "1099292", nama: "Joko Susilo", kelas: "7D", jenisKelamin: "L", tanggalLahir: "2012-10-26", namaWali: "Nur", noHpWali: "081234567810" }
    ];

    let inserted = 0;
    dummyStudents.forEach((item, index) => {
        if (getStudentByUid(item.uid)) {
            return;
        }

        daftarSiswa(item.uid, item.nama, {
            noInduk: `2026${String(index + 1).padStart(4, "0")}`,
            kelas: item.kelas,
            jenisKelamin: item.jenisKelamin,
            tanggalLahir: item.tanggalLahir,
            statusKartu: "Aktif",
            limitHarian: 30000,
            alamatRumah: "Jl. Melati No. 1",
            namaWali: item.namaWali,
            noHpWali: item.noHpWali,
            alergiMakanan: "",
            catatanKhusus: ""
        });
        inserted += 1;
    });

    addLog(`Dump data siswa dijalankan. Data baru ditambahkan: ${inserted}`);
    return { inserted, total: dummyStudents.length };
}

function updateBiodataSiswa(uid, biodata = {}) {
    const db = getDbSiswa();
    if (!db[uid]) {
        return { ok: false, message: "ID kartu belum terdaftar." };
    }

    db[uid] = {
        ...db[uid],
        nama: biodata.nama || db[uid].nama || "",
        kelas: biodata.kelas || "",
        tanggalLahir: biodata.tanggalLahir || "",
        alamatRumah: biodata.alamatRumah || "",
        noInduk: biodata.noInduk || "",
        jenisKelamin: biodata.jenisKelamin || "",
        namaWali: biodata.namaWali || "",
        noHpWali: biodata.noHpWali || "",
        alergiMakanan: biodata.alergiMakanan || "",
        catatanKhusus: biodata.catatanKhusus || ""
    };
    saveDbSiswa(db);
    addLog(`Biodata diperbarui: ${db[uid].nama} (ID: ${uid})`);
    return { ok: true, student: db[uid] };
}

function topUpSaldo(uid, amount) {
    return createTopupTransaction({
        uid,
        nominal: amount,
        status: "Disetujui",
        channelPembayaran: "Tunai",
        tanggalTransaksi: new Date().toISOString().slice(0, 10)
    });
}

function prosesPembayaran(uid, totalBayar, items = []) {
    const db = getDbSiswa();
    if (!db[uid]) {
        addLog(`[ERROR] Kartu ${uid} tidak dikenal!`);
        return { ok: false, message: "Kartu tidak dikenal!" };
    }

    if (db[uid].saldo < totalBayar) {
        addLog(`[GAGAL] Saldo ${db[uid].nama} tidak cukup! (Sisa: Rp${db[uid].saldo.toLocaleString("id-ID")})`);
        return { ok: false, message: "Saldo tidak cukup!", student: db[uid] };
    }

    const stockResult = applyProductCheckout(items);
    if (!stockResult.ok) {
        addLog(`[GAGAL] Checkout gagal karena stok: ${stockResult.message}`);
        return { ok: false, message: stockResult.message, student: db[uid] };
    }

    db[uid].saldo -= totalBayar;
    saveDbSiswa(db);
    createPaymentTransaction({
        uid,
        namaSiswa: db[uid].nama,
        nominal: totalBayar,
        itemCount: items.length,
        items,
        tanggal: new Date().toISOString()
    });
    addLog(`[BERHASIL] Pembayaran ${db[uid].nama} sukses. Sisa Saldo: Rp${db[uid].saldo.toLocaleString("id-ID")}`);
    return { ok: true, student: db[uid] };
}
