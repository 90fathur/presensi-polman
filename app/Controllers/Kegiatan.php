<?php

namespace App\Controllers;

use App\Models\KegiatanModel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class Kegiatan extends BaseController
{
    protected $db;

    public function __construct()
    {
        date_default_timezone_set('Asia/Makassar');
        $this->db = \Config\Database::connect();
        KegiatanModel::ensureTables();
    }

    private function isAdminKabupaten(): bool
    {
        return in_array(session()->get('level'), ['Superadmin', 'kabupaten']);
    }

    /**
     * Halaman Utama Manajemen Absen Kegiatan Khusus / Hari Libur
     */
    public function index()
    {
        $level = session()->get('level');
        $id_opd = session()->get('id_opd');

        $builder = $this->db->table('kegiatan_khusus k')
            ->select('k.*, o.nama_opd as opd_penyelenggara, (SELECT COUNT(*) FROM kegiatan_absensi ka WHERE ka.id_kegiatan = k.id_kegiatan) as total_hadir')
            ->join('opd o', 'o.id_opd = k.id_opd_penyelenggara', 'left');

        // Jika bukan admin kabupaten/superadmin, tampilkan kegiatan umum (kabupaten) + kegiatan yang dibuat OPD-nya
        if (!$this->isAdminKabupaten()) {
            $builder->groupStart()
                ->where('k.id_opd_penyelenggara IS NULL', null, false)
                ->orWhere('k.id_opd_penyelenggara', 0)
                ->orWhere('k.id_opd_penyelenggara', $id_opd)
                ->groupEnd();
        }

        $list_kegiatan = $builder
            ->orderBy('k.tanggal', 'DESC')
            ->orderBy('k.id_kegiatan', 'DESC')
            ->get()
            ->getResultArray();

        $total_kegiatan = count($list_kegiatan);
        $aktif_hari_ini = 0;
        $total_peserta = 0;
        $today = date('Y-m-d');
        foreach ($list_kegiatan as $k) {
            if ($k['status_aktif'] == 1 && $k['tanggal'] == $today) {
                $aktif_hari_ini++;
            }
            $total_peserta += (int)($k['total_hadir'] ?? 0);
        }

        $list_opd = $this->db->table('opd')->orderBy('nama_opd', 'ASC')->get()->getResultArray();

        return view('admin/kegiatan_index', [
            'title'          => 'Absen Kegiatan & Hari Libur',
            'list_kegiatan'  => $list_kegiatan,
            'list_opd'       => $list_opd,
            'level'          => $level,
            'id_opd_admin'   => $id_opd,
            'total_kegiatan' => $total_kegiatan,
            'aktif_hari_ini' => $aktif_hari_ini,
            'total_peserta'  => $total_peserta,
        ]);
    }

    /**
     * Simpan Kegiatan Baru & Generate Link Absen
     */
    public function store()
    {
        $level = session()->get('level');
        if (!in_array($level, ['Superadmin', 'kabupaten', 'opd'])) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses untuk membuat kegiatan.');
        }

        $nama = trim((string)$this->request->getPost('nama_kegiatan'));
        $tanggal = $this->request->getPost('tanggal') ?: date('Y-m-d');

        if (empty($nama)) {
            return redirect()->back()->with('error', 'Nama kegiatan wajib diisi.');
        }

        $kode_unik = KegiatanModel::generateKodeUnik($nama, $tanggal);
        $id_opd_penyelenggara = $this->isAdminKabupaten()
            ? ($this->request->getPost('id_opd_penyelenggara') ?: null)
            : session()->get('id_opd');

        $data = [
            'kode_unik'            => $kode_unik,
            'nama_kegiatan'        => $nama,
            'kategori'             => $this->request->getPost('kategori') ?: 'Kegiatan Hari Libur',
            'deskripsi'            => $this->request->getPost('deskripsi'),
            'tanggal'              => $tanggal,
            'jam_mulai'            => $this->request->getPost('jam_mulai') ?: '06:00',
            'jam_selesai'          => $this->request->getPost('jam_selesai') ?: '12:00',
            'nama_lokasi'          => $this->request->getPost('nama_lokasi'),
            'latitude'             => $this->request->getPost('latitude'),
            'longitude'            => $this->request->getPost('longitude'),
            'radius'               => (int)($this->request->getPost('radius') ?: 300),
            'wajib_radius'         => $this->request->getPost('wajib_radius') ? 1 : 0,
            'wajib_foto'           => $this->request->getPost('wajib_foto') ? 1 : 0,
            'lock_device'          => $this->request->getPost('lock_device') ? 1 : 0,
            'izinkan_manual'       => $this->request->getPost('izinkan_manual') ? 1 : 0,
            'sinkron_presensi'     => $this->request->getPost('sinkron_presensi') ? 1 : 0,
            'id_opd_penyelenggara' => $id_opd_penyelenggara,
            'dibuat_oleh'          => session()->get('id_user'),
            'status_aktif'         => $this->request->getPost('status_aktif') ? 1 : 0,
            'created_at'           => date('Y-m-d H:i:s'),
        ];

        $this->db->table('kegiatan_khusus')->insert($data);
        $link = base_url('kegiatanweb/absen/' . $kode_unik);

        return redirect()->to(base_url('kegiatan'))
            ->with('success', 'Kegiatan berhasil dibuat! Link Absen siap dibagikan.')
            ->with('new_link', $link)
            ->with('new_kegiatan_nama', $nama);
    }

    /**
     * Update Setting Kegiatan
     */
    public function update($id)
    {
        $kegiatan = $this->db->table('kegiatan_khusus')->where('id_kegiatan', $id)->get()->getRowArray();
        if (!$kegiatan) {
            return redirect()->to(base_url('kegiatan'))->with('error', 'Kegiatan tidak ditemukan.');
        }

        if (!$this->isAdminKabupaten() && (int)$kegiatan['id_opd_penyelenggara'] !== (int)session()->get('id_opd')) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin mengubah kegiatan ini.');
        }

        $data = [
            'nama_kegiatan'  => trim((string)$this->request->getPost('nama_kegiatan')),
            'kategori'       => $this->request->getPost('kategori') ?: 'Kegiatan Hari Libur',
            'deskripsi'      => $this->request->getPost('deskripsi'),
            'tanggal'        => $this->request->getPost('tanggal'),
            'jam_mulai'      => $this->request->getPost('jam_mulai'),
            'jam_selesai'    => $this->request->getPost('jam_selesai'),
            'nama_lokasi'    => $this->request->getPost('nama_lokasi'),
            'latitude'       => $this->request->getPost('latitude'),
            'longitude'      => $this->request->getPost('longitude'),
            'radius'         => (int)($this->request->getPost('radius') ?: 300),
            'wajib_radius'   => $this->request->getPost('wajib_radius') ? 1 : 0,
            'wajib_foto'     => $this->request->getPost('wajib_foto') ? 1 : 0,
            'lock_device'      => $this->request->getPost('lock_device') ? 1 : 0,
            'izinkan_manual'   => $this->request->getPost('izinkan_manual') ? 1 : 0,
            'sinkron_presensi' => $this->request->getPost('sinkron_presensi') ? 1 : 0,
            'status_aktif'     => $this->request->getPost('status_aktif') ? 1 : 0,
            'updated_at'     => date('Y-m-d H:i:s'),
        ];

        if ($this->isAdminKabupaten()) {
            $data['id_opd_penyelenggara'] = $this->request->getPost('id_opd_penyelenggara') ?: null;
        }

        $this->db->table('kegiatan_khusus')->where('id_kegiatan', $id)->update($data);

        return redirect()->to(base_url('kegiatan'))->with('success', 'Pengaturan kegiatan berhasil diperbarui!');
    }

    /**
     * Toggle Aktif / Tutup Link Absen Secara Cepat
     */
    public function toggle_status($id)
    {
        $kegiatan = $this->db->table('kegiatan_khusus')->where('id_kegiatan', $id)->get()->getRowArray();
        if (!$kegiatan) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Kegiatan tidak ditemukan']);
        }

        if (!$this->isAdminKabupaten() && (int)$kegiatan['id_opd_penyelenggara'] !== (int)session()->get('id_opd')) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Tidak diizinkan']);
        }

        $newStatus = $kegiatan['status_aktif'] ? 0 : 1;
        $this->db->table('kegiatan_khusus')->where('id_kegiatan', $id)->update([
            'status_aktif' => $newStatus,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON([
            'status'       => 'success',
            'status_aktif' => $newStatus,
            'message'      => $newStatus ? 'Link Absen Dibuka/Aktif' : 'Link Absen Ditutup',
        ]);
    }

    /**
     * Hapus Kegiatan & File Foto Dokumentasi Terkait
     */
    public function delete($id)
    {
        $kegiatan = $this->db->table('kegiatan_khusus')->where('id_kegiatan', $id)->get()->getRowArray();
        if (!$kegiatan) {
            return redirect()->to(base_url('kegiatan'))->with('error', 'Kegiatan tidak ditemukan.');
        }

        if (!$this->isAdminKabupaten() && (int)$kegiatan['id_opd_penyelenggara'] !== (int)session()->get('id_opd')) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin menghapus kegiatan ini.');
        }

        // Hapus file foto dalam folder uploads/kegiatan/{kode_unik}
        $dir = FCPATH . 'uploads/kegiatan/' . $kegiatan['kode_unik'];
        if (is_dir($dir)) {
            $files = glob($dir . '/*');
            if ($files) {
                foreach ($files as $f) {
                    if (is_file($f)) @unlink($f);
                }
            }
            @rmdir($dir);
        }

        $this->db->table('kegiatan_khusus')->where('id_kegiatan', $id)->delete();

        return redirect()->to(base_url('kegiatan'))->with('success', 'Kegiatan dan data absensinya berhasil dihapus.');
    }

    /**
     * Halaman Rekapitulasi Kehadiran Peserta Kegiatan
     */
    public function rekap($id)
    {
        $kegiatan = $this->db->table('kegiatan_khusus')->where('id_kegiatan', $id)->get()->getRowArray();
        if (!$kegiatan) {
            return redirect()->to(base_url('kegiatan'))->with('error', 'Kegiatan tidak ditemukan.');
        }

        $level = session()->get('level');
        $id_opd_admin = session()->get('id_opd');
        $filter_opd = $this->request->getGet('id_opd');
        $filter_sync = $this->request->getGet('filter_sync');
        $search = trim((string)$this->request->getGet('q'));

        $builder = $this->db->table('kegiatan_absensi a')
            ->where('a.id_kegiatan', $id);

        if (!$this->isAdminKabupaten() && (int)$kegiatan['id_opd_penyelenggara'] !== (int)$id_opd_admin) {
            // Jika admin OPD melihat rekap kegiatan Kabupaten, filter default ke OPD-nya (kecuali jika tidak dikunci)
            $builder->where('a.id_opd', $id_opd_admin);
        } elseif (!empty($filter_opd)) {
            $builder->where('a.id_opd', $filter_opd);
        }

        if (!empty($search)) {
            $builder->groupStart()
                ->like('a.nama_lengkap', $search)
                ->orLike('a.nip', $search)
                ->orLike('a.nama_opd', $search)
                ->groupEnd();
        }

        $rawPeserta = $builder->orderBy('a.jam_absen', 'DESC')->get()->getResultArray();

        // Preload map pegawai & presensi hari tersebut untuk mendeteksi status sinkronisasi tiap peserta
        $pegIdByNip = [];
        $pegExists = [];
        foreach ($this->db->table('pegawai')->select('id_pegawai, nip')->get()->getResultArray() as $pg) {
            $pegExists[(int)$pg['id_pegawai']] = true;
            $cleanDbNip = preg_replace('/[^a-zA-Z0-9]/', '', (string)$pg['nip']);
            if ($cleanDbNip !== '') {
                $pegIdByNip[$cleanDbNip] = (int)$pg['id_pegawai'];
            }
        }

        $presensiMap = [];
        foreach ($this->db->table('presensi')->select('id_pegawai, status_masuk, jam_masuk_aktual')->where('tanggal', $kegiatan['tanggal'])->get()->getResultArray() as $pr) {
            $presensiMap[(int)$pr['id_pegawai']] = $pr;
        }

        $count_synced = 0;
        $count_pending = 0;
        $count_unmatched = 0;
        $peserta = [];

        foreach ($rawPeserta as $p) {
            $pid = !empty($p['id_pegawai']) && isset($pegExists[(int)$p['id_pegawai']]) ? (int)$p['id_pegawai'] : 0;
            if ($pid === 0) {
                $cleanNip = preg_replace('/[^a-zA-Z0-9]/', '', (string)($p['nip'] ?? ''));
                $pid = $pegIdByNip[$cleanNip] ?? 0;
            }

            if ($pid === 0) {
                $p['sync_status'] = 'unmatched';
                $count_unmatched++;
            } elseif (isset($presensiMap[$pid]) && ($presensiMap[$pid]['status_masuk'] ?? '') === 'Hadir (Apel)') {
                $p['sync_status'] = 'synced';
                $count_synced++;
            } else {
                $p['sync_status'] = 'pending';
                $count_pending++;
            }

            if ($filter_sync === 'bermasalah' && $p['sync_status'] === 'synced') {
                continue;
            } elseif ($filter_sync === 'synced' && $p['sync_status'] !== 'synced') {
                continue;
            }

            $peserta[] = $p;
        }

        // Hitung statistik OPD & total storage foto
        $rekap_opd = $this->db->table('kegiatan_absensi')
            ->select('nama_opd, COUNT(*) as jumlah')
            ->where('id_kegiatan', $id)
            ->groupBy('nama_opd')
            ->orderBy('jumlah', 'DESC')
            ->get()
            ->getResultArray();

        $total_kb = 0;
        $total_foto = 0;
        foreach ($peserta as $p) {
            if (!empty($p['foto_path'])) {
                $total_foto++;
                $total_kb += (int)($p['foto_size_kb'] ?? 0);
            }
        }

        $list_opd = $this->db->table('opd')->orderBy('nama_opd', 'ASC')->get()->getResultArray();

        return view('admin/kegiatan_rekap', [
            'title'           => 'Rekap Kehadiran - ' . $kegiatan['nama_kegiatan'],
            'kegiatan'        => $kegiatan,
            'peserta'         => $peserta,
            'rekap_opd'       => $rekap_opd,
            'list_opd'        => $list_opd,
            'filter_opd'      => $filter_opd,
            'filter_sync'     => $filter_sync,
            'search'          => $search,
            'level'           => $level,
            'id_opd_admin'    => $id_opd_admin,
            'total_foto'      => $total_foto,
            'total_kb'        => $total_kb,
            'count_synced'    => $count_synced,
            'count_pending'   => $count_pending,
            'count_unmatched' => $count_unmatched,
        ]);
    }

    /**
     * Hapus 1 Data Absensi Peserta
     */
    public function hapus_absen($id_absensi)
    {
        $row = $this->db->table('kegiatan_absensi')->where('id_absensi', $id_absensi)->get()->getRowArray();
        if (!$row) {
            return redirect()->back()->with('error', 'Data tidak ditemukan.');
        }

        $kegiatan = $this->db->table('kegiatan_khusus')->where('id_kegiatan', $row['id_kegiatan'])->get()->getRowArray();
        if (!$this->isAdminKabupaten() && (int)($kegiatan['id_opd_penyelenggara'] ?? 0) !== (int)session()->get('id_opd') && (int)$row['id_opd'] !== (int)session()->get('id_opd')) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin menghapus entri ini.');
        }

        if (!empty($row['foto_path'])) {
            $fullPath = FCPATH . ltrim($row['foto_path'], '/');
            if (is_file($fullPath)) @unlink($fullPath);
        }

        $this->db->table('kegiatan_absensi')->where('id_absensi', $id_absensi)->delete();

        return redirect()->back()->with('success', 'Entri kehadiran atas nama ' . $row['nama_lengkap'] . ' berhasil dihapus.');
    }

    /**
     * Sinkronisasi Massal Kehadiran Kegiatan ke Tabel `presensi` (Predikat: Hadir (Apel))
     */
    public function sinkron_ke_presensi($id)
    {
        $kegiatan = $this->db->table('kegiatan_khusus')->where('id_kegiatan', $id)->get()->getRowArray();
        if (!$kegiatan) {
            return redirect()->to(base_url('kegiatan'))->with('error', 'Kegiatan tidak ditemukan.');
        }

        if (!$this->isAdminKabupaten() && (int)$kegiatan['id_opd_penyelenggara'] !== (int)session()->get('id_opd')) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin menyinkronkan kegiatan ini.');
        }

        // Aktifkan otomatis flag sinkron_presensi agar absen peserta berikutnya juga langsung masuk
        $this->db->table('kegiatan_khusus')->where('id_kegiatan', $id)->update([
            'sinkron_presensi' => 1,
            'updated_at'       => date('Y-m-d H:i:s'),
        ]);

        $res = KegiatanModel::syncAllToPresensi((int)$id);
        $from = $this->request->getGet('from');
        $redirectUrl = ($from === 'index') ? base_url('kegiatan') : base_url('kegiatan/rekap/' . $id);

        $msg = "Sinkronisasi \"{$kegiatan['nama_kegiatan']}\" selesai! Baru disinkron: {$res['synced']} pegawai"
            . ($res['already'] > 0 ? ", Sudah tersinkron sebelumnya: {$res['already']} pegawai" : "")
            . ($res['unmatched'] > 0 ? ". ⚠️ {$res['unmatched']} peserta NIP tidak cocok dengan database Pegawai (cek status merah di Rekap untuk menautkan)." : ".");

        return redirect()->to($redirectUrl)->with('success', $msg);
    }

    /**
     * AJAX Pencarian Pegawai DB untuk Modal Tautkan Pegawai (Perbaikan NIP Typo/Manual)
     */
    public function cari_pegawai_ajax()
    {
        $q = trim((string)$this->request->getGet('q'));
        if (strlen($q) < 2) {
            return $this->response->setJSON([]);
        }

        $rows = $this->db->table('pegawai p')
            ->select('p.id_pegawai, p.nip, p.nama_lengkap, p.jabatan, p.id_opd, o.nama_opd')
            ->join('opd o', 'o.id_opd = p.id_opd', 'left')
            ->groupStart()
                ->like('p.nama_lengkap', $q)
                ->orLike('p.nip', $q)
            ->groupEnd()
            ->orderBy('p.nama_lengkap', 'ASC')
            ->limit(15)
            ->get()
            ->getResultArray();

        return $this->response->setJSON($rows);
    }

    /**
     * Tautkan Entri Absensi Bermasalah (Typo NIP / Manual) ke Data Pegawai Asli & Sinkronkan ke Presensi
     */
    public function tautkan_pegawai()
    {
        $idAbsensi = (int)$this->request->getPost('id_absensi');
        $idPegawai = (int)$this->request->getPost('id_pegawai');

        $absen = $this->db->table('kegiatan_absensi')->where('id_absensi', $idAbsensi)->get()->getRowArray();
        $pegawai = $this->db->table('pegawai p')
            ->select('p.*, o.nama_opd')
            ->join('opd o', 'o.id_opd = p.id_opd', 'left')
            ->where('p.id_pegawai', $idPegawai)
            ->get()->getRowArray();

        if (!$absen || !$pegawai) {
            return redirect()->back()->with('error', 'Data absensi atau pegawai tidak ditemukan.');
        }

        $kegiatan = $this->db->table('kegiatan_khusus')->where('id_kegiatan', $absen['id_kegiatan'])->get()->getRowArray();
        if (!$this->isAdminKabupaten() && (int)($kegiatan['id_opd_penyelenggara'] ?? 0) !== (int)session()->get('id_opd') && (int)$absen['id_opd'] !== (int)session()->get('id_opd')) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin mengubah entri ini.');
        }

        // Cek apakah NIP asli sudah tercatat pada kegiatan ini di baris lain
        $duplikat = $this->db->table('kegiatan_absensi')
            ->where('id_kegiatan', $absen['id_kegiatan'])
            ->where('nip', $pegawai['nip'])
            ->where('id_absensi !=', $idAbsensi)
            ->get()->getRowArray();

        if ($duplikat) {
            return redirect()->back()->with('error', "Pegawai {$pegawai['nama_lengkap']} (NIP: {$pegawai['nip']}) sudah memiliki data absen lain yang valid pada kegiatan ini. Anda dapat menghapus entri salah ketik ini.");
        }

        $this->db->table('kegiatan_absensi')->where('id_absensi', $idAbsensi)->update([
            'id_pegawai'   => $pegawai['id_pegawai'],
            'nip'          => $pegawai['nip'],
            'nama_lengkap' => $pegawai['nama_lengkap'],
            'id_opd'       => $pegawai['id_opd'],
            'nama_opd'     => $pegawai['nama_opd'] ?: $absen['nama_opd'],
            'jabatan'      => $pegawai['jabatan'] ?: $absen['jabatan'],
        ]);

        // Segera sinkronkan ke tabel presensi jika flag aktif (atau sinkron langsung karena admin menautkan)
        $absenUpdated = $this->db->table('kegiatan_absensi')->where('id_absensi', $idAbsensi)->get()->getRowArray();
        if ($kegiatan && $absenUpdated) {
            KegiatanModel::syncPesertaToPresensi($kegiatan, $absenUpdated);
        }

        return redirect()->back()->with('success', "Berhasil menautkan & menyinkronkan {$pegawai['nama_lengkap']} ({$pegawai['nip']}) ke Presensi Harian sebagai Hadir (Apel)!");
    }

    /**
     * Koreksi Manual Angka NIP & Nama oleh Admin (Otomatis Tautkan & Sinkron jika cocok dengan DB Pegawai)
     */
    public function koreksi_nip()
    {
        $idAbsensi = (int)$this->request->getPost('id_absensi');
        $nipBaru = preg_replace('/[^a-zA-Z0-9]/', '', trim((string)$this->request->getPost('nip_baru')));
        $namaBaru = trim((string)$this->request->getPost('nama_baru'));

        if (empty($nipBaru)) {
            return redirect()->back()->with('error', 'NIP baru tidak boleh kosong.');
        }

        $absen = $this->db->table('kegiatan_absensi')->where('id_absensi', $idAbsensi)->get()->getRowArray();
        if (!$absen) {
            return redirect()->back()->with('error', 'Data absensi tidak ditemukan.');
        }

        $kegiatan = $this->db->table('kegiatan_khusus')->where('id_kegiatan', $absen['id_kegiatan'])->get()->getRowArray();
        if (!$this->isAdminKabupaten() && (int)($kegiatan['id_opd_penyelenggara'] ?? 0) !== (int)session()->get('id_opd') && (int)$absen['id_opd'] !== (int)session()->get('id_opd')) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin mengubah entri ini.');
        }

        // Cek duplikat NIP pada kegiatan yang sama
        $duplikat = $this->db->table('kegiatan_absensi')
            ->where('id_kegiatan', $absen['id_kegiatan'])
            ->where('nip', $nipBaru)
            ->where('id_absensi !=', $idAbsensi)
            ->get()->getRowArray();

        if ($duplikat) {
            return redirect()->back()->with('error', "NIP {$nipBaru} sudah terdaftar pada baris kehadiran lain di kegiatan ini.");
        }

        // Cari kecocokan dengan DB pegawai (termasuk normalisasi spasi)
        $pegawai = $this->db->table('pegawai p')
            ->select('p.*, o.nama_opd')
            ->join('opd o', 'o.id_opd = p.id_opd', 'left')
            ->where("REPLACE(REPLACE(REPLACE(p.nip, ' ', ''), '-', ''), '.', '') =", $nipBaru)
            ->get()->getRowArray();

        $updateData = [
            'nip'          => $pegawai ? $pegawai['nip'] : $nipBaru,
            'nama_lengkap' => $pegawai ? $pegawai['nama_lengkap'] : ($namaBaru ?: $absen['nama_lengkap']),
            'id_pegawai'   => $pegawai ? $pegawai['id_pegawai'] : null,
        ];
        if ($pegawai) {
            $updateData['id_opd']  = $pegawai['id_opd'];
            $updateData['nama_opd'] = $pegawai['nama_opd'] ?: $absen['nama_opd'];
            $updateData['jabatan']  = $pegawai['jabatan'] ?: $absen['jabatan'];
        }

        $this->db->table('kegiatan_absensi')->where('id_absensi', $idAbsensi)->update($updateData);

        if ($pegawai && $kegiatan) {
            $absenUpdated = $this->db->table('kegiatan_absensi')->where('id_absensi', $idAbsensi)->get()->getRowArray();
            if ($absenUpdated) {
                KegiatanModel::syncPesertaToPresensi($kegiatan, $absenUpdated);
            }
            return redirect()->back()->with('success', "NIP dikoreksi ke {$pegawai['nip']} ({$pegawai['nama_lengkap']}) — berhasil ditautkan & disinkronkan ke Presensi (Hadir Apel)!");
        }

        return redirect()->back()->with('success', "NIP berhasil dikoreksi menjadi {$nipBaru}, namun angka NIP tersebut belum ditemukan di tabel database Pegawai.");
    }

    /**
     * Export Daftar Hadir Kegiatan ke Excel (.xlsx)
     */
    public function export_excel($id)
    {
        $kegiatan = $this->db->table('kegiatan_khusus')->where('id_kegiatan', $id)->get()->getRowArray();
        if (!$kegiatan) {
            return redirect()->to(base_url('kegiatan'))->with('error', 'Kegiatan tidak ditemukan.');
        }

        $filter_opd = $this->request->getGet('id_opd');
        $builder = $this->db->table('kegiatan_absensi')->where('id_kegiatan', $id);
        if (!$this->isAdminKabupaten() && (int)$kegiatan['id_opd_penyelenggara'] !== (int)session()->get('id_opd')) {
            $builder->where('id_opd', session()->get('id_opd'));
        } elseif (!empty($filter_opd)) {
            $builder->where('id_opd', $filter_opd);
        }
        $rows = $builder->orderBy('nama_opd', 'ASC')->orderBy('jam_absen', 'ASC')->get()->getResultArray();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Daftar Hadir');

        // Judul Laporan
        $sheet->setCellValue('A1', 'DAFTAR HADIR KEGIATAN: ' . strtoupper($kegiatan['nama_kegiatan']));
        $sheet->mergeCells('A1:I1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $infoText = 'Tanggal: ' . date('d-m-Y', strtotime($kegiatan['tanggal']))
            . ' | Waktu: ' . substr($kegiatan['jam_mulai'], 0, 5) . ' - ' . substr($kegiatan['jam_selesai'], 0, 5) . ' WITA'
            . (!empty($kegiatan['nama_lokasi']) ? ' | Lokasi: ' . $kegiatan['nama_lokasi'] : '');
        $sheet->setCellValue('A2', $infoText);
        $sheet->mergeCells('A2:I2');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Header Kolom
        $headers = ['No', 'Nama Lengkap', 'NIP', 'OPD / Unit Kerja', 'Jabatan', 'Jam Absen (WITA)', 'Lokasi / Alamat', 'Titik Koordinat', 'Jarak (m)'];
        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue($col . '4', $h);
            $col++;
        }

        $sheet->getStyle('A4:I4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(25);

        $rowNum = 5;
        $no = 1;
        foreach ($rows as $r) {
            $sheet->setCellValue('A' . $rowNum, $no++);
            $sheet->setCellValue('B' . $rowNum, $r['nama_lengkap']);
            $sheet->setCellValueExplicit('C' . $rowNum, (string)$r['nip'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('D' . $rowNum, $r['nama_opd']);
            $sheet->setCellValue('E' . $rowNum, $r['jabatan'] ?: '-');
            $sheet->setCellValue('F' . $rowNum, date('d/m/Y H:i:s', strtotime($r['jam_absen'])));
            $sheet->setCellValue('G' . $rowNum, $r['alamat_lokasi'] ?: '-');
            $coord = (!empty($r['latitude']) && !empty($r['longitude'])) ? ($r['latitude'] . ', ' . $r['longitude']) : '-';
            $sheet->setCellValue('H' . $rowNum, $coord);
            $sheet->setCellValue('I' . $rowNum, $r['jarak_meter'] !== null ? $r['jarak_meter'] . ' m' : '-');
            $rowNum++;
        }

        if ($rowNum > 5) {
            $sheet->getStyle('A4:I' . ($rowNum - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        }

        foreach (range('A', 'I') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        $filename = 'Daftar_Hadir_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $kegiatan['nama_kegiatan']) . '_' . $kegiatan['tanggal'] . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
