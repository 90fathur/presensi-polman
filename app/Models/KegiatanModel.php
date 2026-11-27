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
