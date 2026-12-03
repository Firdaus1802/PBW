<?php
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once __DIR__ . '/config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . base_url("login.php"));
    exit;
}

if (empty($_SESSION['username']) && isset($_SESSION['user_id'])) {
    try {
        $stmt_u = $pdo->prepare("SELECT username, nama_lengkap FROM users WHERE id_user = ?");
        $stmt_u->execute([(int)$_SESSION['user_id']]);
        $curr_u = $stmt_u->fetch();
        if ($curr_u) {
            $_SESSION['username'] = $curr_u['username'];
            $_SESSION['nama_lengkap'] = $curr_u['nama_lengkap'];
        }
    } catch (Throwable $e) {}
}

$curr_nama = trim($_SESSION['nama_lengkap'] ?? 'Mahasiswa');
$words = explode(' ', $curr_nama);
$user_initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
if (empty($user_initials)) {
    $user_initials = strtoupper(substr($_SESSION['username'] ?? 'M', 0, 2));
}

$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$is_mobile_device = (bool)preg_match('/(android|iphone|ipad|ipod|mobile|blackberry|iemobile|opera mini|webos)/i', $ua);

if (isset($_GET['view']) && $_GET['view'] === 'mobile') {
    $_SESSION['preferred_view'] = 'mobile';
} elseif (isset($_GET['view']) && $_GET['view'] === 'desktop') {
    $_SESSION['preferred_view'] = 'desktop';
}

$has_explicit_mobile_flag = (isset($_GET['view']) && $_GET['view'] === 'mobile') || isset($_GET['mobile']);
$force_mobile = $is_mobile_device || $has_explicit_mobile_flag;

if ($_SERVER['REQUEST_METHOD'] === 'GET' && !$force_mobile) {
    header("Location: " . base_url("dashboard.php"));
    exit;
}

$alert_msg = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added') {
        $alert_msg = '<div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> Transaksi berhasil dicatat ke dalam sistem!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'updated') {
        $alert_msg = '<div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> Transaksi berhasil diperbarui!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'deleted') {
        $alert_msg = '<div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-trash-fill me-2"></i> Transaksi telah dihapus.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'kat_added') {
        $alert_msg = '<div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> Kategori baru berhasil ditambahkan!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'kat_deleted') {
        $alert_msg = '<div class="alert alert-secondary alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-trash-fill me-2"></i> Kategori berhasil dihapus.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'kat_error') {
        $alert_msg = '<div class="alert alert-warning alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-shield-exclamation me-2"></i> Kategori tidak dapat dihapus karena masih digunakan pada data transaksi.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'budget_saved') {
        $alert_msg = '<div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> Limit budget bulanan berhasil disimpan!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'goal_saved') {
        $alert_msg = '<div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> Target tabungan berhasil disimpan!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'import_ok') {
        $cnt = (int)($_GET['count'] ?? 0);
        $alert_msg = '<div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-cloud-check-fill me-2"></i> Restore backup berhasil! ' . $cnt . ' transaksi baru dipulihkan.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'import_invalid') {
        $alert_msg = '<div class="alert alert-warning alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> File backup JSON tidak valid atau terlalu besar.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'pw_changed') {
        $alert_msg = '<div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-shield-lock-fill me-2"></i> Password akun berhasil diperbarui!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'pw_invalid') {
        $alert_msg = '<div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-x-circle-fill me-2"></i> Password lama salah atau password baru minimal 6 karakter.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'pw_mismatch') {
        $alert_msg = '<div class="alert alert-warning alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> Konfirmasi password baru tidak cocok.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'tagihan_paid') {
        $alert_msg = '<div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> Tagihan rutin berhasil dicatat ke transaksi bulan ini!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'tagihan_added') {
        $alert_msg = '<div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-calendar-check-fill me-2"></i> Pengingat tagihan rutin berhasil ditambahkan!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'tagihan_deleted') {
        $alert_msg = '<div class="alert alert-secondary alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-trash-fill me-2"></i> Pengingat tagihan rutin dihapus.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'kat_budget_saved') {
        $alert_msg = '<div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> Batas anggaran kategori berhasil disimpan!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    }
}

if (!empty($_SESSION['flash_recovery_code'])) {
    $rc = htmlspecialchars($_SESSION['flash_recovery_code']);
    unset($_SESSION['flash_recovery_code']);
    $alert_msg = '<div class="alert alert-info alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
        <i class="bi bi-key-fill me-2"></i> <strong>Kode Pemulihan Anda:</strong> <code class="fw-bold fs-6">' . $rc . '</code> — Simpan kode ini untuk reset kata sandi jika lupa!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf_token()) {
    $alert_msg = '<div class="alert alert-danger rounded-4">Token keamanan tidak valid. Silakan muat ulang halaman.</div>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['update_transaksi'])) {
    $id_trx      = (int)($_POST['id_transaksi'] ?? 0);
    $id_kategori = (int)($_POST['id_kategori'] ?? 0);
    $tanggal     = sanitize($_POST['tanggal'] ?? date('Y-m-d'));
    $judul       = sanitize($_POST['judul'] ?? '');
    $jenis       = sanitize($_POST['jenis'] ?? 'Pengeluaran');
    if (!in_array($jenis, ['Pemasukan', 'Pengeluaran'])) $jenis = 'Pengeluaran';
    
    $raw_jumlah = $_POST['jumlah'] ?? 0;
    if (is_string($raw_jumlah)) {
        $cleaned = preg_replace('/[^0-9.]/', '', str_replace(',', '.', $raw_jumlah));
        $jumlah = (float)$cleaned;
    } else {
        $jumlah = (float)$raw_jumlah;
    }
    $catatan = sanitize($_POST['catatan'] ?? '');
    $user_id = (int)$_SESSION['user_id'];

    if ($id_trx > 0 && $id_kategori > 0 && $jumlah > 0 && !empty($judul)) {
        try {
            $stmt_u = $pdo->prepare("UPDATE transaksi SET id_kategori = ?, tanggal = ?, judul = ?, jenis = ?, jumlah = ?, catatan = ? WHERE id_transaksi = ? AND id_user = ?");
            $stmt_u->execute([$id_kategori, $tanggal, $judul, $jenis, $jumlah, $catatan, $id_trx, $user_id]);
            dompetku_sync_trx_cookie($pdo, $user_id);
            $redir_view = $force_mobile ? 'view=mobile&' : '';
            header("Location: " . base_url("index.php?" . $redir_view . "msg=updated#dompet"));
            exit;
        } catch (PDOException $e) {
            $alert_msg = '<div class="alert alert-danger rounded-4">Gagal memperbarui transaksi: ' . $e->getMessage() . '</div>';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && (isset($_POST['tambah_transaksi']) || isset($_POST['judul']) || isset($_POST['jumlah']))) {
    $id_kategori = (int)($_POST['id_kategori'] ?? 0);
    $tanggal     = sanitize($_POST['tanggal'] ?? date('Y-m-d'));
    if (empty($tanggal)) $tanggal = date('Y-m-d');
    $judul       = sanitize($_POST['judul'] ?? '');
    $jenis       = sanitize($_POST['jenis'] ?? 'Pengeluaran');
    if (!in_array($jenis, ['Pemasukan', 'Pengeluaran'])) $jenis = 'Pengeluaran';
    
    $raw_jumlah = $_POST['jumlah'] ?? 0;
    if (is_string($raw_jumlah)) {
        $cleaned = preg_replace('/[^0-9.]/', '', str_replace(',', '.', $raw_jumlah));
        $jumlah = (float)$cleaned;
    } else {
        $jumlah = (float)$raw_jumlah;
    }
    
    $catatan = sanitize($_POST['catatan'] ?? '');

    if ($id_kategori <= 0) {
        $stmt_def = $pdo->prepare("SELECT id_kategori, nama_kategori FROM kategori WHERE jenis = ? ORDER BY id_kategori ASC LIMIT 1");
        $stmt_def->execute([$jenis]);
        $row_def = $stmt_def->fetch();
        if ($row_def) {
            $id_kategori = (int)$row_def['id_kategori'];
            if (empty($judul)) $judul = $row_def['nama_kategori'];
        }
    }

    if (empty($judul)) {
        if ($id_kategori > 0) {
            $stmt_kn = $pdo->prepare("SELECT nama_kategori FROM kategori WHERE id_kategori = ?");
            $stmt_kn->execute([$id_kategori]);
            $row_kn = $stmt_kn->fetch();
            $judul = $row_kn ? $row_kn['nama_kategori'] : ($jenis === 'Pemasukan' ? 'Pemasukan Kas' : 'Pengeluaran Kas');
        } else {
            $judul = $jenis === 'Pemasukan' ? 'Pemasukan Kas' : 'Pengeluaran Kas';
        }
    }

    $user_id = (int)$_SESSION['user_id'];
    if ($id_kategori > 0 && $jumlah > 0) {
        try {
            $stmt = $pdo->prepare("INSERT INTO transaksi (id_user, id_kategori, tanggal, judul, jenis, jumlah, catatan) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $id_kategori, $tanggal, $judul, $jenis, $jumlah, $catatan]);
            dompetku_sync_trx_cookie($pdo, $user_id);
            $redir_view = $force_mobile ? 'view=mobile&' : '';
            header("Location: " . base_url("index.php?" . $redir_view . "msg=added#dompet"));
            exit;
        } catch (PDOException $e) {
            $alert_msg = '<div class="alert alert-danger rounded-4">Gagal mencatat transaksi: ' . $e->getMessage() . '</div>';
        }
    } else {
        $alert_msg = '<div class="alert alert-warning rounded-4">Harap isi nominal transaksi dengan benar.</div>';
    }
}

$user_id = (int)($_SESSION['user_id'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['tambah_kategori'])) {
    $nama_kategori = sanitize($_POST['nama_kategori']);
    $jenis         = sanitize($_POST['jenis']);
    $icon          = sanitize($_POST['icon']);

    if (!empty($nama_kategori) && !empty($jenis)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO kategori (nama_kategori, jenis, icon, warna) VALUES (?, ?, ?, '#9CA3AF')");
            $stmt->execute([$nama_kategori, $jenis, $icon]);
            header("Location: " . base_url("index.php?msg=kat_added#kategori"));
            exit;
        } catch (PDOException $e) {
            $alert_msg = '<div class="alert alert-danger rounded-4">Gagal menambahkan kategori: ' . $e->getMessage() . '</div>';
        }
    }
}

$stmt_stat = $pdo->prepare("SELECT 
    COALESCE(SUM(CASE WHEN jenis = 'Pemasukan' THEN jumlah ELSE 0 END), 0) AS total_masuk,
    COALESCE(SUM(CASE WHEN jenis = 'Pengeluaran' THEN jumlah ELSE 0 END), 0) AS total_keluar
FROM transaksi WHERE id_user = ?");
$stmt_stat->execute([$user_id]);
$stat = $stmt_stat->fetch();
$total_masuk  = (float)$stat['total_masuk'];
$total_keluar = (float)$stat['total_keluar'];
$saldo_akhir  = $total_masuk - $total_keluar;
$rasio_simpan = ($total_masuk > 0) ? max(0, min(100, round(($saldo_akhir / $total_masuk) * 100))) : 0;

$sql = "SELECT t.*, k.nama_kategori, k.icon 
        FROM transaksi t 
        JOIN kategori k ON t.id_kategori = k.id_kategori 
        WHERE t.id_user = ?
        ORDER BY t.tanggal DESC, t.id_transaksi DESC";
$stmt_trx = $pdo->prepare($sql);
$stmt_trx->execute([$user_id]);
$daftar_transaksi = $stmt_trx->fetchAll();
$transaksi_list = $daftar_transaksi;

$stmt_kat = $pdo->prepare("SELECT k.*, COUNT(t.id_transaksi) AS total_trx 
                              FROM kategori k 
                              LEFT JOIN transaksi t ON k.id_kategori = t.id_kategori AND t.id_user = ? 
                              GROUP BY k.id_kategori 
                              ORDER BY k.jenis ASC, k.nama_kategori ASC");
$stmt_kat->execute([$user_id]);
$kategori_list = $stmt_kat->fetchAll();

$stmt_ke = $pdo->prepare("SELECT k.nama_kategori, COALESCE(SUM(t.jumlah), 0) AS total 
                             FROM kategori k 
                             JOIN transaksi t ON k.id_kategori = t.id_kategori 
                             WHERE t.jenis = 'Pengeluaran' AND t.id_user = ?
                             GROUP BY k.id_kategori 
                             ORDER BY total DESC");
$stmt_ke->execute([$user_id]);
$kat_expenses = $stmt_ke->fetchAll();
$chart_labels_kat = [];
$chart_data_kat   = [];
foreach ($kat_expenses as $ke) {
    $chart_labels_kat[] = $ke['nama_kategori'];
    $chart_data_kat[]   = (float)$ke['total'];
}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS budget_settings (id_user INT PRIMARY KEY, limit_bulanan DECIMAL(12,2) NOT NULL DEFAULT 1500000)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS savings_goals (id_user INT PRIMARY KEY, nama_target VARCHAR(100) NOT NULL DEFAULT 'Dana Darurat', target_nominal DECIMAL(12,2) NOT NULL DEFAULT 2000000)");
} catch (Throwable $ignore_mob_tbl) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['simpan_budget'])) {
    $new_limit = (float)($_POST['limit_bulanan'] ?? 0);
    if ($new_limit > 0) {
        try {
            $chk = $pdo->prepare("SELECT id_user FROM budget_settings WHERE id_user = ?");
            $chk->execute([$user_id]);
            if ($chk->fetch()) {
                $pdo->prepare("UPDATE budget_settings SET limit_bulanan = ? WHERE id_user = ?")->execute([$new_limit, $user_id]);
            } else {
                $pdo->prepare("INSERT INTO budget_settings (id_user, limit_bulanan) VALUES (?, ?)")->execute([$user_id, $new_limit]);
            }
            header("Location: " . base_url("index.php?msg=budget_saved&view=mobile#dompet"));
            exit;
        } catch (Throwable $e_mb) {
            error_log("Gagal simpan budget mobile: " . $e_mb->getMessage());
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['simpan_goal'])) {
    $nama_target    = sanitize($_POST['nama_target'] ?? 'Dana Darurat');
    $target_nominal = (float)($_POST['target_nominal'] ?? 0);
    if (!empty($nama_target) && $target_nominal > 0) {
        try {
            $chk_g = $pdo->prepare("SELECT id_user FROM savings_goals WHERE id_user = ?");
            $chk_g->execute([$user_id]);
            if ($chk_g->fetch()) {
                $pdo->prepare("UPDATE savings_goals SET nama_target = ?, target_nominal = ? WHERE id_user = ?")->execute([$nama_target, $target_nominal, $user_id]);
            } else {
                $pdo->prepare("INSERT INTO savings_goals (id_user, nama_target, target_nominal) VALUES (?, ?, ?)")->execute([$user_id, $nama_target, $target_nominal]);
            }
            header("Location: " . base_url("index.php?msg=goal_saved&view=mobile#dompet"));
            exit;
        } catch (Throwable $e_mg) {
            error_log("Gagal simpan goal mobile: " . $e_mg->getMessage());
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['ubah_password'])) {
    $old_pw  = (string)($_POST['old_password'] ?? '');
    $new_pw  = (string)($_POST['new_password'] ?? '');
    $conf_pw = (string)($_POST['confirm_password'] ?? '');
    if ($new_pw !== $conf_pw) {
        header("Location: " . base_url("index.php?msg=pw_mismatch&view=mobile#profil"));
        exit;
    }
    if (strlen($new_pw) < 6) {
        header("Location: " . base_url("index.php?msg=pw_invalid&view=mobile#profil"));
        exit;
    }
    try {
        $st_u = $pdo->prepare("SELECT password FROM users WHERE id_user = ? LIMIT 1");
        $st_u->execute([$user_id]);
        $u_row = $st_u->fetch();
        if ($u_row && (password_verify($old_pw, $u_row['password']) || $old_pw === $u_row['password'])) {
            $new_hash = password_hash($new_pw, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id_user = ?")->execute([$new_hash, $user_id]);
            header("Location: " . base_url("index.php?msg=pw_changed&view=mobile#profil"));
            exit;
        }
        header("Location: " . base_url("index.php?msg=pw_invalid&view=mobile#profil"));
        exit;
    } catch (Throwable $e_pw) {
        error_log("Gagal ubah password mobile: " . $e_pw->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['generate_recovery'])) {
    try {
        try { $pdo->exec("ALTER TABLE users ADD COLUMN recovery_hash VARCHAR(255) NULL"); } catch (Throwable $ignore) {}
        $rec_code = 'DKU-' . strtoupper(bin2hex(random_bytes(2))) . '-' . strtoupper(bin2hex(random_bytes(2)));
        $rec_hash = password_hash($rec_code, PASSWORD_BCRYPT);
        $pdo->prepare("UPDATE users SET recovery_hash = ? WHERE id_user = ?")->execute([$rec_hash, $user_id]);
        $_SESSION['flash_recovery_code'] = $rec_code;
        header("Location: " . base_url("index.php?view=mobile#profil"));
        exit;
    } catch (Throwable $e_rc) {
        error_log("Gagal buat kode pemulihan mobile: " . $e_rc->getMessage());
    }
}

try {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS tagihan_rutin (id_tagihan INTEGER PRIMARY KEY AUTOINCREMENT, id_user INTEGER NOT NULL, nama_tagihan TEXT NOT NULL, nominal REAL NOT NULL, id_kategori INTEGER NOT NULL, hari_jatuh_tempo INTEGER NOT NULL DEFAULT 1)");
    } else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS tagihan_rutin (id_tagihan INT AUTO_INCREMENT PRIMARY KEY, id_user INT NOT NULL, nama_tagihan VARCHAR(100) NOT NULL, nominal DECIMAL(12,2) NOT NULL, id_kategori INT NOT NULL, hari_jatuh_tempo TINYINT NOT NULL DEFAULT 1)");
    }
} catch (Throwable $ignore_tagihan_tbl) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['tambah_tagihan'])) {
    $nama_t = sanitize($_POST['nama_tagihan'] ?? '');
    $nom_t  = (float)($_POST['nominal_tagihan'] ?? 0);
    $kat_t  = (int)($_POST['id_kategori_tagihan'] ?? 0);
    $hari_t = max(1, min(31, (int)($_POST['hari_jatuh_tempo'] ?? 1)));
    if ($nama_t !== '' && $nom_t > 0 && $kat_t > 0) {
        try {
            $pdo->prepare("INSERT INTO tagihan_rutin (id_user, nama_tagihan, nominal, id_kategori, hari_jatuh_tempo) VALUES (?, ?, ?, ?, ?)")
                ->execute([$user_id, $nama_t, $nom_t, $kat_t, $hari_t]);
            header("Location: " . base_url("index.php?msg=tagihan_added&view=mobile#dompet"));
            exit;
        } catch (Throwable $e_tr) { error_log("Gagal tambah tagihan: " . $e_tr->getMessage()); }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['bayar_tagihan'])) {
    $id_t = (int)($_POST['id_tagihan'] ?? 0);
    if ($id_t > 0) {
        try {
            $st_t = $pdo->prepare("SELECT * FROM tagihan_rutin WHERE id_tagihan = ? AND id_user = ? LIMIT 1");
            $st_t->execute([$id_t, $user_id]);
            if ($tg = $st_t->fetch()) {
                $pdo->prepare("INSERT INTO transaksi (id_user, id_kategori, tanggal, judul, jenis, jumlah, catatan) VALUES (?, ?, ?, ?, 'Pengeluaran', ?, 'Tagihan Rutin 1-Klik')")
                    ->execute([$user_id, (int)$tg['id_kategori'], date('Y-m-d'), $tg['nama_tagihan'], (float)$tg['nominal']]);
                header("Location: " . base_url("index.php?msg=tagihan_paid&view=mobile#dompet"));
                exit;
            }
        } catch (Throwable $e_bt) { error_log("Gagal bayar tagihan: " . $e_bt->getMessage()); }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['hapus_tagihan'])) {
    $id_t = (int)($_POST['id_tagihan'] ?? 0);
    if ($id_t > 0) {
        try {
            $pdo->prepare("DELETE FROM tagihan_rutin WHERE id_tagihan = ? AND id_user = ?")->execute([$id_t, $user_id]);
            header("Location: " . base_url("index.php?msg=tagihan_deleted&view=mobile#dompet"));
            exit;
        } catch (Throwable $e_ht) { error_log("Gagal hapus tagihan: " . $e_ht->getMessage()); }
    }
}

$daftar_tagihan = [];
$tagihan_lunas_map = [];
$keluar_minggu_ini = 0.0;
$keluar_minggu_lalu = 0.0;
try {
    $st_tg = $pdo->prepare("SELECT tr.*, k.nama_kategori FROM tagihan_rutin tr LEFT JOIN kategori k ON tr.id_kategori = k.id_kategori WHERE tr.id_user = ? ORDER BY tr.hari_jatuh_tempo ASC");
    $st_tg->execute([$user_id]);
    $daftar_tagihan = $st_tg->fetchAll();

    $bln_ini = date('Y-m');
    $st_paid = $pdo->prepare("SELECT DISTINCT LOWER(judul) AS jdl FROM transaksi WHERE id_user = ? AND jenis = 'Pengeluaran' AND tanggal LIKE ?");
    $st_paid->execute([$user_id, $bln_ini . '%']);
    foreach ($st_paid->fetchAll() as $pr) {
        $tagihan_lunas_map[$pr['jdl']] = true;
    }

    $w1_start = date('Y-m-d', strtotime('-6 days'));
    $w1_end   = date('Y-m-d');
    $w2_start = date('Y-m-d', strtotime('-13 days'));
    $w2_end   = date('Y-m-d', strtotime('-7 days'));

    $st_w1 = $pdo->prepare("SELECT COALESCE(SUM(jumlah), 0) FROM transaksi WHERE id_user = ? AND jenis = 'Pengeluaran' AND tanggal BETWEEN ? AND ?");
    $st_w1->execute([$user_id, $w1_start, $w1_end]);
    $keluar_minggu_ini = (float)$st_w1->fetchColumn();

    $st_w2 = $pdo->prepare("SELECT COALESCE(SUM(jumlah), 0) FROM transaksi WHERE id_user = ? AND jenis = 'Pengeluaran' AND tanggal BETWEEN ? AND ?");
    $st_w2->execute([$user_id, $w2_start, $w2_end]);
    $keluar_minggu_lalu = (float)$st_w2->fetchColumn();
} catch (Throwable $ignore_addons) {}

try {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS kategori_budget (id_user INTEGER NOT NULL, id_kategori INTEGER NOT NULL, limit_kategori REAL NOT NULL DEFAULT 0, PRIMARY KEY (id_user, id_kategori))");
    } else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS kategori_budget (id_user INT NOT NULL, id_kategori INT NOT NULL, limit_kategori DECIMAL(12,2) NOT NULL DEFAULT 0, PRIMARY KEY (id_user, id_kategori))");
    }
} catch (Throwable $ignore_kb_tbl) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['simpan_budget_kategori'])) {
    $kb_id = (int)($_POST['id_kategori_budget'] ?? 0);
    $kb_lim = (float)($_POST['limit_kategori'] ?? 0);
    if ($kb_id > 0) {
        try {
            if ($kb_lim <= 0) {
                $pdo->prepare("DELETE FROM kategori_budget WHERE id_user = ? AND id_kategori = ?")->execute([$user_id, $kb_id]);
            } else {
                $chk_kb = $pdo->prepare("SELECT id_kategori FROM kategori_budget WHERE id_user = ? AND id_kategori = ?");
                $chk_kb->execute([$user_id, $kb_id]);
                if ($chk_kb->fetch()) {
                    $pdo->prepare("UPDATE kategori_budget SET limit_kategori = ? WHERE id_user = ? AND id_kategori = ?")->execute([$kb_lim, $user_id, $kb_id]);
                } else {
                    $pdo->prepare("INSERT INTO kategori_budget (id_user, id_kategori, limit_kategori) VALUES (?, ?, ?)")->execute([$user_id, $kb_id, $kb_lim]);
                }
            }
            header("Location: " . base_url("index.php?msg=kat_budget_saved&view=mobile#kategori"));
            exit;
        } catch (Throwable $e_kb) { error_log("Gagal simpan budget kategori: " . $e_kb->getMessage()); }
    }
}

$kat_budget_map = [];
$kat_spent_map = [];
$recap_masuk = 0.0;
$recap_keluar = 0.0;
$recap_top_kat = '-';
$recap_top_nom = 0.0;
try {
    $st_kb = $pdo->prepare("SELECT id_kategori, limit_kategori FROM kategori_budget WHERE id_user = ?");
    $st_kb->execute([$user_id]);
    foreach ($st_kb->fetchAll() as $kbr) {
        $kat_budget_map[(int)$kbr['id_kategori']] = (float)$kbr['limit_kategori'];
    }

    $bln_now = date('Y-m') . '%';
    $st_ks = $pdo->prepare("SELECT t.id_kategori, k.nama_kategori, COALESCE(SUM(t.jumlah), 0) AS total FROM transaksi t JOIN kategori k ON t.id_kategori = k.id_kategori WHERE t.id_user = ? AND t.jenis = 'Pengeluaran' AND t.tanggal LIKE ? GROUP BY t.id_kategori, k.nama_kategori ORDER BY total DESC");
    $st_ks->execute([$user_id, $bln_now]);
    foreach ($st_ks->fetchAll() as $ksr) {
        $kat_spent_map[(int)$ksr['id_kategori']] = (float)$ksr['total'];
        if ((float)$ksr['total'] > $recap_top_nom) {
            $recap_top_nom = (float)$ksr['total'];
            $recap_top_kat = $ksr['nama_kategori'];
        }
    }

    $st_rec = $pdo->prepare("SELECT jenis, COALESCE(SUM(jumlah), 0) AS total FROM transaksi WHERE id_user = ? AND tanggal LIKE ? GROUP BY jenis");
    $st_rec->execute([$user_id, $bln_now]);
    foreach ($st_rec->fetchAll() as $rr) {
        if ($rr['jenis'] === 'Pemasukan') $recap_masuk = (float)$rr['total'];
        else $recap_keluar = (float)$rr['total'];
    }
} catch (Throwable $ignore_kb_read) {}
$recap_rasio = $recap_masuk > 0 ? max(0, round((($recap_masuk - $recap_keluar) / $recap_masuk) * 100)) : 0;

$streak_hari = 0;
try {
    $st_dates = $pdo->prepare("SELECT DISTINCT tanggal FROM transaksi WHERE id_user = ? ORDER BY tanggal DESC LIMIT 60");
    $st_dates->execute([$user_id]);
    $date_set = [];
    foreach ($st_dates->fetchAll() as $dr) {
        $date_set[$dr['tanggal']] = true;
    }
    $check_ts = isset($date_set[date('Y-m-d')]) ? time() : strtotime('-1 day');
    while (isset($date_set[date('Y-m-d', $check_ts)])) {
        $streak_hari++;
        $check_ts = strtotime('-1 day', $check_ts);
    }
} catch (Throwable $ignore_streak) {}

$limit_bulanan  = 1500000.0;
$nama_target    = 'Dana Darurat';
$target_nominal = 2000000.0;
try {
    $st_b = $pdo->prepare("SELECT limit_bulanan FROM budget_settings WHERE id_user = ?");
    $st_b->execute([$user_id]);
    if ($rb = $st_b->fetch()) {
        if ((float)$rb['limit_bulanan'] > 0) $limit_bulanan = (float)$rb['limit_bulanan'];
    }
    $st_g = $pdo->prepare("SELECT nama_target, target_nominal FROM savings_goals WHERE id_user = ?");
    $st_g->execute([$user_id]);
    if ($rg = $st_g->fetch()) {
        if ((float)$rg['target_nominal'] > 0) {
            $nama_target    = $rg['nama_target'];
            $target_nominal = (float)$rg['target_nominal'];
        }
    }
} catch (Throwable $ignore_mob_read) {}
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#0C0D12" id="metaThemeColor">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="<?= base_url('manifest.json') ?>">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%230F172A'/%3E%3Cpath d='M23 11V9a2 2 0 0 0-2-2H9a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2' fill='none' stroke='%23FFFFFF' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3Cpath d='M25 16a2 2 0 0 0-2-2h-5a2 2 0 0 0 0 4h5a2 2 0 0 0 2-2Z' fill='none' stroke='%23FFFFFF' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3Ccircle cx='19' cy='16' r='1' fill='%23FFFFFF'/%3E%3C/svg%3E">
    <link rel="apple-touch-icon" href="<?= base_url('assets/icons/app-icon.png') ?>">
    <title>DompetKu - CashFlow & Dashboard Mahasiswa</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <link href="<?= asset_url('assets/css/ios-theme.css') ?>" rel="stylesheet">
    
    <script src="<?= base_url('assets/js/theme.js') ?>"></script>

    <script>
        if (window.innerWidth >= 992 && !window.location.search.includes('view=mobile')) {
            window.location.replace('<?= base_url("dashboard.php") ?>');
        }
    </script>

    <style>
        .rekap-table-container,
        .table-responsive.rounded-4 {
            background-color: var(--boss-card);
            border: 1px solid var(--boss-neu-border) !important;
            box-shadow: var(--boss-neu-shadow);
            border-radius: 20px !important;
        }
        .rekap-table th {
            background-color: var(--boss-table-th-bg);
            color: var(--boss-text-secondary);
            font-size: 11px;
            letter-spacing: 0.6px;
            padding: 12px 14px;
            border-color: var(--boss-table-border);
        }
        .rekap-table td {
            background-color: var(--boss-card);
            border-color: var(--boss-table-border);
            padding: 12px 14px;
            vertical-align: middle;
            color: var(--boss-text-primary) !important;
        }
        .table-date-text { color: var(--boss-text-secondary) !important; font-size: 13px; font-weight: 600; }
        .table-title-text { color: var(--boss-text-primary) !important; font-size: 14px; font-weight: 600; }
        .table-notes-text { color: var(--boss-text-muted) !important; font-size: 11.5px; }
        .badge-kategori-solid {
            font-size: 11px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 10px;
            background-color: var(--boss-card-inner);
            color: var(--boss-text-primary) !important;
            border: 1px solid var(--boss-neu-border);
            box-shadow: var(--boss-neu-inset);
        }

        @media print {
            .no-print, .ios-tab-bar, .ios-navbar { display: none !important; }
            body { background-color: #fff !important; color: #000 !important; padding: 0 !important; }
            .ios-main-content { max-width: 100% !important; margin: 0 !important; padding: 0 !important; }
            .tab-view-panel { display: none !important; }
            #tabViewLaporan { display: block !important; opacity: 1 !important; transform: none !important; }
            .rekap-table th { background-color: #f1f5f9 !important; color: #000 !important; }
            .rekap-table td { background-color: #fff !important; color: #000 !important; }
            .table-title-text { color: #000 !important; }
            .table-date-text { color: #333 !important; }
        }
        .artosku-subcard, .ios-list-row {
            transition: transform 0.16s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.18s ease;
        }
        .artosku-subcard:active, .ios-list-row:active {
            transform: scale(0.975);
        }
        .ios-bottom-dock, .ios-tab-bar {
            padding-bottom: max(8px, env(safe-area-inset-bottom));
        }
        .alert {
            background: var(--boss-card-bg) !important;
            color: var(--boss-text-primary) !important;
            border: 1px solid var(--boss-border) !important;
            border-radius: 14px !important;
            box-shadow: 0 8px 24px rgba(0,0,0,0.08) !important;
        }
        .alert .btn-close:focus { box-shadow: none !important; }
        body.privacy-mode .wallet-hero-card strong,
        body.privacy-mode .wallet-hero-card .fw-bold,
        body.privacy-mode .artosku-subcard-val,
        body.privacy-mode .ios-card .fw-bold {
            filter: blur(7px);
            user-select: none;
            transition: filter 0.2s ease;
        }
        .artosku-subcard-val, strong {
            font-variant-numeric: tabular-nums;
        }
        @media (max-width: 767.98px) {
            input.ios-input, input.form-control, select.ios-select, textarea.ios-input {
                font-size: 16px !important;
            }
        }
    </style>
</head>
<body>

<div class="ios-reveal-overlay" style="pointer-events: none !important;">
    <div class="apple-wallet-showcase">
        <div class="haptic-ring haptic-ring-1"></div>
        <div class="haptic-ring haptic-ring-2"></div>
        <style>
            @keyframes spBillDropMob {
                0% { transform: translate(-18px, -16px) rotate(-10deg) scale(1); opacity: 0; }
                20% { opacity: 1; }
                55% { transform: translate(40px, 38px) rotate(4deg) scale(0.85); opacity: 1; }
                70%, 100% { transform: translate(44px, 52px) scale(0.6); opacity: 0; }
            }
            @keyframes spAtmPopMob {
                0%, 50% { transform: translateY(24px) scale(0.82); opacity: 0; }
                72%, 95% { transform: translateY(-28px) scale(1); opacity: 1; }
                100% { transform: translateY(-28px) scale(1); opacity: 0; }
            }
            @keyframes spGlintMob {
                0%, 58% { transform: translateX(-18px) skewX(-22deg); }
                78%, 100% { transform: translateX(34px) skewX(-22deg); }
            }
            .sp-bill-mob { animation: spBillDropMob 1.6s cubic-bezier(0.22, 1, 0.36, 1) infinite; }
            .sp-atm-mob { animation: spAtmPopMob 1.6s cubic-bezier(0.22, 1, 0.36, 1) infinite; }
            .sp-glint-mob { animation: spGlintMob 1.6s ease-out infinite; }
        </style>
        <div class="apple-wallet-svg" style="width: 260px; height: 170px; position: relative; display: flex; align-items: flex-end; justify-content: space-between; padding: 0 8px;">
            <div style="position: relative; width: 92px; height: 132px; display: flex; flex-direction: column; align-items: center; justify-content: flex-end;">
                <svg viewBox="0 0 80 42" width="64" height="34" style="margin-bottom: -16px; z-index: 3; filter: drop-shadow(0 4px 6px rgba(0,0,0,0.35));">
                    <path d="M10 38 C8 22 14 10 32 6 C46 3 62 7 68 18 C72 24 72 32 69 38 C66 28 58 23 44 24 C32 25 22 28 14 38 Z" fill="#1E293B"/>
                    <path d="M22 14 C35 7 52 9 62 17 C50 13 35 13 22 14 Z" fill="rgba(255,255,255,0.22)"/>
                </svg>
                <div style="position: relative; z-index: 2; display: flex; align-items: center; justify-content: center;">
                    <div style="width: 8px; height: 14px; border-radius: 5px 0 0 5px; background: #D99B72; margin-right: -3px;"></div>
                    <div style="width: 50px; height: 54px; border-radius: 22px; background: radial-gradient(circle at 35% 30%, #FFF1E6 0%, #F5C6A5 55%, #C6845C 100%); box-shadow: 0 8px 16px rgba(0,0,0,0.3); display: flex; flex-direction: column; align-items: center; justify-content: center;">
                        <div style="display: flex; align-items: center; gap: 2px; margin-top: 6px;">
                            <div style="width: 20px; height: 12px; border-radius: 4px; background: #020617; position: relative; overflow: hidden;">
                                <div class="sp-glint-mob" style="position: absolute; top: -3px; left: 0; width: 8px; height: 18px; background: rgba(255,255,255,0.8);"></div>
                            </div>
                            <div style="width: 4px; height: 2.5px; background: #020617;"></div>
                            <div style="width: 20px; height: 12px; border-radius: 4px; background: #020617; position: relative; overflow: hidden;">
                                <div class="sp-glint-mob" style="position: absolute; top: -3px; left: 0; width: 8px; height: 18px; background: rgba(255,255,255,0.8);"></div>
                            </div>
                        </div>
                        <div style="width: 14px; height: 5px; border-bottom: 2px solid #8C4A2F; border-radius: 0 0 10px 10px; margin-top: 6px;"></div>
                    </div>
                    <div style="width: 8px; height: 14px; border-radius: 0 5px 5px 0; background: #C6845C; margin-left: -3px;"></div>
                </div>
                <div style="width: 15px; height: 10px; background: #C6845C; margin-top: -3px;"></div>
                <div style="width: 80px; height: 46px; border-radius: 28px 28px 12px 12px; background: linear-gradient(155deg, #475569 0%, #0F172A 100%); margin-top: -2px; box-shadow: 0 10px 20px rgba(0,0,0,0.35);"></div>
            </div>
            <div class="sp-bill-mob" style="position: absolute; top: 22px; left: 86px; width: 82px; height: 38px; border-radius: 10px; background: linear-gradient(135deg, rgba(225,29,72,0.94), rgba(159,18,57,0.96)); border: 1px solid rgba(255,255,255,0.4); box-shadow: 0 10px 20px rgba(0,0,0,0.35); padding: 4px 8px; color: #fff; z-index: 4; display: flex; flex-direction: column; justify-content: space-between;">
                <span style="font-size: 7px; font-weight: 700; opacity: 0.85;">IDR</span>
                <span style="font-size: 10px; font-weight: 800; line-height: 1;">Rp 100.000</span>
            </div>
            <div style="position: relative; width: 144px; height: 130px; display: flex; align-items: flex-end; justify-content: center;">
                <div class="sp-atm-mob" style="position: absolute; bottom: 26px; width: 132px; height: 80px; border-radius: 12px; background: linear-gradient(135deg, rgba(30,41,59,0.95), rgba(15,23,42,0.98)); border: 1px solid rgba(250,204,21,0.5); box-shadow: 0 14px 28px rgba(0,0,0,0.45); padding: 10px; color: #fff; display: flex; flex-direction: column; justify-content: space-between; z-index: 2;">
                    <div style="width: 18px; height: 13px; border-radius: 3px; background: linear-gradient(135deg, #FDE68A, #D97706);"></div>
                    <div style="font-size: 11px; font-weight: 800;">+ Rp 100.000</div>
                </div>
                <div style="position: relative; width: 138px; height: 68px; border-radius: 14px; background: linear-gradient(160deg, #27272A, #09090B); border: 1px solid rgba(255,255,255,0.22); box-shadow: 0 16px 32px rgba(0,0,0,0.5); z-index: 3; display: flex; align-items: center; justify-content: space-between; padding: 0 12px;">
                    <span style="font-size: 9.5px; font-weight: 600; color: rgba(248,250,252,0.75);">DompetKu</span>
                    <div style="width: 24px; height: 13px; border-radius: 999px; background: linear-gradient(135deg, #F8FAFC, #94A3B8); display: flex; align-items: center; padding-left: 4px;">
                        <div style="width: 4px; height: 4px; border-radius: 50%; background: #0F172A;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

    <div class="ios-app-shell">

        
        <nav class="ios-navbar px-3 px-md-4">
            <div class="container-xl d-flex align-items-center justify-content-between">
                
                
                <div class="d-flex align-items-center gap-2">
                    <div class="ios-icon-box" style="width: 38px; height: 38px; border-radius: 12px; background: var(--ios-center-circle-bg); color: var(--ios-center-circle-color); display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 7V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/>
                            <path d="M21 12a2 2 0 0 0-2-2h-5a2 2 0 0 0 0 4h5a2 2 0 0 0 2-2Z"/>
                            <circle cx="15" cy="12" r="0.8" fill="currentColor" stroke="none"/>
                        </svg>
                    </div>
                    <div>
                        <h6 class="mb-0 fw-bold" id="navbarViewTitle" style="letter-spacing: -0.4px; font-size: 16px; color: var(--boss-text-primary);">DompetKu</h6>
                        <small class="text-secondary" style="font-size: 11px;"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Mahasiswa') ?> <span style="opacity: 0.7;">(@<?= htmlspecialchars($_SESSION['username'] ?? 'user') ?>)</span></small>
                    </div>
                </div>

                
                <div class="d-none">
                    <button type="button" class="ios-desktop-tab-btn active" id="deskTabDompet" onclick="switchIosTab('dompet')">
                        <i class="bi bi-wallet2 me-1"></i> Dompet
                    </button>
                    <button type="button" class="ios-desktop-tab-btn" id="deskTabKategori" onclick="switchIosTab('kategori')">
                        <i class="bi bi-tags me-1"></i> Kategori
                    </button>
                    <button type="button" class="ios-desktop-tab-btn" id="deskTabLaporan" onclick="switchIosTab('laporan')">
                        <i class="bi bi-file-earmark-text me-1"></i> Laporan
                    </button>
                    <button type="button" class="ios-desktop-tab-btn" id="deskTabAkun" onclick="switchIosTab('akun')">
                        <i class="bi bi-person-circle me-1"></i> Akun
                    </button>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <a href="<?= base_url('dashboard.php?view=desktop') ?>" class="ios-circle-btn d-none d-md-flex" title="Kembali ke Dashboard PC">
                        <i class="bi bi-laptop"></i>
                    </a>

                    <button type="button" onclick="location.reload()" class="ios-circle-btn" title="Segarkan Data">
                        <i class="bi bi-arrow-clockwise"></i>
                    </button>

                    <button type="button" id="mobPrivacyBtn" onclick="toggleMobPrivacy()" class="ios-circle-btn" title="Mode Privasi (Sembunyikan Saldo)">
                        <i class="bi bi-eye" id="mobPrivacyIcon"></i>
                    </button>

                    <button type="button" onclick="toggleTheme()" class="ios-circle-btn" title="Ganti Mode Terang / Gelap">
                        <i class="theme-toggle-icon"></i>
                    </button>

                    <button type="button" class="ios-circle-btn ios-circle-btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah" title="Catat Transaksi Manual">
                        <i class="bi bi-plus-lg"></i>
                    </button>

                    <a href="<?= base_url('logout.php') ?>" class="ios-circle-btn" title="Keluar dari Sesi" onclick="return confirm('Keluar dari sesi DompetKu?');">
                        <i class="bi bi-box-arrow-right"></i>
                    </a>
                </div>

            </div>
        </nav>

        <div class="ios-main-content">
            
            <?= $alert_msg ?>

            
            <div id="tabViewDompet" class="tab-view-panel active">
                
                <div class="wallet-hero-card mb-3" id="iosHeroHeader">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <div class="artosku-greeting-text mb-0">Halo, <?= htmlspecialchars(explode(' ', trim($_SESSION['nama_lengkap'] ?? 'Mahasiswa'))[0]) ?></div>
                            <small class="text-secondary" style="font-size: 11px; font-weight: 500;">@<?= htmlspecialchars($_SESSION['username'] ?? 'user') ?> • <?= tgl_indo(date('Y-m-d')) ?></small>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="artosku-icon-btn" onclick="toggleTheme()" title="Ganti Mode Tampilan">
                                <i class="theme-toggle-icon"></i>
                            </button>
                            <button type="button" class="artosku-icon-btn position-relative" data-bs-toggle="modal" data-bs-target="#modalNotifikasi" title="Notifikasi Keuangan">
                                <i class="bi bi-bell-fill"></i>
                                <span class="artosku-bell-dot"></span>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <span class="artosku-sub-label">Total kekayaan / Saldo kas</span>
                            <div class="d-flex align-items-center gap-2 mt-1">
                                <h1 class="artosku-main-balance mb-0" id="mainBalanceDisplay" data-saldo="<?= (int)$saldo_akhir ?>">
                                    <?= format_rupiah($saldo_akhir) ?>
                                </h1>
                                <button type="button" class="artosku-eye-btn" onclick="toggleBalanceVisibility()" title="Sembunyikan / Tampilkan Saldo">
                                    <i class="bi bi-eye-fill" id="toggleBalanceEye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="artosku-piggy-badge">
                            <div class="artosku-piggy-circle">
                                <i class="bi bi-piggy-bank-fill"></i>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2 artosku-subcards-row mb-2">
                        <div class="col-6">
                            <div class="artosku-subcard" onclick="setInstantFilter('Pemasukan', 1)">
                                <div class="artosku-subcard-icon" style="background: var(--boss-segmented-bg); border: 1px solid var(--boss-border); color: var(--boss-text-primary);">
                                    <i class="bi bi-arrow-down-left"></i>
                                </div>
                                <div class="min-w-0 flex-grow-1">
                                    <span class="artosku-subcard-title text-truncate">Wallet / Masuk</span>
                                    <strong class="artosku-subcard-val text-truncate" style="color: var(--boss-text-primary);">+ <?= format_rupiah($total_masuk) ?></strong>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="artosku-subcard" onclick="setInstantFilter('Pengeluaran', 2)">
                                <div class="artosku-subcard-icon" style="background: var(--boss-segmented-bg); border: 1px solid var(--boss-border); color: var(--boss-text-primary);">
                                    <i class="bi bi-arrow-up-right"></i>
                                </div>
                                <?php
                                $mob_keluar_hari_ini = 0;
                                $mob_today = date('Y-m-d');
                                foreach ($daftar_transaksi as $tr) {
                                    if ($tr['jenis'] === 'Pengeluaran' && $tr['tanggal'] === $mob_today) {
                                        $mob_keluar_hari_ini += (float)$tr['jumlah'];
                                    }
                                }
                                ?>
                                <div class="min-w-0 flex-grow-1">
                                    <span class="artosku-subcard-title text-truncate">Aset / Keluar</span>
                                    <strong class="artosku-subcard-val text-truncate" style="color: var(--boss-text-primary);">- <?= format_rupiah($total_keluar) ?></strong>
                                    <small class="d-block text-secondary text-truncate" style="font-size: 9.5px;">Hari ini: <?= format_rupiah($mob_keluar_hari_ini) ?></small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="artosku-mobile-sheet">
                    <?php
                    $hari_berjalan = max(1, (int)date('j'));
                    $sisa_hari_bln = max(1, (int)date('t') - (int)date('j') + 1);
                    $rata_keluar_harian = $total_keluar / $hari_berjalan;
                    $batas_aman_harian  = max(0, $limit_bulanan - $total_keluar) / $sisa_hari_bln;
                    $max_keluar_nominal = 0.0;
                    $max_keluar_judul   = 'Belum ada';
                    foreach ($daftar_transaksi as $t_m) {
                        if (($t_m['jenis'] ?? '') === 'Pengeluaran' && (float)$t_m['jumlah'] > $max_keluar_nominal) {
                            $max_keluar_nominal = (float)$t_m['jumlah'];
                            $max_keluar_judul   = $t_m['judul'];
                        }
                    }
                    $persen_budget = $limit_bulanan > 0 ? round(($total_keluar / $limit_bulanan) * 100, 1) : 0;
                    $bar_width     = min(100, $persen_budget);
                    $b_color       = $persen_budget >= 100 ? '#F43F5E' : ($persen_budget >= 75 ? '#F59E0B' : '#10B981');
                    $b_label       = $persen_budget >= 100 ? 'Melewati!' : ($persen_budget >= 75 ? 'Hati-hati' : 'Aman');

                    $persen_goal = $target_nominal > 0 ? max(0, round(($saldo_akhir / $target_nominal) * 100, 1)) : 0;
                    $goal_width  = min(100, $persen_goal);
                    $g_color     = $persen_goal >= 100 ? '#10B981' : 'var(--boss-text-primary)';
                    ?>

                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <div class="artosku-subcard p-2 text-center d-block">
                                <span class="artosku-subcard-title d-block" style="font-size: 9.5px;">Rata / Hari</span>
                                <strong class="d-block text-truncate" style="font-size: 11.5px; color: var(--boss-text-primary);"><?= format_rupiah($rata_keluar_harian) ?></strong>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="artosku-subcard p-2 text-center d-block">
                                <span class="artosku-subcard-title d-block" style="font-size: 9.5px;">Terbesar</span>
                                <strong class="d-block text-truncate text-expense" style="font-size: 11.5px;"><?= format_rupiah($max_keluar_nominal) ?></strong>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="artosku-subcard p-2 text-center d-block">
                                <span class="artosku-subcard-title d-block" style="font-size: 9.5px;">Aman / Hari</span>
                                <strong class="d-block text-truncate" style="font-size: 11.5px; color: var(--boss-text-primary);"><?= format_rupiah($batas_aman_harian) ?></strong>
                            </div>
                        </div>
                    </div>

                    <div class="ios-card-group p-3 mb-3">
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <small class="fw-bold" style="font-size: 12px; color: var(--boss-text-primary);"><i class="bi bi-speedometer2 me-1"></i> Limit Bulanan</small>
                            </div>
                            <div class="progress mb-1" style="height: 6px; background-color: rgba(120, 120, 128, 0.16); border-radius: 9999px;">
                                <div class="progress-bar" style="width: <?= $bar_width ?>%; background-color: <?= $b_color ?>; border-radius: 9999px;"></div>
                            </div>
                            <form action="<?= base_url('index.php?view=mobile') ?>" method="POST" class="d-flex gap-2 mt-2">
                                <?= csrf_field() ?>
                                <input type="number" name="limit_bulanan" class="ios-input form-control-sm flex-grow-1" style="padding: 5px 10px; font-size: 12px;" min="1" step="any" value="<?= (int)$limit_bulanan ?>" data-rupiah-preview="mobBudgetPreview" required>
                                <button type="submit" name="simpan_budget" class="btn btn-ios-primary btn-sm px-3" style="font-size: 11.5px; white-space: nowrap;">Atur Limit</button>
                            </form>
                            <small id="mobBudgetPreview" class="text-secondary d-block mt-1" style="font-size: 10.5px;"></small>
                        </div>

                        <div class="pt-2" style="border-top: 1px solid var(--boss-border);">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <small class="fw-bold text-truncate" style="font-size: 12px; color: var(--boss-text-primary);"><i class="bi bi-piggy-bank me-1"></i> Target: <?= htmlspecialchars($nama_target) ?></small>
                                <small class="fw-semibold" style="font-size: 11px; color: <?= $g_color ?>;"><?= $persen_goal ?>%</small>
                            </div>
                            <div class="progress mb-1" style="height: 6px; background-color: rgba(120, 120, 128, 0.16); border-radius: 9999px;">
                                <div class="progress-bar" style="width: <?= $goal_width ?>%; background-color: <?= $g_color ?>; border-radius: 9999px;"></div>
                            </div>
                            <form action="<?= base_url('index.php?view=mobile') ?>" method="POST" class="row g-1 align-items-center mt-2">
                                <?= csrf_field() ?>
                                <div class="col-5">
                                    <input type="text" name="nama_target" class="ios-input form-control-sm w-100" style="padding: 6px 8px; font-size: 12px;" value="<?= htmlspecialchars($nama_target) ?>" required>
                                </div>
                                <div class="col-4">
                                    <input type="number" name="target_nominal" class="ios-input form-control-sm w-100" style="padding: 6px 8px; font-size: 12px;" min="1" step="any" value="<?= (int)$target_nominal ?>" data-rupiah-preview="mobGoalPreview" required>
                                </div>
                                <div class="col-3">
                                    <button type="submit" name="simpan_goal" class="btn btn-ios-secondary btn-sm w-100 px-1" style="font-size: 11.5px; white-space: nowrap;">Simpan</button>
                                </div>
                            </form>
                            <small id="mobGoalPreview" class="text-secondary d-block mt-1" style="font-size: 10.5px;"></small>
                        </div>
                    </div>

                    <?php
                    $delta_minggu = $keluar_minggu_ini - $keluar_minggu_lalu;
                    $persen_minggu = $keluar_minggu_lalu > 0 ? round((abs($delta_minggu) / $keluar_minggu_lalu) * 100) : ($keluar_minggu_ini > 0 ? 100 : 0);
                    $is_hemat = ($delta_minggu <= 0);
                    ?>
                    <div class="ios-card-group p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small class="fw-bold" style="font-size: 12px; color: var(--boss-text-primary);"><i class="bi bi-calendar-week me-1"></i> Perbandingan Mingguan</small>
                            <span class="badge rounded-pill px-2 py-1" style="font-size: 10.5px; background: <?= $is_hemat ? 'rgba(48,209,88,0.14)' : 'rgba(255,69,58,0.14)' ?>; color: <?= $is_hemat ? 'var(--money-in)' : 'var(--money-out)' ?>;">
                                <?= $delta_minggu == 0 ? 'Stabil' : ($is_hemat ? 'Hemat ' . $persen_minggu . '%' : 'Naik ' . $persen_minggu . '%') ?>
                            </span>
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <div class="p-2 rounded-3" style="background: var(--boss-card-inner); border: 1px solid var(--boss-border);">
                                    <small class="text-secondary d-block" style="font-size: 10px;">7 Hari Terakhir</small>
                                    <strong style="font-size: 13px; color: var(--boss-text-primary);"><?= format_rupiah($keluar_minggu_ini) ?></strong>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 rounded-3" style="background: var(--boss-card-inner); border: 1px solid var(--boss-border);">
                                    <small class="text-secondary d-block" style="font-size: 10px;">Minggu Sebelumnya</small>
                                    <strong style="font-size: 13px; color: var(--boss-text-secondary);"><?= format_rupiah($keluar_minggu_lalu) ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="ios-card-group p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small class="fw-bold" style="font-size: 12px; color: var(--boss-text-primary);"><i class="bi bi-calendar-check me-1"></i> Tagihan Rutin Bulan Ini</small>
                            <button type="button" class="btn btn-sm btn-ios-secondary py-0 px-2" style="font-size: 11px; border-radius: 8px;" data-bs-toggle="collapse" data-bs-target="#mobFormTagihan">+ Tambah</button>
                        </div>
                        <div class="collapse mb-2" id="mobFormTagihan">
                            <form action="<?= base_url('index.php?view=mobile') ?>" method="POST" class="p-2 rounded-3" style="background: var(--boss-card-inner); border: 1px solid var(--boss-border);">
                                <?= csrf_field() ?>
                                <input type="hidden" name="tambah_tagihan" value="1">
                                <div class="row g-1">
                                    <div class="col-7">
                                        <input type="text" name="nama_tagihan" class="ios-input form-control-sm" style="padding: 5px 8px; font-size: 11.5px;" placeholder="Nama (mis: Uang Kos)" required>
                                    </div>
                                    <div class="col-5">
                                        <input type="number" name="nominal_tagihan" class="ios-input form-control-sm" style="padding: 5px 8px; font-size: 11.5px;" placeholder="Nominal" min="1" step="any" required>
                                    </div>
                                    <div class="col-7">
                                        <select name="id_kategori_tagihan" class="ios-select form-select-sm" style="padding: 5px 8px; font-size: 11.5px;" required>
                                            <?php foreach ($kategori_list as $k): if ($k['jenis'] === 'Pengeluaran'): ?>
                                                <option value="<?= $k['id_kategori'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
                                            <?php endif; endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-5">
                                        <button type="submit" class="btn btn-ios-primary btn-sm w-100" style="font-size: 11.5px;">Simpan</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <?php if (empty($daftar_tagihan)): ?>
                            <small class="text-secondary d-block" style="font-size: 11px;">Belum ada pengingat tagihan rutin. Klik <strong>+ Tambah</strong> untuk kos/WiFi/listrik.</small>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($daftar_tagihan as $tg):
                                    $lunas = isset($tagihan_lunas_map[strtolower(trim($tg['nama_tagihan']))]);
                                ?>
                                <div class="d-flex align-items-center justify-content-between gap-2 p-2 rounded-3" style="background: var(--boss-card-inner); border: 1px solid var(--boss-border);">
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="fw-semibold text-truncate" style="font-size: 12px; color: var(--boss-text-primary);"><?= htmlspecialchars($tg['nama_tagihan']) ?></div>
                                        <small class="text-secondary" style="font-size: 10.5px;"><?= format_rupiah($tg['nominal']) ?> • <?= htmlspecialchars($tg['nama_kategori'] ?? '') ?></small>
                                    </div>
                                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                        <?php if ($lunas): ?>
                                            <span class="badge bg-success bg-opacity-25 text-success px-2 py-1" style="font-size: 10px;">Lunas</span>
                                        <?php else: ?>
                                            <form action="<?= base_url('index.php?view=mobile') ?>" method="POST" class="m-0">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="bayar_tagihan" value="1">
                                                <input type="hidden" name="id_tagihan" value="<?= $tg['id_tagihan'] ?>">
                                                <button type="submit" class="btn btn-ios-primary btn-sm py-0.5 px-2" style="font-size: 10.5px; border-radius: 7px;">Catat</button>
                                            </form>
                                        <?php endif; ?>
                                        <form action="<?= base_url('index.php?view=mobile') ?>" method="POST" class="m-0" onsubmit="return confirm('Hapus pengingat ini?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="hapus_tagihan" value="1">
                                            <input type="hidden" name="id_tagihan" value="<?= $tg['id_tagihan'] ?>">
                                            <button type="submit" class="btn btn-sm text-secondary p-1" style="font-size: 11px;"><i class="bi bi-x-lg"></i></button>
                                        </form>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="row g-3">
                        <div class="col-12">
                            <div class="ios-search-wrapper mb-2">
                                <i class="bi bi-search ios-search-icon"></i>
                                <input type="text" id="instantSearchInput" class="ios-input ios-search-input" placeholder="Cari transaksi..." onkeyup="filterTransaksiLive()">
                            </div>

                            <div class="ios-segmented-control-slider-wrap mb-3" id="filterSegmentedWrap">
                                <div class="ios-segmented-slider ios-segmented-slider-3" id="filterSegmentSlider"></div>
                                <button type="button" class="ios-segmented-tab-btn active" id="btnFilterSemua" onclick="setInstantFilter('Semua', 0)">Semua</button>
                                <button type="button" class="ios-segmented-tab-btn" id="btnFilterPemasukan" onclick="setInstantFilter('Pemasukan', 1)">Pemasukan</button>
                                <button type="button" class="ios-segmented-tab-btn" id="btnFilterPengeluaran" onclick="setInstantFilter('Pengeluaran', 2)">Pengeluaran</button>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                                <h6 class="text-secondary fw-semibold text-uppercase mb-0" style="font-size: 11px; letter-spacing: 0.8px;">
                                    Catatan Transaksi (<span id="totalVisibleTrx"><?= count($daftar_transaksi) ?></span>)
                                </h6>
                                <a href="<?= base_url('export_json.php') ?>" class="btn btn-ios-secondary btn-sm py-0 px-2" style="font-size: 11px;">
                                    <i class="bi bi-filetype-json me-1"></i>Backup JSON
                                </a>
                            </div>

                            <div class="ios-card-group mb-4" id="transactionListContainer">
                            <?php if (empty($daftar_transaksi)): ?>
                                <div class="p-4 text-center text-secondary small">Belum ada transaksi tercatat.</div>
                            <?php else: ?>
                                <?php foreach ($daftar_transaksi as $trx): 
                                    $is_masuk = ($trx['jenis'] === 'Pemasukan');
                                    $sign = $is_masuk ? '+' : '-';
                                    $amount_class = $is_masuk ? 'amount-income' : 'amount-expense';
                                ?>
                                <div class="ios-list-row trx-card-item" data-jenis="<?= $trx['jenis'] ?>" data-search="<?= strtolower(htmlspecialchars($trx['judul'] . ' ' . $trx['nama_kategori'] . ' ' . $trx['catatan'])) ?>" style="padding: 11px 14px; gap: 8px;">
                                    <div class="d-flex align-items-center gap-2.5 min-w-0 flex-grow-1" style="overflow: hidden;">
                                        <div class="ios-icon-box flex-shrink-0" style="width: 36px; height: 36px;">
                                            <i class="bi <?= htmlspecialchars($trx['icon']) ?>"></i>
                                        </div>
                                        <div class="min-w-0 flex-grow-1" style="overflow: hidden;">
                                            <div class="fw-semibold text-truncate mb-0" style="font-size: 13.5px; letter-spacing: -0.2px; color: var(--boss-text-primary);">
                                                <?= htmlspecialchars($trx['judul']) ?>
                                            </div>
                                            <div class="d-flex align-items-center gap-1.5 mt-0.5 text-truncate">
                                                <span class="ios-badge-mono text-truncate" style="max-width: 90px;">
                                                    <?= htmlspecialchars($trx['nama_kategori']) ?>
                                                </span>
                                                <span class="text-secondary flex-shrink-0" style="font-size: 10.5px;">
                                                    • <?= tgl_indo($trx['tanggal']) ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-auto">
                                        <div class="text-end">
                                            <div class="fw-bold <?= $amount_class ?>" style="font-size: 13.5px; letter-spacing: -0.3px; white-space: nowrap;">
                                                <?= $sign ?> <?= format_rupiah($trx['jumlah']) ?>
                                            </div>
                                            <small class="text-uppercase text-secondary d-block" style="font-size: 9.5px; font-weight: 600; letter-spacing: 0.3px; line-height: 1.1;">
                                                <?= $trx['jenis'] ?>
                                            </small>
                                        </div>
                                        <div class="dropdown flex-shrink-0">
                                            <button type="button" class="ios-action-dots-btn" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" title="Menu Opsi" style="width: 36px; height: 36px; min-width: 36px; min-height: 36px; padding: 0; margin: 0; border: none !important; outline: none !important; background: transparent !important; -webkit-appearance: none; -moz-appearance: none; appearance: none; box-shadow: none !important; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; color: var(--boss-text-secondary); position: relative; z-index: 5; touch-action: manipulation;">
                                                <i class="bi bi-three-dots-vertical" style="font-size: 17px; line-height: 1; pointer-events: none;"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 p-2" style="min-width: 165px; z-index: 1060;">
                                                <li>
                                                    <a class="dropdown-item rounded-3 py-2 small d-flex align-items-center gap-2" href="javascript:void(0)" onclick='duplicateMobTrx(<?= json_encode($trx, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                                        <i class="bi bi-copy" style="font-size: 15px;"></i>
                                                        <span class="fw-medium">Duplikat</span>
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item rounded-3 py-2 small d-flex align-items-center gap-2" href="javascript:void(0)" onclick='openEditModal(<?= json_encode($trx, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                                        <i class="bi bi-pencil-square text-primary" style="font-size: 15px;"></i>
                                                        <span class="fw-medium">Edit Data</span>
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item rounded-3 py-2 text-danger small d-flex align-items-center gap-2" href="<?= base_url('transaksi_hapus.php?id=' . $trx['id_transaksi']) ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus transaksi ini?');">
                                                        <i class="bi bi-trash3" style="font-size: 15px;"></i>
                                                        <span class="fw-medium">Hapus</span>
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <div id="tabViewKategori" class="tab-view-panel">
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold mb-0" style="letter-spacing: -0.3px;">Master Kategori</h5>
                        <small class="text-secondary" style="font-size: 12px;">Dilindungi Foreign Key Constraint MySQL</small>
                    </div>
                    <button type="button" class="btn btn-ios-primary btn-sm py-1 px-3 d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalTambahKat">
                        <i class="bi bi-plus-lg"></i> Kategori Baru
                    </button>
                </div>

                <div class="ios-search-wrapper mb-3">
                    <i class="bi bi-search ios-search-icon"></i>
                    <input type="text" id="mobKatSearch" class="ios-input ios-search-input" placeholder="Cari kategori..." oninput="filterMobKat(this.value)">
                </div>

                <div class="ios-card-group mb-4">
                    <?php foreach ($kategori_list as $kat): 
                        $is_in = ($kat['jenis'] === 'Pemasukan');
                        $kid = (int)$kat['id_kategori'];
                        $k_spent = $kat_spent_map[$kid] ?? 0.0;
                        $k_limit = $kat_budget_map[$kid] ?? 0.0;
                        $k_pct = $k_limit > 0 ? min(100, round(($k_spent / $k_limit) * 100)) : 0;
                        $k_bar_col = $k_pct >= 100 ? 'var(--money-out)' : ($k_pct >= 80 ? '#FF9F0A' : 'var(--money-in)');
                    ?>
                    <div class="ios-list-row d-block p-3">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-3 min-w-0 flex-grow-1 me-2">
                                <div class="ios-icon-box flex-shrink-0" style="width: 38px; height: 38px; border-radius: 10px; background: var(--boss-segmented-bg); border: 1px solid var(--boss-border); color: var(--boss-text-primary);">
                                    <i class="bi <?= htmlspecialchars($kat['icon']) ?>" style="font-size: 16px;"></i>
                                </div>
                                <div class="min-w-0 flex-grow-1">
                                    <div class="fw-semibold text-truncate mb-0.5" style="font-size: 14px; color: var(--boss-text-primary);">
                                        <?= htmlspecialchars($kat['nama_kategori']) ?>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="text-secondary" style="font-size: 11px;">
                                            <?= $kat['jenis'] ?> • <?= $kat['total_trx'] ?> mutasi
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <a href="<?= base_url('kategori.php?hapus=' . $kat['id_kategori']) ?>" 
                               class="btn btn-ios-danger btn-sm rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" 
                               style="width: 32px; height: 32px;"
                               onclick="return confirm('Hapus kategori <?= htmlspecialchars($kat['nama_kategori']) ?>?');"
                               title="Hapus Kategori">
                                <i class="bi bi-trash3" style="font-size: 13px;"></i>
                            </a>
                        </div>
                        <?php if (!$is_in): ?>
                        <div class="mt-2 pt-2" style="border-top: 1px dashed var(--boss-border);">
                            <?php if ($k_limit > 0): ?>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <small class="text-secondary" style="font-size: 10.5px;">Terpakai bln ini: <strong><?= format_rupiah($k_spent) ?></strong> / <?= format_rupiah($k_limit) ?></small>
                                <small class="fw-bold" style="font-size: 10.5px; color: <?= $k_bar_col ?>;"><?= $k_pct ?>%</small>
                            </div>
                            <div class="progress mb-2" style="height: 5px; background: rgba(120,120,128,0.16); border-radius: 99px;">
                                <div class="progress-bar" style="width: <?= $k_pct ?>%; background: <?= $k_bar_col ?>; border-radius: 99px;"></div>
                            </div>
                            <?php endif; ?>
                            <form action="<?= base_url('index.php?view=mobile') ?>" method="POST" class="d-flex gap-1 align-items-center">
                                <?= csrf_field() ?>
                                <input type="hidden" name="simpan_budget_kategori" value="1">
                                <input type="hidden" name="id_kategori_budget" value="<?= $kid ?>">
                                <input type="number" name="limit_kategori" class="ios-input form-control-sm flex-grow-1" style="padding: 4px 8px; font-size: 11.5px;" min="0" step="any" value="<?= $k_limit > 0 ? (int)$k_limit : '' ?>" placeholder="Set batas/bln (0 = hapus)">
                                <button type="submit" class="btn btn-ios-secondary btn-sm px-2 py-1" style="font-size: 11px;">Set Batas</button>
                            </form>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>

            </div>

            
            <div id="tabViewLaporan" class="tab-view-panel">
                
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2 mb-3 no-print">
                    <div>
                        <h5 class="fw-bold mb-0" style="letter-spacing: -0.3px;">Laporan Kas</h5>
                        <small class="text-secondary" style="font-size: 11.5px;">Rekapitulasi per <?= tgl_indo(date('Y-m-d')) ?></small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <select id="mobExportPeriode" class="ios-select form-select-sm px-2 flex-grow-1" style="font-size: 12px; border-radius: 10px; height: 36px; min-width: 95px;" onchange="document.getElementById('mobExportExcelLink').href='<?= base_url('export_excel.php') ?>?periode=' + this.value;">
                            <option value="semua">Semua</option>
                            <option value="bulan_ini">Bulan Ini</option>
                            <option value="bulan_lalu">Bulan Lalu</option>
                            <option value="7_hari">7 Hari</option>
                        </select>
                        <a id="mobExportExcelLink" href="<?= base_url('export_excel.php') ?>" class="btn btn-ios-secondary btn-sm px-3 d-flex align-items-center gap-1" title="Unduh File Excel" style="font-size: 12px; border-radius: 10px; height: 36px; white-space: nowrap;">
                            <i class="bi bi-file-earmark-excel"></i> Excel
                        </a>
                        <a href="<?= base_url('export_csv.php') ?>" class="btn btn-ios-secondary btn-sm px-2.5 d-flex align-items-center gap-1" title="Unduh CSV" style="font-size: 12px; border-radius: 10px; height: 36px; white-space: nowrap;">
                            <i class="bi bi-filetype-csv"></i>
                        </a>
                        <button type="button" onclick="copyMobWaSummary(this)" class="btn btn-ios-secondary btn-sm px-2.5 d-flex align-items-center gap-1" title="Salin Ringkasan WhatsApp" style="font-size: 12px; border-radius: 10px; height: 36px; white-space: nowrap;">
                            <i class="bi bi-whatsapp"></i> WA
                        </button>
                        <button onclick="window.print()" class="btn btn-ios-primary btn-sm px-3 d-flex align-items-center gap-1" style="font-size: 12px; border-radius: 10px; height: 36px; white-space: nowrap;">
                            <i class="bi bi-printer-fill"></i> Cetak PDF
                        </button>
                    </div>
                </div>

                <div class="ios-card p-3 mb-3">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                        <span class="fw-bold small" style="color: var(--boss-text-primary);"><i class="bi bi-bar-chart-line me-1"></i> Kilas Balik Bulan Ini (<?= date('M Y') ?>)</span>
                        <div class="d-flex align-items-center gap-1">
                            <span class="ios-badge-mono" style="font-size: 10px;">Rasio <?= $recap_rasio ?>%</span>
                            <button type="button" class="btn btn-sm btn-ios-secondary py-0 px-2" style="font-size: 10.5px; border-radius: 7px;" onclick="DompetKuSmart.downloadRecapPng({ bulan: '<?= date('M Y') ?>', nama: '<?= htmlspecialchars(addslashes($_SESSION['nama_lengkap'] ?? 'Mahasiswa')) ?>', masuk: '<?= format_rupiah($recap_masuk) ?>', keluar: '<?= format_rupiah($recap_keluar) ?>', rasio: <?= $recap_rasio ?>, topKat: '<?= htmlspecialchars(addslashes($recap_top_kat)) ?>', streak: <?= $streak_hari ?> })">
                                <i class="bi bi-image"></i> PNG
                            </button>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-4">
                            <div class="p-2 rounded-3" style="background: var(--boss-card-inner); border: 1px solid var(--boss-border);">
                                <small class="text-secondary d-block" style="font-size: 9.5px;">Masuk Bln Ini</small>
                                <strong style="font-size: 11.5px; color: var(--boss-text-primary);"><?= format_rupiah($recap_masuk) ?></strong>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded-3" style="background: var(--boss-card-inner); border: 1px solid var(--boss-border);">
                                <small class="text-secondary d-block" style="font-size: 9.5px;">Keluar Bln Ini</small>
                                <strong style="font-size: 11.5px; color: var(--boss-text-primary);"><?= format_rupiah($recap_keluar) ?></strong>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded-3" style="background: var(--boss-card-inner); border: 1px solid var(--boss-border);">
                                <small class="text-secondary d-block" style="font-size: 9.5px;">Pos Terbesar</small>
                                <strong class="text-truncate d-block" style="font-size: 11.5px; color: var(--boss-text-primary);"><?= htmlspecialchars($recap_top_kat) ?></strong>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="ios-card p-3 mb-3">
                    <div class="d-flex align-items-center justify-content-between pb-2 mb-2 border-bottom" style="border-color: var(--boss-border) !important;">
                        <div>
                            <small class="text-secondary text-uppercase fw-semibold d-block" style="font-size: 9.5px; letter-spacing: 0.5px;">Sisa Saldo Kas Bersih</small>
                            <div class="fw-bold" style="color: var(--boss-text-primary); font-size: 21px; letter-spacing: -0.4px;">
                                <?= format_rupiah($saldo_akhir) ?>
                            </div>
                        </div>
                        <span class="ios-badge-mono" style="font-size: 10.5px;">
                            <?= ($total_masuk > 0 ? round(($saldo_akhir / $total_masuk) * 100) : 0) ?>% Simpan
                        </span>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <div class="p-2.5 rounded-3" style="background: var(--boss-card-inner); border: 1px solid var(--boss-neu-border);">
                                <small class="text-secondary fw-semibold text-uppercase d-block" style="font-size: 9px; letter-spacing: 0.3px;">Pemasukan</small>
                                <div class="fw-bold text-truncate mt-0.5" style="font-size: 14.5px; color: var(--boss-text-primary);">
                                    + <?= format_rupiah($total_masuk) ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2.5 rounded-3" style="background: var(--boss-card-inner); border: 1px solid var(--boss-neu-border);">
                                <small class="text-secondary fw-semibold text-uppercase d-block" style="font-size: 9px; letter-spacing: 0.3px;">Pengeluaran</small>
                                <div class="fw-bold text-truncate mt-0.5" style="font-size: 14.5px; color: var(--boss-text-primary);">
                                    - <?= format_rupiah($total_keluar) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="ios-card p-3 mb-3 d-print-none">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <h6 class="fw-bold mb-0" style="font-size: 13.5px; color: var(--boss-text-primary);">Tren Arus Kas</h6>
                            <small class="text-secondary" style="font-size: 11px;">Perbandingan Arus Kas Riil</small>
                        </div>
                        <span class="ios-badge-mono" style="font-size: 10px;">Arus Kas</span>
                    </div>
                    <div style="height: 180px; position: relative; width: 100%;">
                        <canvas id="chartCashflowLaporan"></canvas>
                    </div>
                </div>

                <div class="ios-card p-3 mb-3 d-print-none">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <h6 class="fw-bold mb-0" style="font-size: 13.5px; color: var(--boss-text-primary);">Proporsi Pengeluaran</h6>
                            <small class="text-secondary" style="font-size: 11px;">Rincian Beban per Kategori</small>
                        </div>
                        <span class="ios-badge-mono" style="font-size: 10px;"><?= count($kat_expenses) ?> Kategori</span>
                    </div>
                    <div style="height: 200px; position: relative; width: 100%;">
                        <canvas id="chartCategoryLaporan"></canvas>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2 px-1 d-print-none">
                    <h6 class="text-secondary fw-semibold text-uppercase mb-0" style="font-size: 11px; letter-spacing: 0.8px;">
                        Rincian Mutasi Kas (<?= count($daftar_transaksi) ?>)
                    </h6>
                    <small class="text-secondary" style="font-size: 11px;">Tersusun kronologis</small>
                </div>

                <div class="mb-2 d-print-none">
                    <div class="ios-search-wrapper mb-2 position-relative">
                        <i class="bi bi-search ios-search-icon"></i>
                        <input type="text" id="laporanSearchInput" class="ios-input ios-search-input" placeholder="Cari di riwayat mutasi..." oninput="filterMobileLaporan(); document.getElementById('mobSearchClear').style.display = this.value ? 'block' : 'none';">
                        <button type="button" id="mobSearchClear" onclick="const i=document.getElementById('laporanSearchInput'); i.value=''; this.style.display='none'; filterMobileLaporan(); i.focus();" style="display:none; position:absolute; right:12px; top:50%; transform:translateY(-50%); border:none; background:transparent; color:var(--boss-text-muted); font-size:16px; line-height:1; padding:2px 4px;" aria-label="Bersihkan">&times;</button>
                    </div>
                    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-ios-primary py-1 px-3 laporan-filter-btn active" data-jenis="Semua" onclick="setLaporanFilter('Semua', this)">Semua</button>
                            <button type="button" class="btn btn-sm btn-ios-secondary py-1 px-3 laporan-filter-btn" data-jenis="Pemasukan" onclick="setLaporanFilter('Pemasukan', this)">Masuk</button>
                            <button type="button" class="btn btn-sm btn-ios-secondary py-1 px-3 laporan-filter-btn" data-jenis="Pengeluaran" onclick="setLaporanFilter('Pengeluaran', this)">Keluar</button>
                        </div>
                        <select id="mobMutasiSort" class="ios-select form-select-sm py-1 px-2" style="width:auto; font-size:11.5px; border-radius:9px;" onchange="sortMobMutasi(this.value)">
                            <option value="default">Urutan: Terbaru</option>
                            <option value="high">Nominal Terbesar</option>
                            <option value="low">Nominal Terkecil</option>
                        </select>
                    </div>
                    <div class="d-flex align-items-center gap-2 mt-2">
                        <input type="date" id="mobTglDari" class="ios-input form-control-sm py-1 px-2 flex-grow-1" style="font-size:11.5px; border-radius:9px;" onchange="filterMobByDate()" aria-label="Dari Tanggal">
                        <input type="date" id="mobTglSampai" class="ios-input form-control-sm py-1 px-2 flex-grow-1" style="font-size:11.5px; border-radius:9px;" onchange="filterMobByDate()" aria-label="Sampai Tanggal">
                        <button type="button" id="mobResetDateBtn" class="btn btn-sm btn-ios-secondary py-1 px-2 d-none" style="border-radius:9px;" onclick="document.getElementById('mobTglDari').value=''; document.getElementById('mobTglSampai').value=''; filterMobByDate();">&times;</button>
                    </div>
                </div>

                <div class="ios-card-group mb-4 d-print-none" id="laporanMutasiList">
                    <?php if (empty($daftar_transaksi)): ?>
                        <div class="p-4 text-center text-secondary small">Belum ada riwayat transaksi.</div>
                    <?php else: ?>
                        <?php foreach ($daftar_transaksi as $row): 
                            $is_masuk = ($row['jenis'] === 'Pemasukan');
                            $sign = $is_masuk ? '+' : '-';
                            $amount_class = $is_masuk ? 'amount-income' : 'amount-expense';
                            $search_str = strtolower($row['judul'] . ' ' . $row['nama_kategori'] . ' ' . ($row['catatan'] ?? '') . ' ' . $row['jenis']);
                        ?>
                        <div class="ios-list-row laporan-mutasi-item" data-jenis="<?= htmlspecialchars($row['jenis']) ?>" data-search="<?= htmlspecialchars($search_str) ?>" style="padding: 12px 14px;">
                            <div class="d-flex align-items-center gap-2.5 min-w-0 flex-grow-1 me-2">
                                <div class="ios-icon-box flex-shrink-0" style="width: 38px; height: 38px;">
                                    <i class="bi <?= htmlspecialchars($row['icon'] ?: 'bi-tags-fill') ?>"></i>
                                </div>
                                <div class="min-w-0 flex-grow-1">
                                    <div class="fw-semibold text-truncate mb-0" style="font-size: 14px; letter-spacing: -0.2px; color: var(--boss-text-primary);">
                                        <?= htmlspecialchars($row['judul']) ?>
                                    </div>
                                    <div class="d-flex align-items-center gap-1.5 mt-0.5 text-truncate">
                                        <span class="ios-badge-mono text-truncate" style="max-width: 120px;">
                                            <?= htmlspecialchars($row['nama_kategori']) ?>
                                        </span>
                                        <span class="text-secondary flex-shrink-0" style="font-size: 10.5px;">
                                            • <?= tgl_indo($row['tanggal']) ?>
                                        </span>
                                    </div>
                                    <?php if (!empty($row['catatan'])): ?>
                                        <small class="text-secondary d-block text-truncate mt-0.5" style="font-size: 11px;">
                                            <?= htmlspecialchars($row['catatan']) ?>
                                        </small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="text-end flex-shrink-0">
                                <div class="fw-bold <?= $amount_class ?>" style="font-size: 13.5px; letter-spacing: -0.3px; white-space: nowrap;">
                                    <?= $sign ?> <?= format_rupiah($row['jumlah']) ?>
                                </div>
                                <small class="text-uppercase text-secondary d-block mt-0.5" style="font-size: 9.5px; font-weight: 600; letter-spacing: 0.3px;">
                                    <?= $row['jenis'] ?>
                                </small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <?php
                $mcal_ym = date('Y-m');
                $mcal_days = (int)date('t');
                $mcal_first = (int)date('N', strtotime($mcal_ym . '-01'));
                $mcal_map = [];
                foreach ($daftar_transaksi as $tr) {
                    if (strpos($tr['tanggal'], $mcal_ym) === 0) {
                        $d = (int)substr($tr['tanggal'], 8, 2);
                        if (!isset($mcal_map[$d])) $mcal_map[$d] = ['in' => 0, 'out' => 0];
                        if ($tr['jenis'] === 'Pemasukan') $mcal_map[$d]['in'] += (float)$tr['jumlah'];
                        else $mcal_map[$d]['out'] += (float)$tr['jumlah'];
                    }
                }
                $mcal_today = (int)date('j');
                ?>
                <div class="ios-card p-3 mb-4 d-print-none">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold mb-0" style="font-size: 13px;"><i class="bi bi-calendar3 me-1"></i> Kalender Arus Kas (<?= date('M Y') ?>)</h6>
                        <small class="text-secondary" style="font-size: 10.5px;">Harian</small>
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; text-align: center; font-size: 10px;">
                        <?php foreach (['S', 'S', 'R', 'K', 'J', 'S', 'M'] as $dn): ?>
                            <div class="fw-bold text-secondary py-1"><?= $dn ?></div>
                        <?php endforeach; ?>
                        <?php for ($e = 1; $e < $mcal_first; $e++): ?><div></div><?php endfor; ?>
                        <?php for ($d = 1; $d <= $mcal_days; $d++):
                            $hi = ($mcal_map[$d]['in'] ?? 0) > 0;
                            $ho = ($mcal_map[$d]['out'] ?? 0) > 0;
                            $it = ($d === $mcal_today);
                        ?>
                            <div class="p-1 rounded-2" style="background: var(--boss-card-inner); border: 1px solid <?= $it ? 'var(--boss-text-primary)' : 'var(--boss-border)' ?>; min-height: 36px;">
                                <div class="fw-bold" style="color: var(--boss-text-primary);"><?= $d ?></div>
                                <?php if ($hi): ?><div style="font-size: 8px; color: var(--boss-text-secondary);">+<?= number_format($mcal_map[$d]['in']/1000, 0) ?>k</div><?php endif; ?>
                                <?php if ($ho): ?><div style="font-size: 8px; color: var(--boss-text-muted);">-<?= number_format($mcal_map[$d]['out']/1000, 0) ?>k</div><?php endif; ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <div class="table-responsive rounded-4 overflow-hidden border mb-4 d-none d-print-block" style="border-color: var(--boss-table-border) !important;">
                    <table class="table rekap-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 5%;" class="text-center">No</th>
                                <th style="width: 18%;">Tanggal</th>
                                <th style="width: 22%;">Kategori</th>
                                <th style="width: 32%;">Keterangan</th>
                                <th style="width: 10%;" class="text-center">Jenis</th>
                                <th style="width: 13%;" class="text-end">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($daftar_transaksi as $row): 
                                $is_masuk = ($row['jenis'] === 'Pemasukan');
                                $amount_class = $is_masuk ? 'amount-income' : 'amount-expense';
                            ?>
                            <tr>
                                <td class="text-center text-secondary fw-semibold"><?= $no++ ?></td>
                                <td>
                                    <span class="table-date-text"><?= tgl_indo($row['tanggal']) ?></span>
                                </td>
                                <td>
                                    <span class="badge-kategori-solid"><?= htmlspecialchars($row['nama_kategori']) ?></span>
                                </td>
                                <td>
                                    <div class="table-title-text"><?= htmlspecialchars($row['judul']) ?></div>
                                    <?php if (!empty($row['catatan'])): ?>
                                        <span class="table-notes-text"><?= htmlspecialchars($row['catatan']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge fw-semibold px-2 py-1" style="background: <?= $is_masuk ? 'rgba(48, 209, 88, 0.12)' : 'rgba(255, 69, 58, 0.12)' ?>; color: <?= $is_masuk ? 'var(--boss-green)' : 'var(--boss-red)' ?>; font-size: 11px; border-radius: 6px;">
                                        <?= $row['jenis'] ?>
                                    </span>
                                </td>
                                <td class="text-end fw-bold <?= $amount_class ?>" style="font-size: 14px;">
                                    <?= ($is_masuk ? '+' : '-') ?> <?= format_rupiah($row['jumlah']) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold" style="background-color: var(--boss-table-th-bg);">
                                <td colspan="5" class="text-end" style="color: var(--boss-text-primary);">Sisa Saldo Kas Bersih:</td>
                                <td class="text-end" style="color: var(--boss-text-primary); font-size: 15px;"><?= format_rupiah($saldo_akhir) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                
                <div class="p-3 text-center text-secondary small border-top border-secondary border-opacity-10">
                    <p class="mb-1">Penanggung Jawab: <strong style="color: var(--boss-text-primary);"><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></strong></p>
                    <small style="font-size: 10.5px;">Waktu Rekap: <?= date('d/m/Y H:i:s') ?> WIB • DompetKu (PBW)</small>
                </div>

            </div>

            
            <div id="tabViewAkun" class="tab-view-panel pb-5 mb-4">
                <div class="ios-card p-3 mb-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="d-flex align-items-center justify-content-center flex-shrink-0" style="width: 54px; height: 54px; border-radius: 16px; background: var(--ios-center-circle-bg); color: var(--ios-center-circle-color); font-size: 18px; font-weight: 700; letter-spacing: -0.3px;">
                            <?= $user_initials ?>
                        </div>
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-bold text-truncate" style="font-size: 16px; color: var(--boss-text-primary); letter-spacing: -0.2px;">
                                <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Mahasiswa') ?>
                            </div>
                            <div class="text-secondary text-truncate" style="font-size: 12px;">
                                @<?= htmlspecialchars($_SESSION['username'] ?? 'user') ?> • Universitas Gunadarma
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                    <span class="fw-bold text-uppercase" style="font-size: 11px; letter-spacing: 0.6px; color: var(--boss-text-muted);">Ringkasan Kas</span>
                    <span class="ios-badge-mono">
                        <?= count($daftar_transaksi) ?> Transaksi
                    </span>
                </div>

                <div class="ios-card p-3 mb-3">
                    <div class="d-flex align-items-center justify-content-between pb-2 mb-2 border-bottom" style="border-color: var(--boss-border) !important;">
                        <div>
                            <small class="text-secondary text-uppercase fw-semibold d-block" style="font-size: 9.5px; letter-spacing: 0.5px;">Sisa Saldo Kas</small>
                            <div class="fw-bold" style="font-size: 20px; color: var(--boss-text-primary); letter-spacing: -0.4px;">
                                <?= format_rupiah($saldo_akhir) ?>
                            </div>
                        </div>
                    </div>
                    <div class="row g-2 pt-1">
                        <div class="col-6">
                            <div class="p-2.5 rounded-3" style="background: var(--boss-card-inner); border: 1px solid var(--boss-neu-border);">
                                <small class="text-secondary fw-semibold text-uppercase d-block" style="font-size: 9px; letter-spacing: 0.3px;">Pemasukan</small>
                                <div class="fw-bold text-truncate mt-0.5" style="font-size: 14px; color: var(--boss-text-primary);">
                                    + <?= format_rupiah($total_masuk) ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2.5 rounded-3" style="background: var(--boss-card-inner); border: 1px solid var(--boss-neu-border);">
                                <small class="text-secondary fw-semibold text-uppercase d-block" style="font-size: 9px; letter-spacing: 0.3px;">Pengeluaran</small>
                                <div class="fw-bold text-truncate mt-0.5" style="font-size: 14px; color: var(--boss-text-primary);">
                                    - <?= format_rupiah($total_keluar) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mb-2 px-1">
                    <span class="fw-bold text-uppercase" style="font-size: 11px; letter-spacing: 0.6px; color: var(--boss-text-muted);">Preferensi & Alat Sistem</span>
                </div>
                <div class="ios-card-group mb-3">
                    <div class="ios-list-row cursor-pointer" onclick="toggleTheme()" style="padding: 12px 14px;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="ios-icon-box flex-shrink-0" style="width: 36px; height: 36px; font-size: 16px;">
                                <i class="theme-toggle-icon"></i>
                            </div>
                            <div>
                                <div class="fw-semibold small" style="color: var(--boss-text-primary);">Mode Tampilan</div>
                                <small class="text-secondary" style="font-size: 11px;">Ganti Tema Cupertino / Titanium</small>
                            </div>
                        </div>
                        <i class="bi bi-chevron-right text-muted small"></i>
                    </div>

                    <div class="ios-list-row cursor-pointer" data-bs-toggle="modal" data-bs-target="#modalNotifikasi" style="padding: 12px 14px;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="ios-icon-box flex-shrink-0" style="width: 36px; height: 36px; font-size: 16px;">
                                <i class="bi bi-bell"></i>
                            </div>
                            <div>
                                <div class="fw-semibold small" style="color: var(--boss-text-primary);">Pusat Notifikasi</div>
                                <small class="text-secondary" style="font-size: 11px;">Pengingat kas & status akun</small>
                            </div>
                        </div>
                        <i class="bi bi-chevron-right text-muted small"></i>
                    </div>

                    <a href="<?= base_url('export_excel.php') ?>" class="ios-list-row text-decoration-none" style="padding: 12px 14px;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="ios-icon-box flex-shrink-0" style="width: 36px; height: 36px; font-size: 16px;">
                                <i class="bi bi-file-earmark-excel"></i>
                            </div>
                            <div>
                                <div class="fw-semibold small" style="color: var(--boss-text-primary);">Unduh Laporan Excel</div>
                                <small class="text-secondary" style="font-size: 11px;">Ekspor seluruh transaksi (.xls)</small>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <span class="ios-badge-mono" style="font-size: 10px;">.XLS</span>
                            <i class="bi bi-chevron-right text-muted small"></i>
                        </div>
                    </a>

                    <a href="<?= base_url('export_json.php') ?>" class="ios-list-row text-decoration-none" style="padding: 12px 14px;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="ios-icon-box flex-shrink-0" style="width: 36px; height: 36px; font-size: 16px;">
                                <i class="bi bi-download"></i>
                            </div>
                            <div>
                                <div class="fw-semibold small" style="color: var(--boss-text-primary);">Backup Data JSON</div>
                                <small class="text-secondary" style="font-size: 11px;">Simpan cadangan transaksi (.json)</small>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <span class="ios-badge-mono" style="font-size: 10px;">.JSON</span>
                            <i class="bi bi-chevron-right text-muted small"></i>
                        </div>
                    </a>

                    <div class="ios-list-row cursor-pointer" data-bs-toggle="modal" data-bs-target="#modalImportJson" style="padding: 12px 14px;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="ios-icon-box flex-shrink-0" style="width: 36px; height: 36px; font-size: 16px;">
                                <i class="bi bi-upload"></i>
                            </div>
                            <div>
                                <div class="fw-semibold small" style="color: var(--boss-text-primary);">Restore / Import JSON</div>
                                <small class="text-secondary" style="font-size: 11px;">Pulihkan data dari file backup</small>
                            </div>
                        </div>
                        <i class="bi bi-chevron-right text-muted small"></i>
                    </div>

                    <div class="ios-list-row cursor-pointer" data-bs-toggle="modal" data-bs-target="#modalUbahPassword" style="padding: 12px 14px;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="ios-icon-box flex-shrink-0" style="width: 36px; height: 36px; font-size: 16px;">
                                <i class="bi bi-shield-lock"></i>
                            </div>
                            <div>
                                <div class="fw-semibold small" style="color: var(--boss-text-primary);">Ubah Password</div>
                                <small class="text-secondary" style="font-size: 11px;">Perbarui keamanan akun Anda</small>
                            </div>
                        </div>
                        <i class="bi bi-chevron-right text-muted small"></i>
                    </div>

                    <div class="ios-list-row cursor-pointer" data-bs-toggle="modal" data-bs-target="#modalPinLock" style="padding: 12px 14px;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="ios-icon-box flex-shrink-0" style="width: 36px; height: 36px; font-size: 16px;">
                                <i class="bi bi-key"></i>
                            </div>
                            <div>
                                <div class="fw-semibold small" style="color: var(--boss-text-primary);">Kunci PIN 4-Digit</div>
                                <small class="text-secondary" style="font-size: 11px;">Mode privasi kunci layar cepat</small>
                            </div>
                        </div>
                        <i class="bi bi-chevron-right text-muted small"></i>
                    </div>

                    <a href="<?= base_url('dashboard.php?desktop=1') ?>" class="ios-list-row text-decoration-none" style="padding: 12px 14px;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="ios-icon-box flex-shrink-0" style="width: 36px; height: 36px; font-size: 16px;">
                                <i class="bi bi-laptop"></i>
                            </div>
                            <div>
                                <div class="fw-semibold small" style="color: var(--boss-text-primary);">Mode Layar Lebar</div>
                                <small class="text-secondary" style="font-size: 11px;">Buka dashboard desktop</small>
                            </div>
                        </div>
                        <i class="bi bi-box-arrow-up-right text-muted small"></i>
                    </a>
                </div>

                <div class="ios-card-group mb-3">
                    <a href="<?= base_url('logout.php') ?>" class="ios-list-row justify-content-center text-decoration-none" onclick="return confirm('Keluar dari sesi akun DompetKu?');" style="padding: 13px 14px;">
                        <span class="fw-semibold text-danger d-flex align-items-center gap-2" style="font-size: 13.5px;">
                            <i class="bi bi-box-arrow-right"></i> Keluar dari Akun
                        </span>
                    </a>
                </div>

                <div class="text-center text-secondary small py-2 mb-4" style="opacity: 0.6;">
                    <div style="font-size: 11px;">DompetKu Mahasiswa v6.0</div>
                    <div style="font-size: 10px;">PBW Universitas Gunadarma</div>
                </div>

            </div>

        </div>

        
        <nav class="ios-capsule-navbar no-print" id="bottomCapsuleNavbar">
            
            <button type="button" class="ios-capsule-item active" id="tabBtnDompet" onclick="switchIosTab('dompet')">
                <div class="capsule-icon-wrap">
                    <i class="bi bi-wallet2 tab-icon"></i>
                </div>
                <span class="capsule-label">Dompet</span>
            </button>

            
            <button type="button" class="ios-capsule-item" id="tabBtnKategori" onclick="switchIosTab('kategori')">
                <div class="capsule-icon-wrap">
                    <i class="bi bi-tags tab-icon"></i>
                    <?php if (!empty($kategori_list) && count($kategori_list) > 0): ?>
                        <span class="capsule-badge"><?= count($kategori_list) ?></span>
                    <?php endif; ?>
                </div>
                <span class="capsule-label">Kategori</span>
            </button>

            <button type="button" class="ios-capsule-fab" id="tabBtnCatat" data-bs-toggle="modal" data-bs-target="#modalTambah" title="Catat Transaksi Cepat">
                <i class="bi bi-plus-lg"></i>
            </button>

            <button type="button" class="ios-capsule-item" id="tabBtnLaporan" onclick="switchIosTab('laporan')">
                <div class="capsule-icon-wrap">
                    <i class="bi bi-file-earmark-text tab-icon"></i>
                    <?php if (!empty($transaksi_list) && count($transaksi_list) > 0): ?>
                        <span class="capsule-badge"><?= count($transaksi_list) ?></span>
                    <?php endif; ?>
                </div>
                <span class="capsule-label">Laporan</span>
            </button>

            
            <button type="button" class="ios-capsule-item" id="tabBtnAkun" onclick="switchIosTab('akun')">
                <div class="capsule-icon-wrap">
                    <div class="capsule-avatar-circle">
                        <?php if (isset($_SESSION['username']) && $_SESSION['username'] === 'admin'): ?>
                            <img src="<?= base_url('assets/img/profile-firdaus.png') ?>" alt="Anda" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <span class="avatar-fallback" style="display:none;"><?= $user_initials ?></span>
                        <?php else: ?>
                            <span class="avatar-fallback" style="display:flex;"><?= $user_initials ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <span class="capsule-label">Anda</span>
            </button>
        </nav>

    </div>

    
    <div class="modal fade" id="modalTambah" tabindex="-1" aria-labelledby="modalTambahLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content artosku-modal-sheet p-0 overflow-hidden">
                <div class="artosku-modal-header">
                    <div class="artosku-sheet-grabber"></div>
                    <div class="d-flex justify-content-between align-items-center mb-2 px-2">
                        <div>
                            <h5 class="fw-bold mb-0" id="modalTambahLabel" style="color: var(--boss-text-primary);">Tambah Transaksi</h5>
                            <small class="text-secondary" style="font-size: 11px;">Pencatatan Keuangan Terintegrasi</small>
                        </div>
                        <button type="button" class="artosku-modal-close" data-bs-dismiss="modal" aria-label="Close">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>

                    <div class="px-2 pb-3">
                        <span class="artosku-modal-badge">
                            <i class="bi bi-calendar3 me-1"></i> <?= tgl_indo(date('Y-m-d')) ?>
                        </span>
                    </div>
                </div>
                
                <form action="<?= base_url('index.php') ?>" method="POST" id="formCatatTransaksi">
    <?= csrf_field() ?>
                    <input type="hidden" name="tambah_transaksi" value="1">
                    <input type="hidden" name="view" value="mobile">
                    <div class="modal-body p-3 p-md-4">
                        <div class="mb-3 text-center">
                            <div class="ios-segmented-control-slider-wrap" id="modalJenisSegmentedWrap">
                                <div class="ios-segmented-slider" id="modalJenisSlider"></div>
                                <button type="button" class="ios-segmented-tab-btn active type-expense" id="btnModalPengeluaran" onclick="selectModalJenis('Pengeluaran')">
                                    <i class="bi bi-arrow-up-right me-1"></i> Pengeluaran
                                </button>
                                <button type="button" class="ios-segmented-tab-btn" id="btnModalPemasukan" onclick="selectModalJenis('Pemasukan')">
                                    <i class="bi bi-arrow-down-left me-1"></i> Pemasukan
                                </button>
                            </div>
                            <input type="hidden" name="jenis" id="hiddenInputJenis" value="Pengeluaran">
                        </div>

                        <div class="mb-3">
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-ios-secondary flex-fill py-2 d-flex align-items-center justify-content-center gap-1" style="border-radius: 12px; font-size: 12px;" onclick="DompetKuSmart.startVoiceTransaction({ statusId: 'mobSmartStatus', setJenis: selectModalJenis })">
                                    <i class="bi bi-mic-fill text-primary"></i> Ngomong
                                </button>
                                <label class="btn btn-sm btn-ios-secondary flex-fill py-2 d-flex align-items-center justify-content-center gap-1 mb-0 cursor-pointer" style="border-radius: 12px; font-size: 12px;">
                                    <i class="bi bi-camera-fill text-success"></i> Scan Struk
                                    <input type="file" accept="image/*" capture="environment" class="d-none" onchange="DompetKuSmart.scanReceiptImage(this, { statusId: 'mobSmartStatus', setJenis: selectModalJenis })">
                                </label>
                            </div>
                            <div id="mobSmartStatus" style="display: none;"></div>
                        </div>

                        <div class="artosku-amount-input-box mb-3">
                            <span class="text-secondary small fw-medium d-block mb-1">Nominal Transaksi (Rp) <span class="text-danger">*</span></span>
                            <div class="d-flex align-items-center">
                                <span class="artosku-rp-prefix">Rp</span>
                                <input type="number" name="jumlah" id="inputJumlah" class="artosku-amount-input" placeholder="0" min="1" step="any" data-rupiah-preview="mobInputJumlahPreview" required>
                            </div>
                            <small id="mobInputJumlahPreview" class="text-secondary d-block mt-1" style="font-size: 11px;"></small>
                            <div class="d-flex align-items-center justify-content-between gap-1 mt-2">
                                <div class="d-flex flex-wrap gap-1">
                                    <button type="button" class="btn btn-sm btn-ios-secondary py-1 px-2" style="font-size: 11px; border-radius: 8px;" onclick="addQuickAmount(10000)">+10k</button>
                                    <button type="button" class="btn btn-sm btn-ios-secondary py-1 px-2" style="font-size: 11px; border-radius: 8px;" onclick="addQuickAmount(20000)">+20k</button>
                                    <button type="button" class="btn btn-sm btn-ios-secondary py-1 px-2" style="font-size: 11px; border-radius: 8px;" onclick="addQuickAmount(50000)">+50k</button>
                                    <button type="button" class="btn btn-sm btn-ios-secondary py-1 px-2" style="font-size: 11px; border-radius: 8px;" onclick="addQuickAmount(100000)">+100k</button>
                                </div>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-ios-secondary py-1 px-2" style="font-size: 11px; border-radius: 8px;" data-bs-toggle="collapse" data-bs-target="#mobSplitBox">Patungan</button>
                                    <button type="button" class="btn btn-sm btn-ios-secondary py-1 px-2 text-danger flex-shrink-0" style="font-size: 11px; border-radius: 8px;" onclick="clearQuickAmount()">Reset</button>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-1 mt-2">
                                <button type="button" class="btn btn-sm btn-ios-secondary py-0 px-2" style="font-size: 10.5px; border-radius: 999px;" onclick="applyMobPreset('Kopi', 18000)">Kopi 18rb</button>
                                <button type="button" class="btn btn-sm btn-ios-secondary py-0 px-2" style="font-size: 10.5px; border-radius: 999px;" onclick="applyMobPreset('Makan Siang', 20000)">Makan 20rb</button>
                                <button type="button" class="btn btn-sm btn-ios-secondary py-0 px-2" style="font-size: 10.5px; border-radius: 999px;" onclick="applyMobPreset('Parkir', 2000)">Parkir 2rb</button>
                            </div>
                            <div class="collapse mt-2 p-2 rounded-3" id="mobSplitBox" style="background: var(--boss-card-inner); border: 1px solid var(--boss-border);">
                                <div class="d-flex gap-1 align-items-center">
                                    <input type="number" id="mobSplitTotal" class="ios-input form-control-sm" style="padding: 4px 8px; font-size: 11.5px;" placeholder="Total Struk" min="1">
                                    <input type="number" id="mobSplitPeople" class="ios-input form-control-sm" style="width: 65px; padding: 4px 8px; font-size: 11.5px;" value="2" min="2" placeholder="Org">
                                    <button type="button" class="btn btn-ios-primary btn-sm px-2 py-1" style="font-size: 11px; white-space: nowrap;" onclick="DompetKuSmart.applySplitBill('mobSplitTotal','mobSplitPeople','inputJumlah','inputCatatan')">Bagi</button>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-medium d-flex justify-content-between align-items-center">
                                <span>Pilih Kategori Cepat <span class="text-danger">*</span></span>
                                <small class="text-muted" style="font-size: 10.5px;">Tap langsung pilih</small>
                            </label>
                            <div class="d-flex flex-wrap gap-2" id="kategoriChipPicker">
                                <?php foreach ($kategori_list as $kat): ?>
                                    <button type="button"
                                        class="btn btn-sm btn-ios-secondary py-1.5 px-2.5 d-inline-flex align-items-center gap-1"
                                        style="border-radius: 10px; font-size: 12px;"
                                        data-kat-id="<?= $kat['id_kategori'] ?>"
                                        data-kat-jenis="<?= htmlspecialchars($kat['jenis']) ?>"
                                        data-kat-nama="<?= htmlspecialchars($kat['nama_kategori']) ?>"
                                        onclick="DompetKuSmart.pickCategoryChip(this, 'selectKategori', 'inputJudul', 'kategoriChipPicker')">
                                        <i class="bi <?= htmlspecialchars($kat['icon'] ?: 'bi-tag') ?>"></i>
                                        <span><?= htmlspecialchars($kat['nama_kategori']) ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                            <select name="id_kategori" id="selectKategori" class="d-none" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($kategori_list as $kat): ?>
                                    <option value="<?= $kat['id_kategori'] ?>" data-jenis="<?= $kat['jenis'] ?>">
                                        [<?= $kat['jenis'] ?>] <?= htmlspecialchars($kat['nama_kategori']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-medium">Nama Transaksi / Keterangan <span class="text-danger">*</span></label>
                            <input type="text" name="judul" id="inputJudul" class="ios-input" placeholder="Contoh: Makan Siang / Kiriman Ortu" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-medium">Tanggal Transaksi <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal" id="inputTanggal" class="ios-input" value="<?= date('Y-m-d') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-medium">Catatan / Detail Item (Opsional)</label>
                            <textarea name="catatan" id="inputCatatan" class="ios-input" rows="2" placeholder="Detail pengeluaran..."></textarea>
                        </div>

                        <button type="submit" name="tambah_transaksi" class="artosku-btn-submit w-100">
                            Simpan Transaksi →
                        </button>
                        <button type="button" class="btn btn-link text-secondary text-decoration-none w-100 mt-2 small" data-bs-dismiss="modal">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    
    <div class="modal fade" id="modalNotifikasi" tabindex="-1" aria-labelledby="modalNotifikasiLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content artosku-modal-sheet p-0 overflow-hidden">
                <div class="artosku-modal-header">
                    <div class="artosku-sheet-grabber"></div>
                    <div class="d-flex justify-content-between align-items-center mb-2 px-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="ios-icon-box" style="width: 34px; height: 34px; border-radius: 10px; background: var(--boss-segmented-bg); color: var(--boss-text-primary); border: 1px solid var(--boss-border);">
                                <i class="bi bi-bell" style="font-size: 15px;"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0" id="modalNotifikasiLabel" style="color: var(--boss-text-primary); font-size: 16px;">Pusat Notifikasi</h5>
                                <small class="text-secondary" style="font-size: 11px;">Aktivitas Keuangan & Status Akun</small>
                            </div>
                        </div>
                        <button type="button" class="artosku-modal-close" data-bs-dismiss="modal" aria-label="Close">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>

                <div class="modal-body p-3">
                    <div class="ios-card-group mb-3">
                        <?php 
                        $recent_notifs = array_slice($daftar_transaksi, 0, 3);
                        if (!empty($recent_notifs)):
                            foreach ($recent_notifs as $nt):
                                $is_masuk = ($nt['jenis'] === 'Pemasukan');
                                $is_bank = preg_match('/(bni|bca|mandiri|bri|dana|gopay|ovo|shopee)/i', $nt['judul'] . ' ' . $nt['catatan'] . ' ' . $nt['nama_kategori']);
                                $icon_nt = $is_bank ? 'bi-bank' : ($is_masuk ? 'bi-arrow-down-left-circle-fill' : 'bi-arrow-up-right-circle-fill');
                        ?>
                        <div class="ios-list-row d-block p-3">
                            <div class="d-flex align-items-start gap-3">
                                <div class="ios-icon-box flex-shrink-0" style="width: 36px; height: 36px; border-radius: 10px; background: var(--boss-segmented-bg); color: <?= $is_masuk ? 'var(--money-in)' : 'var(--money-out)' ?>; border: 1px solid var(--boss-border);">
                                    <i class="bi <?= $icon_nt ?>" style="font-size: 16px;"></i>
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex justify-content-between align-items-center mb-0.5">
                                        <strong class="text-truncate me-2" style="font-size: 13px; color: var(--boss-text-primary);">
                                            <?= $is_masuk ? 'Dana Masuk' : 'Pengeluaran Kas' ?>
                                        </strong>
                                        <span class="text-secondary flex-shrink-0" style="font-size: 10px;"><?= tgl_indo($nt['tanggal']) ?></span>
                                    </div>
                                    <p class="mb-0 text-truncate" style="font-size: 12px; color: var(--boss-text-primary);">
                                        <?= htmlspecialchars($nt['judul']) ?>: <strong style="color: <?= $is_masuk ? 'var(--money-in)' : 'var(--money-out)' ?>;"><?= ($is_masuk ? '+' : '-') ?> <?= format_rupiah($nt['jumlah']) ?></strong>
                                    </p>
                                    <small class="text-secondary d-block" style="font-size: 10.5px;">Kategori: <?= htmlspecialchars($nt['nama_kategori']) ?></small>
                                </div>
                            </div>
                        </div>
                        <?php 
                            endforeach;
                        endif; 
                        ?>

                        <div class="ios-list-row d-block p-3">
                            <div class="d-flex align-items-start gap-3">
                                <div class="ios-icon-box flex-shrink-0" style="width: 36px; height: 36px; border-radius: 10px; background: var(--boss-segmented-bg); color: var(--boss-text-primary); border: 1px solid var(--boss-border);">
                                    <i class="bi bi-shield-check" style="font-size: 16px;"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <strong style="font-size: 13px; color: var(--boss-text-primary);">Kondisi Saldo DompetKu</strong>
                                        <span class="text-secondary" style="font-size: 10px;">Update</span>
                                    </div>
                                    <p class="text-secondary mb-0" style="font-size: 12px; line-height: 1.4;">
                                        Sisa saldo kas aktif @<?= htmlspecialchars($_SESSION['username'] ?? 'user') ?> saat ini <strong><?= format_rupiah($saldo_akhir) ?></strong> dengan rasio tersimpan <strong><?= $rasio_simpan ?>%</strong>.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="ios-list-row d-block p-3">
                            <div class="d-flex align-items-start gap-3">
                                <div class="ios-icon-box flex-shrink-0" style="width: 36px; height: 36px; border-radius: 10px; background: var(--boss-segmented-bg); color: var(--boss-text-primary); border: 1px solid var(--boss-border);">
                                    <i class="bi bi-person-badge" style="font-size: 15px;"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <strong style="font-size: 13px; color: var(--boss-text-primary);">Sesi Akun Terhubung</strong>
                                        <span class="text-secondary" style="font-size: 10px;">Terverifikasi</span>
                                    </div>
                                    <p class="text-secondary mb-0" style="font-size: 12px; line-height: 1.4;">
                                        Login sebagai <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Mahasiswa') ?> (@<?= htmlspecialchars($_SESSION['username'] ?? 'user') ?>). Sesi terenkripsi & data terisolasi.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="button" class="btn btn-ios-secondary w-100 py-2.5 rounded-3 fw-semibold" data-bs-dismiss="modal">
                        Tutup Notifikasi
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalTambahKat" tabindex="-1" aria-labelledby="modalTambahKatLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content ios-modal p-2">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="modalTambahKatLabel" style="letter-spacing: -0.3px;">Tambah Kategori</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="<?= base_url('index.php') ?>" method="POST">
    <?= csrf_field() ?>
                    <input type="hidden" name="view" value="mobile">
                    <div class="modal-body py-3">
                        <div class="mb-3 text-center">
                            <label class="form-label text-secondary small fw-medium d-block mb-1">Jenis Kategori</label>
                            <div class="btn-group w-100 p-1" style="background-color: var(--boss-segmented-bg); border-radius: 12px;" role="group">
                                <input type="radio" class="btn-check" name="jenis" id="katPengeluaran" value="Pengeluaran" checked>
                                <label class="btn rounded-3 fw-semibold text-danger border-0" for="katPengeluaran">Pengeluaran</label>

                                <input type="radio" class="btn-check" name="jenis" id="katPemasukan" value="Pemasukan">
                                <label class="btn rounded-3 fw-semibold text-success border-0" for="katPemasukan">Pemasukan</label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-medium">Nama Kategori <span class="text-danger">*</span></label>
                            <input type="text" name="nama_kategori" class="ios-input" placeholder="Contoh: Tabungan / Hiburan" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-medium">Ikon Kategori</label>
                            <select name="icon" class="ios-select">
                                <option value="bi-tag">Tag / Umum (bi-tag)</option>
                                <option value="bi-cup-hot">Makanan & Minuman (bi-cup-hot)</option>
                                <option value="bi-book">Buku & Kuliah (bi-book)</option>
                                <option value="bi-cart">Belanja & Kebutuhan (bi-cart)</option>
                                <option value="bi-fuel-pump">Bensin & Transport (bi-fuel-pump)</option>
                                <option value="bi-house-door">Kos & Hunian (bi-house-door)</option>
                                <option value="bi-wallet2">Uang Saku & Dompet (bi-wallet2)</option>
                                <option value="bi-laptop">Freelance & Kerja (bi-laptop)</option>
                                <option value="bi-controller">Game & Hiburan (bi-controller)</option>
                                <option value="bi-heart-pulse">Kesehatan (bi-heart-pulse)</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-ios-secondary w-100 mb-1" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="tambah_kategori" class="btn btn-ios-primary w-100">
                            Simpan Kategori
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalEditTrx" tabindex="-1" aria-labelledby="modalEditTrxLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content artosku-modal-sheet p-0 overflow-hidden">
                <div class="artosku-modal-header">
                    <div class="artosku-sheet-grabber"></div>
                    <div class="d-flex justify-content-between align-items-center mb-2 px-2">
                        <div>
                            <h5 class="fw-bold mb-0" id="modalEditTrxLabel" style="color: var(--boss-text-primary);">Sunting Transaksi</h5>
                            <small class="text-secondary" style="font-size: 11px;">Perbarui Rincian Catatan Kas</small>
                        </div>
                        <button type="button" class="artosku-modal-close" data-bs-dismiss="modal" aria-label="Close">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>

                <form action="<?= base_url('index.php') ?>" method="POST" id="formEditTrx">
    <?= csrf_field() ?>
                    <input type="hidden" name="update_transaksi" value="1">
                    <input type="hidden" name="id_transaksi" id="editTrxId">
                    <input type="hidden" name="jenis" id="editTrxJenis" value="Pengeluaran">
                    <div class="modal-body p-3 p-md-4">
                        <div class="mb-3 text-center">
                            <div class="btn-group w-100 p-1" style="background-color: var(--boss-segmented-bg); border-radius: 12px;" role="group">
                                <input type="radio" class="btn-check" name="edit_jenis_radio" id="editRadioPengeluaran" value="Pengeluaran" onchange="selectEditJenis('Pengeluaran')">
                                <label class="btn btn-outline-danger border-0 fw-semibold rounded-3" for="editRadioPengeluaran">
                                    <i class="bi bi-arrow-up-right me-1"></i> Pengeluaran
                                </label>
                                <input type="radio" class="btn-check" name="edit_jenis_radio" id="editRadioPemasukan" value="Pemasukan" onchange="selectEditJenis('Pemasukan')">
                                <label class="btn btn-outline-success border-0 fw-semibold rounded-3" for="editRadioPemasukan">
                                    <i class="bi bi-arrow-down-left me-1"></i> Pemasukan
                                </label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-medium mb-1">Nominal (Rp) <span class="text-danger">*</span></label>
                            <input type="number" name="jumlah" id="editTrxJumlah" class="form-control ios-input-control" min="100" step="100" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-medium mb-1">Kategori <span class="text-danger">*</span></label>
                            <select name="id_kategori" id="editTrxKategori" class="form-select ios-input-control" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($kategori_list as $kat): ?>
                                    <option value="<?= $kat['id_kategori'] ?>" data-jenis="<?= $kat['jenis'] ?>">
                                        [<?= $kat['jenis'] ?>] <?= htmlspecialchars($kat['nama_kategori']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-medium mb-1">Keterangan / Judul <span class="text-danger">*</span></label>
                            <input type="text" name="judul" id="editTrxJudul" class="form-control ios-input-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-medium mb-1">Tanggal Transaksi <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal" id="editTrxTanggal" class="form-control ios-input-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-medium mb-1">Catatan Tambahan (Opsional)</label>
                            <textarea name="catatan" id="editTrxCatatan" class="form-control ios-input-control" rows="2"></textarea>
                        </div>

                        <button type="submit" class="btn btn-ios-primary w-100 py-2.5 rounded-3 fw-semibold">
                            Simpan Perubahan
                        </button>
                        <button type="button" class="btn btn-link text-secondary text-decoration-none w-100 mt-2 small" data-bs-dismiss="modal">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        let currentTabIndex = 0;
        const tabIndices = { 'dompet': 0, 'kategori': 1, 'laporan': 2, 'akun': 3 };

        function switchIosTab(tabName) {
            const panels = document.querySelectorAll('.tab-view-panel');
            const mobileBtns = document.querySelectorAll('.ios-tab-item, .ios-capsule-item');
            const deskBtns = document.querySelectorAll('.ios-desktop-tab-btn');
            const titleEl = document.getElementById('navbarViewTitle');

            const panelMap = {
                'dompet':   { id: 'tabViewDompet',   mBtn: 'tabBtnDompet',   dBtn: 'deskTabDompet',   title: 'DompetKu' },
                'kategori': { id: 'tabViewKategori', mBtn: 'tabBtnKategori', dBtn: 'deskTabKategori', title: 'Master Kategori' },
                'laporan':  { id: 'tabViewLaporan',  mBtn: 'tabBtnLaporan',  dBtn: 'deskTabLaporan',  title: 'Rekap Laporan Kas' },
                'akun':     { id: 'tabViewAkun',     mBtn: 'tabBtnAkun',     dBtn: 'deskTabAkun',     title: 'Akun & Pengaturan' }
            };

            const target = panelMap[tabName] || panelMap['dompet'];
            const newIndex = tabIndices[tabName] !== undefined ? tabIndices[tabName] : 0;
            currentTabIndex = newIndex;

            panels.forEach(p => {
                p.classList.remove('active', 'slide-right', 'slide-left');
                p.style.display = 'none';
            });
            mobileBtns.forEach(b => b.classList.remove('active'));
            deskBtns.forEach(d => d.classList.remove('active'));

            const panelEl = document.getElementById(target.id);
            if (panelEl) {
                panelEl.style.display = 'block';
                panelEl.classList.add('active');
            }

            const mb = document.getElementById(target.mBtn); if (mb) mb.classList.add('active');
            const dt = document.getElementById(target.dBtn); if (dt) dt.classList.add('active');
            if (titleEl) titleEl.innerText = target.title;

            if (tabName === 'laporan') {
                setTimeout(initLaporanCharts, 60);
            }

            if (window.history && window.history.replaceState) {
                window.history.replaceState(null, null, '#' + tabName);
            }
            window.scrollTo(0, 0);
        }

        let isBalanceHidden = false;
        const realBalanceText = '<?= format_rupiah($saldo_akhir) ?>';
        function toggleBalanceVisibility() {
            const el = document.getElementById('mainBalanceDisplay');
            const eye = document.getElementById('toggleBalanceEye');
            const miniEl = document.getElementById('miniBalanceDisplay');
            if (!el || !eye) return;
            isBalanceHidden = !isBalanceHidden;
            if (isBalanceHidden) {
                el.innerText = 'Rp ••••••••';
                if (miniEl) miniEl.innerText = 'Rp ••••••••';
                eye.className = 'bi bi-eye-slash-fill';
            } else {
                el.innerText = realBalanceText;
                if (miniEl) miniEl.innerText = realBalanceText;
                eye.className = 'bi bi-eye-fill';
            }
        }

        let chartCashflowLaporanInstance = null;
        let chartCategoryLaporanInstance = null;

        function initLaporanCharts() {
            const ctxCashflow = document.getElementById('chartCashflowLaporan');
            if (ctxCashflow && !chartCashflowLaporanInstance) {
                chartCashflowLaporanInstance = new Chart(ctxCashflow, {
                    type: 'bar',
                    data: {
                        labels: ['Pemasukan', 'Pengeluaran', 'Sisa Kas'],
                        datasets: [{
                            label: 'Nominal (Rp)',
                            data: [<?= $total_masuk ?>, <?= $total_keluar ?>, <?= $saldo_akhir ?>],
                            backgroundColor: [
                                '#34C759',
                                '#FF3B30',
                                '#64748B'
                            ],
                            borderRadius: 8
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: { color: 'rgba(148, 163, 184, 0.1)' },
                                ticks: { color: '#94A3B8', font: { size: 10 } }
                            },
                            x: {
                                grid: { display: false },
                                ticks: { color: '#94A3B8', font: { size: 11, weight: '600' } }
                            }
                        }
                    }
                });
            } else if (chartCashflowLaporanInstance) {
                chartCashflowLaporanInstance.resize();
            }

            const ctxCategory = document.getElementById('chartCategoryLaporan');
            if (ctxCategory && !chartCategoryLaporanInstance) {
                chartCategoryLaporanInstance = new Chart(ctxCategory, {
                    type: 'doughnut',
                    data: {
                        labels: <?= json_encode($chart_labels_kat) ?>,
                        datasets: [{
                            data: <?= json_encode($chart_data_kat) ?>,
                            backgroundColor: [
                                '#E11D48',
                                '#EF4444',
                                '#F43F5E',
                                '#B91C1C',
                                '#991B1B',
                                '#64748B'
                            ],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { color: '#94A3B8', boxWidth: 10, font: { size: 10.5 } }
                            }
                        }
                    }
                });
            } else if (chartCategoryLaporanInstance) {
                chartCategoryLaporanInstance.resize();
            }
        }

        function filterByBulanIni() {
            const searchInput = document.getElementById('instantSearchInput');
            if (searchInput) {
                searchInput.value = '';
                setInstantFilter('Semua', 0);
            }
        }

        function selectModalJenis(jenis) {
            const slider = document.getElementById('modalJenisSlider');
            const btnExp = document.getElementById('btnModalPengeluaran');
            const btnInc = document.getElementById('btnModalPemasukan');
            const input = document.getElementById('hiddenInputJenis');

            if (input) input.value = jenis;

            if (jenis === 'Pemasukan') {
                if (slider) slider.style.transform = 'translateX(100%)';
                if (btnInc) btnInc.classList.add('active', 'type-income');
                if (btnExp) btnExp.classList.remove('active', 'type-expense');
            } else {
                if (slider) slider.style.transform = 'translateX(0%)';
                if (btnExp) btnExp.classList.add('active', 'type-expense');
                if (btnInc) btnInc.classList.remove('active', 'type-income');
            }
            filterKategoriDropdown(jenis);
        }

        let activeFilterJenis = 'Semua';

        function setInstantFilter(jenis, idx = 0) {
            activeFilterJenis = jenis;
            const slider = document.getElementById('filterSegmentSlider');
            if (slider) {
                slider.style.transform = `translateX(${idx * 100}%)`;
            }
            const btns = [
                document.getElementById('btnFilterSemua'),
                document.getElementById('btnFilterPemasukan'),
                document.getElementById('btnFilterPengeluaran')
            ];
            btns.forEach((b, i) => {
                if (b) {
                    if (i === idx) b.classList.add('active');
                    else b.classList.remove('active');
                }
            });
            filterTransaksiLive();
        }

        function filterTransaksiLive() {
            const query = (document.getElementById('instantSearchInput').value || '').toLowerCase().trim();
            const items = document.querySelectorAll('.trx-card-item');
            let count = 0;

            items.forEach(item => {
                const itemJenis = item.getAttribute('data-jenis');
                const itemText = item.getAttribute('data-search') || '';

                const matchesJenis = (activeFilterJenis === 'Semua' || itemJenis === activeFilterJenis);
                const matchesQuery = (query === '' || itemText.includes(query));

                if (matchesJenis && matchesQuery) {
                    item.style.display = 'flex';
                    count++;
                } else {
                    item.style.display = 'none';
                }
            });

            const countEl = document.getElementById('totalVisibleTrx');
            if (countEl) countEl.innerText = count;
        }

        function filterKategoriDropdown(jenisTerpilih) {
            const select = document.getElementById('selectKategori');
            const options = select.querySelectorAll('option');
            let firstMatched = false;
            
            options.forEach(opt => {
                if (!opt.value) return;
                if (opt.getAttribute('data-jenis') === jenisTerpilih) {
                    opt.style.display = 'block';
                    if (!firstMatched) {
                        select.value = opt.value;
                        firstMatched = true;
                    }
                } else {
                    opt.style.display = 'none';
                }
            });
        }

        function addQuickAmount(val) {
            const el = document.getElementById('inputJumlah');
            if (!el) return;
            const cur = parseInt(el.value || 0, 10);
            el.value = cur + val;
        }

        function clearQuickAmount() {
            const el = document.getElementById('inputJumlah');
            if (el) el.value = '';
        }

        function openEditModal(trx) {
            if (!trx) return;
            document.getElementById('editTrxId').value = trx.id_transaksi;
            document.getElementById('editTrxJumlah').value = trx.jumlah;
            document.getElementById('editTrxJudul').value = trx.judul;
            document.getElementById('editTrxTanggal').value = trx.tanggal;
            document.getElementById('editTrxCatatan').value = trx.catatan || '';
            selectEditJenis(trx.jenis);
            document.getElementById('editTrxKategori').value = trx.id_kategori;
            
            const modalEl = document.getElementById('modalEditTrx');
            if (modalEl) {
                const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                modal.show();
            }
        }

        function selectEditJenis(jenis) {
            document.getElementById('editTrxJenis').value = jenis;
            if (jenis === 'Pemasukan') {
                document.getElementById('editRadioPemasukan').checked = true;
            } else {
                document.getElementById('editRadioPengeluaran').checked = true;
            }
            const sel = document.getElementById('editTrxKategori');
            const opts = sel.querySelectorAll('option');
            let matched = false;
            opts.forEach(opt => {
                if (!opt.value) return;
                if (opt.getAttribute('data-jenis') === jenis) {
                    opt.style.display = 'block';
                    if (!matched) {
                        sel.value = opt.value;
                        matched = true;
                    }
                } else {
                    opt.style.display = 'none';
                }
            });
        }

        document.addEventListener('DOMContentLoaded', () => {
            const overlay = document.querySelector('.ios-reveal-overlay');
            if (overlay) {
                setTimeout(() => {
                    overlay.style.display = 'none';
                    overlay.remove();
                }, 1800);
            }

            document.addEventListener('show.bs.dropdown', (e) => {
                const row = e.target.closest('.trx-card-item');
                if (row) row.style.zIndex = '60';
            });
            document.addEventListener('hidden.bs.dropdown', (e) => {
                const row = e.target.closest('.trx-card-item');
                if (row) row.style.zIndex = '';
            });

            const inpJml = document.getElementById('inputJumlah');
            if (inpJml) {
                inpJml.addEventListener('keydown', function(e) {
                    if (e.key === 'k' || e.key === 'K') {
                        e.preventDefault();
                        const cur = parseInt(this.value || 0, 10);
                        if (cur > 0) {
                            this.value = cur * 1000;
                        }
                    }
                });
            }

            filterKategoriDropdown('Pengeluaran');

            let hash = window.location.hash.replace('#', '') || 'dompet';
            if (hash === 'dashboard') hash = 'dompet';
            switchIosTab(hash);

            if (hash === 'laporan') { setTimeout(initLaporanCharts, 60); }

            function updateLiveClock() {
                const el = document.getElementById('liveClockWidget');
                if (!el) return;
                const now = new Date();
                const opt = { day: 'numeric', month: 'long', year: 'numeric' };
                const tgl = now.toLocaleDateString('id-ID', opt);
                const jam = String(now.getHours()).padStart(2, '0');
                const mnt = String(now.getMinutes()).padStart(2, '0');
                const dtk = String(now.getSeconds()).padStart(2, '0');
                el.innerText = `${tgl} • ${jam}:${mnt}:${dtk} WIB`;
            }
            setInterval(updateLiveClock, 1000);
            updateLiveClock();
        });

        let laporanJenisFilter = 'Semua';
        function setLaporanFilter(jenis, btn) {
            laporanJenisFilter = jenis;
            document.querySelectorAll('.laporan-filter-btn').forEach((b) => {
                b.classList.remove('btn-ios-primary', 'active');
                b.classList.add('btn-ios-secondary');
            });
            if (btn) {
                btn.classList.remove('btn-ios-secondary');
                btn.classList.add('btn-ios-primary', 'active');
            }
            filterMobileLaporan();
        }
        function filterMobileLaporan() {
            const q = (document.getElementById('laporanSearchInput')?.value || '').toLowerCase().trim();
            document.querySelectorAll('.laporan-mutasi-item').forEach((el) => {
                const j = el.getAttribute('data-jenis') || '';
                const txt = el.getAttribute('data-search') || '';
                const matchJenis = (laporanJenisFilter === 'Semua' || j === laporanJenisFilter);
                const matchQuery = (!q || txt.includes(q));
                el.style.display = (matchJenis && matchQuery) ? '' : 'none';
            });
        }
    </script>

    <!-- Modal Import JSON -->
    <div class="modal fade" id="modalImportJson" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content artosku-modal-sheet p-0 overflow-hidden">
                <div class="artosku-modal-header">
                    <div class="artosku-sheet-grabber"></div>
                    <div class="d-flex justify-content-between align-items-center mb-2 px-2">
                        <h5 class="fw-bold mb-0" style="color: var(--boss-text-primary);">Restore Backup JSON</h5>
                        <button type="button" class="artosku-modal-close" data-bs-dismiss="modal" aria-label="Close">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>
                <form action="<?= base_url('import_json.php') ?>" method="POST" enctype="multipart/form-data" class="p-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="view" value="mobile">
                    <p class="small text-secondary mb-3">Pilih file <code>.json</code> hasil backup KasMahasiswa untuk memulihkan transaksi tanpa menduplikasi data yang sudah ada.</p>
                    <input type="file" name="backup_json" accept=".json,application/json" class="ios-input mb-3" required>
                    <button type="submit" class="artosku-btn-submit w-100">Pulihkan Data Sekarang</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Ubah Password -->
    <div class="modal fade" id="modalUbahPassword" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content artosku-modal-sheet p-0 overflow-hidden">
                <div class="artosku-modal-header">
                    <div class="artosku-sheet-grabber"></div>
                    <div class="d-flex justify-content-between align-items-center mb-2 px-2">
                        <h5 class="fw-bold mb-0" style="color: var(--boss-text-primary);">Ubah Password</h5>
                        <button type="button" class="artosku-modal-close" data-bs-dismiss="modal" aria-label="Close">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>
                <form action="<?= base_url('index.php?view=mobile') ?>" method="POST" class="p-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="ubah_password" value="1">
                    <div class="mb-2">
                        <label class="form-label small text-secondary">Password Lama</label>
                        <input type="password" name="old_password" class="ios-input" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small text-secondary">Password Baru (min. 6 karakter)</label>
                        <input type="password" name="new_password" class="ios-input" minlength="6" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-secondary">Konfirmasi Password Baru</label>
                        <input type="password" name="confirm_password" class="ios-input" minlength="6" required>
                    </div>
                    <button type="submit" class="artosku-btn-submit w-100">Simpan Password Baru</button>
                </form>
                <form action="<?= base_url('index.php?view=mobile') ?>" method="POST" class="px-3 pb-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="generate_recovery" value="1">
                    <button type="submit" class="btn btn-ios-secondary w-100 py-2" style="border-radius: 12px; font-size: 12.5px;">
                        <i class="bi bi-key me-1"></i> Buat / Perbarui Kode Pemulihan
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Kunci PIN 4-Digit -->
    <div class="modal fade" id="modalPinLock" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content artosku-modal-sheet p-0 overflow-hidden">
                <div class="artosku-modal-header">
                    <div class="artosku-sheet-grabber"></div>
                    <div class="d-flex justify-content-between align-items-center mb-2 px-2">
                        <h5 class="fw-bold mb-0" style="color: var(--boss-text-primary);">Kunci PIN 4-Digit</h5>
                        <button type="button" class="artosku-modal-close" data-bs-dismiss="modal" aria-label="Close">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>
                <div class="p-3">
                    <p class="small text-secondary mb-2">Aktifkan PIN 4 digit agar saldo tidak langsung terlihat saat aplikasi baru dibuka.</p>
                    <input type="password" inputmode="numeric" maxlength="4" id="mobPinInput" class="ios-input mb-2 text-center fw-bold" style="letter-spacing: 8px; font-size: 18px;" placeholder="••••">
                    <small id="mobPinStatus" class="d-block text-info mb-2" style="font-size: 11.5px;"></small>
                    <div class="d-flex gap-2">
                        <button type="button" class="artosku-btn-submit flex-fill" onclick="DompetKuSmart.savePinSetting('mobPinInput','mobPinStatus')">Aktifkan PIN</button>
                        <button type="button" class="btn btn-ios-secondary px-3" onclick="DompetKuSmart.disablePinSetting('mobPinStatus')">Nonaktifkan</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Overlay Layar Terkunci PIN -->
    <div id="dompetkuPinOverlay" style="display: none; position: fixed; inset: 0; z-index: 99999; background: rgba(12, 13, 18, 0.94); backdrop-filter: blur(16px); align-items: center; justify-content: center; padding: 24px;">
        <div class="text-center w-100" style="max-width: 300px;">
            <div class="mb-3"><i class="bi bi-shield-lock-fill text-primary" style="font-size: 40px;"></i></div>
            <h5 class="fw-bold text-white mb-1">DompetKu Terkunci</h5>
            <p class="small text-secondary mb-3">Masukkan PIN 4-digit Anda</p>
            <input type="password" inputmode="numeric" maxlength="4" id="pinUnlockInput" class="form-control text-center fw-bold mb-2" style="letter-spacing: 10px; font-size: 22px; border-radius: 14px;" placeholder="••••" onkeydown="if(event.key==='Enter') DompetKuSmart.verifyPinUnlock('pinUnlockInput','pinUnlockErr')">
            <small id="pinUnlockErr" class="d-block text-danger mb-3" style="min-height: 18px;"></small>
            <button type="button" class="btn btn-primary w-100 py-2 fw-semibold" style="border-radius: 12px;" onclick="DompetKuSmart.verifyPinUnlock('pinUnlockInput','pinUnlockErr')">Buka Kunci</button>
        </div>
    </div>

    <script src="<?= asset_url('assets/js/smart-input.js') ?>"></script>
    <script>
        if (window.DompetKuSmart) {
            window.DompetKuSmart.registerDompetkuSW('<?= base_url('sw.js') ?>');
        }
    </script>
    <div id="mobOfflineBanner" style="display:none;position:fixed;top:10px;left:50%;transform:translateX(-50%);background:#0F172A;color:#F8FAFC;font-size:12px;font-weight:600;padding:6px 14px;border-radius:999px;z-index:2000;box-shadow:0 8px 20px rgba(0,0,0,0.25);">
        <i class="bi bi-wifi-off me-1"></i>Sedang Offline
    </div>
    <button id="mobBackToTop" type="button" onclick="window.scrollTo({top:0,behavior:'smooth'})" style="position:fixed;right:16px;bottom:92px;width:40px;height:40px;border-radius:50%;border:1px solid var(--boss-border);background:var(--boss-card-bg);color:var(--boss-text-primary);box-shadow:0 8px 20px rgba(0,0,0,0.16);display:none;align-items:center;justify-content:center;z-index:1030;transition:opacity 0.2s ease;" aria-label="Kembali ke atas">
        <i class="bi bi-arrow-up"></i>
    </button>
    <script>
    (function(){
        const btn = document.getElementById('mobBackToTop');
        if (btn) {
            window.addEventListener('scroll', () => {
                btn.style.display = window.scrollY > 360 ? 'flex' : 'none';
            }, { passive: true });
        }
        const off = document.getElementById('mobOfflineBanner');
        function syncNet() { if (off) off.style.display = navigator.onLine ? 'none' : 'block'; }
        window.addEventListener('online', syncNet);
        window.addEventListener('offline', syncNet);
        syncNet();
        document.addEventListener('click', (e) => {
            if (navigator.vibrate && e.target.closest('button, .ios-fab-btn')) {
                navigator.vibrate(8);
            }
        }, { passive: true });
        window.toggleMobPrivacy = function() {
            const active = document.body.classList.toggle('privacy-mode');
            localStorage.setItem('dompetku_privacy', active ? '1' : '0');
            const ic = document.getElementById('mobPrivacyIcon');
            if (ic) ic.className = active ? 'bi bi-eye-slash' : 'bi bi-eye';
        };
        if (localStorage.getItem('dompetku_privacy') === '1') {
            document.body.classList.add('privacy-mode');
            const ic = document.getElementById('mobPrivacyIcon');
            if (ic) ic.className = 'bi bi-eye-slash';
        }
        const hero = document.getElementById('iosHeroHeader');
        if (hero) hero.addEventListener('dblclick', window.toggleMobPrivacy);
        const mobBal = document.getElementById('mainBalanceDisplay');
        if (mobBal) {
            const target = parseInt(mobBal.getAttribute('data-saldo') || '0', 10);
            if (target > 0) {
                let cur = 0;
                const step = Math.max(1, Math.ceil(target / 18));
                const tick = () => {
                    cur = Math.min(target, cur + step);
                    mobBal.textContent = 'Rp ' + cur.toLocaleString('id-ID');
                    if (cur < target) requestAnimationFrame(tick);
                };
                requestAnimationFrame(tick);
            }
        }

        window.sortMobMutasi = function(mode) {
            const list = document.getElementById('laporanMutasiList');
            if (!list) return;
            const items = Array.from(list.querySelectorAll('.laporan-mutasi-item'));
            if (!items.length) return;
            items.sort((a, b) => {
                const va = parseFloat((a.textContent.match(/Rp\s*([\d.]+)/)?.[1] || '0').replace(/\./g, '')) || 0;
                const vb = parseFloat((b.textContent.match(/Rp\s*([\d.]+)/)?.[1] || '0').replace(/\./g, '')) || 0;
                if (mode === 'high') return vb - va;
                if (mode === 'low') return va - vb;
                return 0;
            });
            if (mode !== 'default') items.forEach(el => list.appendChild(el));
        };

        window.filterMobByDate = function() {
            const dari = document.getElementById('mobTglDari')?.value || '';
            const sampai = document.getElementById('mobTglSampai')?.value || '';
            const rst = document.getElementById('mobResetDateBtn');
            if (rst) rst.classList.toggle('d-none', !dari && !sampai);
            if (typeof filterMobileLaporan === 'function') filterMobileLaporan();
            document.querySelectorAll('#laporanMutasiList .laporan-mutasi-item').forEach(el => {
                const dt = el.getAttribute('data-tanggal') || '';
                if (dt && ((dari && dt < dari) || (sampai && dt > sampai))) {
                    el.style.display = 'none';
                }
            });
        };
        window.duplicateMobTrx = function(trx) {
            if (!trx) return;
            const jEl = document.getElementById('inputJudul');
            const nEl = document.getElementById('inputJumlah');
            const sEl = document.getElementById('selectKategori');
            const cEl = document.getElementById('inputCatatan');
            if (jEl) jEl.value = trx.judul || '';
            if (nEl) { nEl.value = trx.jumlah || ''; nEl.dispatchEvent(new Event('input', { bubbles: true })); }
            if (sEl && trx.id_kategori) { sEl.value = trx.id_kategori; sEl.dispatchEvent(new Event('change', { bubbles: true })); }
            if (cEl) cEl.value = trx.catatan || '';
            const mEl = document.getElementById('modalTambah');
            if (mEl && window.bootstrap) bootstrap.Modal.getOrCreateInstance(mEl).show();
        };
        let mobLockTimer = null;
        function resetMobAutoLock() {
            clearTimeout(mobLockTimer);
            if (localStorage.getItem('dompetku_pin_code') && window.DompetKuSmart && typeof DompetKuSmart.lockScreen === 'function') {
                mobLockTimer = setTimeout(() => DompetKuSmart.lockScreen(), 180000);
            }
        }
        ['touchstart', 'click', 'keydown', 'scroll'].forEach(ev => document.addEventListener(ev, resetMobAutoLock, { passive: true }));
        resetMobAutoLock();

        window.filterMobKat = function(q) {
            const term = (q || '').toLowerCase();
            document.querySelectorAll('#tabViewKategori .ios-list-row').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            });
        };
        window.applyMobPreset = function(judul, nominal) {
            const jEl = document.getElementById('inputJudul');
            const nEl = document.getElementById('inputJumlah');
            if (jEl) jEl.value = judul;
            if (nEl) {
                nEl.value = nominal;
                nEl.dispatchEvent(new Event('input', { bubbles: true }));
            }
        };
        window.copyMobWaSummary = function(btn) {
            const text = `*Ringkasan DompetKu*\n• Pemasukan: + <?= format_rupiah($total_masuk) ?>\n• Pengeluaran: - <?= format_rupiah($total_keluar) ?>\n• Sisa Saldo: <?= format_rupiah($saldo_akhir) ?>`;
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(() => {
                    const orig = btn.innerHTML;
                    btn.innerHTML = '<i class="bi bi-check2"></i> Tersalin';
                    setTimeout(() => { btn.innerHTML = orig; }, 1800);
                });
            }
        };
    })();
    </script>
</body>
</html>
