<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Absen Kegiatan - <?= esc($kegiatan['nama_kegiatan']) ?></title>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <style>
        :root {
            --primary: #1d4ed8;
            --primary-dark: #1e3a8a;
            --accent: #0ea5e9;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(160deg, #0f172a 0%, #1e3a8a 45%, #f1f5f9 45.1%, #f8fafc 100%);
            min-height: 100vh;
            padding: 16px 12px 40px;
            color: #0f172a;
        }

        .main-card {
            max-width: 480px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.16);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.8);
        }

        .hero-header {
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            color: #ffffff;
            padding: 24px 20px 20px;
            text-align: center;
            position: relative;
        }

        .hero-logo {
            width: 56px;
            height: 56px;
            background: #ffffff;
            border-radius: 50%;
            padding: 6px;
            object-fit: contain;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.25);
            margin-bottom: 10px;
        }

        .event-pill {
            display: inline-block;
            background: rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(6px);
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        .meta-grid {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 12px 14px;
            font-size: 12.5px;
        }

        .step-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: var(--primary);
            color: white;
            font-size: 11px;
            font-weight: 800;
            margin-right: 6px;
        }

        .lookup-results {
            position: relative;
            z-index: 50;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
            border: 1px solid #cbd5e1;
            background: #fff;
            max-height: 240px;
            overflow-y: auto;
        }

        .lookup-item {
            padding: 10px 14px;
            border-bottom: 1px solid #f1f5f9;
            cursor: pointer;
            transition: background 0.15s;
        }

        .lookup-item:hover {
            background: #eff6ff;
        }

        .pegawai-card {
            background: #ecfdf5;
            border: 1.5px solid #10b981;
            border-radius: 16px;
            padding: 14px;
        }

        .gps-box {
            border-radius: 16px;
            padding: 12px 14px;
            font-size: 12.5px;
            transition: all 0.3s;
        }

        .gps-loading {
            background: #fef3c7;
            border: 1px solid #f59e0b;
            color: #92400e;
        }

        .gps-ok {
            background: #ecfdf5;
            border: 1px solid #10b981;
            color: #065f46;
        }

        .gps-err {
            background: #fee2e2;
            border: 1px solid #ef4444;
            color: #991b1b;
        }

        #miniMap {
            height: 145px;
            width: 100%;
            border-radius: 14px;
            border: 1px solid #cbd5e1;
            margin-top: 8px;
            z-index: 1;
        }

        .photo-upload-box {
            border: 2px dashed #94a3b8;
            border-radius: 18px;
            padding: 18px;
            text-align: center;
            background: #f8fafc;
            transition: all 0.2s;
        }

        .photo-upload-box.has-photo {
            border-color: #10b981;
            background: #f0fdf4;
            padding: 10px;
        }

        #previewPhoto {
            width: 100%;
            max-height: 320px;
            object-fit: contain;
            border-radius: 12px;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15);
        }

        .btn-submit-absen {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: white;
            border: none;
            border-radius: 16px;
            padding: 14px;
            font-size: 15px;
            font-weight: 700;
            width: 100%;
            box-shadow: 0 10px 24px rgba(37, 99, 235, 0.3);
            transition: all 0.2s;
        }

        .btn-submit-absen:disabled {
            background: #cbd5e1;
            box-shadow: none;
            cursor: not-allowed;
        }

        .receipt-card {
            background: linear-gradient(180deg, #ecfdf5 0%, #ffffff 40%);
            padding: 24px 20px;
            text-align: center;
        }
    </style>
</head>

<body>
    <div class="main-card">
        <!-- HEADER -->
        <div class="hero-header">
            <img src="<?= base_url('assets/img/logo-192.png') ?>" onerror="this.src='https://polmankab.go.id//assets/uploads/summernote/SUMMER_0_1734504076.png'" class="hero-logo" alt="Logo Polman">
            <div>
                <span class="event-pill"><i class="fas fa-calendar-check me-1"></i> <?= esc($kegiatan['kategori']) ?></span>
            </div>
            <h4 class="fw-bold mb-1"><?= esc($kegiatan['nama_kegiatan']) ?></h4>
            <div class="small opacity-75">Presensi Kegiatan Pemerintah Kab. Polewali Mandar</div>
        </div>

        <div class="p-3 p-sm-4">
            <!-- INFO KEGIATAN -->
            <div class="meta-grid mb-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span><i class="far fa-calendar-alt text-primary me-1"></i> <b><?= date('d M Y', strtotime($kegiatan['tanggal'])) ?></b></span>
                    <span><i class="far fa-clock text-primary me-1"></i> <b><?= substr($kegiatan['jam_mulai'], 0, 5) ?> - <?= substr($kegiatan['jam_selesai'], 0, 5) ?> WITA</b></span>
                </div>
                <div class="text-muted">
                    <i class="fas fa-map-marker-alt text-danger me-1"></i>
                    <?= esc($kegiatan['nama_lokasi'] ?: 'Lokasi Bebas / Sesuai GPS') ?>
                    <?php if ($kegiatan['wajib_radius']): ?>
                        <span class="badge bg-warning text-dark ms-1">Maks <?= (int)$kegiatan['radius'] ?>m</span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($kegiatan['deskripsi'])): ?>
                    <div class="mt-2 pt-2 border-top text-muted" style="font-size: 11.5px;">
                        <?= esc($kegiatan['deskripsi']) ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ((int)$kegiatan['status_aktif'] !== 1): ?>
                <div class="alert alert-danger rounded-4 text-center py-4">
                    <i class="fas fa-lock fs-2 mb-2 d-block"></i>
                    <h6 class="fw-bold mb-1">Absensi Telah Ditutup</h6>
                    <p class="small mb-0">Admin telah menutup link absensi untuk kegiatan ini.</p>
                </div>
            <?php elseif (($time_status ?? 'open') === 'not_started'): ?>
                <div class="alert alert-warning border-warning rounded-4 text-center py-4 px-3">
                    <i class="fas fa-hourglass-half fs-1 mb-2 d-block text-warning"></i>
                    <h6 class="fw-bold text-dark mb-1">Belum Waktunya Absen</h6>
                    <p class="small text-dark mb-3">
                        Absensi kegiatan ini baru akan dibuka pada:<br>
                        <strong><?= date('d M Y', strtotime($kegiatan['tanggal'])) ?> pukul <?= substr($kegiatan['jam_mulai'], 0, 5) ?> WITA</strong>
                    </p>
                    <div class="bg-white rounded-3 p-2 border d-inline-block px-4 shadow-sm">
                        <div class="text-muted" style="font-size: 10.5px;">Dibuka dalam:</div>
                        <div class="fw-bold text-primary fs-5 font-monospace" id="countdownTimer">--:--:--</div>
                    </div>
                    <div class="small text-muted mt-3" style="font-size: 11px;">
                        Halaman ini akan terbuka otomatis saat waktu absen dimulai.
                    </div>
                </div>
                <script>
                    (function() {
                        const targetMs = <?= (int)($start_ts ?? time()) ?> * 1000;
                        const el = document.getElementById('countdownTimer');
                        function tick() {
                            const diff = targetMs - Date.now();
                            if (diff <= 0) {
                                el.textContent = 'Membuka...';
                                location.reload();
                                return;
                            }
                            const d = Math.floor(diff / 86400000);
                            const h = Math.floor((diff % 86400000) / 3600000);
                            const m = Math.floor((diff % 3600000) / 60000);
                            const s = Math.floor((diff % 60000) / 1000);
                            const pad = n => String(n).padStart(2, '0');
                            el.textContent = (d > 0 ? d + ' hari ' : '') + pad(h) + ':' + pad(m) + ':' + pad(s);
                        }
                        tick();
                        setInterval(tick, 1000);
                    })();
                </script>
            <?php elseif (($time_status ?? 'open') === 'ended'): ?>
                <div class="alert alert-danger rounded-4 text-center py-4 px-3">
                    <i class="fas fa-clock fs-1 mb-2 d-block"></i>
                    <h6 class="fw-bold mb-1">Waktu Absensi Telah Berakhir</h6>
                    <p class="small mb-0">
                        Batas waktu absensi kegiatan ini berakhir pada <strong><?= date('d M Y', strtotime($kegiatan['tanggal'])) ?> pukul <?= substr($kegiatan['jam_selesai'], 0, 5) ?> WITA</strong>.
                    </p>
                </div>
            <?php else: ?>
                <!-- FORM ABSEN -->
                <form id="formAbsenKegiatan" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="latitude" id="latitude">
                    <input type="hidden" name="longitude" id="longitude">
                    <input type="hidden" name="alamat_lokasi" id="alamat_lokasi">

                    <!-- STEP 1: IDENTITAS PEGAWAI -->
                    <div class="mb-3">
                        <label class="form-label fw-bold small mb-1">
                            <span class="step-badge">1</span> Identitas Pegawai (Ketik NIP atau Nama)
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="fas fa-id-card text-primary"></i></span>
                            <input type="text" class="form-control bg-light border-start-0 fw-semibold" id="inputNipSearch" name="nip"
                                   placeholder="Ketik NIP atau Nama Anda..." autocomplete="off" required>
                            <button class="btn btn-outline-secondary" type="button" id="btnClearNip" style="display:none;" onclick="resetPegawai()">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div class="form-text" id="nipDigitHint" style="font-size: 11px;">Ketik min. 3 huruf/angka, nama & OPD otomatis terisi dari database.</div>

                        <!-- Hasil Pencarian Live -->
                        <div id="lookupResults" class="lookup-results mt-1" style="display:none;"></div>

                        <!-- Kartu Profil Pegawai Terpilih -->
                        <div id="pegawaiSelectedCard" class="pegawai-card mt-2" style="display:none;">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="badge bg-success mb-1" style="font-size: 10px;"><i class="fas fa-check-circle me-1"></i>Terverifikasi Database</div>
                                    <div class="fw-bold text-dark" id="dispNama">-</div>
                                    <div class="small text-muted font-monospace" id="dispNip">-</div>
                                    <div class="small fw-semibold text-primary mt-1" id="dispOpd">-</div>
                                    <div class="text-muted" style="font-size: 11px;" id="dispJabatan">-</div>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0" style="font-size: 11px;" onclick="resetPegawai()">Ganti</button>
                            </div>
                        </div>

                        <!-- Fallback Input Manual (Jika tidak terdaftar di DB dan diizinkan admin) -->
                        <div id="manualPegawaiBox" class="mt-2 p-3 bg-light rounded-4 border border-warning" style="display:none;">
                            <div class="small fw-bold text-warning mb-1"><i class="fas fa-user-edit me-1"></i>NIP belum ditemukan — Lengkapi Data Manual:</div>
                            <div class="text-muted mb-2" style="font-size: 11px;">
                                💡 Jika Anda PNS/PPPK, pastikan NIP <b>18 digit tanpa spasi</b> atau coba ketik <b>Nama Lengkap</b> Anda di atas agar otomatis tersinkron ke Presensi.
                            </div>
                            <div class="mb-2">
                                <input type="text" name="nama_lengkap" id="manualNama" class="form-control form-control-sm" placeholder="Nama Lengkap beserta Gelar">
                            </div>
                            <div class="mb-2">
                                <select name="id_opd" id="manualOpd" class="form-select form-select-sm">
                                    <option value="">-- Pilih OPD / Unit Kerja --</option>
                                    <?php foreach ($list_opd as $o): ?>
                                        <option value="<?= $o['id_opd'] ?>"><?= esc($o['nama_opd']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <input type="text" name="jabatan" id="manualJabatan" class="form-control form-control-sm" placeholder="Jabatan / Status (Opsional)">
                            </div>
                        </div>
                    </div>

                    <!-- STEP 2: LOKASI & TITIK KOORDINAT -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold small mb-0">
                                <span class="step-badge">2</span> Lokasi & Titik Koordinat GPS
                            </label>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-bold" style="font-size: 11.5px;" onclick="detectGpsLocation()">
                                <i class="fas fa-sync-alt me-1"></i>Refresh GPS
                            </button>
                        </div>

                        <div id="gpsStatusBox" class="gps-box gps-loading">
                            <div class="d-flex align-items-center gap-2">
                                <div class="spinner-border spinner-border-sm"></div>
                                <span id="gpsStatusText">Mencari titik koordinat GPS Anda...</span>
                            </div>
                            <div id="gpsDetailText" class="mt-1 small" style="display:none;"></div>
                        </div>

                        <div id="miniMap" style="display:none;"></div>
                    </div>

                    <!-- STEP 3: FOTO SELFIE + WATERMARK CERDAS -->
                    <div class="mb-3">
                        <label class="form-label fw-bold small mb-1">
                            <span class="step-badge">3</span> Foto Kehadiran <?= $kegiatan['wajib_foto'] ? '<span class="text-danger">(Wajib)</span>' : '<span class="text-muted">(Opsional)</span>' ?>
                        </label>

                        <div class="photo-upload-box" id="photoUploadBox">
                            <!-- Input tersembunyi -->
                            <input type="file" id="cameraInputSelfie" accept="image/*" capture="user" class="d-none">
                            <input type="file" id="cameraInputBack" accept="image/*" capture="environment" class="d-none">

                            <div id="photoPlaceholder">
                                <i class="fas fa-camera-retro fs-2 text-primary mb-2"></i>
                                <div class="fw-bold small text-dark mb-1">Ambil Foto Bukti Kehadiran</div>
                                <div class="text-muted mb-3" style="font-size: 11px;">
                                    Otomatis menempelkan <b>Nama Lokasi, Titik Koordinat, & Jam</b> lalu mengompres foto agar ringan!
                                </div>
                                <div class="d-flex justify-content-center gap-2">
                                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="triggerCamera('user')">
                                        <i class="fas fa-user-circle me-1"></i> Kamera Selfie
                                    </button>
                                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-bold" onclick="triggerCamera('environment')">
                                        <i class="fas fa-camera me-1"></i> Kamera Belakang
                                    </button>
                                </div>
                            </div>

                            <div id="photoProcessing" style="display:none;" class="py-3">
                                <div class="spinner-border text-primary mb-2"></div>
                                <div class="small fw-bold text-primary">Memproses Stamp Lokasi & Mengompres Foto...</div>
                            </div>

                            <div id="photoPreviewWrap" style="display:none;">
                                <img id="previewPhoto" src="" alt="Preview Watermark">
                                <div class="d-flex justify-content-between align-items-center mt-2 px-1">
                                    <span class="badge bg-success" id="compressionBadge" style="font-size: 10.5px;"></span>
                                    <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3 py-0 fw-bold" style="font-size: 11px;" onclick="resetPhoto()">
                                        <i class="fas fa-redo me-1"></i>Foto Ulang
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="alertError" class="alert alert-danger rounded-4 small py-2 mb-3" style="display:none;"></div>

                    <button type="submit" id="btnSubmitAbsen" class="btn-submit-absen" disabled>
                        <i class="fas fa-paper-plane me-2"></i>Kirim Daftar Hadir Kegiatan
                    </button>
                </form>

                <!-- HASIL KARTU BUKTI HADIR DIGITAL -->
                <div id="receiptWrap" class="receipt-card" style="display:none;">
                    <div class="mb-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success text-white shadow" style="width: 60px; height: 60px; font-size: 28px;">
                            <i class="fas fa-check"></i>
                        </span>
                    </div>
                    <h5 class="fw-bold text-success mb-1">Absensi Kegiatan Berhasil!</h5>
                    <p class="small text-muted mb-3">Terima kasih telah berpartisipasi dalam kegiatan ini.</p>

                    <div class="text-start bg-white border rounded-4 p-3 shadow-sm mb-3 small">
                        <div class="mb-2 pb-2 border-bottom">
                            <div class="text-muted" style="font-size: 11px;">Nama Pegawai</div>
                            <div class="fw-bold text-dark fs-6" id="rcNama">-</div>
                            <div class="font-monospace text-muted" id="rcNip">-</div>
                        </div>
                        <div class="mb-2 pb-2 border-bottom">
                            <div class="text-muted" style="font-size: 11px;">OPD / Unit Kerja</div>
                            <div class="fw-bold text-primary" id="rcOpd">-</div>
                        </div>
                        <div class="mb-2 pb-2 border-bottom">
                            <div class="text-muted" style="font-size: 11px;">Jam Absen Tercatat</div>
                            <div class="fw-bold text-success" id="rcJam">-</div>
                        </div>
                        <div>
                            <div class="text-muted" style="font-size: 11px;">Lokasi & Titik Koordinat</div>
                            <div class="fw-semibold text-dark" id="rcLokasi">-</div>
                            <div class="font-monospace text-muted" style="font-size: 11px;" id="rcCoord">-</div>
                        </div>
                    </div>

                    <div id="rcFotoBox" style="display:none;" class="mb-3">
                        <img id="rcFotoImg" src="" class="img-fluid rounded-4 shadow-sm border" style="max-height: 280px;">
                    </div>

                    <div id="rcApelBadge" style="display:none;" class="alert alert-success py-2 small rounded-3 mb-2 fw-semibold">
                        <i class="fas fa-check-double me-1"></i> Otomatis tercatat di Presensi Harian dengan predikat <b>Hadir (Apel)</b>!
                    </div>

                    <div class="alert alert-info py-2 small rounded-3 mb-0">
                        <i class="fas fa-camera me-1"></i> Silakan screenshot halaman ini sebagai bukti kehadiran Anda.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="text-center mt-3 small text-muted">
        &copy; <?= date('Y') ?> Pemerintah Kabupaten Polewali Mandar &bull; Diskominfo SP
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const KEGIATAN_NAMA = <?= json_encode($kegiatan['nama_kegiatan']) ?>;
        const TARGET_LAT = <?= !empty($kegiatan['latitude']) ? (float)$kegiatan['latitude'] : 'null' ?>;
        const TARGET_LNG = <?= !empty($kegiatan['longitude']) ? (float)$kegiatan['longitude'] : 'null' ?>;
        const TARGET_RADIUS = <?= (int)($kegiatan['radius'] ?? 300) ?>;
        const WAJIB_RADIUS = <?= (int)$kegiatan['wajib_radius'] === 1 ? 'true' : 'false' ?>;
        const WAJIB_FOTO = <?= (int)$kegiatan['wajib_foto'] === 1 ? 'true' : 'false' ?>;
        const IZINKAN_MANUAL = <?= (int)$kegiatan['izinkan_manual'] === 1 ? 'true' : 'false' ?>;

        let selectedPegawai = null;
        let compressedBlob = null;
        let lastRawPhotoFile = null;
        let gpsLocked = false;
        let miniMap = null;
        let userMarker = null;
        let currentAddressName = <?= json_encode($kegiatan['nama_lokasi'] ?: 'Lokasi GPS') ?>;

        $(document).ready(function() {
            if (document.getElementById('formAbsenKegiatan')) {
                detectGpsLocation();
            }
        });

        // -------------------------------------------------------------
        // 1. LIVE AUTO-LOOKUP NIP / NAMA PEGAWAI
        // -------------------------------------------------------------
        let searchTimer = null;
        $('#inputNipSearch').on('input', function() {
            const val = $(this).val().trim();
            clearTimeout(searchTimer);

            const hintEl = $('#nipDigitHint');
            if (/^\d+$/.test(val)) {
                if (val.length === 18) {
                    hintEl.html('<span class="text-success fw-bold">✓ 18 digit (Format NIP valid)</span>');
                } else if (val.length > 18) {
                    hintEl.html(`<span class="text-danger fw-bold">⚠️ Terbaca ${val.length} digit (Kelebihan ${val.length - 18} angka! NIP ASN/PPPK seharusnya 18 digit)</span>`);
                } else {
                    hintEl.html(`Mengetik NIP: <b>${val.length}/18 digit</b>`);
                }
            } else {
                hintEl.text('Ketik min. 3 huruf/angka, nama & OPD otomatis terisi dari database.');
            }

            if (val.length < 3) {
                $('#lookupResults').hide();
                $('#manualPegawaiBox').hide();
                return;
            }

            searchTimer = setTimeout(() => {
                $.post('<?= base_url('kegiatanweb/lookup_pegawai') ?>', { q: val }, function(res) {
                    if (res.status === 'exact' && res.pegawai) {
                        selectPegawai(res.pegawai);
                    } else if (res.status === 'list' && res.data.length > 0) {
                        let html = '';
                        res.data.forEach(p => {
                            const safeJson = JSON.stringify(p).replace(/'/g, "&#39;");
                            html += `
                                <div class="lookup-item" onclick='selectPegawai(${safeJson})'>
                                    <div class="fw-bold text-dark small">${p.nama_lengkap}</div>
                                    <div class="text-muted font-monospace" style="font-size:11px;">NIP: ${p.nip} &bull; ${p.nama_opd || '-'}</div>
                                </div>
                            `;
                        });
                        $('#lookupResults').html(html).show();
                        $('#manualPegawaiBox').hide();
                    } else {
                        $('#lookupResults').hide();
                        if (IZINKAN_MANUAL && val.length >= 6) {
                            $('#manualPegawaiBox').slideDown();
                        }
                    }
                }, 'json');
            }, 300);
        });

        function selectPegawai(p) {
            selectedPegawai = p;
            $('#inputNipSearch').val(p.nip).prop('readonly', true);
            $('#btnClearNip').show();
            $('#lookupResults').hide();
            $('#manualPegawaiBox').hide();

            $('#dispNama').text(p.nama_lengkap);
            $('#dispNip').text('NIP: ' + p.nip);
            $('#dispOpd').text(p.nama_opd || '-');
            $('#dispJabatan').text(p.jabatan || '');
            $('#pegawaiSelectedCard').slideDown();

            // Jika foto sudah diambil sebelum isi NIP, render ulang watermark agar Nama/NIP/OPD tercantum akurat
            if (lastRawPhotoFile) {
                processAndWatermarkPhoto(lastRawPhotoFile);
            }
            updateSubmitButtonState();
        }

        function resetPegawai() {
            selectedPegawai = null;
            $('#inputNipSearch').val('').prop('readonly', false).focus();
            $('#btnClearNip').hide();
            $('#pegawaiSelectedCard').hide();
            $('#manualPegawaiBox').hide();
            updateSubmitButtonState();
        }

        // -------------------------------------------------------------
        // 2. GPS & REVERSE GEOCODING (NAMA LOKASI + KOORDINAT)
        // -------------------------------------------------------------
        function detectGpsLocation() {
            const box = $('#gpsStatusBox');
            const txt = $('#gpsStatusText');
            const detail = $('#gpsDetailText');
            box.removeClass('gps-ok gps-err').addClass('gps-loading');
            txt.text('Mengunci koordinat GPS & nama lokasi...');
            detail.hide();

            if (!navigator.geolocation) {
                box.removeClass('gps-loading').addClass('gps-err');
                txt.text('Browser HP Anda tidak mendukung GPS.');
                return;
            }

            navigator.geolocation.getCurrentPosition(function(pos) {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                const acc = Math.round(pos.coords.accuracy || 0);

                $('#latitude').val(lat.toFixed(6));
                $('#longitude').val(lng.toFixed(6));
                gpsLocked = true;

                // Hitung jarak jika target koordinat tersedia
                let distHtml = '';
                let outOfRadius = false;
                if (TARGET_LAT && TARGET_LNG) {
                    const jarak = Math.round(calcDistance(lat, lng, TARGET_LAT, TARGET_LNG));
                    if (WAJIB_RADIUS && jarak > TARGET_RADIUS) {
                        outOfRadius = true;
                        distHtml = `<span class="badge bg-danger">Di Luar Radius: ${jarak}m (Maks ${TARGET_RADIUS}m)</span>`;
                    } else {
                        distHtml = `<span class="badge bg-success">Jarak ke titik pusat: ${jarak}m</span>`;
                    }
                } else {
                    distHtml = `<span class="badge bg-info text-dark">Akurasi GPS: ±${acc}m</span>`;
                }

                if (outOfRadius) {
                    box.removeClass('gps-loading gps-ok').addClass('gps-err');
                    txt.html('<i class="fas fa-exclamation-triangle me-1"></i> Lokasi di luar radius kegiatan!');
                } else {
                    box.removeClass('gps-loading gps-err').addClass('gps-ok');
                    txt.html('<i class="fas fa-map-marker-alt me-1"></i> Koordinat GPS Terkunci!');
                }

                detail.html(`
                    <div class="font-monospace mt-1">Koordinat: <b>${lat.toFixed(6)}, ${lng.toFixed(6)}</b> ${distHtml}</div>
                    <div id="alamatText" class="mt-1"><i class="fas fa-spinner fa-spin me-1"></i>Mengambil nama jalan/lokasi...</div>
                `).show();

                // Tampilkan Mini Map
                $('#miniMap').show();
                setTimeout(() => {
                    if (!miniMap) {
                        miniMap = L.map('miniMap', { zoomControl: false }).setView([lat, lng], 16);
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '' }).addTo(miniMap);
                        userMarker = L.marker([lat, lng]).addTo(miniMap).bindPopup('Posisi Anda').openPopup();
                        if (TARGET_LAT && TARGET_LNG) {
                            L.circle([TARGET_LAT, TARGET_LNG], {
                                color: '#2563eb',
                                fillColor: '#3b82f6',
                                fillOpacity: 0.15,
                                radius: TARGET_RADIUS
                            }).addTo(miniMap);
                        }
                    } else {
                        miniMap.invalidateSize();
                        miniMap.setView([lat, lng], 16);
                        userMarker.setLatLng([lat, lng]);
                    }
                }, 150);

                // Reverse Geocoding via Cache Server (Tahan beban ribuan user bersamaan di 1 lokasi)
                fetch(`<?= base_url('kegiatanweb/reverse_geocode') ?>?lat=${lat}&lon=${lng}&fallback=${encodeURIComponent(currentAddressName)}`)
                    .then(r => r.json())
                    .then(d => {
                        if (d && d.address) {
                            currentAddressName = d.address;
                        }
                        $('#alamat_lokasi').val(currentAddressName);
                        $('#alamatText').html(`<i class="fas fa-road me-1"></i><b>${currentAddressName}</b>`);
                    })
                    .catch(() => {
                        $('#alamat_lokasi').val(currentAddressName);
                        $('#alamatText').html(`<i class="fas fa-road me-1"></i>${currentAddressName}`);
                    });

                updateSubmitButtonState();
            }, function(err) {
                box.removeClass('gps-loading gps-ok').addClass('gps-err');
                let msg = 'Gagal membaca GPS. Pastikan GPS/Lokasi HP aktif dan diizinkan.';
                if (err.code === 1) msg = 'Izin Lokasi Ditolak! Mohon izinkan akses lokasi pada browser Anda.';
                txt.html('<i class="fas fa-times-circle me-1"></i> ' + msg);
            }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 });
        }

        function calcDistance(lat1, lon1, lat2, lon2) {
            const R = 6371000;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat / 2) * Math.sin(dLat / 2)
                + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180)
                * Math.sin(dLon / 2) * Math.sin(dLon / 2);
            return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        }

        // -------------------------------------------------------------
        // 3. SMART CAMERA + CLIENT CANVAS COMPRESSION + WATERMARK STAMP
        // -------------------------------------------------------------
        function triggerCamera(mode) {
            if (mode === 'user') {
                document.getElementById('cameraInputSelfie').click();
            } else {
                document.getElementById('cameraInputBack').click();
            }
        }

        $('#cameraInputSelfie, #cameraInputBack').on('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;
            processAndWatermarkPhoto(file);
        });

        function processAndWatermarkPhoto(file) {
            lastRawPhotoFile = file;
            $('#photoPlaceholder').hide();
            $('#photoPreviewWrap').hide();
            $('#photoProcessing').show();

            const origSizeKB = Math.round(file.size / 1024);
            const reader = new FileReader();
            reader.onload = function(ev) {
                const img = new Image();
                img.onload = function() {
                    const maxDim = 850;
                    let w = img.width;
                    let h = img.height;

                    if (w > maxDim || h > maxDim) {
                        if (w >= h) {
                            h = Math.round(h * (maxDim / w));
                            w = maxDim;
                        } else {
                            w = Math.round(w * (maxDim / h));
                            h = maxDim;
                        }
                    }

                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');

                    // Gambar foto asli ter-resize
                    ctx.drawImage(img, 0, 0, w, h);

                    // Buat Bar Watermark Elegan di Bawah Foto
                    const fontSizeBase = Math.max(12, Math.round(w * 0.021));
                    const lineGap = Math.round(fontSizeBase * 1.45);
                    const padX = Math.round(w * 0.028);
                    const padY = Math.round(fontSizeBase * 0.9);
                    const boxHeight = (lineGap * 4) + (padY * 2);

                    const grad = ctx.createLinearGradient(0, h - boxHeight - 20, 0, h);
                    grad.addColorStop(0, 'rgba(15, 23, 42, 0.0)');
                    grad.addColorStop(0.2, 'rgba(15, 23, 42, 0.78)');
                    grad.addColorStop(1, 'rgba(15, 23, 42, 0.92)');
                    ctx.fillStyle = grad;
                    ctx.fillRect(0, h - boxHeight - 20, w, boxHeight + 20);

                    const now = new Date();
                    const tglStr = now.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
                    const jamStr = now.toTimeString().substring(0, 8) + ' WITA';

                    const namaPeg = selectedPegawai ? selectedPegawai.nama_lengkap : ($('#manualNama').val() || 'Peserta Kegiatan');
                    const nipPeg = $('#inputNipSearch').val() || '-';
                    const opdPeg = selectedPegawai ? (selectedPegawai.nama_opd || '-') : ($('#manualOpd option:selected').text() || '-');
                    const latVal = $('#latitude').val() || '-';
                    const lngVal = $('#longitude').val() || '-';
                    const lokLabel = currentAddressName || 'Lokasi GPS';

                    ctx.textBaseline = 'top';
                    let curY = h - boxHeight + padY - 4;

                    // Baris 1: Nama Kegiatan & Waktu
                    ctx.font = `800 ${fontSizeBase}px sans-serif`;
                    ctx.fillStyle = '#fbbf24';
                    ctx.fillText(`📌 ${KEGIATAN_NAMA.substring(0, 38)} • ${tglStr} ${jamStr}`, padX, curY, w - padX * 2);
                    curY += lineGap;

                    // Baris 2: Nama & NIP
                    ctx.font = `700 ${fontSizeBase}px sans-serif`;
                    ctx.fillStyle = '#ffffff';
                    ctx.fillText(`👤 ${namaPeg} (NIP: ${nipPeg})`, padX, curY, w - padX * 2);
                    curY += lineGap;

                    // Baris 3: OPD
                    ctx.font = `500 ${Math.round(fontSizeBase * 0.92)}px sans-serif`;
                    ctx.fillStyle = '#e2e8f0';
                    ctx.fillText(`🏢 ${opdPeg}`, padX, curY, w - padX * 2);
                    curY += lineGap;

                    // Baris 4: Lokasi & Titik Koordinat
                    ctx.font = `600 ${Math.round(fontSizeBase * 0.9)}px monospace`;
                    ctx.fillStyle = '#38bdf8';
                    ctx.fillText(`📍 ${lokLabel.substring(0, 42)} (${latVal}, ${lngVal})`, padX, curY, w - padX * 2);

                    // Kompres ke JPEG (quality 0.72)
                    canvas.toBlob(function(blob) {
                        compressedBlob = blob;
                        const newSizeKB = Math.max(1, Math.round(blob.size / 1024));
                        const url = URL.createObjectURL(blob);

                        $('#previewPhoto').attr('src', url);
                        const hematText = origSizeKB > newSizeKB
                            ? `Terkompresi Cerdas: ${origSizeKB} KB ➔ ${newSizeKB} KB`
                            : `Siap Upload (${newSizeKB} KB)`;
                        $('#compressionBadge').html(`<i class="fas fa-bolt me-1"></i>${hematText}`);

                        $('#photoProcessing').hide();
                        $('#photoPreviewWrap').show();
                        $('#photoUploadBox').addClass('has-photo');
                        updateSubmitButtonState();
                    }, 'image/jpeg', 0.72);
                };
                img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        }

        function resetPhoto() {
            compressedBlob = null;
            lastRawPhotoFile = null;
            $('#cameraInputSelfie').val('');
            $('#cameraInputBack').val('');
            $('#photoPreviewWrap').hide();
            $('#photoUploadBox').removeClass('has-photo');
            $('#photoPlaceholder').show();
            updateSubmitButtonState();
        }

        function updateSubmitButtonState() {
            const hasNip = $('#inputNipSearch').val().trim().length >= 3;
            const photoOk = !WAJIB_FOTO || (compressedBlob !== null);
            $('#btnSubmitAbsen').prop('disabled', !(gpsLocked && hasNip && photoOk));
        }

        $('#inputNipSearch, #manualNama, #manualOpd').on('input change', updateSubmitButtonState);

        // -------------------------------------------------------------
        // 4. SUBMIT KEHADIRAN
        // -------------------------------------------------------------
        $('#formAbsenKegiatan').on('submit', function(e) {
            e.preventDefault();
            $('#alertError').slideUp();

            const btn = $('#btnSubmitAbsen');
            const origHtml = btn.html();
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Mengirim Data & Foto...');

            const fd = new FormData(this);
            if (compressedBlob) {
                fd.append('foto', compressedBlob, 'kegiatan_watermark.jpg');
                fd.append('has_watermark', '1');
            }

            $.ajax({
                url: '<?= base_url('kegiatanweb/submit/' . $kegiatan['kode_unik']) ?>',
                type: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(res) {
                    if (res.status === 'success') {
                        const r = res.receipt;
                        $('#rcNama').text(r.nama_lengkap);
                        $('#rcNip').text('NIP: ' + r.nip);
                        $('#rcOpd').text(r.nama_opd);
                        $('#rcJam').text(r.jam_absen);
                        $('#rcLokasi').text(r.alamat_lokasi);
                        $('#rcCoord').text('Koordinat: ' + r.koordinat + (r.jarak_meter !== null ? ` (Jarak: ${r.jarak_meter}m)` : ''));

                        if (r.foto_url) {
                            $('#rcFotoImg').attr('src', r.foto_url);
                            $('#rcFotoBox').show();
                        }

                        if (r.synced_apel) {
                            $('#rcApelBadge').show();
                        }

                        $('#formAbsenKegiatan').slideUp(250, function() {
                            $('#receiptWrap').fadeIn(300);
                        });
                    } else {
                        $('#alertError').html('<i class="fas fa-exclamation-circle me-2"></i>' + res.message).slideDown();
                        btn.prop('disabled', false).html(origHtml);
                    }
                },
                error: function() {
                    $('#alertError').html('<i class="fas fa-wifi me-2"></i>Terjadi gangguan koneksi server. Silakan coba lagi.').slideDown();
                    btn.prop('disabled', false).html(origHtml);
                }
            });
        });
    </script>
</body>

</html>
