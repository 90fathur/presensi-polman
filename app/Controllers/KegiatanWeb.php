<?php

namespace App\Controllers;

use App\Models\KegiatanModel;

class KegiatanWeb extends BaseController
{
    protected $db;

    public function __construct()
    {
        date_default_timezone_set('Asia/Makassar');
        $this->db = \Config\Database::connect();
    }

    /**
     * Halaman Publik Check-in Absen Kegiatan (Via Link / QR Code)
     */
    public function absen($kode_unik)
    {
        KegiatanModel::ensureTables();

        $kegiatan = $this->db->table('kegiatan_khusus k')
            ->select('k.*, o.nama_opd as opd_penyelenggara')
            ->join('opd o', 'o.id_opd = k.id_opd_penyelenggara', 'left')
            ->where('k.kode_unik', $kode_unik)
            ->get()
            ->getRowArray();

        if (!$kegiatan) {
            return view('kegiatan_web_notfound', [
                'pesan' => 'Tautan absensi kegiatan tidak ditemukan atau sudah dihapus.'
            ]);
        }

        $list_opd = ((int)$kegiatan['izinkan_manual'] === 1)
            ? $this->db->table('opd')->orderBy('nama_opd', 'ASC')->get()->getResultArray()
            : [];
        $total_hadir = $this->db->table('kegiatan_absensi')->where('id_kegiatan', $kegiatan['id_kegiatan'])->countAllResults();

        $window = $this->evaluateTimeWindow($kegiatan);

        return view('kegiatan_web_absen', [
            'kegiatan'    => $kegiatan,
            'list_opd'    => $list_opd,
            'total_hadir' => $total_hadir,
            'time_status' => $window['status'],   // 'open' | 'not_started' | 'ended'
            'time_msg'    => $window['message'],
            'start_ts'    => $window['start_ts'],
            'end_ts'      => $window['end_ts'],
        ]);
    }

    /**
     * Evaluasi jendela waktu pelaksanaan kegiatan (tanggal + jam_mulai s.d. jam_selesai)
     */
    private function evaluateTimeWindow(array $kegiatan): array
    {
        $tanggal = $kegiatan['tanggal'];
        $jamMulai = substr((string)($kegiatan['jam_mulai'] ?: '00:00'), 0, 5) . ':00';
        $jamSelesai = substr((string)($kegiatan['jam_selesai'] ?: '23:59'), 0, 5) . ':59';

        $startTs = strtotime("{$tanggal} {$jamMulai}");
        $endTs   = strtotime("{$tanggal} {$jamSelesai}");
        if ($endTs < $startTs) {
            // Jika melewati tengah malam (misal 22:00 - 02:00)
            $endTs = strtotime("{$tanggal} {$jamSelesai} +1 day");
        }

        $nowTs = time();
        $tglLabel = date('d M Y', strtotime($tanggal));
        $mulaiLabel = substr($jamMulai, 0, 5);
        $selesaiLabel = substr($jamSelesai, 0, 5);

        if ($nowTs < $startTs) {
            return [
                'status'   => 'not_started',
                'message'  => "Belum waktunya absen! Absensi baru dibuka pada {$tglLabel} pukul {$mulaiLabel} WITA.",
                'start_ts' => $startTs,
                'end_ts'   => $endTs,
            ];
        }

        if ($nowTs > $endTs) {
            return [
                'status'   => 'ended',
                'message'  => "Waktu absensi telah berakhir pada {$tglLabel} pukul {$selesaiLabel} WITA.",
                'start_ts' => $startTs,
                'end_ts'   => $endTs,
            ];
        }

        return [
            'status'   => 'open',
            'message'  => 'Absensi sedang dibuka.',
            'start_ts' => $startTs,
            'end_ts'   => $endTs,
        ];
    }

    /**
     * Reverse Geocoding Server-Side dengan Grid Cache (~110m)
     * Melindungi dari rate-limit Nominatim saat ribuan pegawai absen bersamaan di 1 lokasi acara.
     */
    public function reverse_geocode()
    {
        $lat = (float)$this->request->getGet('lat');
        $lng = (float)$this->request->getGet('lon');
        $fallback = trim((string)$this->request->getGet('fallback')) ?: 'Lokasi GPS';

        if (!$lat || !$lng) {
            return $this->response->setJSON(['address' => $fallback, 'cached' => false]);
        }

        // Bulatkan ke 3 desimal (~110 meter grid) agar ribuan peserta di lokasi acara memakai 1 cache
        $latKey = number_format($lat, 3, '.', '');
        $lngKey = number_format($lng, 3, '.', '');
        $cacheDir = WRITEPATH . 'cache/';
        $cacheFile = $cacheDir . "geo_{$latKey}_{$lngKey}.json";

        if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < 604800) {
            $cachedData = json_decode((string)@file_get_contents($cacheFile), true);
            if (!empty($cachedData['address'])) {
                return $this->response->setJSON(['address' => $cachedData['address'], 'cached' => true]);
            }
        }

        $address = $fallback;
        try {
            $ch = curl_init("https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat={$latKey}&lon={$lngKey}&accept-language=id");
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 2,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_USERAGENT      => 'PresensiPolman/2.0 (https://presensi.polmankab.go.id)',
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            $resp = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200 && $resp) {
                $json = json_decode($resp, true);
                if (!empty($json['display_name'])) {
                    $parts = array_slice(array_map('trim', explode(',', $json['display_name'])), 0, 4);
                    $address = implode(', ', array_filter($parts));
                    if (!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);
                    @file_put_contents($cacheFile, json_encode(['address' => $address]));
                }
            }
        } catch (\Throwable $e) {
            // Gunakan fallback agar tidak memblokir UI pegawai
        }

        return $this->response->setJSON(['address' => $address, 'cached' => false]);
    }

    /**
     * AJAX Lookup Pegawai Berdasarkan NIP atau Nama (Auto-fill Nama & OPD)
     */
    public function lookup_pegawai()
    {
        $q = trim((string)($this->request->getPost('q') ?? $this->request->getGet('q')));
        if (strlen($q) < 3) {
            return $this->response->setJSON(['status' => 'empty', 'data' => []]);
        }

        // Prioritaskan exact NIP match dulu (Memanfaatkan B-Tree Index pada nip)
        $exact = $this->db->table('pegawai p')
            ->select('p.id_pegawai, p.nip, p.nama_lengkap, p.jabatan, p.id_opd, o.nama_opd')
            ->join('opd o', 'o.id_opd = p.id_opd', 'left')
            ->where('p.nip', $q)
            ->get()
            ->getRowArray();

        if ($exact) {
            return $this->response->setJSON([
                'status' => 'exact',
                'pegawai' => $exact,
                'data' => [$exact],
            ]);
        }

        // Jika input berupa angka NIP, gunakan prefix match ('after') agar indeks nip bekerja optimal
        $builder = $this->db->table('pegawai p')
            ->select('p.id_pegawai, p.nip, p.nama_lengkap, p.jabatan, p.id_opd, o.nama_opd')
            ->join('opd o', 'o.id_opd = p.id_opd', 'left');

        if (ctype_digit($q)) {
            $builder->like('p.nip', $q, 'after');
        } else {
            $builder->like('p.nama_lengkap', $q);
        }

        $matches = $builder
            ->orderBy('p.nama_lengkap', 'ASC')
            ->limit(8)
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'status' => count($matches) > 0 ? 'list' : 'not_found',
            'data'   => $matches,
        ]);
    }

    /**
     * Proses Simpan Absen Kegiatan + Kompresi Foto Cerdas + Anti-Titip
     */
    public function submit($kode_unik)
    {
        $kegiatan = $this->db->table('kegiatan_khusus')->where('kode_unik', $kode_unik)->get()->getRowArray();
        if (!$kegiatan) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Kegiatan tidak ditemukan.']);
        }

        if ((int)$kegiatan['status_aktif'] !== 1) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Mohon maaf, link absensi untuk kegiatan ini sudah ditutup oleh Admin.']);
        }

        // Cek Tanggal DAN Jam Pelaksanaan Kegiatan (Penolakan ketat jika belum mulai atau sudah berakhir)
        $window = $this->evaluateTimeWindow($kegiatan);
        if ($window['status'] !== 'open') {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => $window['message'],
            ]);
        }

        // Anti-Titip Absen: Lock 1 HP = 1 Pegawai jika diaktifkan oleh Admin
        $cookie_name = 'kegiatan_absen_' . $kegiatan['id_kegiatan'];
        if ((int)$kegiatan['lock_device'] === 1 && $this->request->getCookie($cookie_name)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'HP/Browser ini sudah digunakan untuk mengirim absen pada kegiatan ini (Anti-Titip Absen Aktif).'
            ]);
        }

        $nip = preg_replace('/\s+/', '', trim((string)$this->request->getPost('nip')));
        $nama_input = trim((string)$this->request->getPost('nama_lengkap'));
        $id_opd_input = $this->request->getPost('id_opd');
        $jabatan_input = trim((string)$this->request->getPost('jabatan'));
        $no_hp = trim((string)$this->request->getPost('no_hp'));
        $catatan = trim((string)$this->request->getPost('catatan'));
        $lat = trim((string)$this->request->getPost('latitude'));
        $lng = trim((string)$this->request->getPost('longitude'));
        $alamat_lokasi = trim((string)$this->request->getPost('alamat_lokasi'));

        if (empty($nip)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'NIP / Identitas wajib diisi.']);
        }

        // Cari pegawai di database
        $pegawai = $this->db->table('pegawai p')
            ->select('p.id_pegawai, p.nip, p.nama_lengkap, p.jabatan, p.id_opd, o.nama_opd')
            ->join('opd o', 'o.id_opd = p.id_opd', 'left')
            ->where('p.nip', $nip)
            ->get()
            ->getRowArray();

        if ($pegawai) {
            $id_pegawai = $pegawai['id_pegawai'];
            $nama_final = $pegawai['nama_lengkap'];
            $id_opd_final = $pegawai['id_opd'];
            $nama_opd_final = $pegawai['nama_opd'] ?: '-';
            $jabatan_final = $pegawai['jabatan'] ?: $jabatan_input;
        } else {
            if ((int)$kegiatan['izinkan_manual'] !== 1) {
                return $this->response->setJSON([
                    'status'  => 'error',
                    'message' => 'NIP tidak ditemukan di database pegawai. Pastikan NIP Anda benar.'
                ]);
            }
            if (empty($nama_input) || empty($id_opd_input)) {
                return $this->response->setJSON([
                    'status'  => 'error',
                    'message' => 'NIP belum terdaftar di sistem. Silakan lengkapi Nama Lengkap & Pilih OPD Anda.'
                ]);
            }
            $opdRow = $this->db->table('opd')->where('id_opd', $id_opd_input)->get()->getRowArray();
            $id_pegawai = null;
            $nama_final = $nama_input;
            $id_opd_final = $id_opd_input;
            $nama_opd_final = $opdRow['nama_opd'] ?? '-';
            $jabatan_final = $jabatan_input ?: 'Peserta Kegiatan';
        }

        // Cek apakah NIP sudah absen di kegiatan ini
        $sudah = $this->db->table('kegiatan_absensi')
            ->where('id_kegiatan', $kegiatan['id_kegiatan'])
            ->where('nip', $nip)
            ->get()
            ->getRowArray();

        if ($sudah) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => "NIP {$nip} ({$nama_final}) sudah tercatat hadir pada pukul " . date('H:i', strtotime($sudah['jam_absen'])) . " WITA."
            ]);
        }

        // Validasi Lokasi GPS
        if (empty($lat) || empty($lng)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Koordinat lokasi GPS wajib aktif agar lokasi kehadiran tercatat.'
            ]);
        }

        $jarak = null;
        if (!empty($kegiatan['latitude']) && !empty($kegiatan['longitude'])) {
            $jarak = (int)round($this->calculate_distance(
                (float)$lat,
                (float)$lng,
                (float)$kegiatan['latitude'],
                (float)$kegiatan['longitude']
            ));

            if ((int)$kegiatan['wajib_radius'] === 1) {
                $batas = max((int)($kegiatan['radius'] ?? 300), 100);
                if ($jarak > $batas) {
                    return $this->response->setJSON([
                        'status'  => 'error',
                        'message' => "Anda berada di luar radius kegiatan! Jarak Anda: {$jarak} meter dari titik pusat (Maksimal: {$batas} meter)."
                    ]);
                }
            }
        }

        // Proses Upload & Kompresi Foto (Cerdas & Ringan!)
        $foto_path = null;
        $foto_size_kb = null;
        $targetAbsPath = null;
        $fotoFile = $this->request->getFile('foto');
        $fotoBase64 = $this->request->getPost('foto_base64');
        $hasWatermarkClient = ($this->request->getPost('has_watermark') === '1');

        if ((int)$kegiatan['wajib_foto'] === 1 && (!$fotoFile || !$fotoFile->isValid()) && empty($fotoBase64)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Foto selfie/dokumentasi kegiatan wajib dilampirkan.'
            ]);
        }

        $jamSekarang = date('Y-m-d H:i:s');

        if (($fotoFile && $fotoFile->isValid()) || !empty($fotoBase64)) {
            $rawData = null;
            if ($fotoFile && $fotoFile->isValid()) {
                $rawData = file_get_contents($fotoFile->getTempName());
            } elseif (!empty($fotoBase64)) {
                if (preg_match('/^data:image\/(\w+);base64,/', $fotoBase64, $type)) {
                    $fotoBase64 = substr($fotoBase64, strpos($fotoBase64, ',') + 1);
                }
                $rawData = base64_decode($fotoBase64);
            }

            if ($rawData) {
                $uploadRelDir = 'uploads/kegiatan/' . $kegiatan['kode_unik'];
                $uploadAbsDir = FCPATH . $uploadRelDir;
                if (!is_dir($uploadAbsDir)) {
                    @mkdir($uploadAbsDir, 0755, true);
                }

                $safeNip = preg_replace('/[^a-zA-Z0-9_-]/', '', $nip);
                $fileName = $safeNip . '_' . date('His') . '_' . substr(md5(uniqid()), 0, 5) . '.jpg';
                $targetAbsPath = $uploadAbsDir . '/' . $fileName;

                $savedResult = $this->compressAndSaveImage(
                    $rawData,
                    $targetAbsPath,
                    $hasWatermarkClient,
                    [
                        'kegiatan' => $kegiatan['nama_kegiatan'],
                        'nama'     => $nama_final,
                        'nip'      => $nip,
                        'opd'      => $nama_opd_final,
                        'waktu'    => date('d M Y H:i:s', strtotime($jamSekarang)) . ' WITA',
                        'lokasi'   => $alamat_lokasi ?: ($kegiatan['nama_lokasi'] ?? 'Lokasi GPS'),
                        'coord'    => "{$lat}, {$lng}",
                    ]
                );

                if ($savedResult !== false) {
                    $foto_path = $uploadRelDir . '/' . $fileName;
                    $foto_size_kb = $savedResult;
                }
            }
        }

        if ((int)$kegiatan['wajib_foto'] === 1 && empty($foto_path)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Gagal memproses file foto. Pastikan file berupa gambar valid (JPG/PNG).'
            ]);
        }

        // Simpan ke tabel kegiatan_absensi (aman terhadap double-submit / race condition)
        $absensiRow = [
            'id_kegiatan'   => $kegiatan['id_kegiatan'],
            'id_pegawai'    => $id_pegawai,
            'nip'           => $nip,
            'nama_lengkap'  => $nama_final,
            'id_opd'        => $id_opd_final,
            'nama_opd'      => $nama_opd_final,
            'jabatan'       => $jabatan_final,
            'no_hp'         => $no_hp ?: null,
            'jam_absen'     => $jamSekarang,
            'latitude'      => $lat,
            'longitude'     => $lng,
            'alamat_lokasi' => $alamat_lokasi ?: ($kegiatan['nama_lokasi'] ?: "Koordinat: {$lat}, {$lng}"),
            'jarak_meter'   => $jarak,
            'foto_path'     => $foto_path,
            'foto_size_kb'  => $foto_size_kb,
            'device_info'   => substr((string)$this->request->getUserAgent()->getAgentString(), 0, 250),
            'catatan'       => $catatan ?: null,
            'created_at'    => $jamSekarang,
        ];

        try {
            $this->db->table('kegiatan_absensi')->insert($absensiRow);
        } catch (\Throwable $e) {
            // Bersihkan file foto yatim jika insert gagal (misal duplikat klik bersamaan)
            if ($targetAbsPath && is_file($targetAbsPath)) {
                @unlink($targetAbsPath);
            }
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => "NIP {$nip} ({$nama_final}) sudah tercatat hadir pada kegiatan ini."
            ]);
        }

        // Jika disetting Sinkron Presensi Harian (Predikat: Hadir Apel), otomatis catat ke tabel `presensi`
        $syncedApel = false;
        if ((int)($kegiatan['sinkron_presensi'] ?? 0) === 1 && !empty($id_pegawai)) {
            $syncedApel = KegiatanModel::syncPesertaToPresensi($kegiatan, $absensiRow);
        }

        // Set Cookie Anti-Titip Absen jika aktif
        if ((int)$kegiatan['lock_device'] === 1) {
            $this->response->setCookie($cookie_name, $nip, 86400);
        }

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Kehadiran Anda berhasil tercatat!',
            'receipt' => [
                'nama_lengkap'  => $nama_final,
                'nip'           => $nip,
                'nama_opd'      => $nama_opd_final,
                'jabatan'       => $jabatan_final ?: '-',
                'jam_absen'     => date('d M Y, H:i:s', strtotime($jamSekarang)) . ' WITA',
                'alamat_lokasi' => $alamat_lokasi ?: ($kegiatan['nama_lokasi'] ?: '-'),
                'koordinat'     => "{$lat}, {$lng}",
                'jarak_meter'   => $jarak,
                'foto_url'      => $foto_path ? base_url($foto_path) : null,
                'foto_size_kb'  => $foto_size_kb,
                'synced_apel'   => $syncedApel,
            ],
        ]);
    }

    /**
     * Server-Side GD Smart Image Compressor & Fallback Watermark Guard
     * Memastikan foto selalu terkompresi ringan (~50-120 KB) walau diunggah tanpa kompresi client.
     *
     * @return int|false Ukuran file dalam KB atau false jika gagal
     */
    private function compressAndSaveImage(string $rawData, string $targetPath, bool $alreadyWatermarked, array $meta)
    {
        $src = @imagecreatefromstring($rawData);
        if (!$src) {
            return false;
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
        $maxDim = 900;

        $newW = $origW;
        $newH = $origH;
        if ($origW > $maxDim || $origH > $maxDim) {
            if ($origW >= $origH) {
                $newW = $maxDim;
                $newH = (int)round($origH * ($maxDim / $origW));
            } else {
                $newH = $maxDim;
                $newW = (int)round($origW * ($maxDim / $origH));
            }
        }

        $dst = imagecreatetruecolor($newW, $newH);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
        imagedestroy($src);

        // Jika client belum memberi watermark (misal JS fallback), tambahkan stamp GD di bawah foto
        if (!$alreadyWatermarked) {
            $barHeight = 76;
            $overlay = imagecolorallocatealpha($dst, 15, 23, 42, 35);
            imagefilledrectangle($dst, 0, max(0, $newH - $barHeight), $newW, $newH, $overlay);

            $amber = imagecolorallocate($dst, 251, 191, 36);
            $white = imagecolorallocate($dst, 255, 255, 255);
            $cyan  = imagecolorallocate($dst, 103, 232, 249);

            $yStart = max(8, $newH - $barHeight + 8);
            imagestring($dst, 3, 12, $yStart, substr($meta['kegiatan'] . ' | ' . $meta['waktu'], 0, 75), $amber);
            imagestring($dst, 3, 12, $yStart + 18, substr($meta['nama'] . ' (' . $meta['nip'] . ')', 0, 75), $white);
            imagestring($dst, 2, 12, $yStart + 36, substr($meta['opd'], 0, 85), $white);
            imagestring($dst, 2, 12, $yStart + 52, substr('Lok: ' . $meta['lokasi'] . ' [' . $meta['coord'] . ']', 0, 85), $cyan);
        }

        // Simpan sebagai JPEG terkompresi progresif
        imageinterlace($dst, true);
        $quality = 72;
        imagejpeg($dst, $targetPath, $quality);

        // Jika masih > 180 KB, turunkan sedikit kualitasnya agar super hemat storage server
        if (is_file($targetPath) && filesize($targetPath) > 180 * 1024) {
            imagejpeg($dst, $targetPath, 58);
        }

        imagedestroy($dst);

        return is_file($targetPath) ? max(1, (int)ceil(filesize($targetPath) / 1024)) : false;
    }

    private function calculate_distance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earth_radius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earth_radius * $c;
    }
}
