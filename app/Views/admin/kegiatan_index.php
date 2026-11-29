<?= $this->extend('layout/main') ?>
<?= $this->section('content') ?>

<!-- Leaflet CSS untuk Peta Interaktif Penentuan Lokasi -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<style>
    .kegiatan-stat-card {
        border-radius: 16px;
        border: none;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .kegiatan-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08) !important;
    }
    .map-picker-box {
        height: 230px;
        width: 100%;
        border-radius: 12px;
        border: 1px solid #cbd5e1;
        z-index: 1;
    }
    .setting-switch-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 10px 14px;
    }
    .link-box-copy {
        background: #ecfdf5;
        border: 1px dashed #10b981;
        border-radius: 14px;
        padding: 14px 18px;
    }
</style>

<div class="container-fluid px-0">
    <!-- FLASH MESSAGES -->
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-4 mb-3" role="alert">
            <div class="d-flex align-items-center">
                <i class="fas fa-check-circle fs-4 me-3 text-success"></i>
                <div>
                    <div class="fw-bold"><?= esc(session()->getFlashdata('success')) ?></div>
                </div>
            </div>
            <?php if (session()->getFlashdata('new_link')): ?>
                <?php $nl = session()->getFlashdata('new_link'); $nk = session()->getFlashdata('new_kegiatan_nama'); ?>
                <div class="link-box-copy mt-3">
                    <div class="small fw-bold text-success mb-1"><i class="fas fa-link me-1"></i> Link Absen Publik Siap Dibagikan:</div>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control fw-bold text-dark bg-white" id="newGeneratedLink" value="<?= esc($nl) ?>" readonly>
                        <button class="btn btn-success fw-bold px-3" type="button" onclick="copyLinkText('<?= esc($nl) ?>')">
                            <i class="fas fa-copy me-1"></i> Salin Link
                        </button>
                        <button class="btn btn-outline-success fw-bold px-3" type="button" onclick="shareWa('<?= esc($nl) ?>', '<?= esc(addslashes($nk)) ?>')">
                            <i class="fab fa-whatsapp me-1"></i> Bagikan WA
                        </button>
                        <button class="btn btn-dark fw-bold px-3" type="button" onclick="showQrModal('<?= esc($nl) ?>', '<?= esc(addslashes($nk)) ?>')">
                            <i class="fas fa-qrcode me-1"></i> QR Code
                        </button>
                    </div>
                </div>
            <?php endif; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-4 mb-3" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><?= esc(session()->getFlashdata('error')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- STAT CARDS -->
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card kegiatan-stat-card shadow-sm bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <div class="text-muted small fw-semibold">Total Kegiatan Khusus</div>
                        <h3 class="fw-bold mb-0 text-dark mt-1"><?= (int)$total_kegiatan ?></h3>
                    </div>
                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fas fa-calendar-check fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card kegiatan-stat-card shadow-sm bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <div class="text-muted small fw-semibold">Link Aktif Hari Ini</div>
                        <h3 class="fw-bold mb-0 text-success mt-1"><?= (int)$aktif_hari_ini ?></h3>
                    </div>
                    <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fas fa-broadcast-tower fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card kegiatan-stat-card shadow-sm bg-white">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <div class="text-muted small fw-semibold">Total Kehadiran Tercatat</div>
                        <h3 class="fw-bold mb-0 text-info mt-1"><?= (int)$total_peserta ?></h3>
                    </div>
                    <div class="rounded-circle bg-info bg-opacity-10 text-info d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fas fa-users fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN TABLE CARD -->
    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="fw-bold mb-0"><i class="fas fa-calendar-alt text-info me-2"></i>Manajemen Absen Kegiatan & Hari Libur</h5>
                <div class="text-muted small">Buat kegiatan (Car Free Day, Kerja Bakti, Jalan Sehat, dll) & bagikan link absen ber-GPS + foto terkompresi.</div>
            </div>
            <button class="btn btn-primary btn-sm rounded-pill px-4 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahKegiatan" onclick="initMapTambah()">
                <i class="fas fa-plus me-2"></i>Buat Kegiatan Baru
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="bg-light">
                        <tr>
                            <th>Kegiatan & Kategori</th>
                            <th>Waktu Pelaksanaan</th>
                            <th>Lokasi & Setting Aturan</th>
                            <th class="text-center">Peserta Hadir</th>
                            <th class="text-center">Status Link</th>
                            <th class="text-center">Link & Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($list_kegiatan)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="fas fa-calendar-plus fs-2 mb-2 opacity-50 d-block"></i>
                                    Belum ada kegiatan khusus yang dibuat.<br>
                                    Klik tombol <b>"Buat Kegiatan Baru"</b> untuk membuat link absen Car Free Day atau acara lainnya.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($list_kegiatan as $k): ?>
                                <?php
                                    $absenLink = base_url('kegiatanweb/absen/' . $k['kode_unik']);
                                    $canManage = in_array($level, ['Superadmin', 'kabupaten']) || ((int)$k['id_opd_penyelenggara'] === (int)$id_opd_admin);
                                ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 mb-1" style="font-size: 0.68rem;">
                                            <?= esc($k['kategori']) ?>
                                        </span>
                                        <div class="fw-bold text-dark fs-6"><?= esc($k['nama_kegiatan']) ?></div>
                                        <div class="small text-muted">
                                            <?= !empty($k['opd_penyelenggara']) ? '<i class="fas fa-building me-1"></i>' . esc($k['opd_penyelenggara']) : '<i class="fas fa-globe me-1"></i> Tingkat Kabupaten / Umum' ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="small fw-bold text-dark"><i class="far fa-calendar-alt text-primary me-1"></i> <?= date('d M Y', strtotime($k['tanggal'])) ?></div>
                                        <div class="small text-muted"><i class="far fa-clock me-1"></i> <?= substr($k['jam_mulai'], 0, 5) ?> - <?= substr($k['jam_selesai'], 0, 5) ?> WITA</div>
                                        <?php
                                            $kStart = strtotime($k['tanggal'] . ' ' . substr($k['jam_mulai'] ?: '00:00', 0, 5) . ':00');
                                            $kEnd   = strtotime($k['tanggal'] . ' ' . substr($k['jam_selesai'] ?: '23:59', 0, 5) . ':59');
                                            if ($kEnd < $kStart) $kEnd = strtotime($k['tanggal'] . ' ' . substr($k['jam_selesai'], 0, 5) . ':59 +1 day');
                                            $kNow = time();
                                        ?>
                                        <?php if ($kNow < $kStart): ?>
                                            <span class="badge bg-warning bg-opacity-25 text-dark mt-1" style="font-size: 0.65rem;"><i class="fas fa-hourglass-start me-1"></i>Belum Dimulai (Menolak Absen)</span>
                                        <?php elseif ($kNow > $kEnd): ?>
                                            <span class="badge bg-secondary bg-opacity-25 text-dark mt-1" style="font-size: 0.65rem;"><i class="fas fa-flag-checkered me-1"></i>Waktu Berakhir</span>
                                        <?php else: ?>
                                            <span class="badge bg-success bg-opacity-10 text-success mt-1 border border-success border-opacity-25" style="font-size: 0.65rem;"><i class="fas fa-circle me-1" style="font-size: 0.5rem;"></i>Sedang Berlangsung</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold text-dark text-truncate" style="max-width: 220px;" title="<?= esc($k['nama_lokasi']) ?>">
                                            <i class="fas fa-map-marker-alt text-danger me-1"></i> <?= esc($k['nama_lokasi'] ?: 'Bebas Lokasi') ?>
                                        </div>
                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                            <?php if ($k['wajib_foto']): ?>
                                                <span class="badge bg-primary bg-opacity-10 text-primary" style="font-size: 0.65rem;"><i class="fas fa-camera me-1"></i>Foto + Stamp</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary" style="font-size: 0.65rem;">Foto Opsional</span>
                                            <?php endif; ?>

                                            <?php if ($k['wajib_radius']): ?>
                                                <span class="badge bg-warning bg-opacity-25 text-dark" style="font-size: 0.65rem;">Radius <?= (int)$k['radius'] ?>m</span>
                                            <?php else: ?>
                                                <span class="badge bg-success bg-opacity-10 text-success" style="font-size: 0.65rem;">GPS Bebas Area</span>
                                            <?php endif; ?>

                                            <?php if ($k['lock_device']): ?>
                                                <span class="badge bg-dark bg-opacity-10 text-dark" style="font-size: 0.65rem;"><i class="fas fa-mobile-alt me-1"></i>1 HP 1 Org</span>
                                            <?php endif; ?>

                                            <?php if (!empty($k['sinkron_presensi'])): ?>
                                                <span class="badge bg-info bg-opacity-10 text-primary border border-info border-opacity-25" style="font-size: 0.65rem;"><i class="fas fa-sync-alt me-1"></i>Masuk Presensi (Apel)</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <a href="<?= base_url('kegiatan/rekap/' . $k['id_kegiatan']) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-bold">
                                            <i class="fas fa-users me-1"></i> <?= (int)$k['total_hadir'] ?> Hadir
                                        </a>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($canManage): ?>
                                            <div class="form-check form-switch d-inline-block">
                                                <input class="form-check-input" type="checkbox" role="switch" style="cursor:pointer; transform: scale(1.2);"
                                                    <?= $k['status_aktif'] ? 'checked' : '' ?>
                                                    onchange="toggleStatusKegiatan(<?= $k['id_kegiatan'] ?>, this)">
                                            </div>
                                            <div class="small fw-bold <?= $k['status_aktif'] ? 'text-success' : 'text-danger' ?>" id="status-label-<?= $k['id_kegiatan'] ?>" style="font-size: 0.68rem;">
                                                <?= $k['status_aktif'] ? 'DIBUKA' : 'DITUTUP' ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="badge <?= $k['status_aktif'] ? 'bg-success' : 'bg-danger' ?> rounded-pill">
                                                <?= $k['status_aktif'] ? 'DIBUKA' : 'DITUTUP' ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group shadow-sm">
                                            <button type="button" onclick="copyLinkText('<?= esc($absenLink) ?>')" class="btn btn-dark btn-sm rounded-start-pill px-2 px-md-3" title="Salin Link Absen">
                                                <i class="fas fa-link"></i>
                                            </button>
                                            <button type="button" onclick="shareWa('<?= esc($absenLink) ?>', '<?= esc(addslashes($k['nama_kegiatan'])) ?>')" class="btn btn-success btn-sm px-2 px-md-3" title="Bagikan Link via WhatsApp">
                                                <i class="fab fa-whatsapp"></i>
                                            </button>
                                            <button type="button" onclick="showQrModal('<?= esc($absenLink) ?>', '<?= esc(addslashes($k['nama_kegiatan'])) ?>')" class="btn btn-info btn-sm text-white px-2 px-md-3" title="Tampilkan QR Code">
                                                <i class="fas fa-qrcode"></i>
                                            </button>
                                            <a href="<?= base_url('kegiatan/rekap/' . $k['id_kegiatan']) ?>" class="btn btn-primary btn-sm px-2 px-md-3 <?= !$canManage ? 'rounded-end-pill' : '' ?>" title="Lihat Rekap & Foto Kehadiran">
                                                <i class="fas fa-list-alt"></i>
                                            </a>
                                            <?php if ($canManage): ?>
                                                <button type="button"
                                                    onclick="confirmSyncPresensi('<?= base_url('kegiatan/sinkron_ke_presensi/' . $k['id_kegiatan'] . '?from=index') ?>', '<?= esc(addslashes($k['nama_kegiatan'])) ?>', <?= (int)$k['total_hadir'] ?>)"
                                                    class="btn btn-sm px-2 px-md-3 text-white"
                                                    style="background-color: #6366f1;"
                                                    title="Sinkronkan ke Presensi Harian (Predikat: Hadir Apel)">
                                                    <i class="fas fa-sync-alt"></i>
                                                </button>
                                                <button type="button" class="btn btn-warning btn-sm px-2 px-md-3" title="Setting / Edit Kegiatan"
                                                    onclick='openEditKegiatan(<?= json_encode($k, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                    <i class="fas fa-cog"></i>
                                                </button>
                                                <button type="button" onclick="confirmDeleteKegiatan('<?= base_url('kegiatan/delete/' . $k['id_kegiatan']) ?>', '<?= esc(addslashes($k['nama_kegiatan'])) ?>')" class="btn btn-danger btn-sm rounded-end-pill px-2 px-md-3" title="Hapus Kegiatan">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH KEGIATAN -->
<div class="modal fade" id="modalTambahKegiatan" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form action="<?= base_url('kegiatan/store') ?>" method="POST">
                <?= csrf_field() ?>
                <div class="modal-header border-0 pb-2">
                    <h5 class="fw-bold mb-0"><i class="fas fa-plus-circle text-primary me-2"></i>Buat Kegiatan & Link Absen Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body px-4 pt-2">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="small fw-bold text-muted mb-1">Nama Kegiatan <span class="text-danger">*</span></label>
                            <input type="text" name="nama_kegiatan" class="form-control bg-light border-0" placeholder="Contoh: Car Free Day Pemkab Polman / Jalan Santai" required>
                        </div>
                        <div class="col-md-4">
                            <label class="small fw-bold text-muted mb-1">Kategori Kegiatan</label>
                            <select name="kategori" class="form-select bg-light border-0">
                                <option value="Car Free Day">Car Free Day (CFD)</option>
                                <option value="Kegiatan Hari Libur">Kegiatan Hari Libur</option>
                                <option value="Kerja Bakti / Gotong Royong">Kerja Bakti / Gotong Royong</option>
                                <option value="Jalan Santai / Olahraga">Jalan Santai / Olahraga</option>
                                <option value="Upacara / Peringatan">Upacara / Hari Besar</option>
                                <option value="Rapat / Acara Khusus">Rapat / Acara Khusus</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="small fw-bold text-muted mb-1">Tanggal <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal" class="form-control bg-light border-0" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="small fw-bold text-muted mb-1">Jam Mulai</label>
                            <input type="time" name="jam_mulai" class="form-control bg-light border-0" value="06:00" required>
                        </div>
                        <div class="col-md-4">
                            <label class="small fw-bold text-muted mb-1">Jam Selesai</label>
                            <input type="time" name="jam_selesai" class="form-control bg-light border-0" value="11:00" required>
                        </div>

                        <?php if (in_array($level, ['Superadmin', 'kabupaten'])): ?>
                            <div class="col-md-12">
                                <label class="small fw-bold text-muted mb-1">Cakupan Penyelenggara</label>
                                <select name="id_opd_penyelenggara" class="form-select bg-light border-0">
                                    <option value="">-- Tingkat Kabupaten / Semua OPD --</option>
                                    <?php foreach ($list_opd as $o): ?>
                                        <option value="<?= $o['id_opd'] ?>"><?= esc($o['nama_opd']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="col-md-12">
                            <label class="small fw-bold text-muted mb-1">Deskripsi / Catatan Kegiatan (Opsional)</label>
                            <textarea name="deskripsi" class="form-control bg-light border-0" rows="2" placeholder="Contoh: Wajib diikuti seluruh ASN dengan pakaian olahraga."></textarea>
                        </div>

                        <!-- LOKASI & PETA -->
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="small fw-bold text-muted mb-0"><i class="fas fa-map-marked-alt text-danger me-1"></i> Titik Lokasi Kegiatan (Klik pada Peta atau Gunakan GPS)</label>
                                <button type="button" class="btn btn-outline-primary btn-xs py-0 px-2 small rounded-pill" onclick="useMyGps('tambah')">
                                    <i class="fas fa-crosshairs me-1"></i>Lokasi Saya
                                </button>
                            </div>
                            <div id="mapTambah" class="map-picker-box mb-2"></div>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <input type="text" name="nama_lokasi" id="tambah_nama_lokasi" class="form-control form-control-sm bg-light border-0" placeholder="Nama Lokasi (misal: Sport Center / Pantai Bahari)">
                                </div>
                                <div class="col-md-2">
                                    <input type="text" name="latitude" id="tambah_lat" class="form-control form-control-sm bg-light border-0" value="-3.431600" placeholder="Latitude">
                                </div>
                                <div class="col-md-2">
                                    <input type="text" name="longitude" id="tambah_lng" class="form-control form-control-sm bg-light border-0" value="119.344600" placeholder="Longitude">
                                </div>
                                <div class="col-md-2">
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="radius" class="form-control bg-light border-0" value="300" min="50">
                                        <span class="input-group-text border-0 bg-light">m</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- PANEL SETTING CERDAS -->
                        <div class="col-12">
                            <label class="small fw-bold text-muted mb-2"><i class="fas fa-sliders-h text-primary me-1"></i> Pengaturan Aturan Absensi</label>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <div class="setting-switch-card d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-bold small">Wajib Foto Ber-Watermark</div>
                                            <div class="text-muted" style="font-size: 0.7rem;">Kompres otomatis (~80KB) + stamp lokasi & koordinat</div>
                                        </div>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" name="wajib_foto" value="1" checked>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="setting-switch-card d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-bold small">Kunci Radius Lokasi GPS</div>
                                            <div class="text-muted" style="font-size: 0.7rem;">Nonaktifkan jika area bebas (tetap catat koordinat)</div>
                                        </div>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" name="wajib_radius" value="1">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="setting-switch-card d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-bold small">Anti-Titip Absen (1 HP 1 Org)</div>
                                            <div class="text-muted" style="font-size: 0.7rem;">Cegah 1 HP digunakan absen banyak pegawai</div>
                                        </div>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" name="lock_device" value="1" checked>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="setting-switch-card d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-bold small">Izinkan Input Manual Non-DB</div>
                                            <div class="text-muted" style="font-size: 0.7rem;">Jika NIP tidak ada di database, bisa ketik Nama/OPD</div>
                                        </div>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" name="izinkan_manual" value="1" checked>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="setting-switch-card d-flex justify-content-between align-items-center border-info bg-info bg-opacity-10">
                                        <div>
                                            <div class="fw-bold small text-primary"><i class="fas fa-sync-alt me-1"></i>Catat sebagai Hadir (Apel) di Presensi Harian</div>
                                            <div class="text-muted" style="font-size: 0.7rem;">Jika aktif, peserta otomatis dianggap Hadir Pagi dengan predikat <b>Hadir (Apel)</b> pada tanggal kegiatan</div>
                                        </div>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" name="sinkron_presensi" value="1">
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" name="status_aktif" value="1">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-2">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-5 fw-bold shadow-sm">
                        <i class="fas fa-paper-plane me-2"></i>Terbitkan & Buat Link Absen
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT SETTING KEGIATAN -->
<div class="modal fade" id="modalEditKegiatan" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form id="formEditKegiatan" method="POST">
                <?= csrf_field() ?>
                <div class="modal-header border-0 pb-2">
                    <h5 class="fw-bold mb-0 text-warning"><i class="fas fa-cog me-2"></i>Pengaturan Kegiatan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body px-4 pt-2">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="small fw-bold text-muted mb-1">Nama Kegiatan</label>
                            <input type="text" name="nama_kegiatan" id="edit_nama" class="form-control bg-light border-0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="small fw-bold text-muted mb-1">Kategori</label>
                            <select name="kategori" id="edit_kategori" class="form-select bg-light border-0">
                                <option value="Car Free Day">Car Free Day (CFD)</option>
                                <option value="Kegiatan Hari Libur">Kegiatan Hari Libur</option>
                                <option value="Kerja Bakti / Gotong Royong">Kerja Bakti / Gotong Royong</option>
                                <option value="Jalan Santai / Olahraga">Jalan Santai / Olahraga</option>
                                <option value="Upacara / Peringatan">Upacara / Hari Besar</option>
                                <option value="Rapat / Acara Khusus">Rapat / Acara Khusus</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="small fw-bold text-muted mb-1">Tanggal</label>
                            <input type="date" name="tanggal" id="edit_tanggal" class="form-control bg-light border-0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="small fw-bold text-muted mb-1">Jam Mulai</label>
                            <input type="time" name="jam_mulai" id="edit_mulai" class="form-control bg-light border-0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="small fw-bold text-muted mb-1">Jam Selesai</label>
                            <input type="time" name="jam_selesai" id="edit_selesai" class="form-control bg-light border-0" required>
                        </div>

                        <?php if (in_array($level, ['Superadmin', 'kabupaten'])): ?>
                            <div class="col-md-12">
                                <label class="small fw-bold text-muted mb-1">Cakupan Penyelenggara</label>
                                <select name="id_opd_penyelenggara" id="edit_opd" class="form-select bg-light border-0">
                                    <option value="">-- Tingkat Kabupaten / Semua OPD --</option>
                                    <?php foreach ($list_opd as $o): ?>
                                        <option value="<?= $o['id_opd'] ?>"><?= esc($o['nama_opd']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="col-md-12">
                            <label class="small fw-bold text-muted mb-1">Deskripsi Kegiatan</label>
                            <textarea name="deskripsi" id="edit_deskripsi" class="form-control bg-light border-0" rows="2"></textarea>
                        </div>

                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="small fw-bold text-muted mb-0"><i class="fas fa-map-marked-alt text-danger me-1"></i> Titik Lokasi Kegiatan</label>
                                <button type="button" class="btn btn-outline-primary btn-xs py-0 px-2 small rounded-pill" onclick="useMyGps('edit')">
                                    <i class="fas fa-crosshairs me-1"></i>Lokasi Saya
                                </button>
                            </div>
                            <div id="mapEdit" class="map-picker-box mb-2"></div>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <input type="text" name="nama_lokasi" id="edit_nama_lokasi" class="form-control form-control-sm bg-light border-0" placeholder="Nama Lokasi">
                                </div>
                                <div class="col-md-2">
                                    <input type="text" name="latitude" id="edit_lat" class="form-control form-control-sm bg-light border-0" placeholder="Latitude">
                                </div>
                                <div class="col-md-2">
                                    <input type="text" name="longitude" id="edit_lng" class="form-control form-control-sm bg-light border-0" placeholder="Longitude">
                                </div>
                                <div class="col-md-2">
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="radius" id="edit_radius" class="form-control bg-light border-0" min="50">
                                        <span class="input-group-text border-0 bg-light">m</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="small fw-bold text-muted mb-2">Pengaturan Aturan Absensi</label>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <div class="setting-switch-card d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-bold small">Status Link Absen Aktif</div>
                                            <div class="text-muted" style="font-size: 0.7rem;">Buka / tutup formulir absensi online</div>
                                        </div>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" name="status_aktif" id="edit_status_aktif" value="1">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="setting-switch-card d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-bold small">Wajib Foto Ber-Watermark</div>
                                            <div class="text-muted" style="font-size: 0.7rem;">Kompres otomatis + stamp koordinat</div>
                                        </div>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" name="wajib_foto" id="edit_wajib_foto" value="1">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="setting-switch-card d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-bold small">Kunci Radius Lokasi GPS</div>
                                            <div class="text-muted" style="font-size: 0.7rem;">Batasi jarak absen peserta dari titik pusat</div>
                                        </div>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" name="wajib_radius" id="edit_wajib_radius" value="1">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="setting-switch-card d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-bold small">Anti-Titip Absen (1 HP 1 Org)</div>
                                            <div class="text-muted" style="font-size: 0.7rem;">Kunci perangkat agar tidak menitip absen</div>
                                        </div>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" name="lock_device" id="edit_lock_device" value="1">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="setting-switch-card d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-bold small">Izinkan Input Manual Jika NIP Tidak Terdaftar</div>
                                            <div class="text-muted" style="font-size: 0.7rem;">Peserta baru / PTT tetap bisa mengetik Nama dan memilih OPD</div>
                                        </div>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" name="izinkan_manual" id="edit_izinkan_manual" value="1">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="setting-switch-card d-flex justify-content-between align-items-center border-info bg-info bg-opacity-10">
                                        <div>
                                            <div class="fw-bold small text-primary"><i class="fas fa-sync-alt me-1"></i>Catat Hadir (Apel) di Presensi</div>
                                            <div class="text-muted" style="font-size: 0.7rem;">Otomatis dianggap Hadir Pagi (Apel) di rekap presensi</div>
                                        </div>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" name="sinkron_presensi" id="edit_sinkron_presensi" value="1">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-2">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning text-dark rounded-pill px-5 fw-bold shadow-sm">Simpan Pengaturan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL QR CODE -->
<div class="modal fade" id="modalQrCode" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4 text-center p-4">
            <h6 class="fw-bold text-primary mb-1" id="qrTitle">QR Code Absen</h6>
            <p class="small text-muted mb-3">Scan QR ini untuk langsung membuka formulir absensi</p>
            <div id="qrcodeContainer" class="d-flex justify-content-center p-3 bg-white border rounded-3 mb-3"></div>
            <div class="small text-break text-muted mb-3" id="qrLinkText" style="font-size: 0.72rem;"></div>
            <div class="d-grid gap-2">
                <button type="button" class="btn btn-primary btn-sm rounded-pill fw-bold" onclick="downloadQrImage()">
                    <i class="fas fa-download me-1"></i> Unduh Gambar QR
                </button>
                <button type="button" class="btn btn-light btn-sm rounded-pill" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<script>
    let mapTambah = null, markerTambah = null;
    let mapEdit = null, markerEdit = null;

    function initMapTambah() {
        setTimeout(() => {
            const lat = parseFloat(document.getElementById('tambah_lat').value) || -3.4316;
            const lng = parseFloat(document.getElementById('tambah_lng').value) || 119.3446;

            if (!mapTambah) {
                mapTambah = L.map('mapTambah').setView([lat, lng], 15);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap'
                }).addTo(mapTambah);
                markerTambah = L.marker([lat, lng], { draggable: true }).addTo(mapTambah);

                mapTambah.on('click', function(e) {
                    updateCoords('tambah', e.latlng.lat, e.latlng.lng);
                });
                markerTambah.on('dragend', function() {
                    const pos = markerTambah.getLatLng();
                    updateCoords('tambah', pos.lat, pos.lng);
                });
            } else {
                mapTambah.invalidateSize();
            }
        }, 350);
    }

    function updateCoords(mode, lat, lng) {
        const latFixed = lat.toFixed(6);
        const lngFixed = lng.toFixed(6);
        document.getElementById(mode + '_lat').value = latFixed;
        document.getElementById(mode + '_lng').value = lngFixed;

        if (mode === 'tambah' && markerTambah) {
            markerTambah.setLatLng([lat, lng]);
            mapTambah.panTo([lat, lng]);
        } else if (mode === 'edit' && markerEdit) {
            markerEdit.setLatLng([lat, lng]);
            mapEdit.panTo([lat, lng]);
        }

        // Reverse geocode otomatis jika nama lokasi kosong atau saat klik peta
        fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${latFixed}&lon=${lngFixed}`)
            .then(r => r.json())
            .then(d => {
                if (d && d.display_name) {
                    const shortName = d.display_name.split(',').slice(0, 3).join(',').trim();
                    const locInput = document.getElementById(mode + '_nama_lokasi');
                    if (locInput) locInput.value = shortName;
                }
            }).catch(() => {});
    }

    function useMyGps(mode) {
        if (!navigator.geolocation) {
            Swal.fire('Info', 'Browser tidak mendukung GPS.', 'info');
            return;
        }
        navigator.geolocation.getCurrentPosition(pos => {
            updateCoords(mode, pos.coords.latitude, pos.coords.longitude);
        }, () => {
            Swal.fire('Gagal', 'Tidak dapat mengambil posisi GPS Anda saat ini.', 'warning');
        }, { enableHighAccuracy: true });
    }

    function openEditKegiatan(k) {
        document.getElementById('formEditKegiatan').action = '<?= base_url('kegiatan/update/') ?>' + k.id_kegiatan;
        document.getElementById('edit_nama').value = k.nama_kegiatan || '';
        document.getElementById('edit_kategori').value = k.kategori || 'Kegiatan Hari Libur';
        document.getElementById('edit_tanggal').value = k.tanggal || '';
        document.getElementById('edit_mulai').value = (k.jam_mulai || '06:00').substring(0, 5);
        document.getElementById('edit_selesai').value = (k.jam_selesai || '12:00').substring(0, 5);
        document.getElementById('edit_deskripsi').value = k.deskripsi || '';
        document.getElementById('edit_nama_lokasi').value = k.nama_lokasi || '';
        document.getElementById('edit_lat').value = k.latitude || '-3.431600';
        document.getElementById('edit_lng').value = k.longitude || '119.344600';
        document.getElementById('edit_radius').value = k.radius || 300;

        const opdSel = document.getElementById('edit_opd');
        if (opdSel) opdSel.value = k.id_opd_penyelenggara || '';

        document.getElementById('edit_status_aktif').checked = (parseInt(k.status_aktif) === 1);
        document.getElementById('edit_wajib_foto').checked = (parseInt(k.wajib_foto) === 1);
        document.getElementById('edit_wajib_radius').checked = (parseInt(k.wajib_radius) === 1);
        document.getElementById('edit_lock_device').checked = (parseInt(k.lock_device) === 1);
        document.getElementById('edit_izinkan_manual').checked = (parseInt(k.izinkan_manual) === 1);
        document.getElementById('edit_sinkron_presensi').checked = (parseInt(k.sinkron_presensi) === 1);

        const modalEl = document.getElementById('modalEditKegiatan');
        const modal = new bootstrap.Modal(modalEl);
        modal.show();

        setTimeout(() => {
            const lat = parseFloat(k.latitude) || -3.4316;
            const lng = parseFloat(k.longitude) || 119.3446;
            if (!mapEdit) {
                mapEdit = L.map('mapEdit').setView([lat, lng], 15);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap'
                }).addTo(mapEdit);
                markerEdit = L.marker([lat, lng], { draggable: true }).addTo(mapEdit);
                mapEdit.on('click', function(e) {
                    updateCoords('edit', e.latlng.lat, e.latlng.lng);
                });
                markerEdit.on('dragend', function() {
                    const pos = markerEdit.getLatLng();
                    updateCoords('edit', pos.lat, pos.lng);
                });
            } else {
                mapEdit.invalidateSize();
                mapEdit.setView([lat, lng], 15);
                markerEdit.setLatLng([lat, lng]);
            }
        }, 350);
    }

    function copyLinkText(url) {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(url);
        } else {
            const temp = document.createElement('input');
            temp.value = url;
            document.body.appendChild(temp);
            temp.select();
            document.execCommand('copy');
            document.body.removeChild(temp);
        }
        Swal.fire({
            icon: 'success',
            title: 'Link Absen Disalin!',
            text: url,
            timer: 2000,
            showConfirmButton: false
        });
    }

    function shareWa(url, nama) {
        const text = `Yth. Bapak/Ibu ASN Pemkab Polewali Mandar,\n\nSilakan mengisi daftar hadir kegiatan *${nama}* melalui tautan absen resmi berikut:\n👉 ${url}\n\nMohon aktifkan GPS lokasi saat mengisi absen. Terima kasih.`;
        window.open('https://wa.me/?text=' + encodeURIComponent(text), '_blank');
    }

    function showQrModal(url, nama) {
        document.getElementById('qrTitle').textContent = nama;
        document.getElementById('qrLinkText').textContent = url;
        const container = document.getElementById('qrcodeContainer');
        container.innerHTML = '';
        new QRCode(container, {
            text: url,
            width: 210,
            height: 210,
            colorDark: '#0f172a',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.H
        });
        new bootstrap.Modal(document.getElementById('modalQrCode')).show();
    }

    function downloadQrImage() {
        const canvas = document.querySelector('#qrcodeContainer canvas');
        const img = document.querySelector('#qrcodeContainer img');
        const src = canvas ? canvas.toDataURL('image/png') : (img ? img.src : null);
        if (!src) return;
        const a = document.createElement('a');
        a.href = src;
        a.download = 'QR_Absen_Kegiatan.png';
        a.click();
    }

    function toggleStatusKegiatan(id, checkbox) {
        fetch('<?= base_url('kegiatan/toggle_status/') ?>' + id, { method: 'POST' })
            .then(r => r.json())
            .then(res => {
                if (res.status === 'success') {
                    const lbl = document.getElementById('status-label-' + id);
                    if (res.status_aktif == 1) {
                        lbl.textContent = 'DIBUKA';
                        lbl.className = 'small fw-bold text-success';
                    } else {
                        lbl.textContent = 'DITUTUP';
                        lbl.className = 'small fw-bold text-danger';
                    }
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: res.message,
                        showConfirmButton: false,
                        timer: 2000
                    });
                } else {
                    checkbox.checked = !checkbox.checked;
                    Swal.fire('Gagal', res.message || 'Tidak dapat mengubah status', 'error');
                }
            }).catch(() => {
                checkbox.checked = !checkbox.checked;
            });
    }

    function confirmSyncPresensi(url, nama, total) {
        Swal.fire({
            title: 'Sinkron ke Presensi (Hadir Apel)?',
            html: `Sebanyak <b>${total} peserta</b> pada kegiatan <b>${nama}</b> akan langsung tercatat di Presensi Harian (Sesi Pagi) dengan predikat <b>Hadir (Apel)</b>, dan absen berikutnya akan sinkron otomatis.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#6366f1',
            confirmButtonText: '<i class="fas fa-sync-alt me-1"></i> Ya, Sinkronkan Sekarang',
            cancelButtonText: 'Batal'
        }).then(res => {
            if (res.isConfirmed) {
                Swal.fire({
                    title: 'Menyinkronkan Data...',
                    text: 'Mohon tunggu sebentar',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });
                window.location.href = url;
            }
        });
    }

    function confirmDeleteKegiatan(url, nama) {
        Swal.fire({
            title: 'Hapus Kegiatan Ini?',
            html: `Kegiatan <b>${nama}</b> beserta seluruh data kehadiran & foto peserta akan dihapus permanen.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then(res => {
            if (res.isConfirmed) {
                window.location.href = url;
            }
        });
    }
</script>

<?= $this->endSection() ?>
