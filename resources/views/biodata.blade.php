<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Biodata Siswa</title>
    @include('partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="./header.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-4">
        <div id="app-header"></div>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <p class="mb-1 fw-semibold">Data Kartu Siswa</p>
                <p class="text-secondary mb-0">Halaman ini otomatis menampilkan data siswa yang ditautkan ke akun wali murid.</p>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="bio-no-induk" class="form-label">Nomor Induk Siswa</label>
                        <input type="text" id="bio-no-induk" class="form-control" autocomplete="off">
                        <div class="form-text d-none" id="bio-no-induk-hint">Hanya admin yang dapat mengubah nomor induk (via menu Kartu Siswa).</div>
                    </div>
                    <div class="col-md-6">
                        <label for="bio-nama" class="form-label">Nama Siswa</label>
                        <input type="text" id="bio-nama" class="form-control">
                    </div>
                </div>
                <div class="row g-3 mt-1">
                    <div class="col-md-4">
                        <label for="bio-kelas" class="form-label">Kelas</label>
                        <input type="text" id="bio-kelas" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label for="bio-jenis-kelamin" class="form-label">Jenis Kelamin</label>
                        <select id="bio-jenis-kelamin" class="form-select">
                            <option value="">Pilih</option>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="bio-tanggal-lahir" class="form-label">Tanggal Lahir</label>
                        <input type="date" id="bio-tanggal-lahir" class="form-control">
                    </div>
                </div>
                <div class="mb-3 mt-3">
                    <label for="bio-alamat-rumah" class="form-label">Alamat Rumah</label>
                    <textarea id="bio-alamat-rumah" class="form-control" rows="2"></textarea>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="bio-nama-wali" class="form-label">Nama Wali</label>
                        <input type="text" id="bio-nama-wali" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label for="bio-nohp-wali" class="form-label">No. HP Wali</label>
                        <input type="text" id="bio-nohp-wali" class="form-control">
                    </div>
                </div>
                <div class="mb-3 mt-3">
                    <label for="bio-alergi" class="form-label">Alergi Makanan</label>
                    <input type="text" id="bio-alergi" class="form-control">
                </div>
                <div class="mb-3">
                    <label for="bio-catatan" class="form-label">Catatan Khusus</label>
                    <textarea id="bio-catatan" class="form-control" rows="2"></textarea>
                </div>
                <button class="btn btn-success" id="btn-simpan">Simpan Perubahan</button>
            </div>
        </div>
    </main>

    <script src="./auth.js"></script>
    <script src="./header.js"></script>
    <script>
        const session = requireModuleAccess("biodata");
        renderAppHeader("app-header", {
            title: "Edit Biodata Siswa",
            subtitle: "Perbarui biodata siswa tertaut pada akun wali",
            backHref: "./index"
        });
        const activeUid = session?.studentUid || "";
        const isAdminViewer = session?.role === "admin";
        const isWali = session?.role === "wali";

        function applyBiodataFieldRules() {
            const noIndukEl = document.getElementById("bio-no-induk");
            const hintEl = document.getElementById("bio-no-induk-hint");
            if (isWali || (!isAdminViewer && activeUid)) {
                noIndukEl.disabled = true;
                noIndukEl.classList.add("bg-light");
                hintEl?.classList.remove("d-none");
            }
        }

        function apiFetch(url, options = {}) {
            return fetch(url, typeof kantinFetchOpts === "function" ? kantinFetchOpts(options) : { credentials: "same-origin", ...options });
        }

        function setFormData(student) {
            document.getElementById("bio-no-induk").value = student.noInduk || "";
            document.getElementById("bio-nama").value = student.nama || "";
            document.getElementById("bio-kelas").value = student.kelas || "";
            document.getElementById("bio-jenis-kelamin").value = student.jenisKelamin || "";
            document.getElementById("bio-tanggal-lahir").value = student.tanggalLahir || "";
            document.getElementById("bio-alamat-rumah").value = student.alamatRumah || "";
            document.getElementById("bio-nama-wali").value = student.namaWali || "";
            document.getElementById("bio-nohp-wali").value = student.noHpWali || "";
            document.getElementById("bio-alergi").value = student.alergiMakanan || "";
            document.getElementById("bio-catatan").value = student.catatanKhusus || "";
        }

        function collectPayload() {
            const payload = {
                nama: document.getElementById("bio-nama").value.trim(),
                kelas: document.getElementById("bio-kelas").value.trim(),
                jenis_kelamin: document.getElementById("bio-jenis-kelamin").value,
                tanggal_lahir: document.getElementById("bio-tanggal-lahir").value || null,
                alamat_rumah: document.getElementById("bio-alamat-rumah").value.trim(),
                nama_wali: document.getElementById("bio-nama-wali").value.trim(),
                no_hp_wali: document.getElementById("bio-nohp-wali").value.trim(),
                alergi_makanan: document.getElementById("bio-alergi").value.trim(),
                catatan_khusus: document.getElementById("bio-catatan").value.trim()
            };
            if (isAdminViewer) {
                payload.no_induk = document.getElementById("bio-no-induk").value.trim();
            }
            return payload;
        }

        async function loadStudent(uid) {
            if (typeof ensureApiToken === "function") {
                await ensureApiToken();
            }
            const response = await apiFetch(`/api/students/by-uid/${encodeURIComponent(uid)}`);
            const result = await response.json();
            if (!response.ok || !result.ok) {
                throw new Error(formatApiErrorMessage(result, "Gagal memuat biodata siswa."));
            }
            setFormData(result.data);
        }

        if (!activeUid) {
            if (isAdminViewer) {
                document.querySelector(".card.shadow-sm.mb-4 .card-body").innerHTML =
                    '<p class="mb-2 fw-semibold">Mode admin</p>' +
                    '<p class="text-secondary mb-2">Halaman ini untuk wali yang sudah ditaut ke siswa. Sebagai admin, ubah biodata lewat menu <a href="./siswa">Kartu Siswa</a>.</p>' +
                    '<a class="btn btn-sm btn-primary" href="./siswa">Buka Kartu Siswa</a>';
                document.querySelectorAll("#bio-no-induk, #bio-nama, #bio-kelas, #bio-jenis-kelamin, #bio-tanggal-lahir, #bio-alamat-rumah, #bio-nama-wali, #bio-nohp-wali, #bio-alergi, #bio-catatan, #btn-simpan").forEach((el) => {
                    el.disabled = true;
                });
            } else {
                alert("Akun wali murid belum ditautkan ke kartu siswa. Hubungi admin.");
                window.location.href = "./index";
            }
        } else {
            applyBiodataFieldRules();
            loadStudent(activeUid).catch((e) => {
                alert(e.message || "Data siswa belum tersedia.");
                window.location.href = "./index";
            });
        }

        document.getElementById("btn-simpan").addEventListener("click", async () => {
            const payload = collectPayload();
            if (!payload.nama) {
                alert("Nama siswa tidak boleh kosong.");
                return;
            }
            if (!activeUid) {
                return;
            }

            const btn = document.getElementById("btn-simpan");
            btn.disabled = true;
            try {
                if (typeof ensureApiToken === "function") {
                    await ensureApiToken();
                }
                const response = await apiFetch(`/api/students/${encodeURIComponent(activeUid)}`, {
                    method: "PUT",
                    headers: { "Content-Type": "application/json", Accept: "application/json" },
                    body: JSON.stringify(payload)
                });
                const result = await response.json();
                if (!response.ok || !result.ok) {
                    alert(formatApiErrorMessage(result, "Gagal menyimpan biodata."));
                    return;
                }
                alert("Biodata siswa berhasil diperbarui.");
                setFormData(result.data);
            } catch {
                alert("Gagal menyimpan biodata. Periksa koneksi atau login ulang.");
            } finally {
                btn.disabled = false;
            }
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
