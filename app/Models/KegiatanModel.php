<?php

namespace App\Models;

use CodeIgniter\Model;

class KegiatanModel extends Model
{
    protected $table      = 'kegiatan_khusus';
    protected $primaryKey = 'id_kegiatan';
    protected $allowedFields = [
        'kode_unik',
        'nama_kegiatan',
        'kategori',
        'deskripsi',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'nama_lokasi',
        'latitude',
        'longitude',
        'radius',
        'wajib_radius',
        'wajib_foto',
        'lock_device',
        'izinkan_manual',
        'sinkron_presensi',
        'id_opd_penyelenggara',
        'dibuat_oleh',
        'status_aktif',
        'created_at',
        'updated_at',
    ];

    /**
     * Pastikan tabel kegiatan_khusus & kegiatan_absensi selalu tersedia (idempotent)
     */
    public static function ensureTables(): void
    {
        $db = \Config\Database::connect();
        if (!$db->tableExists('kegiatan_khusus')) {
            $db->query("CREATE TABLE IF NOT EXISTS `kegiatan_khusus` (
                `id_kegiatan` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `kode_unik` VARCHAR(40) NOT NULL,
                `nama_kegiatan` VARCHAR(255) NOT NULL,
                `kategori` VARCHAR(100) NOT NULL DEFAULT 'Kegiatan Hari Libur',
                `deskripsi` TEXT NULL,
                `tanggal` DATE NOT NULL,
                `jam_mulai` TIME NOT NULL DEFAULT '06:00:00',
                `jam_selesai` TIME NOT NULL DEFAULT '12:00:00',
                `nama_lokasi` VARCHAR(255) NULL,
                `latitude` VARCHAR(50) NULL,
                `longitude` VARCHAR(50) NULL,
                `radius` INT(11) NOT NULL DEFAULT 300,
                `wajib_radius` TINYINT(1) NOT NULL DEFAULT 0,
                `wajib_foto` TINYINT(1) NOT NULL DEFAULT 1,
                `lock_device` TINYINT(1) NOT NULL DEFAULT 1,
                `izinkan_manual` TINYINT(1) NOT NULL DEFAULT 1,
                `sinkron_presensi` TINYINT(1) NOT NULL DEFAULT 0,
                `id_opd_penyelenggara` INT(11) UNSIGNED NULL,
                `dibuat_oleh` INT(11) UNSIGNED NULL,
                `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id_kegiatan`),
                UNIQUE KEY `uniq_kode_unik` (`kode_unik`),
                KEY `idx_tanggal` (`tanggal`),
                KEY `idx_status` (`status_aktif`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        if (!$db->tableExists('kegiatan_absensi')) {
            $db->query("CREATE TABLE IF NOT EXISTS `kegiatan_absensi` (
                `id_absensi` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_kegiatan` INT(11) UNSIGNED NOT NULL,
                `id_pegawai` INT(11) UNSIGNED NULL,
                `nip` VARCHAR(50) NOT NULL,
                `nama_lengkap` VARCHAR(150) NOT NULL,
                `id_opd` INT(11) UNSIGNED NULL,
                `nama_opd` VARCHAR(255) NOT NULL,
                `jabatan` VARCHAR(250) NULL,
                `no_hp` VARCHAR(30) NULL,
                `jam_absen` DATETIME NOT NULL,
                `latitude` VARCHAR(50) NULL,
                `longitude` VARCHAR(50) NULL,
                `alamat_lokasi` VARCHAR(500) NULL,
                `jarak_meter` INT(11) NULL,
                `foto_path` VARCHAR(255) NULL,
                `foto_size_kb` INT(11) NULL,
                `device_info` VARCHAR(255) NULL,
                `catatan` VARCHAR(255) NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id_absensi`),
                UNIQUE KEY `uniq_kegiatan_nip` (`id_kegiatan`, `nip`),
                KEY `idx_kegiatan` (`id_kegiatan`),
                KEY `idx_opd` (`id_opd`),
                CONSTRAINT `fk_kegiatan_absensi_kegiatan` FOREIGN KEY (`id_kegiatan`) REFERENCES `kegiatan_khusus` (`id_kegiatan`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        }

        // Auto-upgrade kolom sinkron_presensi jika tabel sudah ada sebelumnya
        if ($db->tableExists('kegiatan_khusus') && !$db->fieldExists('sinkron_presensi', 'kegiatan_khusus')) {
            $db->query("ALTER TABLE `kegiatan_khusus` ADD COLUMN `sinkron_presensi` TINYINT(1) NOT NULL DEFAULT 0 AFTER `izinkan_manual`");
        }
    }

    /**
     * Sinkronkan 1 baris absensi kegiatan ke tabel `presensi` harian dengan predikat Hadir (Apel).
     */
    public static function syncPesertaToPresensi(array $kegiatan, array $absen): bool
    {
        $db = \Config\Database::connect();
        $idPegawai = !empty($absen['id_pegawai']) ? (int)$absen['id_pegawai'] : 0;
        $nip = (string)($absen['nip'] ?? '');

        $pegawai = null;
        if ($idPegawai > 0) {
            $pegawai = $db->table('pegawai')->where('id_pegawai', $idPegawai)->get()->getRowArray();
        } elseif (!empty($nip)) {
            $pegawai = $db->table('pegawai')->where('nip', $nip)->get()->getRowArray();
            if ($pegawai) {
                $idPegawai = (int)$pegawai['id_pegawai'];
            }
        }

        if (!$pegawai || $idPegawai <= 0) {
            return false; // Non-ASN / belum ada di tabel pegawai tidak disinkronkan ke tabel presensi ASN
        }

        $tgl = $kegiatan['tanggal'];
        $jamAbsenClean = !empty($absen['jam_absen'])
            ? date('H:i:s', strtotime((string)$absen['jam_absen']))
            : date('H:i:s');

        $days = ['Sun' => 'Minggu', 'Mon' => 'Senin', 'Tue' => 'Selasa', 'Wed' => 'Rabu', 'Thu' => 'Kamis', 'Fri' => 'Jumat', 'Sat' => 'Sabtu'];
        $namaHariIndo = $days[date('D', strtotime($tgl))] ?? 'Senin';

        $cekPlotting = null;
        try {
            $hasTm = $db->fieldExists('tanggal_mulai', 'plotting_shift');
            $bPlot = $db->table('plotting_shift')->where('id_pegawai', $idPegawai);
            if ($hasTm) {
                $bPlot->where('tanggal_mulai <=', $tgl)->where('tanggal_selesai >=', $tgl);
            } else {
                $bPlot->where('tanggal', $tgl);
            }
            $rPlot = $bPlot->get();
            $cekPlotting = $rPlot ? $rPlot->getRow() : null;
        } catch (\Throwable $e) {
            $cekPlotting = null;
        }

        $idOpdPegawai = $pegawai['id_opd'] ?? 0;
        $opdInfo = $idOpdPegawai ? $db->table('opd')->where('id_opd', $idOpdPegawai)->get()->getRow() : null;
        $idFinalJam = ($cekPlotting) ? $cekPlotting->id_jam_kerja : ($opdInfo->id_jam_kerja ?? 1);

        $rJadwal = $db->table('jam_kerja_detail')->where(['id_jam_kerja' => $idFinalJam, 'hari' => $namaHariIndo])->get();
        $jadwal = $rJadwal ? $rJadwal->getRowArray() : [];

        $jamPulangSeharusnya = (!empty($jadwal['jam_pulang']) && $jadwal['jam_pulang'] !== 'JAGA') ? $jadwal['jam_pulang'] : '16:00:00';
        $jamMasukSeharusnya  = (!empty($jadwal['jam_masuk']) && $jadwal['jam_masuk'] !== 'JAGA')
            ? $jadwal['jam_masuk']
            : (!empty($kegiatan['jam_mulai']) ? $kegiatan['jam_mulai'] : '07:30:00');

        $cekHarian = $db->table('presensi')
            ->where('id_pegawai', $idPegawai)
            ->where('tanggal', $tgl)
            ->get()->getRowArray();

        $deskripsi = 'Hadir apel melalui kegiatan: ' . ($kegiatan['nama_kegiatan'] ?? 'Kegiatan');

        if (!$cekHarian) {
            $db->table('presensi')->insert([
                'id_pegawai'            => $idPegawai,
                'nip'                   => $pegawai['nip'],
                'tanggal'               => $tgl,
                'jam_masuk_aktual'      => $jamAbsenClean,
                'jam_masuk_seharusnya'  => $jamMasukSeharusnya,
                'jam_pulang_seharusnya' => $jamPulangSeharusnya,
                'menit_keterlambatan'   => 0,
                'status_masuk'          => 'Hadir (Apel)',
                'kategori'              => 'Hadir',
                'latitude'              => $absen['latitude'] ?? null,
                'longitude'             => $absen['longitude'] ?? null,
                'file_bukti'            => $absen['foto_path'] ?? null,
                'device_info'           => 'Absen Kegiatan (Sinkron Apel)',
                'id_jam_kerja_snapshot' => $idFinalJam,
                'deskripsi'             => $deskripsi,
                'created_at'            => date('Y-m-d H:i:s'),
            ]);
            return true;
        }

        $updateFields = [];
        $needsUpdate = false;

        if (empty($cekHarian['jam_masuk_aktual']) || $cekHarian['jam_masuk_aktual'] == '00:00:00') {
            $updateFields['jam_masuk_aktual'] = $jamAbsenClean;
            $needsUpdate = true;
        }
        if ($cekHarian['status_masuk'] !== 'Hadir (Apel)') {
            $updateFields['status_masuk'] = 'Hadir (Apel)';
            $updateFields['kategori'] = 'Hadir';
            $updateFields['menit_keterlambatan'] = 0;
            $updateFields['deskripsi'] = (!empty($cekHarian['deskripsi']) ? $cekHarian['deskripsi'] . ' | ' : '') . $deskripsi;
            $needsUpdate = true;
        }
        if (empty($cekHarian['jam_masuk_seharusnya']) || $cekHarian['jam_masuk_seharusnya'] == '00:00:00') {
            $updateFields['jam_masuk_seharusnya'] = $jamMasukSeharusnya;
            $needsUpdate = true;
        }
        if (empty($cekHarian['jam_pulang_seharusnya']) || $cekHarian['jam_pulang_seharusnya'] == '00:00:00') {
            $updateFields['jam_pulang_seharusnya'] = $jamPulangSeharusnya;
            $needsUpdate = true;
        }
        if (empty($cekHarian['id_jam_kerja_snapshot'])) {
            $updateFields['id_jam_kerja_snapshot'] = $idFinalJam;
            $needsUpdate = true;
        }

        if ($needsUpdate) {
            $updateFields['updated_at'] = date('Y-m-d H:i:s');
            $db->table('presensi')->where('id_presensi', $cekHarian['id_presensi'])->update($updateFields);
            return true;
        }

        return false;
    }

    /**
     * Sinkronkan seluruh peserta yang sudah absen pada suatu kegiatan ke tabel `presensi` (Hadir Apel).
     * Dioptimasi dengan bulk preload & insertBatch agar ribuan peserta selesai < 1 detik.
     *
     * @return array{synced:int, already:int, unmatched:int}
     */
    public static function syncAllToPresensi(int $idKegiatan): array
    {
        $db = \Config\Database::connect();
        $kegiatan = $db->table('kegiatan_khusus')->where('id_kegiatan', $idKegiatan)->get()->getRowArray();
        if (!$kegiatan) return 0;

        $peserta = $db->table('kegiatan_absensi')->where('id_kegiatan', $idKegiatan)->get()->getResultArray();
        if (empty($peserta)) return 0;

        $tgl = $kegiatan['tanggal'];
        $days = ['Sun' => 'Minggu', 'Mon' => 'Senin', 'Tue' => 'Selasa', 'Wed' => 'Rabu', 'Thu' => 'Kamis', 'Fri' => 'Jumat', 'Sat' => 'Sabtu'];
        $namaHariIndo = $days[date('D', strtotime($tgl))] ?? 'Senin';

        // 1. Preload pegawai (by id_pegawai & by normalized nip)
        $pegById = [];
        $pegByNip = [];
        foreach ($db->table('pegawai')->select('id_pegawai, nip, id_opd')->get()->getResultArray() as $pg) {
            $pegById[(int)$pg['id_pegawai']] = $pg;
            $cleanDbNip = preg_replace('/[^a-zA-Z0-9]/', '', (string)$pg['nip']);
            if ($cleanDbNip !== '') {
                $pegByNip[$cleanDbNip] = $pg;
            }
        }

        // 2. Preload OPD id_jam_kerja
        $opdJamMap = [];
        foreach ($db->table('opd')->select('id_opd, id_jam_kerja')->get()->getResultArray() as $o) {
            $opdJamMap[(int)$o['id_opd']] = (int)($o['id_jam_kerja'] ?? 1);
        }

        // 3. Preload plotting_shift pada tanggal kegiatan
        $plotMap = [];
        try {
            $hasTm = $db->fieldExists('tanggal_mulai', 'plotting_shift');
            $bPlot = $db->table('plotting_shift')->select('id_pegawai, id_jam_kerja');
            if ($hasTm) {
                $bPlot->where('tanggal_mulai <=', $tgl)->where('tanggal_selesai >=', $tgl);
            } else {
                $bPlot->where('tanggal', $tgl);
            }
            foreach ($bPlot->get()->getResultArray() as $pl) {
                $plotMap[(int)$pl['id_pegawai']] = (int)$pl['id_jam_kerja'];
            }
        } catch (\Throwable $e) {
            $plotMap = [];
        }

        // 4. Preload jam_kerja_detail untuk hari tersebut
        $jadwalMap = [];
        foreach ($db->table('jam_kerja_detail')->where('hari', $namaHariIndo)->get()->getResultArray() as $jd) {
            $jadwalMap[(int)$jd['id_jam_kerja']] = $jd;
        }

        // 5. Preload presensi yang sudah ada pada tanggal tersebut
        $existingPresensi = [];
        foreach ($db->table('presensi')->where('tanggal', $tgl)->get()->getResultArray() as $pr) {
            $existingPresensi[(int)$pr['id_pegawai']] = $pr;
        }

        $deskripsi = 'Hadir apel melalui kegiatan: ' . ($kegiatan['nama_kegiatan'] ?? 'Kegiatan');
        $nowStr = date('Y-m-d H:i:s');
        $batchInsert = [];
        $synced = 0;
        $already = 0;
        $unmatched = 0;

        foreach ($peserta as $absen) {
            $idPegawai = !empty($absen['id_pegawai']) ? (int)$absen['id_pegawai'] : 0;
            $nip = preg_replace('/[^a-zA-Z0-9]/', '', (string)($absen['nip'] ?? ''));

            $pegawai = ($idPegawai > 0 && isset($pegById[$idPegawai]))
                ? $pegById[$idPegawai]
                : (!empty($nip) && isset($pegByNip[$nip]) ? $pegByNip[$nip] : null);

            if (!$pegawai) {
                $unmatched++;
                continue;
            }
            $idPegawai = (int)$pegawai['id_pegawai'];

            // Perbaiki id_pegawai pada kegiatan_absensi jika sebelumnya NULL namun NIP cocok
            if (empty($absen['id_pegawai']) && !empty($absen['id_absensi'])) {
                $db->table('kegiatan_absensi')->where('id_absensi', $absen['id_absensi'])->update([
                    'id_pegawai' => $idPegawai,
                    'nip'        => $pegawai['nip'],
                ]);
            }

            $jamAbsenClean = !empty($absen['jam_absen'])
                ? date('H:i:s', strtotime((string)$absen['jam_absen']))
                : date('H:i:s');

            $idFinalJam = $plotMap[$idPegawai] ?? ($opdJamMap[(int)($pegawai['id_opd'] ?? 0)] ?? 1);
            $jadwal = $jadwalMap[$idFinalJam] ?? [];

            $jamPulangSeharusnya = (!empty($jadwal['jam_pulang']) && $jadwal['jam_pulang'] !== 'JAGA') ? $jadwal['jam_pulang'] : '16:00:00';
            $jamMasukSeharusnya  = (!empty($jadwal['jam_masuk']) && $jadwal['jam_masuk'] !== 'JAGA')
                ? $jadwal['jam_masuk']
                : (!empty($kegiatan['jam_mulai']) ? $kegiatan['jam_mulai'] : '07:30:00');

            if (!isset($existingPresensi[$idPegawai])) {
                $rowNew = [
                    'id_pegawai'            => $idPegawai,
                    'nip'                   => $pegawai['nip'],
                    'tanggal'               => $tgl,
                    'jam_masuk_aktual'      => $jamAbsenClean,
                    'jam_masuk_seharusnya'  => $jamMasukSeharusnya,
                    'jam_pulang_seharusnya' => $jamPulangSeharusnya,
                    'menit_keterlambatan'   => 0,
                    'status_masuk'          => 'Hadir (Apel)',
                    'kategori'              => 'Hadir',
                    'latitude'              => $absen['latitude'] ?? null,
                    'longitude'             => $absen['longitude'] ?? null,
                    'file_bukti'            => $absen['foto_path'] ?? null,
                    'device_info'           => 'Absen Kegiatan (Sinkron Apel)',
                    'id_jam_kerja_snapshot' => $idFinalJam,
                    'deskripsi'             => $deskripsi,
                    'created_at'            => $nowStr,
                ];
                $batchInsert[] = $rowNew;
                $existingPresensi[$idPegawai] = $rowNew; // cegah duplikat dalam loop yang sama
                $synced++;
            } else {
                $cekHarian = $existingPresensi[$idPegawai];
                if (empty($cekHarian['id_presensi'])) continue;

                $updateFields = [];
                $needsUpdate = false;

                if (empty($cekHarian['jam_masuk_aktual']) || $cekHarian['jam_masuk_aktual'] == '00:00:00') {
                    $updateFields['jam_masuk_aktual'] = $jamAbsenClean;
                    $needsUpdate = true;
                }
                if (($cekHarian['status_masuk'] ?? '') !== 'Hadir (Apel)') {
                    $updateFields['status_masuk'] = 'Hadir (Apel)';
                    $updateFields['kategori'] = 'Hadir';
                    $updateFields['menit_keterlambatan'] = 0;
                    $updateFields['deskripsi'] = (!empty($cekHarian['deskripsi']) ? $cekHarian['deskripsi'] . ' | ' : '') . $deskripsi;
                    $needsUpdate = true;
                }
                if (empty($cekHarian['jam_masuk_seharusnya']) || $cekHarian['jam_masuk_seharusnya'] == '00:00:00') {
                    $updateFields['jam_masuk_seharusnya'] = $jamMasukSeharusnya;
                    $needsUpdate = true;
                }
                if (empty($cekHarian['jam_pulang_seharusnya']) || $cekHarian['jam_pulang_seharusnya'] == '00:00:00') {
                    $updateFields['jam_pulang_seharusnya'] = $jamPulangSeharusnya;
                    $needsUpdate = true;
                }
                if (empty($cekHarian['id_jam_kerja_snapshot'])) {
                    $updateFields['id_jam_kerja_snapshot'] = $idFinalJam;
                    $needsUpdate = true;
                }

                if ($needsUpdate) {
                    $updateFields['updated_at'] = $nowStr;
                    $db->table('presensi')->where('id_presensi', $cekHarian['id_presensi'])->update($updateFields);
                    $synced++;
                } else {
                    $already++;
                }
            }
        }

        if (!empty($batchInsert)) {
            foreach (array_chunk($batchInsert, 250) as $chunk) {
                $db->table('presensi')->insertBatch($chunk);
            }
        }

        return [
            'synced'    => $synced,
            'already'   => $already,
            'unmatched' => $unmatched,
        ];
    }

    /**
     * Generate slug/kode unik link yang bersih & sulit ditebak
     */
    public static function generateKodeUnik(string $namaKegiatan, string $tanggal): string
    {
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', trim($namaKegiatan)));
        $slug = trim(substr($slug, 0, 14), '-');
        if (empty($slug)) {
            $slug = 'event';
        }
        $tgl = date('dmy', strtotime($tanggal ?: date('Y-m-d')));
        $rand = substr(bin2hex(random_bytes(3)), 0, 5);
        return "{$slug}-{$tgl}-{$rand}";
    }
}
