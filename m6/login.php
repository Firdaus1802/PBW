<?php
require_once __DIR__ . '/config/koneksi.php';

$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$is_mobile_device = preg_match('/(android|iphone|ipad|ipod|mobile|blackberry|iemobile|opera mini)/i', $ua);

if (!isset($_SESSION['user_id']) && isset($_COOKIE['dompetku_remember'])) {
    $cookie_data = explode(':', $_COOKIE['dompetku_remember']);
    if (count($cookie_data) === 2) {
        $saved_uid = (int)$cookie_data[0];
        $saved_tok = $cookie_data[1];
        try {
            $stmt_auto = $pdo->prepare("SELECT * FROM users WHERE id_user = ?");
            $stmt_auto->execute([$saved_uid]);
            $u_auto = $stmt_auto->fetch();
            if ($u_auto) {
                $expected_tok = hash('sha256', $u_auto['id_user'] . $u_auto['password'] . 'dompetku_pbw_secret');
                if (hash_equals($expected_tok, $saved_tok)) {
                    $_SESSION['user_id']      = $u_auto['id_user'];
                    $_SESSION['username']     = $u_auto['username'];
                    $_SESSION['nama_lengkap'] = $u_auto['nama_lengkap'];
                    dompetku_sync_trx_cookie($pdo, $u_auto['id_user']);
                    
                    if ($is_mobile_device) {
                        header("Location: " . base_url("index.php"));
                    } else {
                        header("Location: " . base_url("dashboard.php"));
                    }
                    exit;
                }
            }
        } catch (PDOException $e) {
        }
    }
}

if (isset($_SESSION['user_id'])) {
    if ($is_mobile_device) {
        header("Location: " . base_url("index.php"));
    } else {
        header("Location: " . base_url("dashboard.php"));
    }
    exit;
}

$error_msg = '';
$success_msg = '';

if (isset($_GET['msg']) && $_GET['msg'] === 'logged_out') {
    $success_msg = 'Anda telah berhasil keluar dari sistem.';
} elseif (isset($_GET['msg']) && $_GET['msg'] === 'registered') {
    $success_msg = 'Akun berhasil dibuat! Silakan masuk dengan akun baru Anda.';
} elseif (isset($_GET['msg']) && $_GET['msg'] === 'pw_reset_ok') {
    $success_msg = 'Kata sandi berhasil direset! Silakan masuk dengan kata sandi baru Anda.';
}

try {
    $pdo->exec("ALTER TABLE users ADD COLUMN recovery_hash VARCHAR(255) NULL");
} catch (Throwable $ignore_rec_col) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['guest_demo'])) {
    try {
        $guest_user = 'guest_' . bin2hex(random_bytes(3));
        $guest_pass = password_hash(bin2hex(random_bytes(8)), PASSWORD_BCRYPT);
        $pdo->prepare("INSERT INTO users (username, password, nama_lengkap) VALUES (?, ?, ?)")
            ->execute([$guest_user, $guest_pass, 'Tamu Demo']);
        $guest_id = (int)$pdo->lastInsertId();
        if ($guest_id > 0) {
            session_regenerate_id(true);
            $_SESSION['user_id']      = $guest_id;
            $_SESSION['username']     = $guest_user;
            $_SESSION['nama_lengkap'] = 'Tamu Demo';
            $_SESSION['is_guest_demo'] = true;

            $sess_payload = [
                'id_user'       => $guest_id,
                'username'      => $guest_user,
                'nama_lengkap'  => 'Tamu Demo',
                'password_hash' => $guest_pass,
                'exp'           => time() + (86400 * 30)
            ];
            dompetku_set_secure_cookie('dompetku_session', dompetku_sign_payload($sess_payload));
            $remember_token = hash('sha256', $guest_id . $guest_pass . 'dompetku_pbw_secret');
            dompetku_set_secure_cookie('dompetku_remember', $guest_id . ':' . $remember_token, time() + (86400 * 30));
            dompetku_sync_trx_cookie($pdo, $guest_id);
            dompetku_sync_vault($pdo, $guest_id);

            $target_guest = ((isset($_POST['client_is_mobile']) && $_POST['client_is_mobile'] === '1') || $is_mobile_device)
                ? base_url("index.php")
                : base_url("dashboard.php");
            header("Location: " . $target_guest);
            exit;
        }
    } catch (Throwable $e_guest) {
        error_log("Gagal mode tamu: " . $e_guest->getMessage());
        $error_msg = 'Gagal memulai mode tamu. Silakan coba lagi.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['reset_password_action'])) {
    $r_user = strtolower(trim(sanitize($_POST['reset_username'] ?? '')));
    $r_code = strtoupper(trim($_POST['recovery_code'] ?? ''));
    $r_new  = trim($_POST['new_password'] ?? '');
    $r_conf = trim($_POST['confirm_password'] ?? '');

    if ($r_user === '' || $r_code === '' || strlen($r_new) < 6) {
        $error_msg = 'Lengkapi username, kode pemulihan, dan kata sandi baru minimal 6 karakter.';
    } elseif ($r_new !== $r_conf) {
        $error_msg = 'Konfirmasi kata sandi baru tidak cocok.';
    } else {
        try {
            $st_r = $pdo->prepare("SELECT id_user, recovery_hash FROM users WHERE LOWER(username) = LOWER(?) LIMIT 1");
            $st_r->execute([$r_user]);
            $ru = $st_r->fetch();
            if ($ru && !empty($ru['recovery_hash']) && password_verify($r_code, $ru['recovery_hash'])) {
                $new_hash = password_hash($r_new, PASSWORD_BCRYPT);
                $pdo->prepare("UPDATE users SET password = ? WHERE id_user = ?")->execute([$new_hash, (int)$ru['id_user']]);
                header("Location: " . base_url("login.php?msg=pw_reset_ok"));
                exit;
            }
            $error_msg = 'Username atau Kode Pemulihan tidak valid.';
        } catch (Throwable $e_reset) {
            error_log("Gagal reset password: " . $e_reset->getMessage());
            $error_msg = 'Terjadi kesalahan saat mereset kata sandi.';
        }
    }
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$fail_key = 'login_fails_' . md5($ip);
$fails = $_SESSION[$fail_key] ?? ['count' => 0, 'last_time' => 0];

if ($fails['count'] >= 5 && (time() - $fails['last_time']) < 60) {
    $remaining = 60 - (time() - $fails['last_time']);
    $error_msg = 'Terlalu banyak percobaan login gagal. Mohon tunggu ' . $remaining . ' detik demi keamanan.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf_token()) {
    $error_msg = 'Sesi formulir kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['guest_demo']) && !isset($_POST['reset_password_action'])) {
    $username = strtolower(trim(sanitize($_POST['username'] ?? '')));
    $password = trim($_POST['password'] ?? '');

    if (!empty($username) && !empty($password)) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(username) = LOWER(?)");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if (!$user && isset($_COOKIE['dompetku_vault'])) {
                $cached_vault = dompetku_verify_payload($_COOKIE['dompetku_vault']);
                if ($cached_vault && strtolower($cached_vault['username'] ?? '') === $username) {
                    if (password_verify($password, $cached_vault['password_hash'])) {
                        $u_restore = $pdo->prepare("INSERT OR REPLACE INTO users (id_user, username, password, nama_lengkap) VALUES (?, ?, ?, ?)");
                        $u_restore->execute([$cached_vault['id_user'], $cached_vault['username'], $cached_vault['password_hash'], $cached_vault['nama_lengkap']]);
                        $user = [
                            'id_user'      => $cached_vault['id_user'],
                            'username'     => $cached_vault['username'],
                            'nama_lengkap' => $cached_vault['nama_lengkap'],
                            'password'     => $cached_vault['password_hash']
                        ];
                        if (!empty($cached_vault['items'])) {
                            $ins_v = $pdo->prepare("INSERT OR IGNORE INTO transaksi (id_transaksi, id_user, id_kategori, tanggal, judul, jenis, jumlah, catatan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                            foreach ($cached_vault['items'] as $item) {
                                $ins_v->execute([
                                    $item['id_transaksi'],
                                    (int)$cached_vault['id_user'],
                                    $item['id_kategori'],
                                    $item['tanggal'],
                                    $item['judul'],
                                    $item['jenis'],
                                    $item['jumlah'],
                                    $item['catatan'] ?? ''
                                ]);
                            }
                        }
                    }
                }
            }

            if (!$user && isset($_COOKIE['dompetku_session'])) {
                $cached_sess = dompetku_verify_payload($_COOKIE['dompetku_session']);
                if ($cached_sess && strtolower($cached_sess['username'] ?? '') === $username) {
                    $u_restore = $pdo->prepare("INSERT OR REPLACE INTO users (id_user, username, password, nama_lengkap) VALUES (?, ?, ?, ?)");
                    $u_restore->execute([$cached_sess['id_user'], $cached_sess['username'], $cached_sess['password_hash'], $cached_sess['nama_lengkap']]);
                    $user = [
                        'id_user'      => $cached_sess['id_user'],
                        'username'     => $cached_sess['username'],
                        'nama_lengkap' => $cached_sess['nama_lengkap'],
                        'password'     => $cached_sess['password_hash']
                    ];
                }
            }

            if ($user && password_verify($password, $user['password'])) {
                unset($_SESSION[$fail_key]);
                session_regenerate_id(true);

                $_SESSION['user_id']      = (int)$user['id_user'];
                $_SESSION['username']     = $user['username'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];

                $sess_payload = [
                    'id_user'       => (int)$user['id_user'],
                    'username'      => $user['username'],
                    'nama_lengkap'  => $user['nama_lengkap'],
                    'password_hash' => $user['password'],
                    'exp'           => time() + (86400 * 30)
                ];
                dompetku_set_secure_cookie('dompetku_session', dompetku_sign_payload($sess_payload));

                $remember_token = hash('sha256', $user['id_user'] . $user['password'] . 'dompetku_pbw_secret');
                dompetku_set_secure_cookie('dompetku_remember', $user['id_user'] . ':' . $remember_token, time() + (86400 * 30));
                dompetku_sync_trx_cookie($pdo, $user['id_user']);
                dompetku_sync_vault($pdo, $user['id_user']);
                
                $client_is_mobile = (isset($_POST['client_is_mobile']) && $_POST['client_is_mobile'] === '1') || $is_mobile_device;
                $target_url = $client_is_mobile ? base_url("index.php") : base_url("dashboard.php");
                $sel_name = htmlspecialchars($user['nama_lengkap'] ?: $user['username']);
                ?>
<!DOCTYPE html>
<html lang="id" data-theme="dark" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Mengautentikasi - DompetKu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= asset_url('assets/css/ios-theme.css') ?>" rel="stylesheet">
    <script src="<?= base_url('assets/js/theme.js') ?>"></script>
    <noscript><meta http-equiv="refresh" content="1;url=<?= $target_url ?>"></noscript>
    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(145deg, #05070B 0%, #0F172A 55%, #1E293B 100%);
            color: #F8FAFC;
            font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", "SF Pro Display", "Segoe UI", Roboto, sans-serif;
            overflow: hidden;
            margin: 0;
            padding: 24px;
        }
        [data-theme="light"] body, [data-bs-theme="light"] body {
            background: linear-gradient(145deg, #CBD5E1 0%, #E2E8F0 50%, #F1F5F9 100%);
            color: #0F172A;
        }
        .auth-vault-card {
            background: rgba(15, 23, 42, 0.56);
            backdrop-filter: blur(32px) saturate(180%);
            -webkit-backdrop-filter: blur(32px) saturate(180%);
            border: 1.5px solid rgba(255, 255, 255, 0.18);
            border-radius: 28px;
            padding: 40px 28px;
            text-align: center;
            max-width: 380px;
            width: 100%;
            box-shadow: 0 28px 64px rgba(0, 0, 0, 0.55), inset 0 1.5px 0 rgba(255, 255, 255, 0.2);
            animation: authCardScale 0.5s cubic-bezier(0.16, 1, 0.3, 1) both;
            position: relative;
        }
        [data-theme="light"] .auth-vault-card, [data-bs-theme="light"] .auth-vault-card {
            background: rgba(255, 255, 255, 0.52);
            border: 1.5px solid rgba(255, 255, 255, 0.78);
            box-shadow: 0 28px 64px rgba(15, 23, 42, 0.14), inset 0 1.5px 0 rgba(255, 255, 255, 0.9);
        }
        .apple-wallet-showcase {
            position: relative;
            width: 110px;
            height: 104px;
            margin: 0 auto 20px auto;
            display: flex;
            align-items: center;
            justify-content: center;
            perspective: 600px;
        }
        .haptic-ring {
            position: absolute;
            border-radius: 50%;
            border: 1.5px solid rgba(255, 255, 255, 0.45);
            opacity: 0;
            pointer-events: none;
            z-index: 0;
        }
        .haptic-ring-1 {
            width: 80px;
            height: 80px;
            animation: hapticWave1 2.2s cubic-bezier(0.16, 1, 0.3, 1) infinite;
        }
        .haptic-ring-2 {
            width: 105px;
            height: 105px;
            animation: hapticWave2 2.2s cubic-bezier(0.16, 1, 0.3, 1) infinite;
        }
        @keyframes hapticWave1 {
            0%, 55% {
                transform: scale(0.65);
                opacity: 0;
            }
            62% {
                opacity: 0.55;
            }
            82% {
                transform: scale(1.15);
                opacity: 0;
            }
            100% {
                opacity: 0;
            }
        }
        @keyframes hapticWave2 {
            0%, 60% {
                transform: scale(0.7);
                opacity: 0;
            }
            68% {
                opacity: 0.35;
            }
            90% {
                transform: scale(1.3);
                opacity: 0;
            }
            100% {
                opacity: 0;
            }
        }
        .apple-wallet-svg {
            position: relative;
            z-index: 1;
            transform-origin: center bottom;
            animation: awWalletBounce 2.2s cubic-bezier(0.25, 1, 0.5, 1) infinite;
        }
        .aw-money-item {
            transform-origin: center center;
            animation: awInsertMoney 2.2s cubic-bezier(0.25, 1, 0.5, 1) infinite;
        }
        @keyframes awInsertMoney {
            0% {
                transform: translateY(-26px) scale(0.92) rotate(-2deg);
                opacity: 0;
            }
            22% {
                opacity: 1;
                transform: translateY(-16px) scale(1) rotate(0deg);
            }
            60% {
                transform: translateY(22px) scale(0.96);
                opacity: 1;
            }
            85% {
                transform: translateY(27px) scale(0.92);
                opacity: 0.9;
            }
            100% {
                transform: translateY(30px) scale(0.88);
                opacity: 0;
            }
        }
        @keyframes awWalletBounce {
            0%, 50% {
                transform: scale(1);
            }
            62% {
                transform: scale(1.06, 0.94);
            }
            75% {
                transform: scale(0.97, 1.02);
            }
            88% {
                transform: scale(1.01, 0.99);
            }
            100% {
                transform: scale(1);
            }
        }
        .aw-card-shimmer {
            animation: awShimmerSweep 2.2s ease-in-out infinite;
        }
        @keyframes awShimmerSweep {
            0%, 25% {
                transform: translateX(-40px);
                opacity: 0;
            }
            45% {
                opacity: 0.6;
            }
            65% {
                transform: translateX(40px);
                opacity: 0;
            }
            100% {
                opacity: 0;
            }
        }
        .aw-clasp-gleam {
            animation: awClaspSparkle 2.2s ease-in-out infinite;
        }
        @keyframes awClaspSparkle {
            0%, 60% {
                opacity: 0.2;
                transform: scale(0.8);
            }
            70% {
                opacity: 1;
                transform: scale(1.5);
            }
            85%, 100% {
                opacity: 0.2;
                transform: scale(0.8);
            }
        }
        .apple-sec-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 16px;
            border-radius: 99px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.18);
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 1.4px;
            color: #FFFFFF;
            margin-bottom: 16px;
            text-transform: uppercase;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
        }
        [data-theme="light"] .apple-sec-badge, [data-bs-theme="light"] .apple-sec-badge {
            background: rgba(0, 0, 0, 0.06);
            border: 1px solid rgba(0, 0, 0, 0.14);
            color: #0F172A;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }
        .apple-sec-icon {
            font-size: 12px;
            color: #CBD5E1;
        }
        [data-theme="light"] .apple-sec-icon, [data-bs-theme="light"] .apple-sec-icon {
            color: #475569;
        }
        .auth-title {
            font-size: 21px;
            font-weight: 700;
            letter-spacing: -0.4px;
            margin-bottom: 6px;
        }
        .auth-subtitle {
            font-size: 13px;
            color: #94A3B8;
            margin-bottom: 22px;
        }
        [data-theme="light"] .auth-subtitle, [data-bs-theme="light"] .auth-subtitle {
            color: #64748B;
        }
        .auth-progress-track {
            width: 100%;
            height: 4.5px;
            border-radius: 99px;
            background: rgba(255, 255, 255, 0.08);
            overflow: hidden;
            position: relative;
        }
        [data-theme="light"] .auth-progress-track, [data-bs-theme="light"] .auth-progress-track {
            background: rgba(0, 0, 0, 0.06);
        }
        .auth-progress-bar {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, rgba(255, 255, 255, 0.2) 0%, #FFFFFF 50%, rgba(255, 255, 255, 0.9) 100%);
            border-radius: 99px;
            box-shadow: 0 0 14px rgba(255, 255, 255, 0.85);
            animation: fillLaserProgress 1.9s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        [data-theme="light"] .auth-progress-bar, [data-bs-theme="light"] .auth-progress-bar {
            background: linear-gradient(90deg, rgba(15, 23, 42, 0.2) 0%, #0F172A 50%, rgba(15, 23, 42, 0.9) 100%);
            box-shadow: 0 0 10px rgba(15, 23, 42, 0.5);
        }
        @keyframes authCardScale {
            0% { opacity: 0; transform: scale(0.92) translateY(16px); }
            100% { opacity: 1; transform: scale(1) translateY(0); }
        }
        @keyframes fillLaserProgress {
            0% { width: 0%; }
            100% { width: 100%; }
        }
    </style>
</head>
<body>
    <div class="auth-vault-card">
        <div class="apple-wallet-showcase">
            <div class="haptic-ring haptic-ring-1"></div>
            <div class="haptic-ring haptic-ring-2"></div>
            <svg class="apple-wallet-svg" viewBox="0 0 120 110" width="100" height="92" fill="none" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <linearGradient id="awLeatherBack" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#2D303D"/>
                        <stop offset="50%" stop-color="#1B1C24"/>
                        <stop offset="100%" stop-color="#101117"/>
                    </linearGradient>
                    <linearGradient id="awLeatherFront" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#242633"/>
                        <stop offset="50%" stop-color="#161820"/>
                        <stop offset="100%" stop-color="#0B0C10"/>
                    </linearGradient>
                    <linearGradient id="awCardGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#FFFFFF"/>
                        <stop offset="40%" stop-color="#F1F5F9"/>
                        <stop offset="70%" stop-color="#CBD5E1"/>
                        <stop offset="100%" stop-color="#94A3B8"/>
                    </linearGradient>
                    <linearGradient id="awGoldChip" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#FDE68A"/>
                        <stop offset="50%" stop-color="#D97706"/>
                        <stop offset="100%" stop-color="#78350F"/>
                    </linearGradient>
                    <linearGradient id="awPlatinumClasp" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#FFFFFF"/>
                        <stop offset="50%" stop-color="#E2E8F0"/>
                        <stop offset="100%" stop-color="#64748B"/>
                    </linearGradient>
                    <linearGradient id="shimmerBeam" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%" stop-color="rgba(255,255,255,0)"/>
                        <stop offset="50%" stop-color="rgba(255,255,255,0.7)"/>
                        <stop offset="100%" stop-color="rgba(255,255,255,0)"/>
                    </linearGradient>
                    <filter id="billShadow" x="-10%" y="-10%" width="120%" height="140%">
                        <feDropShadow dx="0" dy="4" stdDeviation="3" flood-color="#000000" flood-opacity="0.45"/>
                    </filter>
                </defs>
                <ellipse cx="60" cy="72" rx="46" ry="16" fill="rgba(255,255,255,0.05)"/>
                <g class="aw-wallet-back-group">
                    <rect x="18" y="38" width="84" height="58" rx="10" fill="url(#awLeatherBack)" stroke="rgba(255,255,255,0.16)" stroke-width="1.4"/>
                    <rect x="22" y="42" width="76" height="50" rx="7" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="1" stroke-dasharray="2 3"/>
                </g>
                <g class="aw-money-item" filter="url(#billShadow)">
                    <rect x="30" y="10" width="60" height="38" rx="7" fill="url(#awCardGrad)" stroke="rgba(255,255,255,0.8)" stroke-width="1"/>
                    <rect x="37" y="18" width="10" height="7.5" rx="2" fill="#CBD5E1" stroke="rgba(15,23,42,0.18)" stroke-width="0.6"/>
                    <text x="77" y="24" font-family="-apple-system, SF Pro Text, sans-serif" font-size="6.5" font-weight="700" fill="#0F172A" text-anchor="end" opacity="0.7">DompetKu</text>
                    <line x1="37" y1="31" x2="54" y2="31" stroke="#475569" stroke-width="1.2" stroke-linecap="round"/>
                    <line x1="37" y1="35" x2="48" y2="35" stroke="#94A3B8" stroke-width="1" stroke-linecap="round"/>
                    <rect class="aw-card-shimmer" x="30" y="10" width="60" height="38" rx="7" fill="url(#shimmerBeam)" opacity="0.45"/>
                </g>
                <g class="aw-wallet-front-group">
                    <rect x="18" y="52" width="84" height="46" rx="10" fill="url(#awLeatherFront)" stroke="rgba(255,255,255,0.22)" stroke-width="1.4"/>
                    <rect x="22" y="56" width="76" height="38" rx="7" fill="none" stroke="rgba(255,255,255,0.12)" stroke-width="1" stroke-dasharray="2 3"/>
                    <line x1="26" y1="60" x2="94" y2="60" stroke="rgba(255,255,255,0.08)" stroke-width="1"/>
                    <text x="27" y="88" font-family="-apple-system, SF Pro Text, sans-serif" font-size="6" font-weight="700" fill="rgba(255,255,255,0.45)" letter-spacing="0.8">DOMPETKU</text>
                    <text x="93" y="88" font-family="-apple-system, SF Pro Text, sans-serif" font-size="5" font-weight="600" fill="rgba(255,255,255,0.28)" text-anchor="end" letter-spacing="0.5">LEATHER</text>
                </g>
            </svg>
        </div>
        <div>
            <span class="apple-sec-badge">
                <span class="apple-sec-icon"><i class="bi bi-shield-check"></i></span>
                Akses Diverifikasi
            </span>
        </div>
        <div class="auth-title">Selamat Datang, <?= $sel_name ?></div>
        <div class="auth-subtitle">Sinkronisasi brankas kas Anda...</div>
        <div class="auth-progress-track">
            <div class="auth-progress-bar"></div>
        </div>
    </div>
    <script>
        setTimeout(function() {
            window.location.replace("<?= $target_url ?>");
        }, 2100);
    </script>
    <script>
    (function() {
        const showcase = document.getElementById('authShowcase');
        const scene = document.getElementById('scene3d');
        const coin = document.getElementById('coin3d');
        const wallet = document.getElementById('wallet3d');
        const atm = document.getElementById('atmCard3d');
        const glare = document.getElementById('cardGlare');
        if (!showcase || !scene || !coin || !wallet || !atm) return;

        let cardPopped = false;
        let activeBillValue = 100000;
        window.setBillAmount = function(val, grad, label, btnEl) {
            activeBillValue = val;
            document.querySelectorAll('.bill-opt-btn').forEach(b => { b.style.background = 'transparent'; b.style.fontWeight = '600'; });
            if (btnEl) { btnEl.style.background = 'rgba(255,255,255,0.2)'; btnEl.style.fontWeight = '700'; }
            coin.style.background = grad;
            const spans = coin.querySelectorAll('span');
            if (spans[1]) spans[1].textContent = label;
            cardPopped = false;
            coin.style.opacity = '1';
            coin.style.transform = 'translate3d(0px, 0px, 42px) rotate(-6deg)';
            atm.style.opacity = '0';
            atm.classList.remove('popped');
            setIslandState(false, 'DompetKu Siap');
            wallet.style.width = '146px';
            wallet.style.height = '74px';
            const wBack = document.getElementById('walletBackLayer');
            if (wBack) { wBack.style.opacity = '0'; wBack.style.width = '146px'; wBack.style.height = '74px'; }
        };
        showcase.addEventListener('mousemove', (e) => {
            const rect = scene.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            const rotY = Math.max(-14, Math.min(14, ((x - rect.width / 2) / (rect.width / 2)) * 12));
            const rotX = Math.max(-10, Math.min(10, -((y - rect.height / 2) / (rect.height / 2)) * 10));
            scene.style.transform = `rotateY(${rotY}deg) rotateX(${rotX}deg)`;

            const cx = Math.max(-105, Math.min(105, x - rect.width / 2));
            const cy = Math.max(-10, Math.min(130, y - 32));
            const armSvgPath = document.getElementById('lgDynamicArmPath');
            if (!cardPopped) {
                coin.style.transform = `translate3d(${cx}px, ${cy}px, 42px) rotate(-6deg)`;
                if (armSvgPath) {
                    const hx = Math.max(108, 142 + cx);
                    const hy = 34 + cy;
                    const qx = Math.max(118, (92 + hx) / 2 + 22);
                    const qy = Math.max(hy + 26, 178);
                    armSvgPath.setAttribute('d', `M92 182 Q${qx} ${qy} ${hx} ${hy}`);
                    armSvgPath.style.opacity = '1';
                }
            }

            const wRect = wallet.getBoundingClientRect();
            const nearWallet = (e.clientX >= wRect.left && e.clientX <= wRect.right && e.clientY >= wRect.top - 15 && e.clientY <= wRect.bottom);
            if (nearWallet && !cardPopped) {
                cardPopped = true;
                coin.style.opacity = '0';
                coin.style.transform = `translate3d(0px, 115px, 10px) scale(0.5)`;
                if (armSvgPath) armSvgPath.style.opacity = '0';
                wallet.style.width = '196px';
                wallet.style.height = '96px';
                wallet.style.transform = 'translateZ(26px) scale(1.04, 0.96)';
                setTimeout(() => { wallet.style.transform = 'translateZ(26px) scale(1)'; }, 180);
                const wBack = document.getElementById('walletBackLayer');
                if (wBack) {
                    wBack.style.width = '196px';
                    wBack.style.height = '96px';
                    wBack.style.opacity = '1';
                    wBack.style.transform = 'translateY(-14px) translateZ(8px)';
                }
                atm.style.opacity = '1';
                atm.style.transform = 'translateY(-54px) scale(1) translateZ(16px)';
                atm.classList.add('popped');
                setIslandState(true, '+ Rp ' + activeBillValue.toLocaleString('id-ID') + ' Masuk');
                const wr = document.getElementById('walletRipple');
                if (wr) { wr.classList.remove('active'); void wr.offsetWidth; wr.classList.add('active'); }
                document.querySelectorAll('.spark-dot').forEach(s => { s.classList.remove('active'); void s.offsetWidth; s.classList.add('active'); });
                document.querySelectorAll('.guy-glint').forEach(g => { g.style.transform = 'translateX(84px) skewX(-22deg)'; });
                const guyEl = document.getElementById('guy3d');
                if (guyEl) {
                    guyEl.style.transition = 'transform 0.3s cubic-bezier(0.22, 1, 0.36, 1)';
                    guyEl.style.transform = 'translateZ(26px) translateY(-6px)';
                    setTimeout(() => { guyEl.style.transform = 'translateZ(26px) translateY(0px)'; }, 260);
                }
                const amtEl = document.getElementById('atmAmountText');
                if (amtEl) {
                    let cur = 0;
                    const stepSize = Math.ceil(activeBillValue / 14);
                    const step = () => {
                        cur = Math.min(activeBillValue, cur + stepSize);
                        amtEl.textContent = '+ Rp ' + cur.toLocaleString('id-ID');
                        if (cur < activeBillValue) requestAnimationFrame(step);
                    };
                    requestAnimationFrame(step);
                }
                const gm = document.getElementById('guyMouth3d');
                if (gm) {
                    gm.style.height = '10px';
                    gm.style.background = '#FFFFFF';
                    gm.style.border = '1.5px solid #7F1D1D';
                    gm.style.borderRadius = '2px 2px 12px 12px';
                }
            }

            if (glare && cardPopped) {
                const px = Math.max(0, Math.min(100, (x / rect.width) * 100));
                const py = Math.max(0, Math.min(100, (y / rect.height) * 100));
                glare.style.background = `radial-gradient(circle at ${px}% ${py}%, rgba(255,255,255,0.28) 0%, transparent 62%)`;
            }
        });

        const pwInput = document.getElementById('inputPassword');
        const userInput = document.querySelector('input[name="username"]');
        const guyEl2 = document.getElementById('guy3d');
        const glassesEl = document.getElementById('guySunglasses');
        const eyeBtn = document.querySelector('.auth-eye-btn');
        const pL = document.getElementById('pupilLeft');
        const pR = document.getElementById('pupilRight');
        function setPupils(px, py) {
            if (pL) pL.style.transform = `translate(${px}px, ${py}px)`;
            if (pR) pR.style.transform = `translate(${px}px, ${py}px)`;
        }
        function updatePrivacyPeek() {
            if (!pwInput || !guyEl2) return;
            const isShown = pwInput.type === 'text';
            const isFocused = document.activeElement === pwInput;
            guyEl2.style.transition = 'transform 0.35s cubic-bezier(0.22, 1, 0.36, 1)';
            const eyesUnder = document.getElementById('guyEyesUnder');
            if (isShown || isFocused) {
                if (glassesEl) glassesEl.style.transform = 'translateY(-15px) rotate(6deg)';
                if (eyesUnder) eyesUnder.style.opacity = '1';
                guyEl2.style.transform = 'translateZ(26px) rotateY(14deg) scale(1)';
                setPupils(2, 0.5);
            } else {
                if (glassesEl) glassesEl.style.transform = 'translateY(0px) rotate(0deg)';
                if (eyesUnder) eyesUnder.style.opacity = '0';
                guyEl2.style.transform = 'translateZ(26px) rotateY(0deg) scale(1)';
                setPupils(0, 0);
            }
        }
        if (pwInput && guyEl2) {
            pwInput.addEventListener('focus', updatePrivacyPeek);
            pwInput.addEventListener('blur', () => {
                setTimeout(updatePrivacyPeek, 120);
                const ch = document.getElementById('capsLockHint');
                if (ch) ch.classList.add('d-none');
            });
            pwInput.addEventListener('keyup', (e) => {
                const ch = document.getElementById('capsLockHint');
                if (ch && e.getModifierState) {
                    ch.classList.toggle('d-none', !e.getModifierState('CapsLock'));
                }
            });
        }
        if (eyeBtn) {
            eyeBtn.addEventListener('click', () => setTimeout(updatePrivacyPeek, 20));
        }
        if (userInput && guyEl2) {
            userInput.addEventListener('input', () => {
                const len = Math.min(20, userInput.value.length);
                guyEl2.style.transform = `translateZ(26px) rotateY(${-8 + len * 0.4}deg)`;
                setPupils(-1.5 + (len * 0.1), 0.5);
            });
            userInput.addEventListener('blur', () => {
                guyEl2.style.transform = 'translateZ(26px) rotateY(0deg)';
                setPupils(0, 0);
            });
        }
        document.addEventListener('mousemove', (e) => {
            if (!guyEl2 || document.activeElement === pwInput) return;
            const r = guyEl2.getBoundingClientRect();
            const dx = Math.max(-2.2, Math.min(2.2, (e.clientX - (r.left + r.width / 2)) / 80));
            const dy = Math.max(-2, Math.min(2, (e.clientY - (r.top + 45)) / 80));
            setPupils(dx, dy);
        });

        wallet.style.cursor = 'pointer';
        wallet.title = 'Klik dompet untuk ulangi animasi';
        wallet.addEventListener('click', (ev) => {
            if (!cardPopped) return;
            ev.stopPropagation();
            cardPopped = false;
            coin.style.opacity = '1';
            coin.style.transform = 'translate3d(0px, 0px, 42px) rotate(-6deg)';
            const armSvgPath = document.getElementById('lgDynamicArmPath');
            if (armSvgPath) {
                armSvgPath.setAttribute('d', 'M92 182 Q132 154 145 58');
                armSvgPath.style.opacity = '1';
            }
            atm.style.opacity = '0';
            atm.style.transform = 'translateY(32px) scale(0.82) translateZ(14px)';
            atm.classList.remove('popped');
            wallet.style.width = '146px';
            wallet.style.height = '74px';
            const wBack = document.getElementById('walletBackLayer');
            if (wBack) {
                wBack.style.opacity = '0';
                wBack.style.width = '146px';
                wBack.style.height = '74px';
                wBack.style.transform = 'translateY(0px) translateZ(8px)';
            }
            const gm = document.getElementById('guyMouth3d');
            if (gm) {
                gm.style.height = '7px';
                gm.style.background = 'transparent';
                gm.style.border = 'none';
                gm.style.borderBottom = '2.8px solid #8C4A2F';
                gm.style.borderRadius = '0 0 12px 12px';
            }
            setIslandState(false, 'DompetKu Siap');
        });

        showcase.addEventListener('click', () => {
            if (!cardPopped) {
                cardPopped = true;
                coin.style.opacity = '0';
                coin.style.transform = 'translate3d(0px, 115px, 10px) scale(0.5)';
                wallet.style.width = '196px';
                wallet.style.height = '96px';
                wallet.style.transform = 'translateZ(26px) scale(1.04, 0.96)';
                setTimeout(() => { wallet.style.transform = 'translateZ(26px) scale(1)'; }, 180);
                const wBack = document.getElementById('walletBackLayer');
                if (wBack) {
                    wBack.style.width = '196px';
                    wBack.style.height = '96px';
                    wBack.style.opacity = '1';
                    wBack.style.transform = 'translateY(-14px) translateZ(8px)';
                }
                atm.style.opacity = '1';
                atm.style.transform = 'translateY(-54px) scale(1) translateZ(16px)';
                atm.classList.add('popped');
                setIslandState(true, '+ Rp ' + activeBillValue.toLocaleString('id-ID') + ' Masuk');
                const wr = document.getElementById('walletRipple');
                if (wr) { wr.classList.remove('active'); void wr.offsetWidth; wr.classList.add('active'); }
                document.querySelectorAll('.spark-dot').forEach(s => { s.classList.remove('active'); void s.offsetWidth; s.classList.add('active'); });
                document.querySelectorAll('.guy-glint').forEach(g => { g.style.transform = 'translateX(84px) skewX(-22deg)'; });
                const gm = document.getElementById('guyMouth3d');
                if (gm) {
                    gm.style.height = '10px';
                    gm.style.background = '#FFFFFF';
                    gm.style.border = '1.5px solid #7F1D1D';
                    gm.style.borderRadius = '2px 2px 12px 12px';
                }
                const amtEl = document.getElementById('atmAmountText');
                if (amtEl) {
                    let cur = 0;
                    const stepSize = Math.ceil(activeBillValue / 14);
                    const step = () => {
                        cur = Math.min(activeBillValue, cur + stepSize);
                        amtEl.textContent = '+ Rp ' + cur.toLocaleString('id-ID');
                        if (cur < activeBillValue) requestAnimationFrame(step);
                    };
                    requestAnimationFrame(step);
                }
            }
        });

        const atmAmtEl = document.getElementById('atmAmountText');
        let balanceMasked = false;
        if (atm) {
            atm.style.pointerEvents = 'auto';
            atm.style.cursor = 'pointer';
            atm.title = 'Klik untuk sembunyikan/tampilkan nominal';
            atm.addEventListener('click', (ev) => {
                ev.stopPropagation();
                balanceMasked = !balanceMasked;
                if (atmAmtEl) {
                    atmAmtEl.textContent = balanceMasked ? '+ Rp •••••••' : '+ Rp ' + activeBillValue.toLocaleString('id-ID');
                }
            });
        }

        function setIslandState(active, text) {
            const isl = document.getElementById('statusIsland');
            const dot = document.getElementById('islandDot');
            const txt = document.getElementById('islandText');
            if (isl) isl.classList.toggle('active', active);
            if (dot) dot.style.background = active ? '#FACC15' : '#94A3B8';
            if (txt) txt.textContent = text;
        }

        const loginFormEl = document.querySelector('form[action*="login.php"], form');
        if (userInput) {
            const savedUser = localStorage.getItem('dompetku_last_user');
            if (savedUser && !userInput.value) userInput.value = savedUser;
            userInput.addEventListener('keydown', (ev) => {
                if (ev.key === 'Enter' && pwInput) {
                    ev.preventDefault();
                    pwInput.focus();
                }
            });
        }
        if (loginFormEl) {
            loginFormEl.addEventListener('submit', () => {
                if (userInput && userInput.value.trim()) {
                    localStorage.setItem('dompetku_last_user', userInput.value.trim());
                }
            });
        }

        showcase.addEventListener('mouseleave', () => {
            scene.style.transform = 'rotateY(0deg) rotateX(0deg)';
            cardPopped = false;
            coin.style.opacity = '1';
            coin.style.transform = 'translate3d(0px, 0px, 42px) rotate(-6deg)';
            atm.style.opacity = '0';
            atm.style.transform = 'translateY(32px) scale(0.82) translateZ(14px)';
            atm.classList.remove('popped');
            setIslandState(false, 'DompetKu Siap');
            document.querySelectorAll('.spark-dot').forEach(s => s.classList.remove('active'));
            const amtEl = document.getElementById('atmAmountText');
            if (amtEl) amtEl.textContent = '+ Rp 0';
            wallet.style.width = '146px';
            wallet.style.height = '74px';
            const wBack = document.getElementById('walletBackLayer');
            if (wBack) {
                wBack.style.width = '146px';
                wBack.style.height = '74px';
                wBack.style.opacity = '0';
                wBack.style.transform = 'translateY(0px) translateZ(8px)';
            }
            const armSvgPath = document.getElementById('lgDynamicArmPath');
            if (armSvgPath) {
                armSvgPath.setAttribute('d', 'M92 184 Q122 140 145 58');
                armSvgPath.style.opacity = '1';
            }
            document.querySelectorAll('.guy-glint').forEach(g => { g.style.transform = 'translateX(0px) skewX(-22deg)'; });
            const gm = document.getElementById('guyMouth3d');
            if (gm) {
                gm.style.height = '6px';
                gm.style.background = 'transparent';
                gm.style.border = 'none';
                gm.style.borderBottom = '2.5px solid #8C4A2F';
                gm.style.borderRadius = '0 0 12px 12px';
            }
        });
    })();
    </script>
</body>
</html>
<?php
                exit;
            } else {
                $fails['count'] = (time() - $fails['last_time'] > 60) ? 1 : ($fails['count'] + 1);
                $fails['last_time'] = time();
                $_SESSION[$fail_key] = $fails;
                $error_msg = 'Username atau kata sandi tidak sesuai. Silakan periksa kembali.';
            }
        } catch (PDOException $e) {
            $error_msg = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    } else {
        $error_msg = 'Silakan isi username dan kata sandi.';
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#0C0D12" id="metaThemeColor">
    <title>Masuk - DompetKu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= asset_url('assets/css/ios-theme.css') ?>" rel="stylesheet">
    <script src="<?= base_url('assets/js/theme.js') ?>"></script>

    <style>
        :root, [data-theme="dark"], [data-bs-theme="dark"] {
            --auth-bg: #0C0D12;
            --auth-card-bg: #141620;
            --auth-border: rgba(255, 255, 255, 0.08);
            --auth-border-focus: rgba(255, 255, 255, 0.28);
            --auth-focus-ring: rgba(255, 255, 255, 0.06);
            --auth-input-bg: #1A1D27;
            --auth-text-title: #F8FAFC;
            --auth-text-label: #94A3B8;
            --auth-text-muted: #64748B;
            --auth-text-body: #F8FAFC;
            --auth-placeholder: #475569;
            --auth-btn-primary-bg: #FFFFFF;
            --auth-btn-primary-text: #090A0F;
            --auth-btn-sec-bg: #1C1E2A;
            --auth-btn-sec-text: #CBD5E1;
            --auth-btn-sec-border: rgba(255, 255, 255, 0.08);
            --auth-icon-bg: #1C1E2A;
            --auth-icon-color: #F8FAFC;
            --auth-icon-border: rgba(255, 255, 255, 0.1);
            --auth-shadow: 0 16px 40px rgba(0, 0, 0, 0.5);
        }

        [data-theme="light"], [data-bs-theme="light"] {
            --auth-bg: #F8F9FA;
            --auth-card-bg: #FFFFFF;
            --auth-border: #E2E8F0;
            --auth-border-focus: #0F172A;
            --auth-focus-ring: rgba(15, 23, 42, 0.06);
            --auth-input-bg: #F8FAFC;
            --auth-text-title: #0F172A;
            --auth-text-label: #475569;
            --auth-text-muted: #64748B;
            --auth-text-body: #0F172A;
            --auth-placeholder: #94A3B8;
            --auth-btn-primary-bg: #0F172A;
            --auth-btn-primary-text: #FFFFFF;
            --auth-btn-sec-bg: #F1F5F9;
            --auth-btn-sec-text: #334155;
            --auth-btn-sec-border: #E2E8F0;
            --auth-icon-bg: #F1F5F9;
            --auth-icon-color: #0F172A;
            --auth-icon-border: #E2E8F0;
            --auth-shadow: 0 10px 30px rgba(0, 0, 0, 0.04), 0 1px 3px rgba(0, 0, 0, 0.02);
        }

        * {
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            background-color: var(--auth-bg);
            color: var(--auth-text-body);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            transition: background-color 0.25s ease, color 0.25s ease;
        }

        .auth-container {
            width: 100%;
            max-width: 390px;
        }

        .auth-input-group {
            background: rgba(255, 255, 255, 0.55) !important;
            backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.75) !important;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05), inset 0 1px 0 rgba(255, 255, 255, 0.85);
            transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
        }
        [data-theme="dark"] .auth-input-group {
            background: rgba(30, 41, 59, 0.52) !important;
            border-color: rgba(255, 255, 255, 0.16) !important;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25), inset 0 1px 0 rgba(255, 255, 255, 0.1);
        }
        .btn-auth-outline, .btn-auth-secondary {
            background: rgba(255, 255, 255, 0.5) !important;
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.75) !important;
        }
        [data-theme="dark"] .btn-auth-outline, [data-theme="dark"] .btn-auth-secondary {
            background: rgba(30, 41, 59, 0.5) !important;
            border-color: rgba(255, 255, 255, 0.16) !important;
        }
        .auth-input-group:focus-within {
            box-shadow: 0 0 0 3.5px rgba(15, 23, 42, 0.12);
        }
        [data-theme="dark"] .auth-input-group:focus-within {
            box-shadow: 0 0 0 3.5px rgba(248, 250, 252, 0.14);
        }
        body {
            position: relative;
            overflow-x: hidden;
            background: linear-gradient(145deg, #CBD5E1 0%, #E2E8F0 50%, #F1F5F9 100%) !important;
        }
        [data-theme="dark"] body {
            background: linear-gradient(145deg, #05070B 0%, #0F172A 55%, #1E293B 100%) !important;
        }
        body::before, body::after {
            content: '';
            position: fixed;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            pointer-events: none;
            filter: blur(75px);
            z-index: 0;
            opacity: 0.65;
        }
        body::before {
            top: -110px; left: -90px;
            background: radial-gradient(circle, rgba(148, 163, 184, 0.55), transparent 68%);
        }
        body::after {
            bottom: -110px; right: -90px;
            background: radial-gradient(circle, rgba(100, 116, 139, 0.45), transparent 68%);
        }
        .auth-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 900px;
        }
        .auth-card {
            background-color: rgba(255, 255, 255, 0.48) !important;
            backdrop-filter: blur(32px) saturate(180%);
            -webkit-backdrop-filter: blur(32px) saturate(180%);
            border: 1.5px solid rgba(255, 255, 255, 0.78) !important;
            border-radius: 26px;
            padding: 0;
            box-shadow: 0 28px 64px rgba(15, 23, 42, 0.14), inset 0 1.5px 0 rgba(255, 255, 255, 0.9);
            overflow: hidden;
            display: grid;
            grid-template-columns: 1fr;
            transition: background-color 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
        }
        [data-theme="dark"] .auth-card {
            background-color: rgba(15, 23, 42, 0.56) !important;
            border-color: rgba(255, 255, 255, 0.18) !important;
            box-shadow: 0 28px 64px rgba(0, 0, 0, 0.55), inset 0 1.5px 0 rgba(255, 255, 255, 0.2);
        }
        .auth-left {
            padding: 32px 26px;
        }
        @keyframes cardSweep {
            0% { transform: translateX(-140%) skewX(-22deg); }
            100% { transform: translateX(240%) skewX(-22deg); }
        }
        @keyframes sparkFloat {
            0% { transform: translateY(8px) scale(0.4); opacity: 0; }
            40% { opacity: 1; }
            100% { transform: translateY(-22px) scale(1.1); opacity: 0; }
        }
        @keyframes auroraPulse {
            0%, 100% { transform: translate(0, 0) scale(1); opacity: 0.65; }
            50% { transform: translate(12px, -10px) scale(1.12); opacity: 0.95; }
        }
        @keyframes walletRipple {
            0% { transform: scale(0.85); opacity: 0.7; }
            100% { transform: scale(1.45); opacity: 0; }
        }
        @keyframes atmHover {
            0%, 100% { transform: translateY(-54px) scale(1) translateZ(16px); }
            50% { transform: translateY(-60px) scale(1.015) translateZ(20px); }
        }
        #atmCard3d.popped {
            animation: atmHover 3s ease-in-out 0.45s infinite;
            border-color: rgba(255, 255, 255, 0.45) !important;
            box-shadow: 0 22px 44px rgba(15, 23, 42, 0.28) !important;
        }
        .auth-grid-bg {
            position: absolute; inset: 0; pointer-events: none;
            background-image: radial-gradient(rgba(255,255,255,0.08) 1px, transparent 1px);
            background-size: 20px 20px;
            mask-image: radial-gradient(circle at 50% 50%, black 35%, transparent 80%);
        }
        [data-theme="light"] .auth-grid-bg {
            background-image: radial-gradient(rgba(15,23,42,0.08) 1px, transparent 1px);
        }
        .auth-3d-badge {
            position: absolute; top: 18px; right: 20px;
            background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.16);
            backdrop-filter: blur(8px); border-radius: 999px; padding: 4px 10px;
            font-size: 10.5px; font-weight: 600; color: rgba(248,250,252,0.85); pointer-events: none;
        }
        [data-theme="light"] .auth-3d-badge {
            background: rgba(15,23,42,0.06); border-color: rgba(15,23,42,0.14); color: #0F172A;
        }
        @keyframes cardEntrance {
            0% { opacity: 0; transform: translateY(18px) scale(0.98); }
            100% { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes coinIdle {
            0%, 100% { margin-top: 0px; }
            50% { margin-top: -7px; }
        }
        .auth-card {
            animation: cardEntrance 0.55s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        #coin3d {
            animation: coinIdle 2.6s ease-in-out infinite;
        }
        .btn-auth-secondary, .btn-auth-outline {
            transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.22s ease, background-color 0.2s ease !important;
        }
        .btn-auth-secondary:hover, .btn-auth-outline:hover {
            transform: translateY(-1.5px);
            box-shadow: 0 8px 18px rgba(15, 23, 42, 0.12);
        }
        .ios-status-island {
            display: inline-flex; align-items: center; gap: 7px;
            background: rgba(15, 23, 42, 0.72); color: #F8FAFC;
            border: 1px solid rgba(255,255,255,0.16); backdrop-filter: blur(12px);
            border-radius: 999px; padding: 5px 12px; font-size: 11px; font-weight: 600;
            margin-bottom: 12px; transition: all 0.35s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .ios-status-island.active {
            background: rgba(15, 23, 42, 0.92);
            border-color: rgba(250, 204, 21, 0.55);
            transform: scale(1.04);
        }
        @keyframes authShake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-6px); }
            40%, 80% { transform: translateX(6px); }
        }
        .auth-card .alert-danger {
            animation: authShake 0.4s ease;
        }
        .auth-btn-primary {
            transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.22s ease, opacity 0.2s ease !important;
        }
        .auth-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 26px rgba(15, 23, 42, 0.28);
        }
        .auth-btn-primary:active {
            transform: translateY(0px) scale(0.98);
        }
        .wallet-ripple {
            position: absolute; inset: -6px; border-radius: 22px;
            border: 2px solid rgba(250, 204, 21, 0.7);
            opacity: 0; pointer-events: none;
        }
        .wallet-ripple.active {
            animation: walletRipple 0.65s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
        .auth-aurora {
            position: absolute; width: 300px; height: 300px; border-radius: 50%;
            background: radial-gradient(circle, rgba(56, 189, 248, 0.16) 0%, rgba(250, 204, 21, 0.12) 45%, transparent 70%);
            filter: blur(28px); pointer-events: none;
            animation: auroraPulse 6s ease-in-out infinite;
        }
        .atm-sweep {
            position: absolute; top: 0; bottom: 0; width: 45%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.35), transparent);
            transform: translateX(-140%) skewX(-22deg);
            pointer-events: none;
        }
        #atmCard3d.popped .atm-sweep {
            animation: cardSweep 0.9s cubic-bezier(0.22, 1, 0.36, 1) 0.15s 1;
        }
        .spark-dot {
            position: absolute; width: 6px; height: 6px; border-radius: 50%;
            opacity: 0; pointer-events: none; z-index: 6;
        }
        .spark-dot.active {
            animation: sparkFloat 0.75s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
        .auth-right {
            display: none;
            background: rgba(15, 23, 42, 0.48);
            color: #F8FAFC;
            padding: 34px;
            position: relative;
            overflow: hidden;
            flex-direction: column;
            justify-content: space-between;
            border-left: 1px solid rgba(255, 255, 255, 0.12);
        }
        [data-theme="light"] .auth-right {
            background: rgba(241, 245, 249, 0.45);
            color: #0F172A;
            border-left: 1px solid rgba(15, 23, 42, 0.08);
        }
        [data-theme="light"] .auth-right p,
        [data-theme="light"] .auth-right .auth-right-footer {
            color: #475569 !important;
        }
        [data-theme="light"] #atmCard3d {
            background: linear-gradient(135deg, #1E293B 0%, #0F172A 100%) !important;
            border-color: rgba(15, 23, 42, 0.2) !important;
            color: #FFFFFF !important;
        }
        @media (min-width: 768px) {
            .auth-card {
                grid-template-columns: 1.05fr 1fr;
            }
            .auth-left {
                padding: 38px 36px;
                order: 2;
            }
            .auth-right {
                display: flex;
                order: 1;
                border-left: none !important;
                border-right: 1px solid rgba(255, 255, 255, 0.35);
            }
        }
        @keyframes cardSweep {
            0% { transform: translateX(-140%) skewX(-22deg); }
            100% { transform: translateX(240%) skewX(-22deg); }
        }
        @keyframes sparkFloat {
            0% { transform: translateY(8px) scale(0.4); opacity: 0; }
            40% { opacity: 1; }
            100% { transform: translateY(-22px) scale(1.1); opacity: 0; }
        }
        @keyframes auroraPulse {
            0%, 100% { transform: translate(0, 0) scale(1); opacity: 0.65; }
            50% { transform: translate(12px, -10px) scale(1.12); opacity: 0.95; }
        }
        @keyframes walletRipple {
            0% { transform: scale(0.85); opacity: 0.7; }
            100% { transform: scale(1.45); opacity: 0; }
        }
        @keyframes atmHover {
            0%, 100% { transform: translateY(-54px) scale(1) translateZ(16px); }
            50% { transform: translateY(-60px) scale(1.015) translateZ(20px); }
        }
        #atmCard3d.popped {
            animation: atmHover 3s ease-in-out 0.45s infinite;
            border-color: rgba(255, 255, 255, 0.45) !important;
            box-shadow: 0 22px 44px rgba(15, 23, 42, 0.28) !important;
        }
        .auth-grid-bg {
            position: absolute; inset: 0; pointer-events: none;
            background-image: radial-gradient(rgba(255,255,255,0.08) 1px, transparent 1px);
            background-size: 20px 20px;
            mask-image: radial-gradient(circle at 50% 50%, black 35%, transparent 80%);
        }
        [data-theme="light"] .auth-grid-bg {
            background-image: radial-gradient(rgba(15,23,42,0.08) 1px, transparent 1px);
        }
        .auth-3d-badge {
            position: absolute; top: 18px; right: 20px;
            background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.16);
            backdrop-filter: blur(8px); border-radius: 999px; padding: 4px 10px;
            font-size: 10.5px; font-weight: 600; color: rgba(248,250,252,0.85); pointer-events: none;
        }
        [data-theme="light"] .auth-3d-badge {
            background: rgba(15,23,42,0.06); border-color: rgba(15,23,42,0.14); color: #0F172A;
        }
        @keyframes cardEntrance {
            0% { opacity: 0; transform: translateY(18px) scale(0.98); }
            100% { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes coinIdle {
            0%, 100% { margin-top: 0px; }
            50% { margin-top: -7px; }
        }
        .auth-card {
            animation: cardEntrance 0.55s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        #coin3d {
            animation: coinIdle 2.6s ease-in-out infinite;
        }
        .btn-auth-secondary, .btn-auth-outline {
            transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.22s ease, background-color 0.2s ease !important;
        }
        .btn-auth-secondary:hover, .btn-auth-outline:hover {
            transform: translateY(-1.5px);
            box-shadow: 0 8px 18px rgba(15, 23, 42, 0.12);
        }
        .ios-status-island {
            display: inline-flex; align-items: center; gap: 7px;
            background: rgba(15, 23, 42, 0.72); color: #F8FAFC;
            border: 1px solid rgba(255,255,255,0.16); backdrop-filter: blur(12px);
            border-radius: 999px; padding: 5px 12px; font-size: 11px; font-weight: 600;
            margin-bottom: 12px; transition: all 0.35s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .ios-status-island.active {
            background: rgba(15, 23, 42, 0.92);
            border-color: rgba(250, 204, 21, 0.55);
            transform: scale(1.04);
        }
        @keyframes authShake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-6px); }
            40%, 80% { transform: translateX(6px); }
        }
        .auth-card .alert-danger {
            animation: authShake 0.4s ease;
        }
        .auth-btn-primary {
            transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.22s ease, opacity 0.2s ease !important;
        }
        .auth-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 26px rgba(15, 23, 42, 0.28);
        }
        .auth-btn-primary:active {
            transform: translateY(0px) scale(0.98);
        }
        .wallet-ripple {
            position: absolute; inset: -6px; border-radius: 22px;
            border: 2px solid rgba(250, 204, 21, 0.7);
            opacity: 0; pointer-events: none;
        }
        .wallet-ripple.active {
            animation: walletRipple 0.65s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
        .auth-aurora {
            position: absolute; width: 300px; height: 300px; border-radius: 50%;
            background: radial-gradient(circle, rgba(56, 189, 248, 0.16) 0%, rgba(250, 204, 21, 0.12) 45%, transparent 70%);
            filter: blur(28px); pointer-events: none;
            animation: auroraPulse 6s ease-in-out infinite;
        }
        .atm-sweep {
            position: absolute; top: 0; bottom: 0; width: 45%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.35), transparent);
            transform: translateX(-140%) skewX(-22deg);
            pointer-events: none;
        }
        #atmCard3d.popped .atm-sweep {
            animation: cardSweep 0.9s cubic-bezier(0.22, 1, 0.36, 1) 0.15s 1;
        }
        .spark-dot {
            position: absolute; width: 6px; height: 6px; border-radius: 50%;
            opacity: 0; pointer-events: none; z-index: 6;
        }
        .spark-dot.active {
            animation: sparkFloat 0.75s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
        .auth-right {
                display: flex;
            }
        }
        @keyframes authFloat {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-8px); }
        }
        @keyframes authFloatAlt {
            0%, 100% { transform: translateY(0px) rotate(-2deg); }
            50% { transform: translateY(7px) rotate(2deg); }
        }
        .auth-float-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 16px;
            padding: 18px 20px;
            animation: authFloat 4s ease-in-out infinite;
        }
        .auth-float-pill {
            background: rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 999px;
            padding: 8px 14px;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            animation: authFloatAlt 5s ease-in-out infinite;
        }
        .alert-success, .auth-card .alert {
            background: var(--auth-input-bg, #F8FAFC) !important;
            color: var(--auth-text-primary, #0F172A) !important;
            border: 1px solid var(--auth-border) !important;
            border-radius: 12px !important;
        }

        .auth-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
        }

        .auth-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .auth-brand-icon {
            width: 42px;
            height: 42px;
            border-radius: 11px;
            background-color: var(--auth-icon-bg);
            border: 1px solid var(--auth-icon-border);
            color: var(--auth-icon-color);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            flex-shrink: 0;
            transition: all 0.2s ease;
        }

        .auth-brand-title {
            font-size: 19px;
            font-weight: 700;
            letter-spacing: -0.3px;
            margin: 0;
            color: var(--auth-text-title);
            line-height: 1.2;
        }

        .auth-brand-subtitle {
            font-size: 12px;
            color: var(--auth-text-muted);
            margin: 0;
        }

        .auth-theme-btn {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background-color: var(--auth-btn-sec-bg);
            border: 1px solid var(--auth-btn-sec-border);
            color: var(--auth-text-label);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 0.15s ease, background-color 0.2s ease;
            outline: none;
        }

        .auth-theme-btn:active {
            transform: scale(0.92);
        }

        .form-label-custom {
            font-size: 11.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: var(--auth-text-label);
            margin-bottom: 7px;
            display: block;
        }

        .auth-input-group {
            display: flex;
            align-items: center;
            background-color: var(--auth-input-bg);
            border: 1px solid var(--auth-border);
            border-radius: 10px;
            padding: 0 14px;
            height: 44px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .auth-input-group:focus-within {
            border-color: var(--auth-border-focus);
            box-shadow: 0 0 0 3px var(--auth-focus-ring);
        }

        .auth-input-group input {
            background: transparent;
            border: none;
            outline: none;
            width: 100%;
            font-size: 14px;
            color: var(--auth-text-body);
            font-family: inherit;
        }

        .auth-input-group input::placeholder {
            color: var(--auth-placeholder);
        }

        .auth-eye-btn {
            background: transparent;
            border: none;
            outline: none;
            color: var(--auth-text-muted);
            padding: 2px 0 2px 8px;
            font-size: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .btn-auth-primary {
            background-color: var(--auth-btn-primary-bg);
            color: var(--auth-btn-primary-text) !important;
            border: none;
            border-radius: 10px;
            height: 44px;
            width: 100%;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
            transition: opacity 0.15s ease, transform 0.15s ease;
            margin-top: 6px;
        }

        .btn-auth-primary:hover {
            opacity: 0.92;
        }

        .btn-auth-primary:active {
            transform: scale(0.99);
        }

        .btn-auth-secondary {
            background-color: var(--auth-btn-sec-bg);
            color: var(--auth-btn-sec-text) !important;
            border: 1px solid var(--auth-btn-sec-border);
            border-radius: 10px;
            height: 40px;
            width: 100%;
            font-size: 13px;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
            transition: background-color 0.15s ease, transform 0.15s ease;
            margin-top: 10px;
        }

        .btn-auth-secondary:hover {
            opacity: 0.9;
        }

        .btn-auth-secondary:active {
            transform: scale(0.99);
        }

        .auth-footer {
            margin-top: 24px;
            padding-top: 18px;
            border-top: 1px solid var(--auth-border);
            text-align: center;
            font-size: 11.5px;
            color: var(--auth-text-muted);
        }

        .auth-overlay {
            position: fixed;
            inset: 0;
            background: rgba(12, 13, 18, 0.85);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            z-index: 99999;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.25s ease;
        }

        .auth-overlay.show {
            opacity: 1;
            pointer-events: all;
        }
    </style>
</head>
<body>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-left">
            <div class="auth-header">
                <div class="auth-brand">
                    <div class="auth-brand-icon" style="border-radius: 13px; background: linear-gradient(145deg, #1E293B 0%, #090D16 100%); color: #FFFFFF; box-shadow: 0 8px 18px rgba(15, 23, 42, 0.25), inset 0 1px 0 rgba(255, 255, 255, 0.25);">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="4" rx="1.8" fill="rgba(255,255,255,0.45)"/>
                            <rect x="3" y="8" width="18" height="4" rx="1.8" fill="rgba(255,255,255,0.72)"/>
                            <rect x="3" y="11" width="18" height="9" rx="2.5" fill="#FFFFFF"/>
                            <path d="M9.5 14.5 C9.5 15.8 10.6 16.8 12 16.8 C13.4 16.8 14.5 15.8 14.5 14.5" stroke="#0F172A" stroke-width="1.6" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div>
                        <h1 class="auth-brand-title">DompetKu</h1>
                        <p class="auth-brand-subtitle">Sistem Kas Mahasiswa</p>
                    </div>
                </div>

                <button type="button" onclick="toggleTheme()" class="auth-theme-btn" title="Mode Tampilan">
                    <i class="theme-toggle-icon fs-6"></i>
                </button>
            </div>

            <?php if (!empty($error_msg)): ?>
                <div class="alert alert-danger rounded-3 py-2 px-3 small mb-3 border-0 d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <span><?= $error_msg ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($success_msg)): ?>
                <div class="alert alert-success rounded-3 py-2 px-3 small mb-3 border-0 d-flex align-items-center gap-2">
                    <i class="bi bi-check-circle-fill"></i>
                    <span><?= $success_msg ?></span>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" id="loginForm">
    <?= csrf_field() ?>
                <input type="hidden" name="client_is_mobile" id="clientIsMobile" value="0">

                <div class="mb-3">
                    <label class="form-label-custom">Username</label>
                    <div class="auth-input-group">
                        <input type="text" name="username" id="inputUsername" placeholder="Masukkan username" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" required autofocus>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <label class="form-label-custom mb-0">Kata Sandi</label>
                        <button type="button" class="btn btn-link p-0 text-decoration-none" style="font-size: 12px; color: var(--auth-text-muted);" data-bs-toggle="modal" data-bs-target="#modalLupaPassword">Lupa kata sandi?</button>
                    </div>
                    <div class="auth-input-group mt-2">
                        <input type="password" name="password" id="inputPassword" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
                        <button type="button" class="auth-eye-btn" onclick="togglePassVisibility()" tabindex="-1">
                            <i class="bi bi-eye" id="toggleEyeIcon"></i>
                        </button>
                    </div>
                    <small id="capsLockHint" class="d-none mt-1" style="font-size: 11px; color: #D97706;">
                        <i class="bi bi-capslock-fill me-1"></i>Caps Lock aktif
                    </small>
                </div>

                <button type="submit" class="btn-auth-primary">
                    <span>Masuk ke Sistem</span>
                    <i class="bi bi-arrow-right"></i>
                </button>
            </form>

            <form action="login.php" method="POST" class="mt-2" onsubmit="if(document.getElementById('guestIsMobile')) document.getElementById('guestIsMobile').value = (window.innerWidth < 992) ? '1' : '0';">
                <?= csrf_field() ?>
                <input type="hidden" name="guest_demo" value="1">
                <input type="hidden" name="client_is_mobile" id="guestIsMobile" value="0">
                <button type="submit" class="btn btn-outline-secondary w-100 py-2 rounded-3 fw-semibold d-flex align-items-center justify-content-center gap-2" style="font-size: 13px; border-color: var(--auth-input-border); color: var(--auth-text-title);">
                    <i class="bi bi-person-badge"></i>
                    <span>Coba Mode Tamu (Demo Terpisah)</span>
                </button>
            </form>

            <div class="text-center mt-3 pt-1">
                <span style="font-size: 13px; color: var(--auth-text-muted);">Belum punya akun?</span>
                <a href="<?= base_url('register.php') ?>" class="fw-semibold text-decoration-none ms-1" style="color: var(--auth-text-title); text-decoration: underline !important; font-size: 13px;">Daftar Akun Baru</a>
            </div>

            <div class="auth-footer">
                Universitas Gunadarma • Sistem Informasi PBW
            </div>
            </div>

            <div class="auth-right" id="authShowcase">
                <div class="auth-grid-bg"></div>
                <div>
                    <h4 class="fw-bold mb-1" style="letter-spacing: -0.5px; line-height: 1.25;">Kelola uang saku lebih rapi.</h4>
                    <p class="mb-0" style="color: rgba(248, 250, 252, 0.72); font-size: 13px;">Pantau pemasukan, pengeluaran harian, dan target tabungan.</p>
                </div>

                <div class="my-4 d-flex justify-content-center align-items-center position-relative" style="min-height: 250px; perspective: 1000px;">
                    <!-- Studio Ambient Spotlight -->
                    <div class="auth-aurora"></div>
                    <div id="scene3d" style="transform-style: preserve-3d; transition: transform 0.14s ease-out; width: 330px; height: 230px; position: relative; display: flex; align-items: flex-end; justify-content: space-between; padding: 0 10px;">

                        <!-- 4D Multi-Plane Sculpted Character (Apple Memoji / 4D Parallax) -->
                        <div id="guy3d" style="position: relative; width: 124px; height: 168px; transform: translateZ(26px); transform-style: preserve-3d; flex-shrink: 0; display: flex; flex-direction: column; align-items: center; justify-content: flex-end;">
                            <!-- Ground Contact Shadow -->
                            <div style="position: absolute; bottom: -8px; width: 96px; height: 16px; border-radius: 50%; background: radial-gradient(ellipse at center, rgba(15, 23, 42, 0.45) 0%, transparent 72%); filter: blur(5px); pointer-events: none; transform: translateZ(-4px);"></div>

                            <!-- Back Hair / Taper Fade Base (Z: 12px) -->
                            <svg viewBox="0 0 100 72" width="84" height="60" style="position: absolute; top: 8px; left: 20px; z-index: 2; transform: translateZ(12px); pointer-events: none; overflow: visible;">
                                <defs>
                                    <linearGradient id="hairFadeBase" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#334155"/>
                                        <stop offset="55%" stop-color="#0F172A"/>
                                        <stop offset="100%" stop-color="#020617"/>
                                    </linearGradient>
                                </defs>
                                <path d="M16 32 C12 20 22 6 50 6 C78 6 88 20 84 32 L82 48 C79 44 76 34 74 28 C64 22 36 22 26 28 C24 34 21 44 18 48 Z" fill="url(#hairFadeBase)"/>
                            </svg>

                            <!-- 4D Sculpted Head + Ears (Z: 18px) -->
                            <div style="position: relative; z-index: 3; display: flex; align-items: center; justify-content: center; transform-style: preserve-3d; transform: translateZ(18px); margin-top: 22px;">
                                <!-- Left 3D Ear -->
                                <div style="width: 11px; height: 19px; border-radius: 9px 2px 2px 9px; background: radial-gradient(circle at 35% 35%, #F8D1B5 0%, #DF9E74 65%, #B8734B 100%); box-shadow: inset 2px 2px 4px rgba(255,255,255,0.35), inset -2px -2px 4px rgba(120,53,15,0.35), -2px 4px 8px rgba(0,0,0,0.22); margin-right: -4px; transform: translateZ(-4px); display: flex; align-items: center; justify-content: center;">
                                    <div style="width: 4.5px; height: 9px; border-radius: 4px; background: rgba(140, 74, 47, 0.35);"></div>
                                </div>

                                <!-- 3D Masculine Sculpted Face -->
                                <div style="width: 64px; height: 70px; border-radius: 28px 28px 24px 24px / 26px 26px 32px 32px; background: radial-gradient(circle at 34% 26%, #FFF5EC 0%, #FAD4B8 38%, #E5A57B 74%, #BD754E 100%); box-shadow: 0 16px 28px rgba(0,0,0,0.38), inset 2px 3px 6px rgba(255,255,255,0.65), inset -5px -9px 15px rgba(138, 66, 36, 0.4); position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center; transform-style: preserve-3d;">
                                    <!-- Forehead Hair Ambient Occlusion Shadow -->
                                    <div style="position: absolute; top: 0; left: 6px; right: 6px; height: 16px; border-radius: 22px 22px 0 0; background: linear-gradient(180deg, rgba(15,23,42,0.24) 0%, transparent 100%); pointer-events: none;"></div>
                                    <!-- Soft Subsurface Cheek Blush -->
                                    <div style="position: absolute; top: 38px; left: 6px; width: 12px; height: 7px; border-radius: 50%; background: radial-gradient(circle, rgba(244, 114, 114, 0.25) 0%, transparent 72%); pointer-events: none;"></div>
                                    <div style="position: absolute; top: 38px; right: 6px; width: 12px; height: 7px; border-radius: 50%; background: radial-gradient(circle, rgba(244, 114, 114, 0.25) 0%, transparent 72%); pointer-events: none;"></div>

                                    <!-- 3D Eyebrows (Z: 4px) -->
                                    <div style="display: flex; align-items: center; gap: 15px; margin-top: 10px; margin-bottom: 1px; z-index: 1; transform: translateZ(4px);">
                                        <div style="width: 13px; height: 3.5px; border-radius: 99px; background: linear-gradient(180deg, #334155 0%, #0F172A 100%); transform: rotate(-4deg); box-shadow: 0 1px 2px rgba(0,0,0,0.22);"></div>
                                        <div style="width: 13px; height: 3.5px; border-radius: 99px; background: linear-gradient(180deg, #334155 0%, #0F172A 100%); transform: rotate(4deg); box-shadow: 0 1px 2px rgba(0,0,0,0.22);"></div>
                                    </div>

                                    <!-- Real 3D Eyes Underneath (Z: 5px) -->
                                    <div id="guyEyesUnder" style="display: flex; align-items: center; gap: 12px; margin-top: 1px; margin-bottom: -15px; z-index: 1; opacity: 0; transition: opacity 0.2s ease; transform: translateZ(5px);">
                                        <div style="width: 12px; height: 12px; border-radius: 50%; background: radial-gradient(circle at 40% 35%, #FFFFFF 60%, #E2E8F0 100%); display: flex; align-items: center; justify-content: center; box-shadow: inset 0 2px 3px rgba(0,0,0,0.25), 0 1px 2px rgba(255,255,255,0.5);">
                                            <div id="pupilLeft" style="width: 6.5px; height: 6.5px; border-radius: 50%; background: radial-gradient(circle at 35% 35%, #334155 0%, #020617 100%); position: relative; transition: transform 0.1s ease-out;">
                                                <div style="width: 2.2px; height: 2.2px; border-radius: 50%; background: #FFFFFF; position: absolute; top: 1px; left: 1.2px;"></div>
                                            </div>
                                        </div>
                                        <div style="width: 12px; height: 12px; border-radius: 50%; background: radial-gradient(circle at 40% 35%, #FFFFFF 60%, #E2E8F0 100%); display: flex; align-items: center; justify-content: center; box-shadow: inset 0 2px 3px rgba(0,0,0,0.25), 0 1px 2px rgba(255,255,255,0.5);">
                                            <div id="pupilRight" style="width: 6.5px; height: 6.5px; border-radius: 50%; background: radial-gradient(circle at 35% 35%, #334155 0%, #020617 100%); position: relative; transition: transform 0.1s ease-out;">
                                                <div style="width: 2.2px; height: 2.2px; border-radius: 50%; background: #FFFFFF; position: absolute; top: 1px; left: 1.2px;"></div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 4D Floating Acetate Sunglasses (Z: 12px) -->
                                    <div id="guySunglasses" style="display: flex; align-items: center; gap: 0px; margin-top: 0px; position: relative; z-index: 3; transform: translateZ(12px); transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1); filter: drop-shadow(0 6px 9px rgba(0,0,0,0.42));">
                                        <div style="width: 26px; height: 17px; border-radius: 6px 6px 8px 8px; background: linear-gradient(155deg, #334155 0%, #0F172A 45%, #020617 100%); border: 1.6px solid #1E293B; box-shadow: inset 0 1.5px 2px rgba(255,255,255,0.28), inset 0 -2px 3px rgba(0,0,0,0.7); position: relative; overflow: hidden;">
                                            <div style="position: absolute; top: -3px; left: 3px; width: 12px; height: 22px; background: linear-gradient(90deg, rgba(255,255,255,0.2), transparent); transform: skewX(-24deg); pointer-events: none;"></div>
                                            <div style="position: absolute; top: 3px; left: 2px; width: 2.5px; height: 2.5px; border-radius: 50%; background: #CBD5E1; opacity: 0.75;"></div>
                                            <div class="guy-glint" style="position: absolute; top: -4px; left: -18px; width: 10px; height: 26px; background: rgba(255,255,255,0.85); transform: skewX(-22deg); transition: transform 0.5s ease;"></div>
                                        </div>
                                        <div style="width: 6px; height: 3.5px; background: linear-gradient(180deg, #334155 0%, #020617 100%); border-radius: 2px; margin-top: -5px; box-shadow: inset 0 1px 0 rgba(255,255,255,0.25);"></div>
                                        <div style="width: 26px; height: 17px; border-radius: 6px 6px 8px 8px; background: linear-gradient(155deg, #334155 0%, #0F172A 45%, #020617 100%); border: 1.6px solid #1E293B; box-shadow: inset 0 1.5px 2px rgba(255,255,255,0.28), inset 0 -2px 3px rgba(0,0,0,0.7); position: relative; overflow: hidden;">
                                            <div style="position: absolute; top: -3px; left: 3px; width: 12px; height: 22px; background: linear-gradient(90deg, rgba(255,255,255,0.2), transparent); transform: skewX(-24deg); pointer-events: none;"></div>
                                            <div style="position: absolute; top: 3px; right: 2px; width: 2.5px; height: 2.5px; border-radius: 50%; background: #CBD5E1; opacity: 0.75;"></div>
                                            <div class="guy-glint" style="position: absolute; top: -4px; left: -18px; width: 10px; height: 26px; background: rgba(255,255,255,0.85); transform: skewX(-22deg); transition: transform 0.5s ease;"></div>
                                        </div>
                                    </div>

                                    <!-- 3D Sculpted Nose (Z: 9px) -->
                                    <div style="width: 9px; height: 7px; border-radius: 50%; background: radial-gradient(circle at 38% 35%, #FFF0E5 0%, #E5A57B 65%, #B8734B 100%); box-shadow: 0 3px 4px rgba(120, 53, 15, 0.28); margin-top: 2px; transform: translateZ(9px);"></div>

                                    <!-- 3D Mouth (Z: 6px) -->
                                    <div id="guyMouth3d" style="width: 18px; height: 7px; border-bottom: 2.8px solid #8C4A2F; border-radius: 0 0 12px 12px; margin-top: 4px; box-shadow: 0 1px 0 rgba(255,255,255,0.28); transition: all 0.2s ease; transform: translateZ(6px);"></div>
                                </div>

                                <!-- Right 3D Ear -->
                                <div style="width: 11px; height: 19px; border-radius: 2px 9px 9px 2px; background: radial-gradient(circle at 65% 35%, #FAD4B8 0%, #D9956A 65%, #AC643D 100%); box-shadow: inset -2px 2px 4px rgba(255,255,255,0.3), inset 2px -2px 4px rgba(120,53,15,0.35), 2px 4px 8px rgba(0,0,0,0.22); margin-left: -4px; transform: translateZ(-4px); display: flex; align-items: center; justify-content: center;">
                                    <div style="width: 4.5px; height: 9px; border-radius: 4px; background: rgba(140, 74, 47, 0.35);"></div>
                                </div>
                            </div>

                            <!-- 4D Textured Comma / Layered Hair Crown (Z: 28px - overlaps forehead with real volume) -->
                            <svg viewBox="0 0 100 56" width="90" height="50" style="position: absolute; top: 4px; left: 17px; z-index: 5; transform: translateZ(28px); filter: drop-shadow(0 8px 12px rgba(0,0,0,0.42)); pointer-events: none; overflow: visible;">
                                <defs>
                                    <radialGradient id="hairLockMain" cx="35%" cy="22%" r="78%">
                                        <stop offset="0%" stop-color="#64748B"/>
                                        <stop offset="32%" stop-color="#334155"/>
                                        <stop offset="72%" stop-color="#0F172A"/>
                                        <stop offset="100%" stop-color="#020617"/>
                                    </radialGradient>
                                    <linearGradient id="hairLockShadow" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#1E293B"/>
                                        <stop offset="100%" stop-color="#020617"/>
                                    </linearGradient>
                                    <linearGradient id="hairSheen" x1="0%" y1="0%" x2="100%" y2="0%">
                                        <stop offset="0%" stop-color="rgba(255,255,255,0)"/>
                                        <stop offset="45%" stop-color="rgba(255,255,255,0.38)"/>
                                        <stop offset="100%" stop-color="rgba(255,255,255,0)"/>
                                    </linearGradient>
                                </defs>
                                <path d="M16 32 C12 16 24 4 46 3 C66 2 84 12 85 28 C86 35 83 41 79 44 C76 34 72 26 62 22 C48 16 30 22 18 35 Z" fill="url(#hairLockShadow)"/>
                                <path d="M18 36 C16 18 28 6 48 6 C65 6 78 14 82 26 C73 20 62 19 52 24 C42 29 36 37 26 39 C21 40 19 38 18 36 Z" fill="url(#hairLockMain)"/>
                                <path d="M52 10 C68 10 81 18 82 32 C82 37 78 40 73 37 C70 34 68 27 58 24 C50 22 46 14 52 10 Z" fill="url(#hairLockMain)"/>
                                <path d="M22 25 C28 16 40 13 48 16 C40 20 34 28 25 32 C21 34 20 29 22 25 Z" fill="url(#hairLockMain)"/>
                                <path d="M27 14 C38 8 56 8 68 15 C56 12 40 13 27 14 Z" fill="url(#hairSheen)"/>
                            </svg>

                            <!-- 3D Neck with Chin Ambient Occlusion (Z: 14px) -->
                            <div style="width: 20px; height: 14px; background: linear-gradient(180deg, #9A5833 0%, #D9956A 65%, #E5A57B 100%); box-shadow: inset 0 4px 5px rgba(80, 30, 10, 0.35); margin-top: -5px; z-index: 2; border-radius: 0 0 8px 8px; transform: translateZ(14px);"></div>

                            <!-- 4D Sculpted Tech-Fleece Jacket Torso (Z: 20px) -->
                            <div style="position: relative; width: 108px; height: 62px; border-radius: 34px 34px 18px 18px; background: radial-gradient(circle at 26% 16%, #64748B 0%, #334155 38%, #1E293B 72%, #090D16 100%); box-shadow: 0 18px 32px rgba(0,0,0,0.48), inset 2px 3px 6px rgba(255,255,255,0.34), inset -6px -8px 14px rgba(2,6,23,0.68); margin-top: -5px; z-index: 3; transform: translateZ(20px); display: flex; flex-direction: column; align-items: center; overflow: hidden;">
                                <div style="width: 38px; height: 14px; border-bottom: 2.5px solid rgba(255,255,255,0.22); border-left: 2px solid rgba(255,255,255,0.14); border-right: 2px solid rgba(255,255,255,0.14); border-radius: 0 0 16px 16px; background: linear-gradient(180deg, rgba(2,6,23,0.6) 0%, rgba(15,23,42,0.25) 100%); margin-top: 1px;"></div>
                                <div style="width: 2.5px; height: 44px; background: linear-gradient(180deg, rgba(203,213,225,0.45) 0%, rgba(15,23,42,0.8) 100%); margin-top: 1px; border-radius: 99px;"></div>
                            </div>
                        </div>

                        <!-- Dynamic 3D Shaded Arm (from shoulder to hand gripping bill) -->
                        <svg id="lgDynamicArmSvg" viewBox="0 0 330 230" width="330" height="230" style="position: absolute; inset: 0; pointer-events: none; z-index: 3; overflow: visible;">
                            <defs>
                                <linearGradient id="armSleeve3dGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#64748B"/>
                                    <stop offset="45%" stop-color="#334155"/>
                                    <stop offset="100%" stop-color="#090D16"/>
                                </linearGradient>
                            </defs>
                            <path id="lgDynamicArmPath" d="M92 182 Q132 154 145 58" stroke="url(#armSleeve3dGrad)" stroke-width="15" stroke-linecap="round" fill="none" style="filter: drop-shadow(0 8px 12px rgba(0,0,0,0.38)); transition: opacity 0.25s ease;"/>
                        </svg>

                        <!-- Right Side: Small Wallet -> Expands to 2-Layer Wallet + Pop-up 3D ATM Card -->
                        <div style="position: relative; width: 204px; height: 185px; display: flex; align-items: flex-end; justify-content: center;">
                            <!-- Layer 1 (Back Leather Pocket Layer) -->
                            <div id="walletBackLayer" style="position: absolute; bottom: 12px; width: 146px; height: 74px; border-radius: 12px; background: linear-gradient(160deg, #27272A 0%, #18181B 100%); border: 1px solid rgba(255,255,255,0.14); z-index: 1; transform: translateY(0px) translateZ(8px); opacity: 0; transition: all 0.4s cubic-bezier(0.22, 1, 0.36, 1);"></div>

                            <!-- Pure iOS Apple-Card Style Titanium Card -->
                            <div id="atmCard3d" style="position: absolute; bottom: 32px; width: 188px; height: 112px; border-radius: 14px; background: linear-gradient(135deg, rgba(255,255,255,0.92) 0%, rgba(226,232,240,0.88) 100%); border: 1px solid rgba(255,255,255,0.9); box-shadow: 0 18px 36px rgba(15,23,42,0.22); backdrop-filter: blur(20px); padding: 14px; display: flex; flex-direction: column; justify-content: space-between; overflow: hidden; transform: translateY(32px) scale(0.82) translateZ(14px); opacity: 0; transition: transform 0.45s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.35s ease; z-index: 2; pointer-events: none; color: #0F172A;">
                                <div class="atm-sweep"></div>
                                <div id="cardGlare" style="position: absolute; inset: 0; pointer-events: none; background: radial-gradient(circle at 50% 50%, rgba(255,255,255,0.5) 0%, transparent 62%); opacity: 0.75;"></div>
                                <div class="d-flex align-items-center justify-content-between">
                                    <div style="width: 24px; height: 17px; border-radius: 4px; background: linear-gradient(135deg, #CBD5E1 0%, #94A3B8 100%); border: 0.5px solid rgba(15,23,42,0.15);"></div>
                                    <span style="font-size: 10px; font-weight: 700; letter-spacing: -0.2px; opacity: 0.75;">DompetKu</span>
                                </div>
                                <div>
                                    <div style="font-size: 9.5px; opacity: 0.6;">Saldo Masuk</div>
                                    <div id="atmAmountText" class="fw-bold" style="font-size: 17px; letter-spacing: -0.5px;">+ Rp 0</div>
                                </div>
                            </div>

                            <!-- Layer 2 (Masculine Stitched Leather Bifold Wallet) -->
                            <div id="wallet3d" style="position: relative; width: 146px; height: 74px; border-radius: 12px; background: linear-gradient(160deg, #1F2937 0%, #09090B 100%); border: 1px solid rgba(255,255,255,0.18); box-shadow: 0 20px 40px rgba(0,0,0,0.45), inset 0 0 0 4px rgba(255,255,255,0.03); z-index: 3; display: flex; align-items: flex-end; justify-content: space-between; padding: 12px 16px; transform: translateZ(26px); transition: width 0.4s cubic-bezier(0.22, 1, 0.36, 1), height 0.4s cubic-bezier(0.22, 1, 0.36, 1), transform 0.3s cubic-bezier(0.22, 1, 0.36, 1);">
                                <div style="position: absolute; inset: 5px; border: 1px dashed rgba(255,255,255,0.14); border-radius: 8px; pointer-events: none;"></div>
                                <div style="font-size: 9.5px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: rgba(248,250,252,0.55);">DOMPETKU</div>
                                <div style="font-size: 9px; color: rgba(248,250,252,0.35);">LEATHER</div>
                            </div>
                        </div>

                        <!-- Floating iOS-Style Currency Pass with 3D Hand & Fingers Gripping -->
                        <div id="coin3d" style="position: absolute; top: 8px; left: 43%; width: 112px; height: 52px; border-radius: 14px; background: linear-gradient(135deg, rgba(225, 29, 72, 0.92) 0%, rgba(159, 18, 57, 0.95) 100%); backdrop-filter: blur(12px); border: 1px solid rgba(255,255,255,0.4); box-shadow: 0 14px 28px rgba(0,0,0,0.38), inset 0 1px 0 rgba(255,255,255,0.35); display: flex; flex-direction: column; justify-content: space-between; padding: 7px 11px 7px 16px; color: #FFFFFF; z-index: 4; transform: translateZ(42px) rotate(-6deg); transition: transform 0.1s ease-out, opacity 0.25s ease; pointer-events: none;">
                            <!-- 3D Hand + Thumb + Fingers Gripping Left Edge -->
                            <div style="position: absolute; left: -11px; top: 14px; width: 18px; height: 22px; border-radius: 9px; background: radial-gradient(circle at 35% 30%, #FFF1E6 0%, #F5C6A5 60%, #C6845C 100%); box-shadow: 0 4px 8px rgba(0,0,0,0.3); display: flex; flex-direction: column; justify-content: space-around; padding: 2px 0;">
                                <div style="width: 11px; height: 5px; border-radius: 4px; background: #F5C6A5; margin-left: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.2);"></div>
                                <div style="width: 12px; height: 5px; border-radius: 4px; background: #F5C6A5; margin-left: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.2);"></div>
                                <div style="width: 10px; height: 5px; border-radius: 4px; background: #E8B490; margin-left: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.2);"></div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between" style="font-size: 8.5px; font-weight: 700; letter-spacing: 0.6px; opacity: 0.85;">
                                <span>IDR</span>
                                <i class="bi bi-cash-stack"></i>
                            </div>
                            <span style="font-size: 13.5px; font-weight: 800; letter-spacing: -0.4px; line-height: 1;">Rp 100.000</span>
                        </div>

                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-between auth-right-footer" style="font-size: 12px; color: rgba(248, 250, 252, 0.55);">
                    <span>DompetKu</span>
                    <div class="d-flex align-items-center gap-1 p-1" style="background: rgba(120,120,128,0.16); border-radius: 999px;">
                        <button type="button" class="btn btn-sm py-0 px-2 border-0 bill-opt-btn" style="font-size: 10.5px; border-radius: 999px; background: transparent; color: inherit; font-weight: 600;" onclick="event.stopPropagation(); setBillAmount(50000, 'linear-gradient(135deg, rgba(14,165,233,0.92) 0%, rgba(3,105,161,0.95) 100%)', 'Rp 50.000', this)">50K</button>
                        <button type="button" class="btn btn-sm py-0 px-2 border-0 bill-opt-btn active" style="font-size: 10.5px; border-radius: 999px; background: rgba(255,255,255,0.2); color: inherit; font-weight: 700;" onclick="event.stopPropagation(); setBillAmount(100000, 'linear-gradient(135deg, rgba(225,29,72,0.92) 0%, rgba(159,18,57,0.95) 100%)', 'Rp 100.000', this)">100K</button>
                        <button type="button" class="btn btn-sm py-0 px-2 border-0 bill-opt-btn" style="font-size: 10.5px; border-radius: 999px; background: transparent; color: inherit; font-weight: 600;" onclick="event.stopPropagation(); setBillAmount(500000, 'linear-gradient(135deg, rgba(147,51,234,0.92) 0%, rgba(88,28,135,0.95) 100%)', 'Rp 500.000', this)">500K</button>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <div id="loginTransitionOverlay" class="auth-overlay">
        <div class="text-center px-4">
            <div class="spinner-border text-light mb-3" style="width: 2.2rem; height: 2.2rem; border-width: 2.5px;" role="status">
                <span class="visually-hidden">Memuat...</span>
            </div>
            <div class="fw-semibold text-white small">Memverifikasi Sesi...</div>
        </div>
    </div>

    <!-- Modal Lupa Kata Sandi (iOS Liquid Glass Sheet) -->
    <style>
        #modalLupaPassword .modal-backdrop,
        .modal-backdrop.show {
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }
        .ios-reset-sheet {
            background: rgba(255, 255, 255, 0.78) !important;
            backdrop-filter: blur(36px) saturate(180%);
            -webkit-backdrop-filter: blur(36px) saturate(180%);
            border: 1.5px solid rgba(255, 255, 255, 0.85) !important;
            border-radius: 28px !important;
            color: var(--auth-text-title);
            box-shadow: 0 28px 64px rgba(15, 23, 42, 0.22), inset 0 1.5px 0 rgba(255, 255, 255, 0.95);
            padding: 12px 22px 22px;
        }
        [data-theme="dark"] .ios-reset-sheet,
        [data-bs-theme="dark"] .ios-reset-sheet {
            background: rgba(15, 23, 42, 0.78) !important;
            border-color: rgba(255, 255, 255, 0.18) !important;
            box-shadow: 0 28px 64px rgba(0, 0, 0, 0.65), inset 0 1.5px 0 rgba(255, 255, 255, 0.18);
        }
        .ios-sheet-grabber {
            width: 38px;
            height: 4px;
            border-radius: 99px;
            background: rgba(100, 116, 139, 0.35);
            margin: 0 auto 14px;
        }
        [data-theme="dark"] .ios-sheet-grabber,
        [data-bs-theme="dark"] .ios-sheet-grabber {
            background: rgba(255, 255, 255, 0.24);
        }
        .ios-sheet-close {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: 1px solid rgba(15, 23, 42, 0.08);
            background: rgba(15, 23, 42, 0.06);
            color: var(--auth-text-label);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 0.15s ease, background-color 0.2s ease;
        }
        [data-theme="dark"] .ios-sheet-close,
        [data-bs-theme="dark"] .ios-sheet-close {
            border-color: rgba(255, 255, 255, 0.14);
            background: rgba(255, 255, 255, 0.1);
            color: #E2E8F0;
        }
        .ios-sheet-close:active { transform: scale(0.9); }
        .ios-sheet-icon {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: rgba(15, 23, 42, 0.07);
            border: 1px solid rgba(15, 23, 42, 0.08);
            color: var(--auth-text-title);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }
        [data-theme="dark"] .ios-sheet-icon,
        [data-bs-theme="dark"] .ios-sheet-icon {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.16);
        }
    </style>
    <div class="modal fade" id="modalLupaPassword" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
            <div class="modal-content ios-reset-sheet">
                <div class="ios-sheet-grabber"></div>
                <div class="modal-header border-0 p-0 pb-2 align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <div class="ios-sheet-icon">
                            <i class="bi bi-key"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0" style="font-size: 17px; letter-spacing: -0.2px;">Reset Kata Sandi</h5>
                            <div style="font-size: 11.5px; color: var(--auth-text-muted);">Pemulihan Akun DompetKu</div>
                        </div>
                    </div>
                    <button type="button" class="ios-sheet-close" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg" style="font-size: 12px;"></i>
                    </button>
                </div>
                <form action="login.php" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="reset_password_action" value="1">
                    <div class="modal-body px-0 py-3">
                        <p class="small mb-3" style="color: var(--auth-text-muted); line-height: 1.45;">Masukkan username dan <strong>Kode Pemulihan</strong> (<code>DKU-...</code>) yang Anda simpan saat daftar atau dari menu Profil.</p>
                        <div class="mb-3">
                            <label class="form-label-custom">Username</label>
                            <div class="auth-input-group" style="border-radius: 14px; height: 44px;">
                                <input type="text" name="reset_username" placeholder="Username Anda" autocomplete="username" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-custom">Kode Pemulihan</label>
                            <div class="auth-input-group" style="border-radius: 14px; height: 44px;">
                                <input type="text" name="recovery_code" class="text-uppercase" placeholder="DKU-XXXX-XXXX" autocomplete="off" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-custom">Kata Sandi Baru (Min. 6 Karakter)</label>
                            <div class="auth-input-group" style="border-radius: 14px; height: 44px;">
                                <input type="password" name="new_password" id="resetNewPassword" placeholder="Buat kata sandi baru" minlength="6" autocomplete="new-password" required>
                                <button type="button" class="auth-eye-btn" onclick="toggleResetPass('resetNewPassword', 'resetEye1')" tabindex="-1">
                                    <i class="bi bi-eye" id="resetEye1"></i>
                                </button>
                            </div>
                        </div>
                        <div class="mb-1">
                            <label class="form-label-custom">Konfirmasi Kata Sandi Baru</label>
                            <div class="auth-input-group" style="border-radius: 14px; height: 44px;">
                                <input type="password" name="confirm_password" id="resetConfirmPassword" placeholder="Ketik ulang kata sandi" minlength="6" autocomplete="new-password" required>
                                <button type="button" class="auth-eye-btn" onclick="toggleResetPass('resetConfirmPassword', 'resetEye2')" tabindex="-1">
                                    <i class="bi bi-eye" id="resetEye2"></i>
                                </button>
                            </div>
                            <small id="resetMatchText" class="d-block mt-1" style="font-size: 11px;"></small>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-0 pt-2 d-flex gap-2">
                        <button type="button" class="btn-auth-secondary flex-fill m-0" data-bs-dismiss="modal" style="height: 44px; border-radius: 14px; font-size: 13.5px; font-weight: 600;">Batal</button>
                        <button type="submit" class="btn-auth-primary flex-fill m-0" style="height: 44px; border-radius: 14px; font-size: 13.5px; font-weight: 600;">Reset Kata Sandi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function toggleResetPass(inputId, iconId) {
            const inp = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (!inp || !icon) return;
            if (inp.type === 'password') {
                inp.type = 'text';
                icon.className = 'bi bi-eye-slash';
            } else {
                inp.type = 'password';
                icon.className = 'bi bi-eye';
            }
        }
        (function() {
            const rp1 = document.getElementById('resetNewPassword');
            const rp2 = document.getElementById('resetConfirmPassword');
            const rMatch = document.getElementById('resetMatchText');
            function checkResetMatch() {
                if (!rp1 || !rp2 || !rMatch) return;
                if (!rp2.value) { rMatch.textContent = ''; return; }
                if (rp1.value === rp2.value) {
                    rMatch.textContent = 'Kata sandi baru cocok';
                    rMatch.style.color = '#059669';
                } else {
                    rMatch.textContent = 'Kata sandi baru belum cocok';
                    rMatch.style.color = '#DC2626';
                }
            }
            if (rp1 && rp2) {
                rp1.addEventListener('input', checkResetMatch);
                rp2.addEventListener('input', checkResetMatch);
            }
        })();
        function togglePassVisibility() {
            const passInput = document.getElementById('inputPassword');
            const icon = document.getElementById('toggleEyeIcon');
            if (passInput.type === 'password') {
                passInput.type = 'text';
                icon.className = 'bi bi-eye-slash';
            } else {
                passInput.type = 'password';
                icon.className = 'bi bi-eye';
            }
        }

        function triggerLoginTransition() {
            const overlay = document.getElementById('loginTransitionOverlay');
            if (overlay) {
                overlay.classList.add('show');
            }
        }

        document.getElementById('loginForm').addEventListener('submit', function() {
            if (document.getElementById('clientIsMobile')) {
                document.getElementById('clientIsMobile').value = (window.innerWidth < 992) ? '1' : '0';
            }
            triggerLoginTransition();
        });
    </script>
    <script>
    (function() {
        const showcase = document.getElementById('authShowcase');
        const scene = document.getElementById('scene3d');
        const coin = document.getElementById('coin3d');
        const wallet = document.getElementById('wallet3d');
        const atm = document.getElementById('atmCard3d');
        const glare = document.getElementById('cardGlare');
        if (!showcase || !scene || !coin || !wallet || !atm) return;

        let cardPopped = false;
        let activeBillValue = 100000;
        window.setBillAmount = function(val, grad, label, btnEl) {
            activeBillValue = val;
            document.querySelectorAll('.bill-opt-btn').forEach(b => { b.style.background = 'transparent'; b.style.fontWeight = '600'; });
            if (btnEl) { btnEl.style.background = 'rgba(255,255,255,0.2)'; btnEl.style.fontWeight = '700'; }
            coin.style.background = grad;
            const spans = coin.querySelectorAll('span');
            if (spans[1]) spans[1].textContent = label;
            cardPopped = false;
            coin.style.opacity = '1';
            coin.style.transform = 'translate3d(0px, 0px, 42px) rotate(-6deg)';
            atm.style.opacity = '0';
            atm.classList.remove('popped');
            setIslandState(false, 'DompetKu Siap');
            wallet.style.width = '146px';
            wallet.style.height = '74px';
            const wBack = document.getElementById('walletBackLayer');
            if (wBack) { wBack.style.opacity = '0'; wBack.style.width = '146px'; wBack.style.height = '74px'; }
        };
        showcase.addEventListener('mousemove', (e) => {
            const rect = scene.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            const rotY = Math.max(-14, Math.min(14, ((x - rect.width / 2) / (rect.width / 2)) * 12));
            const rotX = Math.max(-10, Math.min(10, -((y - rect.height / 2) / (rect.height / 2)) * 10));
            scene.style.transform = `rotateY(${rotY}deg) rotateX(${rotX}deg)`;

            const cx = Math.max(-105, Math.min(105, x - rect.width / 2));
            const cy = Math.max(-10, Math.min(130, y - 32));
            const armSvgPath = document.getElementById('lgDynamicArmPath');
            if (!cardPopped) {
                coin.style.transform = `translate3d(${cx}px, ${cy}px, 42px) rotate(-6deg)`;
                if (armSvgPath) {
                    const hx = Math.max(108, 142 + cx);
                    const hy = 34 + cy;
                    const qx = Math.max(118, (92 + hx) / 2 + 22);
                    const qy = Math.max(hy + 26, 178);
                    armSvgPath.setAttribute('d', `M92 182 Q${qx} ${qy} ${hx} ${hy}`);
                    armSvgPath.style.opacity = '1';
                }
            }

            const wRect = wallet.getBoundingClientRect();
            const nearWallet = (e.clientX >= wRect.left && e.clientX <= wRect.right && e.clientY >= wRect.top - 15 && e.clientY <= wRect.bottom);
            if (nearWallet && !cardPopped) {
                cardPopped = true;
                coin.style.opacity = '0';
                coin.style.transform = `translate3d(0px, 115px, 10px) scale(0.5)`;
                if (armSvgPath) armSvgPath.style.opacity = '0';
                wallet.style.width = '196px';
                wallet.style.height = '96px';
                wallet.style.transform = 'translateZ(26px) scale(1.04, 0.96)';
                setTimeout(() => { wallet.style.transform = 'translateZ(26px) scale(1)'; }, 180);
                const wBack = document.getElementById('walletBackLayer');
                if (wBack) {
                    wBack.style.width = '196px';
                    wBack.style.height = '96px';
                    wBack.style.opacity = '1';
                    wBack.style.transform = 'translateY(-14px) translateZ(8px)';
                }
                atm.style.opacity = '1';
                atm.style.transform = 'translateY(-54px) scale(1) translateZ(16px)';
                atm.classList.add('popped');
                setIslandState(true, '+ Rp ' + activeBillValue.toLocaleString('id-ID') + ' Masuk');
                const wr = document.getElementById('walletRipple');
                if (wr) { wr.classList.remove('active'); void wr.offsetWidth; wr.classList.add('active'); }
                document.querySelectorAll('.spark-dot').forEach(s => { s.classList.remove('active'); void s.offsetWidth; s.classList.add('active'); });
                document.querySelectorAll('.guy-glint').forEach(g => { g.style.transform = 'translateX(84px) skewX(-22deg)'; });
                const guyEl = document.getElementById('guy3d');
                if (guyEl) {
                    guyEl.style.transition = 'transform 0.3s cubic-bezier(0.22, 1, 0.36, 1)';
                    guyEl.style.transform = 'translateZ(26px) translateY(-6px)';
                    setTimeout(() => { guyEl.style.transform = 'translateZ(26px) translateY(0px)'; }, 260);
                }
                const amtEl = document.getElementById('atmAmountText');
                if (amtEl) {
                    let cur = 0;
                    const stepSize = Math.ceil(activeBillValue / 14);
                    const step = () => {
                        cur = Math.min(activeBillValue, cur + stepSize);
                        amtEl.textContent = '+ Rp ' + cur.toLocaleString('id-ID');
                        if (cur < activeBillValue) requestAnimationFrame(step);
                    };
                    requestAnimationFrame(step);
                }
                const gm = document.getElementById('guyMouth3d');
                if (gm) {
                    gm.style.height = '10px';
                    gm.style.background = '#FFFFFF';
                    gm.style.border = '1.5px solid #7F1D1D';
                    gm.style.borderRadius = '2px 2px 12px 12px';
                }
            }

            if (glare && cardPopped) {
                const px = Math.max(0, Math.min(100, (x / rect.width) * 100));
                const py = Math.max(0, Math.min(100, (y / rect.height) * 100));
                glare.style.background = `radial-gradient(circle at ${px}% ${py}%, rgba(255,255,255,0.28) 0%, transparent 62%)`;
            }
        });

        const pwInput = document.getElementById('inputPassword');
        const userInput = document.querySelector('input[name="username"]');
        const guyEl2 = document.getElementById('guy3d');
        const glassesEl = document.getElementById('guySunglasses');
        const eyeBtn = document.querySelector('.auth-eye-btn');
        const pL = document.getElementById('pupilLeft');
        const pR = document.getElementById('pupilRight');
        function setPupils(px, py) {
            if (pL) pL.style.transform = `translate(${px}px, ${py}px)`;
            if (pR) pR.style.transform = `translate(${px}px, ${py}px)`;
        }
        function updatePrivacyPeek() {
            if (!pwInput || !guyEl2) return;
            const isShown = pwInput.type === 'text';
            const isFocused = document.activeElement === pwInput;
            guyEl2.style.transition = 'transform 0.35s cubic-bezier(0.22, 1, 0.36, 1)';
            const eyesUnder = document.getElementById('guyEyesUnder');
            if (isShown || isFocused) {
                if (glassesEl) glassesEl.style.transform = 'translateY(-15px) rotate(6deg)';
                if (eyesUnder) eyesUnder.style.opacity = '1';
                guyEl2.style.transform = 'translateZ(26px) rotateY(14deg) scale(1)';
                setPupils(2, 0.5);
            } else {
                if (glassesEl) glassesEl.style.transform = 'translateY(0px) rotate(0deg)';
                if (eyesUnder) eyesUnder.style.opacity = '0';
                guyEl2.style.transform = 'translateZ(26px) rotateY(0deg) scale(1)';
                setPupils(0, 0);
            }
        }
        if (pwInput && guyEl2) {
            pwInput.addEventListener('focus', updatePrivacyPeek);
            pwInput.addEventListener('blur', () => {
                setTimeout(updatePrivacyPeek, 120);
                const ch = document.getElementById('capsLockHint');
                if (ch) ch.classList.add('d-none');
            });
            pwInput.addEventListener('keyup', (e) => {
                const ch = document.getElementById('capsLockHint');
                if (ch && e.getModifierState) {
                    ch.classList.toggle('d-none', !e.getModifierState('CapsLock'));
                }
            });
        }
        if (eyeBtn) {
            eyeBtn.addEventListener('click', () => setTimeout(updatePrivacyPeek, 20));
        }
        if (userInput && guyEl2) {
            userInput.addEventListener('input', () => {
                const len = Math.min(20, userInput.value.length);
                guyEl2.style.transform = `translateZ(26px) rotateY(${-8 + len * 0.4}deg)`;
                setPupils(-1.5 + (len * 0.1), 0.5);
            });
            userInput.addEventListener('blur', () => {
                guyEl2.style.transform = 'translateZ(26px) rotateY(0deg)';
                setPupils(0, 0);
            });
        }
        document.addEventListener('mousemove', (e) => {
            if (!guyEl2 || document.activeElement === pwInput) return;
            const r = guyEl2.getBoundingClientRect();
            const dx = Math.max(-2.2, Math.min(2.2, (e.clientX - (r.left + r.width / 2)) / 80));
            const dy = Math.max(-2, Math.min(2, (e.clientY - (r.top + 45)) / 80));
            setPupils(dx, dy);
        });

        wallet.style.cursor = 'pointer';
        wallet.title = 'Klik dompet untuk ulangi animasi';
        wallet.addEventListener('click', (ev) => {
            if (!cardPopped) return;
            ev.stopPropagation();
            cardPopped = false;
            coin.style.opacity = '1';
            coin.style.transform = 'translate3d(0px, 0px, 42px) rotate(-6deg)';
            const armSvgPath = document.getElementById('lgDynamicArmPath');
            if (armSvgPath) {
                armSvgPath.setAttribute('d', 'M92 182 Q132 154 145 58');
                armSvgPath.style.opacity = '1';
            }
            atm.style.opacity = '0';
            atm.style.transform = 'translateY(32px) scale(0.82) translateZ(14px)';
            atm.classList.remove('popped');
            wallet.style.width = '146px';
            wallet.style.height = '74px';
            const wBack = document.getElementById('walletBackLayer');
            if (wBack) {
                wBack.style.opacity = '0';
                wBack.style.width = '146px';
                wBack.style.height = '74px';
                wBack.style.transform = 'translateY(0px) translateZ(8px)';
            }
            const gm = document.getElementById('guyMouth3d');
            if (gm) {
                gm.style.height = '7px';
                gm.style.background = 'transparent';
                gm.style.border = 'none';
                gm.style.borderBottom = '2.8px solid #8C4A2F';
                gm.style.borderRadius = '0 0 12px 12px';
            }
            setIslandState(false, 'DompetKu Siap');
        });

        showcase.addEventListener('click', () => {
            if (!cardPopped) {
                cardPopped = true;
                coin.style.opacity = '0';
                coin.style.transform = 'translate3d(0px, 115px, 10px) scale(0.5)';
                wallet.style.width = '196px';
                wallet.style.height = '96px';
                wallet.style.transform = 'translateZ(26px) scale(1.04, 0.96)';
                setTimeout(() => { wallet.style.transform = 'translateZ(26px) scale(1)'; }, 180);
                const wBack = document.getElementById('walletBackLayer');
                if (wBack) {
                    wBack.style.width = '196px';
                    wBack.style.height = '96px';
                    wBack.style.opacity = '1';
                    wBack.style.transform = 'translateY(-14px) translateZ(8px)';
                }
                atm.style.opacity = '1';
                atm.style.transform = 'translateY(-54px) scale(1) translateZ(16px)';
                atm.classList.add('popped');
                setIslandState(true, '+ Rp ' + activeBillValue.toLocaleString('id-ID') + ' Masuk');
                const wr = document.getElementById('walletRipple');
                if (wr) { wr.classList.remove('active'); void wr.offsetWidth; wr.classList.add('active'); }
                document.querySelectorAll('.spark-dot').forEach(s => { s.classList.remove('active'); void s.offsetWidth; s.classList.add('active'); });
                document.querySelectorAll('.guy-glint').forEach(g => { g.style.transform = 'translateX(84px) skewX(-22deg)'; });
                const gm = document.getElementById('guyMouth3d');
                if (gm) {
                    gm.style.height = '10px';
                    gm.style.background = '#FFFFFF';
                    gm.style.border = '1.5px solid #7F1D1D';
                    gm.style.borderRadius = '2px 2px 12px 12px';
                }
                const amtEl = document.getElementById('atmAmountText');
                if (amtEl) {
                    let cur = 0;
                    const stepSize = Math.ceil(activeBillValue / 14);
                    const step = () => {
                        cur = Math.min(activeBillValue, cur + stepSize);
                        amtEl.textContent = '+ Rp ' + cur.toLocaleString('id-ID');
                        if (cur < activeBillValue) requestAnimationFrame(step);
                    };
                    requestAnimationFrame(step);
                }
            }
        });

        const atmAmtEl = document.getElementById('atmAmountText');
        let balanceMasked = false;
        if (atm) {
            atm.style.pointerEvents = 'auto';
            atm.style.cursor = 'pointer';
            atm.title = 'Klik untuk sembunyikan/tampilkan nominal';
            atm.addEventListener('click', (ev) => {
                ev.stopPropagation();
                balanceMasked = !balanceMasked;
                if (atmAmtEl) {
                    atmAmtEl.textContent = balanceMasked ? '+ Rp •••••••' : '+ Rp ' + activeBillValue.toLocaleString('id-ID');
                }
            });
        }

        function setIslandState(active, text) {
            const isl = document.getElementById('statusIsland');
            const dot = document.getElementById('islandDot');
            const txt = document.getElementById('islandText');
            if (isl) isl.classList.toggle('active', active);
            if (dot) dot.style.background = active ? '#FACC15' : '#94A3B8';
            if (txt) txt.textContent = text;
        }

        const loginFormEl = document.querySelector('form[action*="login.php"], form');
        if (userInput) {
            const savedUser = localStorage.getItem('dompetku_last_user');
            if (savedUser && !userInput.value) userInput.value = savedUser;
            userInput.addEventListener('keydown', (ev) => {
                if (ev.key === 'Enter' && pwInput) {
                    ev.preventDefault();
                    pwInput.focus();
                }
            });
        }
        if (loginFormEl) {
            loginFormEl.addEventListener('submit', () => {
                if (userInput && userInput.value.trim()) {
                    localStorage.setItem('dompetku_last_user', userInput.value.trim());
                }
            });
        }

        showcase.addEventListener('mouseleave', () => {
            scene.style.transform = 'rotateY(0deg) rotateX(0deg)';
            cardPopped = false;
            coin.style.opacity = '1';
            coin.style.transform = 'translate3d(0px, 0px, 42px) rotate(-6deg)';
            atm.style.opacity = '0';
            atm.style.transform = 'translateY(32px) scale(0.82) translateZ(14px)';
            atm.classList.remove('popped');
            setIslandState(false, 'DompetKu Siap');
            document.querySelectorAll('.spark-dot').forEach(s => s.classList.remove('active'));
            const amtEl = document.getElementById('atmAmountText');
            if (amtEl) amtEl.textContent = '+ Rp 0';
            wallet.style.width = '146px';
            wallet.style.height = '74px';
            const wBack = document.getElementById('walletBackLayer');
            if (wBack) {
                wBack.style.width = '146px';
                wBack.style.height = '74px';
                wBack.style.opacity = '0';
                wBack.style.transform = 'translateY(0px) translateZ(8px)';
            }
            const armSvgPath = document.getElementById('lgDynamicArmPath');
            if (armSvgPath) {
                armSvgPath.setAttribute('d', 'M92 184 Q122 140 145 58');
                armSvgPath.style.opacity = '1';
            }
            document.querySelectorAll('.guy-glint').forEach(g => { g.style.transform = 'translateX(0px) skewX(-22deg)'; });
            const gm = document.getElementById('guyMouth3d');
            if (gm) {
                gm.style.height = '6px';
                gm.style.background = 'transparent';
                gm.style.border = 'none';
                gm.style.borderBottom = '2.5px solid #8C4A2F';
                gm.style.borderRadius = '0 0 12px 12px';
            }
        });
    })();
    </script>
</body>
</html>