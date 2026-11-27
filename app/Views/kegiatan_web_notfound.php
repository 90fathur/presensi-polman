<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Link Kegiatan Tidak Ditemukan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card border-0 shadow-lg rounded-4 p-4 text-center" style="max-width: 400px;">
        <div class="text-danger mb-3">
            <i class="fas fa-calendar-times fa-4x"></i>
        </div>
        <h5 class="fw-bold">Kegiatan Tidak Ditemukan</h5>
        <p class="text-muted small mb-0"><?= esc($pesan ?? 'Tautan absensi tidak valid atau sudah dihapus.') ?></p>
    </div>
</body>

</html>
