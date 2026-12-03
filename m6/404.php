<?php
require_once __DIR__ . '/config/koneksi.php';
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Halaman Tidak Ditemukan | DompetKu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="<?= asset_url('assets/js/theme.js') ?>"></script>
    <style>
        body {
            min-height: 100vh; display: flex; align-items: center; justify-content: center;
            background: #F2F2F7; color: #0F172A; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            padding: 24px;
        }
        [data-theme="dark"] body { background: #0B0C10; color: #F8FAFC; }
        .card-404 {
            max-width: 400px; width: 100%; border-radius: 22px; padding: 34px 28px; text-align: center;
            background: #FFFFFF; border: 1px solid rgba(15,23,42,0.08); box-shadow: 0 20px 40px rgba(15,23,42,0.08);
        }
        [data-theme="dark"] .card-404 { background: #161820; border-color: rgba(255,255,255,0.1); }
    </style>
</head>
<body>
    <div class="card-404">
        <div class="fw-bold mb-2" style="font-size: 46px; letter-spacing: -2px;">404</div>
        <h5 class="fw-bold mb-2">Halaman Tidak Ditemukan</h5>
        <p class="small opacity-75 mb-4">Tautan yang Anda buka tidak tersedia atau sudah dipindahkan.</p>
        <a href="<?= base_url('index.php') ?>" class="btn btn-dark px-4 py-2" style="border-radius: 12px; font-weight: 600;">Kembali ke DompetKu</a>
    </div>
</body>
</html>
