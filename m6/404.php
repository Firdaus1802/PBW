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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <script src="<?= asset_url('assets/js/theme.js') ?>"></script>
    <style>
        body {
            min-height: 100vh; display: flex; align-items: center; justify-content: center;
            background: linear-gradient(145deg, #CBD5E1 0%, #E2E8F0 50%, #F1F5F9 100%);
            color: #0F172A; font-family: -apple-system, BlinkMacSystemFont, "SF Pro Display", "SF Pro Text", "Segoe UI", sans-serif;
            padding: 24px; position: relative; overflow: hidden;
        }
        [data-theme="dark"] body {
            background: linear-gradient(145deg, #05070B 0%, #0F172A 55%, #1E293B 100%);
            color: #F8FAFC;
        }
        body::before, body::after {
            content: ''; position: fixed; width: 380px; height: 380px; border-radius: 50%;
            pointer-events: none; filter: blur(75px); z-index: 0; opacity: 0.6;
        }
        body::before { top: -110px; left: -90px; background: radial-gradient(circle, rgba(148, 163, 184, 0.55), transparent 68%); }
        body::after { bottom: -110px; right: -90px; background: radial-gradient(circle, rgba(100, 116, 139, 0.45), transparent 68%); }
        .card-404 {
            position: relative; z-index: 1;
            max-width: 400px; width: 100%; border-radius: 28px; padding: 36px 28px; text-align: center;
            background: rgba(255, 255, 255, 0.52);
            backdrop-filter: blur(32px) saturate(180%);
            -webkit-backdrop-filter: blur(32px) saturate(180%);
            border: 1.5px solid rgba(255, 255, 255, 0.78);
            box-shadow: 0 28px 64px rgba(15, 23, 42, 0.14), inset 0 1.5px 0 rgba(255, 255, 255, 0.9);
        }
        [data-theme="dark"] .card-404 {
            background: rgba(15, 23, 42, 0.56);
            border-color: rgba(255, 255, 255, 0.18);
            box-shadow: 0 28px 64px rgba(0, 0, 0, 0.55), inset 0 1.5px 0 rgba(255, 255, 255, 0.2);
        }
        .icon-404 {
            width: 56px; height: 56px; border-radius: 16px; margin: 0 auto 16px;
            display: flex; align-items: center; justify-content: center; font-size: 24px;
            background: rgba(255, 255, 255, 0.7); border: 1px solid rgba(255, 255, 255, 0.9);
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
        }
        [data-theme="dark"] .icon-404 {
            background: rgba(255, 255, 255, 0.1); border-color: rgba(255, 255, 255, 0.2); color: #F8FAFC;
        }
        .btn-ios-back {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            background: #0F172A; color: #FFFFFF; border-radius: 14px; padding: 11px 24px;
            font-size: 14px; font-weight: 600; text-decoration: none;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.18); transition: transform 0.18s ease, opacity 0.18s ease;
        }
        [data-theme="dark"] .btn-ios-back { background: #FFFFFF; color: #090A0F; }
        .btn-ios-back:hover { opacity: 0.92; transform: translateY(-1px); color: #FFFFFF; }
        [data-theme="dark"] .btn-ios-back:hover { color: #090A0F; }
    </style>
</head>
<body>
    <div class="card-404">
        <div class="icon-404"><i class="bi bi-compass"></i></div>
        <div class="fw-bold mb-1" style="font-size: 46px; letter-spacing: -2px; line-height: 1;">404</div>
        <h5 class="fw-bold mb-2">Halaman Tidak Ditemukan</h5>
        <p class="small opacity-75 mb-4">Tautan yang Anda buka tidak tersedia atau sudah dipindahkan.</p>
        <a href="<?= base_url('index.php') ?>" class="btn-ios-back">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke DompetKu</span>
        </a>
    </div>
</body>
</html>
