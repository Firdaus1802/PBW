<?php
require_once __DIR__ . '/config/koneksi.php';

$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$is_mobile_device = preg_match('/(android|iphone|ipad|ipod|mobile|blackberry|iemobile|opera mini)/i', $ua);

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
$val_nama = '';
$val_user = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf_token()) {
    $error_msg = 'Sesi formulir kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap     = sanitize($_POST['nama_lengkap'] ?? '');
    $username         = strtolower(trim(sanitize($_POST['username'] ?? '')));
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $val_nama = $nama_lengkap;
    $val_user = $username;

    if (empty($nama_lengkap) || strlen($nama_lengkap) < 3) {
        $error_msg = 'Nama lengkap minimal 3 karakter.';
    } elseif (empty($username) || strlen($username) < 3) {
        $error_msg = 'Username minimal 3 karakter.';
    } elseif (!preg_match('/^[a-z0-9_]+$/', $username)) {
        $error_msg = 'Username hanya boleh berisi huruf kecil, angka, dan garis bawah (_).';
    } elseif (strlen($password) < 6) {
        $error_msg = 'Kata sandi minimal 6 karakter.';
    } elseif ($password !== $confirm_password) {
        $error_msg = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        try {
            $stmt_check = $pdo->prepare("SELECT id_user FROM users WHERE LOWER(username) = LOWER(?)");
            $stmt_check->execute([$username]);
            if ($stmt_check->fetch()) {
                $error_msg = 'Username sudah terdaftar, silakan gunakan username lain.';
            } else {
                try { $pdo->exec("ALTER TABLE users ADD COLUMN recovery_hash VARCHAR(255) NULL"); } catch (Throwable $ignore) {}
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $rec_code = 'DKU-' . strtoupper(bin2hex(random_bytes(2))) . '-' . strtoupper(bin2hex(random_bytes(2)));
                $rec_hash = password_hash($rec_code, PASSWORD_BCRYPT);
                $stmt_ins = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, recovery_hash) VALUES (?, ?, ?, ?)");
                $stmt_ins->execute([$username, $hash, $nama_lengkap, $rec_hash]);
                $new_id = (int)$pdo->lastInsertId();
                if ($new_id <= 0) {
                    $u_fetch = $pdo->prepare("SELECT id_user FROM users WHERE LOWER(username) = LOWER(?)");
                    $u_fetch->execute([$username]);
                    $new_id = (int)$u_fetch->fetchColumn();
                }

                $_SESSION['user_id']      = $new_id;
                $_SESSION['username']     = $username;
                $_SESSION['nama_lengkap'] = $nama_lengkap;
                $_SESSION['flash_recovery_code'] = $rec_code;

                $sess_payload = [
                    'id_user'       => (int)$new_id,
                    'username'      => $username,
                    'nama_lengkap'  => $nama_lengkap,
                    'password_hash' => $hash,
                    'exp'           => time() + (86400 * 30)
                ];
                dompetku_set_secure_cookie('dompetku_session', dompetku_sign_payload($sess_payload));

                $remember_token = hash('sha256', $new_id . $hash . 'dompetku_pbw_secret');
                dompetku_set_secure_cookie('dompetku_remember', $new_id . ':' . $remember_token, time() + (86400 * 30));
                dompetku_sync_trx_cookie($pdo, $new_id);

                $client_is_mobile = (isset($_POST['client_is_mobile']) && $_POST['client_is_mobile'] === '1') || $is_mobile_device;
                $target_url = $client_is_mobile ? base_url("index.php") : base_url("dashboard.php");
                $reg_name = htmlspecialchars($nama_lengkap ?: $username);
                ?>
<!DOCTYPE html>
<html lang="id" data-theme="dark" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Pendaftaran Berhasil - DompetKu</title>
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
            z-index: 1;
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
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%230F172A'/%3E%3Cpath d='M23 11V9a2 2 0 0 0-2-2H9a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2' fill='none' stroke='%23FFFFFF' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3Cpath d='M25 16a2 2 0 0 0-2-2h-5a2 2 0 0 0 0 4h5a2 2 0 0 0 2-2Z' fill='none' stroke='%23FFFFFF' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3Ccircle cx='19' cy='16' r='1' fill='%23FFFFFF'/%3E%3C/svg%3E">
    <style>
        @keyframes cardEntrance {
            0% { opacity: 0; transform: translateY(18px) scale(0.98); }
            100% { opacity: 1; transform: translateY(0) scale(1); }
        }
        .auth-card { animation: cardEntrance 0.55s cubic-bezier(0.22, 1, 0.36, 1) both; }
        body::before, body::after {
            content: ''; position: fixed; width: 420px; height: 420px; border-radius: 50%;
            pointer-events: none; filter: blur(75px); z-index: 0; opacity: 0.65;
        }
        body::before { top: -110px; left: -90px; background: radial-gradient(circle, rgba(148, 163, 184, 0.55), transparent 68%); }
        body::after { bottom: -110px; right: -90px; background: radial-gradient(circle, rgba(100, 116, 139, 0.45), transparent 68%); }
    </style>
</head>
<body>
    <div class="auth-vault-card">
        <div class="apple-wallet-showcase">
            <div class="haptic-ring haptic-ring-1"></div>
            <div class="haptic-ring haptic-ring-2"></div>
            <svg class="apple-wallet-svg" viewBox="0 0 120 110" width="100" height="92" fill="none" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <linearGradient id="awLeatherBackReg" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#2D303D"/>
                        <stop offset="50%" stop-color="#1B1C24"/>
                        <stop offset="100%" stop-color="#101117"/>
                    </linearGradient>
                    <linearGradient id="awLeatherFrontReg" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#242633"/>
                        <stop offset="50%" stop-color="#161820"/>
                        <stop offset="100%" stop-color="#0B0C10"/>
                    </linearGradient>
                    <linearGradient id="awCardGradReg" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#FFFFFF"/>
                        <stop offset="40%" stop-color="#F1F5F9"/>
                        <stop offset="70%" stop-color="#CBD5E1"/>
                        <stop offset="100%" stop-color="#94A3B8"/>
                    </linearGradient>
                    <linearGradient id="awGoldChipReg" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#FDE68A"/>
                        <stop offset="50%" stop-color="#D97706"/>
                        <stop offset="100%" stop-color="#78350F"/>
                    </linearGradient>
                    <linearGradient id="awPlatinumClaspReg" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#FFFFFF"/>
                        <stop offset="50%" stop-color="#E2E8F0"/>
                        <stop offset="100%" stop-color="#64748B"/>
                    </linearGradient>
                    <linearGradient id="shimmerBeamReg" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%" stop-color="rgba(255,255,255,0)"/>
                        <stop offset="50%" stop-color="rgba(255,255,255,0.7)"/>
                        <stop offset="100%" stop-color="rgba(255,255,255,0)"/>
                    </linearGradient>
                    <filter id="billShadowReg" x="-10%" y="-10%" width="120%" height="140%">
                        <feDropShadow dx="0" dy="4" stdDeviation="3" flood-color="#000000" flood-opacity="0.45"/>
                    </filter>
                </defs>
                <ellipse cx="60" cy="72" rx="46" ry="16" fill="rgba(255,255,255,0.05)"/>
                <g class="aw-wallet-back-group">
                    <rect x="18" y="38" width="84" height="58" rx="10" fill="url(#awLeatherBackReg)" stroke="rgba(255,255,255,0.16)" stroke-width="1.4"/>
                    <rect x="22" y="42" width="76" height="50" rx="7" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="1" stroke-dasharray="2 3"/>
                </g>
                <g class="aw-money-item" filter="url(#billShadowReg)">
                    <rect x="30" y="10" width="60" height="38" rx="7" fill="url(#awCardGradReg)" stroke="rgba(255,255,255,0.8)" stroke-width="1"/>
                    <rect x="37" y="18" width="10" height="7.5" rx="2" fill="#CBD5E1" stroke="rgba(15,23,42,0.18)" stroke-width="0.6"/>
                    <text x="77" y="24" font-family="-apple-system, SF Pro Text, sans-serif" font-size="6.5" font-weight="700" fill="#0F172A" text-anchor="end" opacity="0.7">DompetKu</text>
                    <line x1="37" y1="31" x2="54" y2="31" stroke="#475569" stroke-width="1.2" stroke-linecap="round"/>
                    <line x1="37" y1="35" x2="48" y2="35" stroke="#94A3B8" stroke-width="1" stroke-linecap="round"/>
                    <rect class="aw-card-shimmer" x="30" y="10" width="60" height="38" rx="7" fill="url(#shimmerBeamReg)" opacity="0.45"/>
                </g>
                <g class="aw-wallet-front-group">
                    <rect x="18" y="52" width="84" height="46" rx="10" fill="url(#awLeatherFrontReg)" stroke="rgba(255,255,255,0.22)" stroke-width="1.4"/>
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
                Pendaftaran Sukses
            </span>
        </div>
        <div class="auth-title">Pendaftaran Berhasil!</div>
        <div class="auth-subtitle">Mempersiapkan dompet untuk <?= $reg_name ?>...</div>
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
        const p1 = document.getElementById('inputPassword');
        const p2 = document.getElementById('inputConfirmPassword');
        const sTxt = document.getElementById('pwStrengthText');
        const sBars = document.querySelectorAll('#pwStrengthBars span');
        const mTxt = document.getElementById('pwMatchText');
        if (p1 && sTxt) {
            p1.addEventListener('input', () => {
                const v = p1.value;
                if (!v) {
                    sTxt.textContent = '';
                    sBars.forEach(b => b.style.background = 'rgba(148,163,184,0.25)');
                    return;
                }
                let score = 0;
                if (v.length >= 6) score++;
                if (v.length >= 10) score++;
                if (/[A-Z]/.test(v) && /[0-9]/.test(v)) score++;
                const activeColor = score <= 1 ? '#DC2626' : (score === 2 ? '#D97706' : '#059669');
                const activeCount = score <= 1 ? 1 : (score === 2 ? 2 : 3);
                sBars.forEach((b, idx) => {
                    b.style.background = idx < activeCount ? activeColor : 'rgba(148,163,184,0.25)';
                });
                if (score <= 1) { sTxt.textContent = 'Kekuatan: Lemah'; sTxt.style.color = '#DC2626'; }
                else if (score === 2) { sTxt.textContent = 'Kekuatan: Sedang'; sTxt.style.color = '#D97706'; }
                else { sTxt.textContent = 'Kekuatan: Kuat'; sTxt.style.color = '#059669'; }
            });
        }
        function checkMatch() {
            if (!p1 || !p2 || !mTxt) return;
            if (!p2.value) { mTxt.textContent = ''; return; }
            if (p1.value === p2.value) { mTxt.textContent = 'Kata sandi cocok'; mTxt.style.color = '#059669'; }
            else { mTxt.textContent = 'Kata sandi belum cocok'; mTxt.style.color = '#DC2626'; }
        }
        if (p1 && p2) {
            p1.addEventListener('input', checkMatch);
            p2.addEventListener('input', checkMatch);
        }
    })();
    </script>
</body>
</html>
<?php
                exit;
            }
        } catch (PDOException $e) {
            $error_msg = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#0C0D12" id="metaThemeColor">
    <title>Daftar Akun Baru - DompetKu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= asset_url('assets/css/ios-theme.css') ?>" rel="stylesheet">
    <script src="<?= base_url('assets/js/theme.js') ?>"></script>

    <style>
        :root, [data-theme="dark"], [data-bs-theme="dark"] {
            --auth-bg: #05070B;
            --auth-card-bg: rgba(15, 23, 42, 0.56);
            --auth-border: rgba(255, 255, 255, 0.18);
            --auth-border-focus: rgba(255, 255, 255, 0.38);
            --auth-focus-ring: rgba(248, 250, 252, 0.14);
            --auth-input-bg: rgba(30, 41, 59, 0.52);
            --auth-text-title: #F8FAFC;
            --auth-text-label: #94A3B8;
            --auth-text-muted: #94A3B8;
            --auth-text-body: #F8FAFC;
            --auth-placeholder: #64748B;
            --auth-btn-primary-bg: #FFFFFF;
            --auth-btn-primary-text: #090A0F;
            --auth-btn-sec-bg: rgba(30, 41, 59, 0.55);
            --auth-btn-sec-text: #CBD5E1;
            --auth-btn-sec-border: rgba(255, 255, 255, 0.16);
            --auth-icon-bg: rgba(255, 255, 255, 0.1);
            --auth-icon-color: #F8FAFC;
            --auth-icon-border: rgba(255, 255, 255, 0.2);
            --auth-shadow: 0 28px 64px rgba(0, 0, 0, 0.55), inset 0 1.5px 0 rgba(255, 255, 255, 0.2);
        }

        [data-theme="light"], [data-bs-theme="light"] {
            --auth-bg: #E2E8F0;
            --auth-card-bg: rgba(255, 255, 255, 0.52);
            --auth-border: rgba(255, 255, 255, 0.78);
            --auth-border-focus: rgba(15, 23, 42, 0.32);
            --auth-focus-ring: rgba(15, 23, 42, 0.1);
            --auth-input-bg: rgba(255, 255, 255, 0.58);
            --auth-text-title: #0F172A;
            --auth-text-label: #475569;
            --auth-text-muted: #64748B;
            --auth-text-body: #0F172A;
            --auth-placeholder: #94A3B8;
            --auth-btn-primary-bg: #0F172A;
            --auth-btn-primary-text: #FFFFFF;
            --auth-btn-sec-bg: rgba(255, 255, 255, 0.55);
            --auth-btn-sec-text: #334155;
            --auth-btn-sec-border: rgba(255, 255, 255, 0.78);
            --auth-icon-bg: rgba(255, 255, 255, 0.7);
            --auth-icon-color: #0F172A;
            --auth-icon-border: rgba(255, 255, 255, 0.9);
            --auth-shadow: 0 28px 64px rgba(15, 23, 42, 0.14), inset 0 1.5px 0 rgba(255, 255, 255, 0.9);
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
            position: relative;
            overflow-x: hidden;
            background: linear-gradient(145deg, #CBD5E1 0%, #E2E8F0 50%, #F1F5F9 100%);
            color: var(--auth-text-body);
            font-family: -apple-system, BlinkMacSystemFont, "SF Pro Display", "SF Pro Text", "Helvetica Neue", Arial, sans-serif;
            transition: background 0.25s ease, color 0.25s ease;
        }

        [data-theme="dark"] body, [data-bs-theme="dark"] body {
            background: linear-gradient(145deg, #05070B 0%, #0F172A 55%, #1E293B 100%);
        }

        .auth-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 430px;
            margin: auto;
        }

        .auth-card {
            background-color: var(--auth-card-bg);
            backdrop-filter: blur(32px) saturate(180%);
            -webkit-backdrop-filter: blur(32px) saturate(180%);
            border: 1.5px solid var(--auth-border);
            border-radius: 28px;
            padding: 30px 26px;
            box-shadow: var(--auth-shadow);
            transition: background-color 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
        }

        .auth-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 22px;
        }

        .auth-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .auth-brand-icon {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            background: var(--auth-icon-bg);
            backdrop-filter: blur(12px);
            border: 1px solid var(--auth-icon-border);
            color: var(--auth-icon-color);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06), inset 0 1px 0 rgba(255, 255, 255, 0.35);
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
            width: 36px;
            height: 36px;
            border-radius: 12px;
            background: var(--auth-btn-sec-bg);
            backdrop-filter: blur(12px);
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
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: var(--auth-text-label);
            margin-bottom: 6px;
            display: block;
        }

        .auth-input-group {
            display: flex;
            align-items: center;
            background: var(--auth-input-bg);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid var(--auth-border);
            border-radius: 14px;
            padding: 0 14px;
            height: 46px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05), inset 0 1px 0 rgba(255, 255, 255, 0.45);
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        [data-theme="dark"] .auth-input-group, [data-bs-theme="dark"] .auth-input-group {
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25), inset 0 1px 0 rgba(255, 255, 255, 0.1);
        }

        .auth-input-group:focus-within {
            border-color: var(--auth-border-focus);
            box-shadow: 0 0 0 3.5px var(--auth-focus-ring);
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
            border-radius: 14px;
            height: 46px;
            width: 100%;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.16);
            transition: opacity 0.15s ease, transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.2s ease;
            margin-top: 10px;
        }

        .btn-auth-primary:hover {
            opacity: 0.94;
            transform: translateY(-1.5px);
            box-shadow: 0 12px 26px rgba(15, 23, 42, 0.24);
        }

        .btn-auth-primary:active {
            transform: scale(0.98);
        }

        .auth-footer {
            margin-top: 22px;
            padding-top: 16px;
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
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%230F172A'/%3E%3Cpath d='M23 11V9a2 2 0 0 0-2-2H9a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2' fill='none' stroke='%23FFFFFF' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3Cpath d='M25 16a2 2 0 0 0-2-2h-5a2 2 0 0 0 0 4h5a2 2 0 0 0 2-2Z' fill='none' stroke='%23FFFFFF' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3Ccircle cx='19' cy='16' r='1' fill='%23FFFFFF'/%3E%3C/svg%3E">
    <style>
        @keyframes cardEntrance {
            0% { opacity: 0; transform: translateY(18px) scale(0.98); }
            100% { opacity: 1; transform: translateY(0) scale(1); }
        }
        .auth-card { animation: cardEntrance 0.55s cubic-bezier(0.22, 1, 0.36, 1) both; }
        body::before, body::after {
            content: ''; position: fixed; width: 420px; height: 420px; border-radius: 50%;
            pointer-events: none; filter: blur(75px); z-index: 0; opacity: 0.65;
        }
        body::before { top: -110px; left: -90px; background: radial-gradient(circle, rgba(148, 163, 184, 0.55), transparent 68%); }
        body::after { bottom: -110px; right: -90px; background: radial-gradient(circle, rgba(100, 116, 139, 0.45), transparent 68%); }
    </style>
</head>
<body>

    <div class="auth-container">
        <div class="auth-card">
            
            <div class="auth-header">
                <div class="auth-brand">
                    <div class="auth-brand-icon">
                        <i class="bi bi-person-plus-fill"></i>
                    </div>
                    <div>
                        <h1 class="auth-brand-title">Daftar Akun</h1>
                        <p class="auth-brand-subtitle">Buat Akun DompetKu Baru</p>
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

            <form action="register.php" method="POST" id="registerForm">
    <?= csrf_field() ?>
                <input type="hidden" name="client_is_mobile" id="clientIsMobile" value="0">

                <div class="mb-3">
                    <label class="form-label-custom">Nama Lengkap Mahasiswa</label>
                    <div class="auth-input-group">
                        <input type="text" name="nama_lengkap" id="inputNama" placeholder="cth: Firdaus Dhuha" value="<?= htmlspecialchars($val_nama) ?>" autocomplete="name" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label-custom">Username</label>
                    <div class="auth-input-group">
                        <input type="text" name="username" id="inputUsername" placeholder="cth: firdaus (huruf kecil & angka)" value="<?= htmlspecialchars($val_user) ?>" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label-custom">Kata Sandi (Minimal 6 Karakter)</label>
                    <div class="auth-input-group">
                        <input type="password" name="password" id="inputPassword" placeholder="Buat kata sandi baru" autocomplete="new-password" required>
                        <button type="button" class="auth-eye-btn" onclick="togglePass('inputPassword', 'toggleEyeIcon1')" tabindex="-1">
                            <i class="bi bi-eye" id="toggleEyeIcon1"></i>
                        </button>
                    </div>
                    <div class="d-flex gap-1 mt-2" id="pwStrengthBars" aria-hidden="true">
                        <span class="flex-fill rounded-pill" style="height: 4px; background: rgba(148,163,184,0.25); transition: background-color 0.2s ease;"></span>
                        <span class="flex-fill rounded-pill" style="height: 4px; background: rgba(148,163,184,0.25); transition: background-color 0.2s ease;"></span>
                        <span class="flex-fill rounded-pill" style="height: 4px; background: rgba(148,163,184,0.25); transition: background-color 0.2s ease;"></span>
                    </div>
                    <small id="pwStrengthText" class="d-block mt-1" style="font-size: 11px; color: var(--auth-text-muted);"></small>
                </div>

                <div class="mb-4">
                    <label class="form-label-custom">Ulangi Kata Sandi</label>
                    <div class="auth-input-group">
                        <input type="password" name="confirm_password" id="inputConfirmPassword" placeholder="Ketik ulang kata sandi" autocomplete="new-password" required>
                        <button type="button" class="auth-eye-btn" onclick="togglePass('inputConfirmPassword', 'toggleEyeIcon2')" tabindex="-1">
                            <i class="bi bi-eye" id="toggleEyeIcon2"></i>
                        </button>
                    </div>
                    <small id="pwMatchText" class="d-block mt-1" style="font-size: 11px;"></small>
                </div>

                <button type="submit" class="btn-auth-primary">
                    <span>Daftar & Masuk Otomatis</span>
                    <i class="bi bi-arrow-right"></i>
                </button>

                <div class="text-center mt-3 pt-1">
                    <span style="font-size: 13px; color: var(--auth-text-muted);">Sudah punya akun?</span>
                    <a href="<?= base_url('login.php') ?>" class="fw-semibold text-decoration-none ms-1" style="color: var(--auth-text-title); text-decoration: underline !important; font-size: 13px;">Masuk di sini</a>
                </div>
            </form>

            <div class="auth-footer">
                Universitas Gunadarma • Sistem Informasi PBW
            </div>

        </div>
    </div>

    <div id="registerTransitionOverlay" class="auth-overlay">
        <div class="text-center px-4">
            <div class="spinner-border text-light mb-3" style="width: 2.2rem; height: 2.2rem; border-width: 2.5px;" role="status">
                <span class="visually-hidden">Memuat...</span>
            </div>
            <div class="fw-semibold text-white small">Membuat Akun & Mengamankan Sesi...</div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function togglePass(inputId, iconId) {
            const passInput = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (passInput.type === 'password') {
                passInput.type = 'text';
                icon.className = 'bi bi-eye-slash';
            } else {
                passInput.type = 'password';
                icon.className = 'bi bi-eye';
            }
        }

        function triggerRegisterTransition() {
            const overlay = document.getElementById('registerTransitionOverlay');
            if (overlay) {
                overlay.classList.add('show');
            }
        }

        document.getElementById('registerForm').addEventListener('submit', function() {
            if (document.getElementById('clientIsMobile')) {
                document.getElementById('clientIsMobile').value = (window.innerWidth < 992) ? '1' : '0';
            }
            triggerRegisterTransition();
        });
    </script>
    <script>
    (function() {
        const p1 = document.getElementById('inputPassword');
        const p2 = document.getElementById('inputConfirmPassword');
        const sTxt = document.getElementById('pwStrengthText');
        const sBars = document.querySelectorAll('#pwStrengthBars span');
        const mTxt = document.getElementById('pwMatchText');
        if (p1 && sTxt) {
            p1.addEventListener('input', () => {
                const v = p1.value;
                if (!v) {
                    sTxt.textContent = '';
                    sBars.forEach(b => b.style.background = 'rgba(148,163,184,0.25)');
                    return;
                }
                let score = 0;
                if (v.length >= 6) score++;
                if (v.length >= 10) score++;
                if (/[A-Z]/.test(v) && /[0-9]/.test(v)) score++;
                const activeColor = score <= 1 ? '#DC2626' : (score === 2 ? '#D97706' : '#059669');
                const activeCount = score <= 1 ? 1 : (score === 2 ? 2 : 3);
                sBars.forEach((b, idx) => {
                    b.style.background = idx < activeCount ? activeColor : 'rgba(148,163,184,0.25)';
                });
                if (score <= 1) { sTxt.textContent = 'Kekuatan: Lemah'; sTxt.style.color = '#DC2626'; }
                else if (score === 2) { sTxt.textContent = 'Kekuatan: Sedang'; sTxt.style.color = '#D97706'; }
                else { sTxt.textContent = 'Kekuatan: Kuat'; sTxt.style.color = '#059669'; }
            });
        }
        function checkMatch() {
            if (!p1 || !p2 || !mTxt) return;
            if (!p2.value) { mTxt.textContent = ''; return; }
            if (p1.value === p2.value) { mTxt.textContent = 'Kata sandi cocok'; mTxt.style.color = '#059669'; }
            else { mTxt.textContent = 'Kata sandi belum cocok'; mTxt.style.color = '#DC2626'; }
        }
        if (p1 && p2) {
            p1.addEventListener('input', checkMatch);
            p2.addEventListener('input', checkMatch);
        }
    })();
    </script>
</body>
</html>
