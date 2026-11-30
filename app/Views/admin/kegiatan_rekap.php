<?= $this->extend('layout/main') ?>
<?= $this->section('content') ?>

<style>
    .foto-thumb {
        width: 58px;
        height: 58px;
        object-fit: cover;
        border-radius: 10px;
        cursor: pointer;
        border: 2px solid #e2e8f0;
        transition: transform 0.2s;
    }
    .foto-thumb:hover {
        transform: scale(1.08);
        border-color: #2563eb;
    }
    .print-header {
        display: none;
    }
    @media print {
        .sidebar, .no-print, #toggleSidebar, footer {
            display: none !important;
        }
        .main-content {
            margin-left: 0 !important;
            padding: 0 !important;
        }
        .print-header {
            display: block !important;
            text-align: center;
            margin-bottom: 18px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }
        .card {
            box-shadow: none !important;
            border: none !important;
        }
        .foto-thumb {
            width: 45px;
            height: 45px;
        }
    }
</style>

<?php $absenLink = base_url('kegiatanweb/absen/' . $kegiatan['kode_unik']); ?>

<div class="container-fluid px-0">
    <!-- KOP CETAK KHUSUS PRINT -->
    <div class="print-header">
        <h5 class="fw-bold mb-1">PEMERINTAH KABUPATEN POLEWALI MANDAR</h5>
        <h6 class="fw-bold mb-1">DAFTAR HADIR KEGIATAN: <?= esc(strtoupper($kegiatan['nama_kegiatan'])) ?></h6>
        <div class="small">
            Hari/Tanggal: <?= date('d M Y', strtotime($kegiatan['tanggal'])) ?> |
            Waktu: <?= substr($kegiatan['jam_mulai'], 0, 5) ?> - <?= substr($kegiatan['jam_selesai'], 0, 5) ?> WITA
            <?= !empty($kegiatan['nama_lokasi']) ? ' | Lokasi: ' . esc($kegiatan['nama_lokasi']) : '' ?>
        </div>
    </div>

    <!-- HEADER CARD -->
    <div class="card shadow-sm border-0 rounded-4 mb-3 no-print">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-info text-dark"><?= esc($kegiatan['kategori']) ?></span>
                    <span class="badge <?= $kegiatan['status_aktif'] ? 'bg-success' : 'bg-danger' ?>">
                        <?= $kegiatan['status_aktif'] ? 'Link Dibuka' : 'Link Ditutup' ?>
                    </span>
                </div>
                <h5 class="fw-bold mb-0 mt-1"><?= esc($kegiatan['nama_kegiatan']) ?></h5>
                <div class="text-muted small mt-1">
                    <i class="far fa-calendar-alt me-1"></i><?= date('d M Y', strtotime($kegiatan['tanggal'])) ?>
                    &nbsp;|&nbsp; <i class="far fa-clock me-1"></i><?= substr($kegiatan['jam_mulai'], 0, 5) ?> - <?= substr($kegiatan['jam_selesai'], 0, 5) ?> WITA
                    <?= !empty($kegiatan['nama_lokasi']) ? '&nbsp;|&nbsp; <i class="fas fa-map-marker-alt text-danger me-1"></i>' . esc($kegiatan['nama_lokasi']) : '' ?>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?php if (in_array($level, ['Superadmin', 'kabupaten']) || (int)$kegiatan['id_opd_penyelenggara'] === (int)$id_opd_admin): ?>
                    <a href="<?= base_url('kegiatan/sinkron_ke_presensi/' . $kegiatan['id_kegiatan']) ?>"
                       onclick="return confirm('Sinkronkan seluruh peserta yang sudah absen ke Presensi Harian dengan predikat Hadir (Apel)?')"
                       class="btn btn-warning text-dark fw-bold btn-sm rounded-pill px-3 shadow-sm"
                       title="Catat seluruh peserta kegiatan ini ke Presensi Harian sebagai Hadir (Apel)">
                        <i class="fas fa-sync-alt me-1"></i> Sinkron ke Presensi (Hadir Apel)
                    </a>
                <?php endif; ?>
                <button type="button" onclick="copyLinkText('<?= esc($absenLink) ?>')" class="btn btn-dark btn-sm rounded-pill px-3">
                    <i class="fas fa-link me-1"></i> Salin Link
                </button>
                <a href="<?= base_url('kegiatan/export_excel/' . $kegiatan['id_kegiatan'] . (!empty($filter_opd) ? '?id_opd=' . $filter_opd : '')) ?>" class="btn btn-success btn-sm rounded-pill px-3">
                    <i class="fas fa-file-excel me-1"></i> Export Excel
                </a>
                <button type="button" onclick="window.print()" class="btn btn-primary btn-sm rounded-pill px-3">
                    <i class="fas fa-print me-1"></i> Cetak / PDF
                </button>
                <a href="<?= base_url('kegiatan') ?>" class="btn btn-secondary btn-sm rounded-pill px-3">
                    <i class="fas fa-arrow-left me-1"></i> Kembali
                </a>
            </div>
        </div>

        <div class="card-body">
            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success alert-dismissible fade show rounded-3 mb-3">
                    <i class="fas fa-check-circle me-2"></i><?= esc(session()->getFlashdata('success')) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- STAT ROW -->
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <div class="p-3 rounded-3 bg-primary bg-opacity-10 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-primary fw-bold">Total Peserta Hadir</div>
                            <h3 class="fw-bold mb-0 text-dark"><?= count($peserta) ?> Orang</h3>
                        </div>
                        <i class="fas fa-user-check fs-2 text-primary opacity-50"></i>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 rounded-3 bg-success bg-opacity-10 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-success fw-bold">Jumlah OPD Terwakili</div>
                            <h3 class="fw-bold mb-0 text-dark"><?= count($rekap_opd) ?> OPD</h3>
                        </div>
                        <i class="fas fa-building fs-2 text-success opacity-50"></i>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 rounded-3 bg-info bg-opacity-10 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-info fw-bold">Efisiensi Foto Terkompresi</div>
                            <h5 class="fw-bold mb-0 text-dark">
                                <?= $total_foto ?> Foto
                                <span class="small text-muted fw-normal">(<?= $total_foto > 0 ? round($total_kb / $total_foto) : 0 ?> KB/foto)</span>
                            </h5>
                        </div>
                        <i class="fas fa-compress-arrows-alt fs-2 text-info opacity-50"></i>
                    </div>
                </div>
            </div>

            <!-- FILTER FORM -->
            <form action="" method="GET" class="row g-2 align-items-center mb-3">
                <?php if (in_array($level, ['Superadmin', 'kabupaten']) || (int)$kegiatan['id_opd_penyelenggara'] === (int)$id_opd_admin): ?>
                    <div class="col-md-4">
                        <select name="id_opd" class="form-select form-select-sm bg-light border-0" onchange="this.form.submit()">
                            <option value="">-- Semua OPD / Unit Kerja --</option>
                            <?php foreach ($list_opd as $o): ?>
                                <option value="<?= $o['id_opd'] ?>" <?= ($filter_opd == $o['id_opd']) ? 'selected' : '' ?>>
                                    <?= esc($o['nama_opd']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="col-md-3">
                    <select name="filter_sync" class="form-select form-select-sm bg-light border-0" onchange="this.form.submit()">
                        <option value="">-- Semua Status Presensi (<?= (int)($count_synced + $count_pending + $count_unmatched) ?>) --</option>
                        <option value="bermasalah" <?= (($filter_sync ?? '') === 'bermasalah') ? 'selected' : '' ?>>
                            ⚠️ Belum Sinkron / NIP Salah (<?= (int)($count_pending + $count_unmatched) ?>)
                        </option>
                        <option value="synced" <?= (($filter_sync ?? '') === 'synced') ? 'selected' : '' ?>>
                            ✅ Sudah Masuk Presensi (<?= (int)$count_synced ?>)
                        </option>
                    </select>
                </div>
                <div class="col-md-5">
                    <div class="input-group input-group-sm">
                        <input type="text" name="q" value="<?= esc($search) ?>" class="form-control bg-light border-0" placeholder="Cari Nama, NIP, atau OPD...">
                        <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                        <?php if (!empty($search) || !empty($filter_opd) || !empty($filter_sync)): ?>
                            <a href="<?= base_url('kegiatan/rekap/' . $kegiatan['id_kegiatan']) ?>" class="btn btn-outline-secondary">Reset</a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>

            <?php if (($count_unmatched ?? 0) > 0): ?>
                <div class="alert alert-warning border-warning rounded-3 py-2 px-3 small mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <i class="fas fa-exclamation-triangle me-1 text-danger"></i>
                        Ditemukan <b><?= (int)$count_unmatched ?> peserta</b> yang NIP-nya tidak ditemukan di database Pegawai (kemungkinan salah ketik digit NIP/input manual) sehingga belum masuk ke Presensi Harian.
                    </div>
                    <a href="<?= base_url('kegiatan/rekap/' . $kegiatan['id_kegiatan'] . '?filter_sync=bermasalah') ?>" class="btn btn-warning btn-sm rounded-pill px-3 fw-bold">
                        Lihat <?= (int)($count_unmatched + $count_pending) ?> Data Belum Sinkron
                    </a>
                </div>
            <?php endif; ?>

            <!-- REKAP PER OPD CHIPS -->
            <?php if (!empty($rekap_opd)): ?>
                <div class="d-flex flex-wrap gap-1">
                    <?php foreach ($rekap_opd as $ro): ?>
                        <span class="badge bg-light text-dark border px-2 py-1" style="font-size: 0.72rem;">
                            <?= esc($ro['nama_opd']) ?>: <strong class="text-primary"><?= (int)$ro['jumlah'] ?></strong>
                        </span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- TABLE DAFTAR HADIR -->
    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle">
                    <thead class="bg-light text-center">
                        <tr>
                            <th width="4%">No</th>
                            <th>Nama & NIP</th>
                            <th>OPD / Unit Kerja</th>
                            <th width="13%">Jam Absen</th>
                            <th>Lokasi & Titik Koordinat</th>
                            <th width="10%">Foto Bukti</th>
                            <th width="6%" class="no-print">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($peserta)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    Belum ada peserta yang mengisi daftar hadir untuk kegiatan ini.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($peserta as $p): ?>
                                <tr>
                                    <td class="text-center fw-bold"><?= $no++ ?></td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= esc($p['nama_lengkap']) ?></div>
                                        <div class="small text-muted font-monospace">NIP: <?= esc($p['nip']) ?></div>
                                        <?php if (!empty($p['jabatan'])): ?>
                                            <div class="text-muted" style="font-size: 0.72rem;"><?= esc($p['jabatan']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="small fw-semibold text-dark"><?= esc($p['nama_opd']) ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success bg-opacity-10 text-success px-2 py-1 fw-bold">
                                            <i class="far fa-clock me-1"></i><?= date('H:i:s', strtotime($p['jam_absen'])) ?>
                                        </span>
                                        <div class="text-muted mt-1" style="font-size: 0.7rem;"><?= date('d/m/Y', strtotime($p['jam_absen'])) ?></div>
                                        <div class="mt-1 no-print">
                                            <?php if (($p['sync_status'] ?? '') === 'synced'): ?>
                                                <span class="badge bg-primary bg-opacity-10 text-primary" style="font-size: 0.65rem;">
                                                    <i class="fas fa-check-double me-1"></i>Presensi: Apel
                                                </span>
                                            <?php elseif (($p['sync_status'] ?? '') === 'unmatched'): ?>
                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25" style="font-size: 0.65rem;" title="NIP tidak cocok dengan database Pegawai">
                                                    <i class="fas fa-exclamation-circle me-1"></i>NIP Tidak Ada di DB
                                                </span>
                                                <div class="mt-1">
                                                    <button type="button"
                                                        onclick="openTautkanModal(<?= (int)$p['id_absensi'] ?>, '<?= esc(addslashes($p['nama_lengkap'])) ?>', '<?= esc($p['nip']) ?>', '<?= esc(addslashes($p['nama_opd'])) ?>')"
                                                        class="btn btn-warning btn-xs py-0 px-2 rounded-pill fw-bold" style="font-size: 0.65rem;">
                                                        <i class="fas fa-link me-1"></i>Tautkan Pegawai
                                                    </button>
                                                </div>
                                            <?php else: ?>
                                                <span class="badge bg-warning bg-opacity-25 text-dark" style="font-size: 0.65rem;">
                                                    <i class="fas fa-clock me-1"></i>Belum Sinkron
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="small text-dark fw-semibold"><?= esc($p['alamat_lokasi'] ?: '-') ?></div>
                                        <?php if (!empty($p['latitude']) && !empty($p['longitude'])): ?>
                                            <div class="small mt-1">
                                                <a href="https://maps.google.com/?q=<?= esc($p['latitude']) ?>,<?= esc($p['longitude']) ?>" target="_blank" class="text-decoration-none text-primary font-monospace" style="font-size: 0.72rem;">
                                                    <i class="fas fa-map-marker-alt text-danger me-1"></i><?= esc($p['latitude']) ?>, <?= esc($p['longitude']) ?>
                                                </a>
                                                <?php if ($p['jarak_meter'] !== null): ?>
                                                    <span class="badge bg-light text-muted border ms-1" style="font-size: 0.65rem;">Jarak: <?= (int)$p['jarak_meter'] ?>m</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if (!empty($p['foto_path'])): ?>
                                            <img src="<?= base_url($p['foto_path']) ?>"
                                                 class="foto-thumb"
                                                 loading="lazy"
                                                 alt="Foto"
                                                 onclick="showFotoModal('<?= base_url($p['foto_path']) ?>', '<?= esc(addslashes($p['nama_lengkap'])) ?>', '<?= esc($p['nip']) ?>', '<?= esc(addslashes($p['alamat_lokasi'])) ?>', '<?= (int)$p['foto_size_kb'] ?> KB')">
                                            <div class="text-muted mt-1 no-print" style="font-size: 0.65rem;"><?= (int)$p['foto_size_kb'] ?> KB</div>
                                        <?php else: ?>
                                            <span class="text-muted small">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center no-print">
                                        <div class="d-flex justify-content-center gap-1">
                                            <button type="button"
                                                onclick="openTautkanModal(<?= (int)$p['id_absensi'] ?>, '<?= esc(addslashes($p['nama_lengkap'])) ?>', '<?= esc($p['nip']) ?>', '<?= esc(addslashes($p['nama_opd'])) ?>')"
                                                class="btn btn-outline-primary btn-sm rounded-circle" title="Koreksi NIP / Tautkan Pegawai">
                                                <i class="fas fa-user-edit"></i>
                                            </button>
                                            <a href="<?= base_url('kegiatan/hapus_absen/' . $p['id_absensi']) ?>"
                                               onclick="return confirm('Hapus kehadiran atas nama <?= esc(addslashes($p['nama_lengkap'])) ?>?')"
                                               class="btn btn-outline-danger btn-sm rounded-circle" title="Hapus Data">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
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

<!-- MODAL LIGHTBOX FOTO -->
<div class="modal fade" id="modalFotoZoom" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 bg-dark text-white py-2 px-3">
                <h6 class="modal-title fw-bold mb-0" id="zoomNama">Foto Kehadiran</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0 bg-black text-center">
                <img id="zoomImg" src="" class="img-fluid w-100" style="max-height: 75vh; object-fit: contain;">
            </div>
            <div class="modal-footer border-0 bg-light py-2 px-3 d-flex justify-content-between small">
                <span id="zoomMeta" class="text-muted"></span>
                <span id="zoomSize" class="badge bg-success"></span>
            </div>
        </div>
    </div>
</div>

<!-- MODAL KOREKSI NIP / TAUTKAN PEGAWAI DB -->
<div class="modal fade" id="modalTautkanPegawai" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-1">
                <h6 class="fw-bold mb-0"><i class="fas fa-user-edit text-primary me-2"></i>Koreksi NIP / Tautkan Pegawai</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-2">
                <div class="alert alert-light border small mb-3">
                    <div class="fw-bold text-dark" id="tautInfoNama">-</div>
                    <div class="font-monospace text-danger" id="tautInfoNip">-</div>
                    <div class="text-muted" id="tautInfoOpd">-</div>
                </div>

                <!-- TAB SWITCHER -->
                <ul class="nav nav-pills nav-fill mb-3 bg-light p-1 rounded-pill" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active rounded-pill py-1 small fw-bold" data-bs-toggle="pill" data-bs-target="#tabCariDb" type="button">
                            <i class="fas fa-search me-1"></i>Pilih dari Database
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link rounded-pill py-1 small fw-bold" data-bs-toggle="pill" data-bs-target="#tabEditManual" type="button">
                            <i class="fas fa-keyboard me-1"></i>Edit Angka NIP
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- TAB 1: CARI & TAUTKAN PEGAWAI DB -->
                    <div class="tab-pane fade show active" id="tabCariDb">
                        <form action="<?= base_url('kegiatan/tautkan_pegawai') ?>" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_absensi" id="taut_id_absensi">
                            <input type="hidden" name="id_pegawai" id="taut_id_pegawai" required>

                            <label class="small fw-bold text-muted mb-1">Cari Nama / NIP Asli di Database:</label>
                            <input type="text" id="tautSearchInput" class="form-control bg-light border-0 mb-2" placeholder="Ketik minimal 2 huruf nama pegawai..." autocomplete="off">

                            <div id="tautSearchResults" class="list-group small mb-2" style="max-height: 200px; overflow-y: auto;"></div>
                            <div id="tautSelectedPreview" class="alert alert-success py-2 px-3 small mb-3" style="display:none;"></div>

                            <div class="d-flex justify-content-end gap-2">
                                <button type="button" class="btn btn-light btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" id="btnSimpanTautan" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold" disabled>Simpan & Sinkronkan</button>
                            </div>
                        </form>
                    </div>

                    <!-- TAB 2: EDIT ANGKA NIP LANGSUNG -->
                    <div class="tab-pane fade" id="tabEditManual">
                        <form action="<?= base_url('kegiatan/koreksi_nip') ?>" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_absensi" id="edit_nip_id_absensi">

                            <div class="mb-2">
                                <label class="small fw-bold text-muted mb-1">Koreksi Angka NIP:</label>
                                <input type="text" name="nip_baru" id="editNipManualInput" class="form-control font-monospace fw-bold bg-light border-0" required>
                                <div class="small mt-1" id="editNipDigitHint"></div>
                            </div>
                            <div class="mb-3">
                                <label class="small fw-bold text-muted mb-1">Nama Lengkap:</label>
                                <input type="text" name="nama_baru" id="editNamaManualInput" class="form-control bg-light border-0" required>
                            </div>
                            <div class="alert alert-info py-2 small mb-3">
                                <i class="fas fa-magic me-1"></i> Jika angka NIP hasil koreksi cocok dengan database Pegawai, sistem akan otomatis menautkan & menyinkronkannya ke Presensi!
                            </div>

                            <div class="d-flex justify-content-end gap-2">
                                <button type="button" class="btn btn-light btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-warning text-dark btn-sm rounded-pill px-4 fw-bold">Simpan Koreksi NIP</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function showFotoModal(src, nama, nip, lokasi, sizeKb) {
        document.getElementById('zoomImg').src = src;
        document.getElementById('zoomNama').textContent = nama + ' (' + nip + ')';
        document.getElementById('zoomMeta').textContent = lokasi;
        document.getElementById('zoomSize').textContent = 'Ukuran Terkompresi: ' + sizeKb;
        new bootstrap.Modal(document.getElementById('modalFotoZoom')).show();
    }

    let tautTimer = null;
    function updateEditNipHint(val) {
        const clean = val.replace(/\D/g, '');
        const hint = document.getElementById('editNipDigitHint');
        if (!hint) return;
        if (clean.length === 18) {
            hint.innerHTML = `<span class="text-success fw-bold">✓ 18 digit (Sesuai panjang NIP standar)</span>`;
        } else if (clean.length > 18) {
            hint.innerHTML = `<span class="text-danger fw-bold">⚠️ Terbaca ${clean.length} digit (kelebihan ${clean.length - 18} angka)</span>`;
        } else {
            hint.innerHTML = `<span class="text-muted">Terbaca ${clean.length}/18 digit</span>`;
        }
    }

    document.getElementById('editNipManualInput').addEventListener('input', function() {
        updateEditNipHint(this.value);
    });

    function openTautkanModal(idAbsensi, nama, nip, opd) {
        document.getElementById('taut_id_absensi').value = idAbsensi;
        document.getElementById('edit_nip_id_absensi').value = idAbsensi;
        document.getElementById('taut_id_pegawai').value = '';
        document.getElementById('tautInfoNama').textContent = nama;
        document.getElementById('tautInfoNip').textContent = 'NIP Tercatat: ' + nip + ' (' + nip.replace(/\D/g, '').length + ' digit)';
        document.getElementById('tautInfoOpd').textContent = opd;
        document.getElementById('tautSelectedPreview').style.display = 'none';
        document.getElementById('btnSimpanTautan').disabled = true;

        document.getElementById('editNipManualInput').value = nip;
        document.getElementById('editNamaManualInput').value = nama;
        updateEditNipHint(nip);

        const baseName = nama.split(',')[0].trim();
        document.getElementById('tautSearchInput').value = baseName;
        new bootstrap.Modal(document.getElementById('modalTautkanPegawai')).show();
        searchPegawaiTaut(baseName);
    }

    document.getElementById('tautSearchInput').addEventListener('input', function() {
        clearTimeout(tautTimer);
        const val = this.value.trim();
        tautTimer = setTimeout(() => searchPegawaiTaut(val), 250);
    });

    function searchPegawaiTaut(q) {
        const resBox = document.getElementById('tautSearchResults');
        if (q.length < 2) {
            resBox.innerHTML = '';
            return;
        }
        resBox.innerHTML = '<div class="text-center py-2 text-muted small">Mencari...</div>';
        fetch('<?= base_url('kegiatan/cari_pegawai_ajax') ?>?q=' + encodeURIComponent(q))
            .then(r => r.json())
            .then(rows => {
                if (!rows || rows.length === 0) {
                    resBox.innerHTML = '<div class="text-center py-2 text-danger small">Pegawai tidak ditemukan.</div>';
                    return;
                }
                resBox.innerHTML = '';
                rows.forEach(p => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'list-group-item list-group-item-action py-2';
                    btn.innerHTML = `<div class="fw-bold text-dark">${p.nama_lengkap}</div><div class="text-muted font-monospace" style="font-size:11px;">NIP: ${p.nip} &bull; ${p.nama_opd || '-'}</div>`;
                    btn.onclick = () => {
                        document.getElementById('taut_id_pegawai').value = p.id_pegawai;
                        const prev = document.getElementById('tautSelectedPreview');
                        prev.innerHTML = `<b>Terpilih:</b> ${p.nama_lengkap} (${p.nip})<br><small>${p.nama_opd || '-'}</small>`;
                        prev.style.display = 'block';
                        document.getElementById('btnSimpanTautan').disabled = false;
                    };
                    resBox.appendChild(btn);
                });
            });
    }

    function copyLinkText(url) {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(url);
        }
        Swal.fire({
            icon: 'success',
            title: 'Link Absen Disalin!',
            text: url,
            timer: 1800,
            showConfirmButton: false
        });
    }
</script>

<?= $this->endSection() ?>
