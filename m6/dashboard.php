<?php
require_once __DIR__ . '/config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . base_url("login.php"));
    exit;
}

$user_id = (int)$_SESSION['user_id'];

if (empty($_SESSION['username']) && isset($_SESSION['user_id'])) {
    try {
        $stmt_u = $pdo->prepare("SELECT username, nama_lengkap FROM users WHERE id_user = ?");
        $stmt_u->execute([$user_id]);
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
$is_mobile_device = preg_match('/(android|iphone|ipad|ipod|mobile|blackberry|iemobile|opera mini)/i', $ua);
if ($is_mobile_device && !isset($_GET['desktop'])) {
    header("Location: " . base_url("index.php"));
    exit;
}

$alert_msg = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added') {
        $alert_msg = '<div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> Transaksi berhasil dicatat.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'updated') {
        $alert_msg = '<div class="alert alert-info alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i> Transaksi berhasil diperbarui.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'deleted') {
        $alert_msg = '<div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-trash-fill me-2"></i> Transaksi berhasil dihapus.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'kat_added') {
        $alert_msg = '<div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> Kategori baru ditambahkan.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'kat_deleted') {
        $alert_msg = '<div class="alert alert-secondary alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-trash-fill me-2"></i> Kategori dihapus.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'kat_error') {
        $alert_msg = '<div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-shield-exclamation me-2"></i> Kategori tidak bisa dihapus karena masih dipakai di transaksi.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'budget_saved') {
        $alert_msg = '<div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> Limit budget bulanan berhasil diperbarui!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } elseif ($_GET['msg'] === 'goal_saved') {
        $alert_msg = '<div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> Target tabungan berhasil diperbarui!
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
        <i class="bi bi-key-fill me-2"></i> <strong>Kode Pemulihan:</strong> <code class="fw-bold fs-6">' . $rc . '</code> (simpan kode ini untuk reset password jika lupa).
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf_token()) {
    $alert_msg = '<div class="alert alert-danger rounded-4">Token keamanan tidak valid. Silakan muat ulang halaman.</div>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['tambah_transaksi'])) {
    $id_kategori = (int)$_POST['id_kategori'];
    $tanggal     = sanitize($_POST['tanggal']);
    $judul       = sanitize($_POST['judul']);
    $jenis       = sanitize($_POST['jenis']);
    $jumlah      = (float)$_POST['jumlah'];
    $catatan     = sanitize($_POST['catatan']);

    if (!empty($judul) && $id_kategori > 0 && $jumlah > 0 && !empty($tanggal)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO transaksi (id_user, id_kategori, tanggal, judul, jenis, jumlah, catatan) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $id_kategori, $tanggal, $judul, $jenis, $jumlah, $catatan]);
            dompetku_sync_trx_cookie($pdo, $user_id);
            header("Location: " . base_url("dashboard.php?msg=added#transaksiSection"));
            exit;
        } catch (PDOException $e) {
            $alert_msg = '<div class="alert alert-danger rounded-4">Gagal mencatat transaksi: ' . $e->getMessage() . '</div>';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['update_transaksi'])) {
    $id_trx      = (int)$_POST['id_transaksi'];
    $id_kategori = (int)$_POST['id_kategori'];
    $tanggal     = sanitize($_POST['tanggal']);
    $judul       = sanitize($_POST['judul']);
    $jenis       = sanitize($_POST['jenis']);
    $jumlah      = (float)$_POST['jumlah'];
    $catatan     = sanitize($_POST['catatan']);

    if ($id_trx > 0 && !empty($judul) && $id_kategori > 0 && $jumlah > 0 && !empty($tanggal)) {
        try {
            $stmt_up = $pdo->prepare("UPDATE transaksi SET id_kategori = ?, tanggal = ?, judul = ?, jenis = ?, jumlah = ?, catatan = ? WHERE id_transaksi = ? AND id_user = ?");
            $stmt_up->execute([$id_kategori, $tanggal, $judul, $jenis, $jumlah, $catatan, $id_trx, $user_id]);
            dompetku_sync_trx_cookie($pdo, $user_id);
            header("Location: " . base_url("dashboard.php?msg=updated#transaksiSection"));
            exit;
        } catch (PDOException $e) {
            $alert_msg = '<div class="alert alert-danger rounded-4">Gagal memperbarui transaksi: ' . $e->getMessage() . '</div>';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['hapus_massal']) && !empty($_POST['bulk_ids']) && is_array($_POST['bulk_ids'])) {
    $ids = array_values(array_filter(array_map('intval', $_POST['bulk_ids']), fn($v) => $v > 0));
    if (!empty($ids)) {
        try {
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $stmt_bulk = $pdo->prepare("DELETE FROM transaksi WHERE id_user = ? AND id_transaksi IN ($ph)");
            $stmt_bulk->execute(array_merge([$user_id], $ids));
            dompetku_sync_trx_cookie($pdo, $user_id);
            header("Location: " . base_url("dashboard.php?msg=deleted#transaksiSection"));
            exit;
        } catch (PDOException $e) {}
    }
}

if (isset($_GET['hapus_trx'])) {
    $id_trx_del = (int)$_GET['hapus_trx'];
    if ($id_trx_del > 0) {
        $stmt_del = $pdo->prepare("DELETE FROM transaksi WHERE id_transaksi = ? AND id_user = ?");
        $stmt_del->execute([$id_trx_del, $user_id]);
        dompetku_sync_trx_cookie($pdo, $user_id);
        header("Location: " . base_url("dashboard.php?msg=deleted#transaksiSection"));
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['tambah_kategori'])) {
    $nama_kategori = sanitize($_POST['nama_kategori']);
    $jenis         = sanitize($_POST['jenis']);
    $icon          = sanitize($_POST['icon']);

    if (!empty($nama_kategori) && !empty($jenis)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO kategori (nama_kategori, jenis, icon, warna) VALUES (?, ?, ?, '#9CA3AF')");
            $stmt->execute([$nama_kategori, $jenis, $icon]);
            header("Location: " . base_url("dashboard.php?msg=kat_added#kategoriSection"));
            exit;
        } catch (PDOException $e) {
            $alert_msg = '<div class="alert alert-danger rounded-4">Gagal menambahkan kategori: ' . $e->getMessage() . '</div>';
        }
    }
}

if (isset($_GET['hapus_kat'])) {
    $id_kat = (int)$_GET['hapus_kat'];
    if ($id_kat > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM kategori WHERE id_kategori = ?");
            $stmt->execute([$id_kat]);
            header("Location: " . base_url("dashboard.php?msg=kat_deleted#kategoriSection"));
            exit;
        } catch (PDOException $e) {
            header("Location: " . base_url("dashboard.php?msg=kat_error#kategoriSection"));
            exit;
        }
    }
}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS budget_settings (id_user INT PRIMARY KEY, limit_bulanan DECIMAL(12,2) NOT NULL DEFAULT 1500000)");
} catch (Throwable $ignore_budget_tbl) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['simpan_budget'])) {
    $new_limit = (float)($_POST['limit_bulanan'] ?? 0);
    if ($new_limit > 0) {
        try {
            $chk = $pdo->prepare("SELECT id_user FROM budget_settings WHERE id_user = ?");
            $chk->execute([$user_id]);
            if ($chk->fetch()) {
                $upd = $pdo->prepare("UPDATE budget_settings SET limit_bulanan = ? WHERE id_user = ?");
                $upd->execute([$new_limit, $user_id]);
            } else {
                $ins = $pdo->prepare("INSERT INTO budget_settings (id_user, limit_bulanan) VALUES (?, ?)");
                $ins->execute([$user_id, $new_limit]);
            }
            header("Location: " . base_url("dashboard.php?msg=budget_saved#overviewSection"));
            exit;
        } catch (Throwable $e_b) {
            error_log("Gagal simpan budget: " . $e_b->getMessage());
        }
    }
}

$limit_bulanan = 1500000.0;
try {
    $st_b = $pdo->prepare("SELECT limit_bulanan FROM budget_settings WHERE id_user = ?");
    $st_b->execute([$user_id]);
    $row_b = $st_b->fetch();
    if ($row_b && (float)$row_b['limit_bulanan'] > 0) {
        $limit_bulanan = (float)$row_b['limit_bulanan'];
    }
} catch (Throwable $ignore_b_read) {}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS savings_goals (id_user INT PRIMARY KEY, nama_target VARCHAR(100) NOT NULL DEFAULT 'Dana Darurat', target_nominal DECIMAL(12,2) NOT NULL DEFAULT 2000000)");
} catch (Throwable $ignore_goal_tbl) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['simpan_goal'])) {
    $nama_target    = sanitize($_POST['nama_target'] ?? 'Dana Darurat');
    $target_nominal = (float)($_POST['target_nominal'] ?? 0);
    if (!empty($nama_target) && $target_nominal > 0) {
        try {
            $chk_g = $pdo->prepare("SELECT id_user FROM savings_goals WHERE id_user = ?");
            $chk_g->execute([$user_id]);
            if ($chk_g->fetch()) {
                $upd_g = $pdo->prepare("UPDATE savings_goals SET nama_target = ?, target_nominal = ? WHERE id_user = ?");
                $upd_g->execute([$nama_target, $target_nominal, $user_id]);
            } else {
                $ins_g = $pdo->prepare("INSERT INTO savings_goals (id_user, nama_target, target_nominal) VALUES (?, ?, ?)");
                $ins_g->execute([$user_id, $nama_target, $target_nominal]);
            }
            header("Location: " . base_url("dashboard.php?msg=goal_saved#overviewSection"));
            exit;
        } catch (Throwable $e_g) {
            error_log("Gagal simpan savings goal: " . $e_g->getMessage());
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['ubah_password'])) {
    $old_pw  = (string)($_POST['old_password'] ?? '');
    $new_pw  = (string)($_POST['new_password'] ?? '');
    $conf_pw = (string)($_POST['confirm_password'] ?? '');
    if ($new_pw !== $conf_pw) {
        header("Location: " . base_url("dashboard.php?msg=pw_mismatch"));
        exit;
    }
    if (strlen($new_pw) < 6) {
        header("Location: " . base_url("dashboard.php?msg=pw_invalid"));
        exit;
    }
    try {
        $st_u = $pdo->prepare("SELECT password FROM users WHERE id_user = ? LIMIT 1");
        $st_u->execute([$user_id]);
        $u_row = $st_u->fetch();
        if ($u_row && (password_verify($old_pw, $u_row['password']) || $old_pw === $u_row['password'])) {
            $new_hash = password_hash($new_pw, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id_user = ?")->execute([$new_hash, $user_id]);
            header("Location: " . base_url("dashboard.php?msg=pw_changed"));
            exit;
        }
        header("Location: " . base_url("dashboard.php?msg=pw_invalid"));
        exit;
    } catch (Throwable $e_pw) {
        error_log("Gagal ubah password desktop: " . $e_pw->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['generate_recovery'])) {
    try {
        try { $pdo->exec("ALTER TABLE users ADD COLUMN recovery_hash VARCHAR(255) NULL"); } catch (Throwable $ignore) {}
        $rec_code = 'DKU-' . strtoupper(bin2hex(random_bytes(2))) . '-' . strtoupper(bin2hex(random_bytes(2)));
        $rec_hash = password_hash($rec_code, PASSWORD_BCRYPT);
        $pdo->prepare("UPDATE users SET recovery_hash = ? WHERE id_user = ?")->execute([$rec_hash, $user_id]);
        $_SESSION['flash_recovery_code'] = $rec_code;
        header("Location: " . base_url("dashboard.php"));
        exit;
    } catch (Throwable $e_rc) {
        error_log("Gagal buat kode pemulihan desktop: " . $e_rc->getMessage());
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
            header("Location: " . base_url("dashboard.php?msg=tagihan_added#overviewSection"));
            exit;
        } catch (Throwable $e_tr) { error_log("Gagal tambah tagihan desktop: " . $e_tr->getMessage()); }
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
                header("Location: " . base_url("dashboard.php?msg=tagihan_paid#overviewSection"));
                exit;
            }
        } catch (Throwable $e_bt) { error_log("Gagal bayar tagihan desktop: " . $e_bt->getMessage()); }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token() && isset($_POST['hapus_tagihan'])) {
    $id_t = (int)($_POST['id_tagihan'] ?? 0);
    if ($id_t > 0) {
        try {
            $pdo->prepare("DELETE FROM tagihan_rutin WHERE id_tagihan = ? AND id_user = ?")->execute([$id_t, $user_id]);
            header("Location: " . base_url("dashboard.php?msg=tagihan_deleted#overviewSection"));
            exit;
        } catch (Throwable $e_ht) { error_log("Gagal hapus tagihan desktop: " . $e_ht->getMessage()); }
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
} catch (Throwable $ignore_addons_d) {}

try {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS kategori_budget (id_user INTEGER NOT NULL, id_kategori INTEGER NOT NULL, limit_kategori REAL NOT NULL DEFAULT 0, PRIMARY KEY (id_user, id_kategori))");
    } else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS kategori_budget (id_user INT NOT NULL, id_kategori INT NOT NULL, limit_kategori DECIMAL(12,2) NOT NULL DEFAULT 0, PRIMARY KEY (id_user, id_kategori))");
    }
} catch (Throwable $ignore_kb_tbl_d) {}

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
            header("Location: " . base_url("dashboard.php?msg=kat_budget_saved#kategoriSection"));
            exit;
        } catch (Throwable $e_kb) { error_log("Gagal simpan budget kategori desktop: " . $e_kb->getMessage()); }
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
} catch (Throwable $ignore_kb_read_d) {}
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
} catch (Throwable $ignore_streak_d) {}

$nama_target    = 'Dana Darurat';
$target_nominal = 2000000.0;
try {
    $st_g = $pdo->prepare("SELECT nama_target, target_nominal FROM savings_goals WHERE id_user = ?");
    $st_g->execute([$user_id]);
    $row_g = $st_g->fetch();
    if ($row_g && (float)$row_g['target_nominal'] > 0) {
        $nama_target    = $row_g['nama_target'];
        $target_nominal = (float)$row_g['target_nominal'];
    }
} catch (Throwable $ignore_g_read) {}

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

$sql_trx = "SELECT t.*, k.nama_kategori, k.icon 
            FROM transaksi t 
            JOIN kategori k ON t.id_kategori = k.id_kategori 
            WHERE t.id_user = ?
            ORDER BY t.tanggal DESC, t.id_transaksi DESC";
$stmt_trx = $pdo->prepare($sql_trx);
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

$stmt_ke = $pdo->prepare("SELECT 
                                k.id_kategori,
                                k.nama_kategori, 
                                k.icon,
                                COALESCE(SUM(t.jumlah), 0) AS total,
                                COUNT(t.id_transaksi) AS total_trx
                             FROM kategori k 
                             LEFT JOIN transaksi t ON k.id_kategori = t.id_kategori AND t.jenis = 'Pengeluaran' AND t.id_user = ?
                             WHERE k.jenis = 'Pengeluaran' 
                             GROUP BY k.id_kategori, k.nama_kategori, k.icon 
                             ORDER BY total DESC");
$stmt_ke->execute([$user_id]);
$kat_expenses = $stmt_ke->fetchAll();
$donut_labels = [];
$donut_values = [];
foreach ($kat_expenses as $ke) {
    if ((float)$ke['total'] > 0) {
        $donut_labels[] = $ke['nama_kategori'];
        $donut_values[] = (float)$ke['total'];
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="manifest" href="<?= base_url('manifest.json') ?>">
    <title>DompetKu - Dashboard</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%230F172A'/%3E%3Cpath d='M23 11V9a2 2 0 0 0-2-2H9a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2' fill='none' stroke='%23FFFFFF' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3Cpath d='M25 16a2 2 0 0 0-2-2h-5a2 2 0 0 0 0 4h5a2 2 0 0 0 2-2Z' fill='none' stroke='%23FFFFFF' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3Ccircle cx='19' cy='16' r='1' fill='%23FFFFFF'/%3E%3C/svg%3E">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    
    <link href="<?= asset_url('assets/css/ios-theme.css') ?>" rel="stylesheet">
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script src="<?= base_url('assets/js/theme.js') ?>"></script>

    <script>
        if (window.innerWidth < 992 && !window.location.search.includes('desktop=1')) {
            window.location.replace("<?= base_url('index.php') ?>");
        }
    </script>

    <style>
        
        
        :root, [data-theme="dark"], [data-bs-theme="dark"] {
            --app-bg: #090A0F;
            --app-sidebar-bg: #0E1017;
            --app-topbar-bg: rgba(14, 16, 23, 0.85);
            --app-card-bg: #141620;
            --app-card-inner: #1C1E2A;
            --app-border: rgba(255, 255, 255, 0.08);
            --app-border-hover: rgba(255, 255, 255, 0.16);
            --app-text-primary: #F8FAFC;
            --app-text-secondary: #94A3B8;
            --app-text-muted: #64748B;
            --app-input-bg: #1A1D27;
            --app-input-border: rgba(255, 255, 255, 0.12);
            --app-table-th: #181A24;
            --app-table-td: #141620;
            --app-table-border: rgba(255, 255, 255, 0.06);
            --app-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
            
            
            --app-hero-bg: #141620;
            --app-hero-border: rgba(255, 255, 255, 0.10);
            --app-hero-text: #F8FAFC;
            --app-hero-subtext: #94A3B8;
            --app-hero-progress-bg: rgba(255, 255, 255, 0.10);
            --app-hero-btn-bg: #FFFFFF;
            --app-hero-btn-color: #090A0F;
            --app-hero-btn-border: transparent;
            
            
            --app-btn-primary-bg: #FFFFFF;
            --app-btn-primary-text: #090A0F;
            --app-nav-active-bg: rgba(255, 255, 255, 0.10);
            --app-nav-active-text: #FFFFFF;
            --app-nav-active-border: rgba(255, 255, 255, 0.08);
            --app-brand-icon-bg: #1C1E2A;
            --app-brand-icon-color: #F8FAFC;
            
            
            --ios-green: #10B981;
            --ios-red: #F43F5E;
            --ios-orange: #F59E0B;
            --ios-slate: #64748B;
        }

        [data-theme="light"], [data-bs-theme="light"] {
            --app-bg: #F8F9FA; 
            --app-sidebar-bg: #FFFFFF;
            --app-topbar-bg: rgba(255, 255, 255, 0.90);
            --app-card-bg: #FFFFFF;
            --app-card-inner: #F1F3F5;
            --app-border: #E9ECEF;
            --app-border-hover: #DEE2E6;
            --app-text-primary: #1A1D20;
            --app-text-secondary: #495057;
            --app-text-muted: #868E96;
            --app-input-bg: #F1F3F5;
            --app-input-border: #CED4DA;
            --app-table-th: #F8F9FA;
            --app-table-td: #FFFFFF;
            --app-table-border: #E9ECEF;
            --app-shadow: 0 4px 18px rgba(0, 0, 0, 0.03), 0 1px 3px rgba(0, 0, 0, 0.02);
            
            
            --app-hero-bg: #FFFFFF;
            --app-hero-border: #E9ECEF;
            --app-hero-text: #1A1D20;
            --app-hero-subtext: #495057;
            --app-hero-progress-bg: #E9ECEF;
            --app-hero-btn-bg: #1A1D20;
            --app-hero-btn-color: #FFFFFF;
            --app-hero-btn-border: transparent;
            
            
            --app-btn-primary-bg: #1A1D20;
            --app-btn-primary-text: #FFFFFF;
            --app-nav-active-bg: #1A1D20;
            --app-nav-active-text: #FFFFFF;
            --app-nav-active-border: transparent;
            --app-brand-icon-bg: #1A1D20;
            --app-brand-icon-color: #FFFFFF;
            
            
            --ios-green: #059669;
            --ios-red: #E11D48;
            --ios-orange: #D97706;
            --ios-slate: #495057;
        }

        html {
            scroll-behavior: smooth;
            scroll-padding-top: 85px;
        }

        .scroll-target,
        .ios-section-card,
        [id$="Section"] {
            scroll-margin-top: 85px;
        }

        * {
            box-sizing: border-box;
            transition: background-color 0.25s ease, border-color 0.25s ease;
        }

        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: hidden; 
            background-color: var(--app-bg);
            color: var(--app-text-primary);
            font-family: -apple-system, BlinkMacSystemFont, "SF Pro Display", "SF Pro Text", "Segoe UI", Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .macos-app-layout {
            display: flex;
            height: 100vh;
            width: 100vw;
            overflow: hidden;
            background-color: var(--app-bg);
        }

        
        .macos-sidebar {
            width: 260px;
            height: 100vh;
            background-color: var(--app-sidebar-bg);
            border-right: 1px solid var(--app-border);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            overflow-y: auto;
            overflow-x: hidden;
            position: relative;
            z-index: 1020;
            user-select: none;
            transition: width 0.38s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: width;
        }

        .macos-sidebar .brand-header {
            transition: padding 0.38s cubic-bezier(0.22, 1, 0.36, 1), gap 0.38s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .macos-sidebar .nav-link {
            transition: background-color 0.2s ease, color 0.2s ease, padding 0.38s cubic-bezier(0.22, 1, 0.36, 1), margin 0.38s cubic-bezier(0.22, 1, 0.36, 1), gap 0.38s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .macos-sidebar .brand-text,
        .macos-sidebar .nav-link span {
            white-space: nowrap;
            overflow: hidden;
            transition: opacity 0.22s cubic-bezier(0.22, 1, 0.36, 1), transform 0.32s cubic-bezier(0.22, 1, 0.36, 1), max-width 0.38s cubic-bezier(0.22, 1, 0.36, 1);
            max-width: 200px;
            opacity: 1;
            transform: translateX(0);
        }

        .macos-sidebar .sidebar-heading {
            padding: 0 22px !important;
            font-size: 11px !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.7px !important;
            color: var(--app-text-muted) !important;
            white-space: nowrap;
            overflow: hidden;
            transition: opacity 0.2s ease, max-height 0.3s ease, margin 0.3s ease;
        }

        .macos-sidebar.collapsed {
            width: 76px;
        }

        .macos-sidebar.collapsed .brand-header {
            justify-content: center;
            padding: 20px 10px;
            gap: 0;
        }

        .macos-sidebar.collapsed .brand-text,
        .macos-sidebar.collapsed .nav-link span {
            opacity: 0;
            max-width: 0;
            transform: translateX(-6px);
            pointer-events: none;
        }

        .macos-sidebar.collapsed .sidebar-heading {
            opacity: 0;
            max-height: 0;
            margin: 0;
            pointer-events: none;
        }

        .macos-sidebar.collapsed .nav-link {
            justify-content: center;
            padding: 10px;
            margin: 2px 10px;
            gap: 0;
        }

        .macos-sidebar.collapsed .sidebar-footer-card {
            padding: 10px !important;
            margin: 10px !important;
        }
        .macos-sidebar.collapsed .sidebar-footer-card > div {
            justify-content: center;
            gap: 0 !important;
        }
        .macos-sidebar.collapsed .sidebar-footer-card > div > div:last-child {
            display: none;
        }

        .alert {
            background: var(--app-card-bg) !important;
            color: var(--app-text-primary) !important;
            border: 1px solid var(--app-border) !important;
            border-radius: 14px !important;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08) !important;
            font-size: 13.5px;
            font-weight: 500;
        }
        .alert .btn-close:focus {
            box-shadow: none !important;
        }
        .ios-kpi-card h4, td, strong {
            font-variant-numeric: tabular-nums;
        }
        .macos-content-area::-webkit-scrollbar {
            width: 6px;
        }
        .macos-content-area::-webkit-scrollbar-thumb {
            background: rgba(142, 142, 147, 0.25);
            border-radius: 99px;
        }
        body.privacy-mode .ios-kpi-card h4,
        body.privacy-mode table td:nth-child(4),
        body.privacy-mode .privacy-blur {
            filter: blur(7px);
            user-select: none;
            transition: filter 0.2s ease;
        }
        @media print {
            .macos-sidebar, .macos-topbar, .btn, .modal, form { display: none !important; }
            .macos-main-viewport, .macos-content-area { overflow: visible !important; height: auto !important; width: 100% !important; padding: 0 !important; }
        }
        .table-compact th, .table-compact td {
            padding: 0.35rem 0.55rem !important;
            font-size: 12.5px !important;
        }

        .macos-sidebar::-webkit-scrollbar {
            width: 5px;
        }
        .macos-sidebar::-webkit-scrollbar-thumb {
            background: rgba(142, 142, 147, 0.2);
            border-radius: 10px;
        }

        .macos-sidebar .brand-header {
            padding: 20px;
            border-bottom: 1px solid var(--app-border);
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .macos-sidebar .brand-icon {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            background: var(--app-brand-icon-bg);
            color: var(--app-brand-icon-color);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
            transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .macos-sidebar .brand-icon:active {
            transform: scale(0.88);
        }
        .macos-sidebar .brand-icon svg {
            transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .macos-sidebar.collapsed .brand-icon svg {
            transform: rotate(-12deg) scale(0.92);
        }
            font-size: 19px;
            border: 1px solid var(--app-border);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .macos-sidebar .sidebar-heading {
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            font-weight: 700;
            color: var(--app-text-muted);
            padding: 0 20px;
            margin-top: 18px;
            margin-bottom: 8px;
        }

        .macos-sidebar .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 16px;
            margin: 3px 12px;
            border-radius: 10px;
            color: var(--app-text-secondary);
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .macos-sidebar .nav-link:hover {
            color: var(--app-text-primary);
            background-color: var(--app-card-inner);
        }

        .macos-sidebar .nav-link.active {
            color: var(--app-nav-active-text);
            background: var(--app-nav-active-bg);
            border: 1px solid var(--app-nav-active-border);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
        }

        .macos-sidebar .nav-link i {
            font-size: 16px;
        }

        .sidebar-footer-card {
            background-color: var(--app-card-inner);
            border: 1px solid var(--app-border);
            border-radius: 14px;
            padding: 12px 14px;
            margin: 16px 12px;
            flex-shrink: 0;
        }

        
        .macos-main-viewport {
            flex: 1;
            height: 100vh;
            display: flex;
            flex-direction: column;
            min-width: 0;
            overflow: hidden;
            position: relative;
        }

        
        .macos-topbar {
            height: 64px;
            flex-shrink: 0;
            background-color: var(--app-topbar-bg);
            backdrop-filter: blur(25px) saturate(180%);
            -webkit-backdrop-filter: blur(25px) saturate(180%);
            border-bottom: 1px solid var(--app-border);
            padding: 0 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            z-index: 1010;
        }

        .topbar-search-input {
            background-color: var(--app-input-bg);
            border: 1px solid var(--app-input-border);
            border-radius: 20px;
            color: var(--app-text-primary);
            font-size: 13px;
            padding: 7px 16px 7px 38px;
            width: 260px;
            outline: none;
            transition: all 0.2s ease;
        }

        .topbar-search-input:focus {
            border-color: var(--app-text-muted);
            box-shadow: 0 0 0 3px rgba(100, 116, 139, 0.2);
            width: 320px;
        }

        
        .macos-content-area {
            flex: 1;
            height: calc(100vh - 64px);
            overflow-y: auto;
            overflow-x: hidden;
            scroll-behavior: smooth;
            padding: 28px 36px 80px;
            min-width: 0;
        }

        .macos-content-area::-webkit-scrollbar {
            width: 8px;
        }
        .macos-content-area::-webkit-scrollbar-track {
            background: transparent;
        }
        .macos-content-area::-webkit-scrollbar-thumb {
            background: rgba(142, 142, 147, 0.3);
            border-radius: 10px;
        }
        .macos-content-area::-webkit-scrollbar-thumb:hover {
            background: rgba(142, 142, 147, 0.5);
        }

        
        .ios-kpi-card {
            background-color: var(--app-card-bg);
            border: 1px solid var(--app-border);
            border-radius: 18px;
            padding: 20px 22px;
            box-shadow: var(--app-shadow);
            transition: transform 0.2s ease, border-color 0.2s ease;
            position: relative;
            overflow: hidden;
            height: 100%;
        }

        .ios-kpi-card:hover {
            transform: translateY(-2px);
            border-color: var(--app-border-hover);
        }

        .ios-kpi-pill {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background-color: var(--app-card-inner);
            border: 1px solid var(--app-border);
            color: var(--app-text-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
            flex-shrink: 0;
            transition: all 0.2s ease;
        }

        
        .ios-hero-banner {
            background: var(--app-hero-bg);
            border-radius: 20px;
            border: 1px solid var(--app-hero-border);
            padding: 24px 28px;
            box-shadow: var(--app-shadow);
            color: var(--app-hero-text);
            position: relative;
            overflow: hidden;
            transition: all 0.25s ease;
        }

        .hero-amount-text {
            color: var(--app-hero-text);
        }

        .hero-subtext {
            color: var(--app-hero-subtext);
            line-height: 1.5;
        }

        .hero-progress {
            background-color: var(--app-hero-progress-bg);
        }

        .ios-hero-pill {
            background-color: var(--app-card-inner);
            color: var(--app-text-secondary);
            border: 1px solid var(--app-border);
            font-size: 11px;
            padding: 4px 12px;
            border-radius: 20px;
        }

        .btn-hero-action {
            background: var(--app-hero-btn-bg);
            color: var(--app-hero-btn-color) !important;
            border: 1px solid var(--app-hero-btn-border);
            border-radius: 10px;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.2s ease;
        }

        .btn-hero-action:hover {
            opacity: 0.92;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        
        .ios-section-card {
            background-color: var(--app-card-bg);
            border: 1px solid var(--app-border);
            border-radius: 18px;
            box-shadow: var(--app-shadow);
            margin-bottom: 24px;
            overflow: hidden;
        }

        .ios-card-header {
            padding: 18px 22px;
            border-bottom: 1px solid var(--app-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .ios-card-header h6 {
            margin: 0;
            font-weight: 700;
            font-size: 15px;
            letter-spacing: -0.2px;
            color: var(--app-text-primary);
        }

        
        .table-ios {
            margin-bottom: 0;
            color: var(--app-text-primary);
        }

        .table-ios th {
            background-color: var(--app-table-th);
            color: var(--app-text-muted);
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.8px;
            border-bottom: 1px solid var(--app-table-border);
            border-top: none;
            padding: 13px 18px;
        }

        .table-ios td {
            background-color: var(--app-table-td);
            color: var(--app-text-primary);
            border-color: var(--app-table-border);
            padding: 13px 18px;
            vertical-align: middle;
            font-size: 13.5px;
        }

        .badge-kategori-pill {
            background-color: var(--app-card-inner);
            color: var(--app-text-primary);
            border: 1px solid var(--app-border);
            font-size: 11.5px;
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .table-date-text {
            color: var(--app-text-primary);
            font-weight: 600;
            font-size: 13px;
        }

        .table-title-text {
            color: var(--app-text-primary);
            font-weight: 600;
            font-size: 14px;
            letter-spacing: -0.2px;
        }

        
        .btn-ios-primary {
            background-color: var(--app-btn-primary-bg);
            color: var(--app-btn-primary-text) !important;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            padding: 8px 18px;
            font-size: 13.5px;
            transition: all 0.2s ease;
        }

        .btn-ios-primary:hover {
            opacity: 0.92;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
        }

        .btn-ios-secondary {
            background-color: var(--app-card-inner);
            color: var(--app-text-primary);
            border: 1px solid var(--app-border);
            border-radius: 12px;
            font-weight: 600;
            padding: 8px 16px;
            font-size: 13px;
            transition: all 0.2s ease;
        }

        .btn-ios-secondary:hover {
            color: var(--app-text-primary);
            border-color: var(--app-border-hover);
        }

        
        .modal-ios-content {
            background-color: var(--app-card-bg);
            border: 1px solid var(--app-border);
            border-radius: 20px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
            color: var(--app-text-primary);
        }

        .modal-ios-input {
            background-color: var(--app-input-bg);
            border: 1px solid var(--app-input-border);
            border-radius: 12px;
            color: var(--app-text-primary);
            padding: 10px 14px;
            font-size: 14px;
            width: 100%;
            outline: none;
        }

        .modal-ios-input:focus {
            border-color: var(--app-text-muted);
            box-shadow: 0 0 0 3px rgba(100, 116, 139, 0.2);
            background-color: var(--app-input-bg);
            color: var(--app-text-primary);
        }

        
        .ios-segmented-control-slider-wrap {
            position: relative;
            display: flex;
            background-color: var(--app-card-inner, #171923);
            border: 1px solid var(--app-border, rgba(255, 255, 255, 0.1));
            border-radius: 12px;
            padding: 3px;
            user-select: none;
            overflow: hidden;
            box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.1);
        }

        .ios-segmented-slider {
            position: absolute;
            top: 3px;
            bottom: 3px;
            left: 3px;
            width: calc(50% - 3px);
            background-color: var(--app-card-bg, #0E1017);
            border-radius: 9px;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.25);
            transition: transform 0.28s cubic-bezier(0.25, 1, 0.5, 1);
            z-index: 1;
            pointer-events: none;
        }

        .ios-segmented-tab-btn {
            position: relative;
            flex: 1;
            z-index: 2;
            background: transparent !important;
            border: none !important;
            outline: none !important;
            box-shadow: none !important;
            padding: 9px 14px;
            font-size: 13.5px;
            font-weight: 600;
            text-align: center;
            color: var(--app-text-muted, #8E8E93);
            transition: color 0.22s ease, transform 0.15s ease;
            cursor: pointer;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            letter-spacing: -0.2px;
            -webkit-tap-highlight-color: transparent;
        }

        .ios-segmented-tab-btn:active {
            transform: scale(0.96);
        }

        .ios-segmented-tab-btn.active.type-expense {
            color: #FF453A !important;
            font-weight: 700;
        }

        .ios-segmented-tab-btn.active.type-income {
            color: #30D158 !important;
            font-weight: 700;
        }

        
        .ios-segmented-control-slider-wrap {
            position: relative;
            display: flex;
            background-color: var(--app-card-inner, #171923);
            border: 1px solid var(--app-border, rgba(255, 255, 255, 0.1));
            border-radius: 12px;
            padding: 3px;
            user-select: none;
            overflow: hidden;
            box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.1);
        }

        .ios-segmented-slider {
            position: absolute;
            top: 3px;
            bottom: 3px;
            left: 3px;
            width: calc(50% - 3px);
            background-color: var(--app-card-bg, #0E1017);
            border-radius: 9px;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.25);
            transition: transform 0.28s cubic-bezier(0.25, 1, 0.5, 1);
            z-index: 1;
            pointer-events: none;
        }

        .ios-segmented-tab-btn {
            position: relative;
            flex: 1;
            z-index: 2;
            background: transparent !important;
            border: none !important;
            outline: none !important;
            box-shadow: none !important;
            padding: 9px 14px;
            font-size: 13.5px;
            font-weight: 600;
            text-align: center;
            color: var(--app-text-muted, #8E8E93);
            transition: color 0.22s ease, transform 0.15s ease;
            cursor: pointer;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            letter-spacing: -0.2px;
            -webkit-tap-highlight-color: transparent;
        }

        .ios-segmented-tab-btn:active {
            transform: scale(0.96);
        }

        .ios-segmented-tab-btn.active.type-expense {
            color: #FF453A !important;
            font-weight: 700;
        }

        .ios-segmented-tab-btn.active.type-income {
            color: #30D158 !important;
            font-weight: 700;
        }

        
        @keyframes macosRevealFadeOut {
            0% { opacity: 1; pointer-events: all; }
            100% { opacity: 0; pointer-events: none; visibility: hidden; }
        }

        @keyframes macosCardCascade {
            0% {
                opacity: 0;
                transform: translateY(18px);
                filter: blur(4px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
                filter: blur(0);
            }
        }

        @keyframes macosSidebarSlide {
            0% {
                opacity: 0;
                transform: translateX(-24px);
            }
            100% {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes macosTopbarSlide {
            0% {
                opacity: 0;
                transform: translateY(-16px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .macos-reveal-overlay {
            position: fixed;
            inset: 0;
            background-color: var(--app-bg);
            z-index: 99999;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            animation: macosRevealFadeOut 0.65s cubic-bezier(0.16, 1, 0.3, 1) 1.25s forwards;
            pointer-events: none;
        }

        .apple-wallet-showcase {
            position: relative;
            width: 110px;
            height: 104px;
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

        @keyframes macosRevealFadeOut {
            0% {
                opacity: 1;
                transform: scale(1);
                visibility: visible;
            }
            100% {
                opacity: 0;
                transform: scale(1.05);
                visibility: hidden;
            }
        }

        @keyframes macosRevealPulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.08); opacity: 0.88; }
        }

        .macos-sidebar {
            animation: macosSidebarSlide 0.6s cubic-bezier(0.16, 1, 0.3, 1) 1.15s both;
        }

        .macos-topbar {
            animation: macosTopbarSlide 0.55s cubic-bezier(0.16, 1, 0.3, 1) 1.22s both;
        }

        .ios-hero-banner {
            animation: macosCardCascade 0.7s cubic-bezier(0.16, 1, 0.3, 1) 1.30s both;
        }

        .col-sm-6:nth-child(1) .ios-kpi-card { animation: macosCardCascade 0.55s cubic-bezier(0.16, 1, 0.3, 1) 1.38s both; }
        .col-sm-6:nth-child(2) .ios-kpi-card { animation: macosCardCascade 0.55s cubic-bezier(0.16, 1, 0.3, 1) 1.45s both; }
        .col-sm-6:nth-child(3) .ios-kpi-card { animation: macosCardCascade 0.55s cubic-bezier(0.16, 1, 0.3, 1) 1.52s both; }
        .col-sm-6:nth-child(4) .ios-kpi-card { animation: macosCardCascade 0.55s cubic-bezier(0.16, 1, 0.3, 1) 1.59s both; }
        .ios-section-card { animation: macosCardCascade 0.65s cubic-bezier(0.16, 1, 0.3, 1) 1.65s both; }
    </style>
</head>
<body>

<div class="macos-reveal-overlay" style="pointer-events: none !important;">
    <div class="apple-wallet-showcase">
        <div class="haptic-ring haptic-ring-1"></div>
        <div class="haptic-ring haptic-ring-2"></div>
        <style>
            @keyframes spBillDrop {
                0% { transform: translate(-18px, -16px) rotate(-10deg) scale(1); opacity: 0; }
                20% { opacity: 1; }
                55% { transform: translate(40px, 38px) rotate(4deg) scale(0.85); opacity: 1; }
                70%, 100% { transform: translate(44px, 52px) scale(0.6); opacity: 0; }
            }
            @keyframes spAtmPop {
                0%, 50% { transform: translateY(24px) scale(0.82); opacity: 0; }
                72%, 95% { transform: translateY(-28px) scale(1); opacity: 1; }
                100% { transform: translateY(-28px) scale(1); opacity: 0; }
            }
            @keyframes spGlint {
                0%, 58% { transform: translateX(-18px) skewX(-22deg); }
                78%, 100% { transform: translateX(34px) skewX(-22deg); }
            }
            .sp-bill { animation: spBillDrop 1.6s cubic-bezier(0.22, 1, 0.36, 1) infinite; }
            .sp-atm { animation: spAtmPop 1.6s cubic-bezier(0.22, 1, 0.36, 1) infinite; }
            .sp-glint { animation: spGlint 1.6s ease-out infinite; }
        </style>
        <div class="apple-wallet-svg" style="width: 260px; height: 170px; position: relative; display: flex; align-items: flex-end; justify-content: space-between; padding: 0 8px;">
            <!-- 3D Guy (matching login.php) -->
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
                                <div class="sp-glint" style="position: absolute; top: -3px; left: 0; width: 8px; height: 18px; background: rgba(255,255,255,0.8);"></div>
                            </div>
                            <div style="width: 4px; height: 2.5px; background: #020617;"></div>
                            <div style="width: 20px; height: 12px; border-radius: 4px; background: #020617; position: relative; overflow: hidden;">
                                <div class="sp-glint" style="position: absolute; top: -3px; left: 0; width: 8px; height: 18px; background: rgba(255,255,255,0.8);"></div>
                            </div>
                        </div>
                        <div style="width: 14px; height: 5px; border-bottom: 2px solid #8C4A2F; border-radius: 0 0 10px 10px; margin-top: 6px;"></div>
                    </div>
                    <div style="width: 8px; height: 14px; border-radius: 0 5px 5px 0; background: #C6845C; margin-left: -3px;"></div>
                </div>
                <div style="width: 15px; height: 10px; background: #C6845C; margin-top: -3px;"></div>
                <div style="width: 80px; height: 46px; border-radius: 28px 28px 12px 12px; background: linear-gradient(155deg, #475569 0%, #0F172A 100%); margin-top: -2px; box-shadow: 0 10px 20px rgba(0,0,0,0.35);"></div>
            </div>

            <!-- iOS Rp 100.000 Pass -->
            <div class="sp-bill" style="position: absolute; top: 22px; left: 86px; width: 82px; height: 38px; border-radius: 10px; background: linear-gradient(135deg, rgba(225,29,72,0.94), rgba(159,18,57,0.96)); border: 1px solid rgba(255,255,255,0.4); box-shadow: 0 10px 20px rgba(0,0,0,0.35); padding: 4px 8px; color: #fff; z-index: 4; display: flex; flex-direction: column; justify-content: space-between;">
                <span style="font-size: 7px; font-weight: 700; opacity: 0.85;">IDR</span>
                <span style="font-size: 10px; font-weight: 800; line-height: 1;">Rp 100.000</span>
            </div>

            <!-- Wallet + Pop-up ATM Card -->
            <div style="position: relative; width: 144px; height: 130px; display: flex; align-items: flex-end; justify-content: center;">
                <div class="sp-atm" style="position: absolute; bottom: 26px; width: 132px; height: 80px; border-radius: 12px; background: linear-gradient(135deg, rgba(30,41,59,0.95), rgba(15,23,42,0.98)); border: 1px solid rgba(250,204,21,0.5); box-shadow: 0 14px 28px rgba(0,0,0,0.45); padding: 10px; color: #fff; display: flex; flex-direction: column; justify-content: space-between; z-index: 2;">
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

<div class="macos-app-layout">

    
    <div class="macos-sidebar d-none d-lg-flex" id="desktopSidebar">
        
        
        <div class="brand-header">
            <div class="brand-icon" onclick="toggleDesktopSidebar()" title="Perkecil / Perbesar Sidebar">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 7V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/>
                    <path d="M21 12a2 2 0 0 0-2-2h-5a2 2 0 0 0 0 4h5a2 2 0 0 0 2-2Z"/>
                    <circle cx="15" cy="12" r="0.8" fill="currentColor" stroke="none"/>
                </svg>
            </div>
            <div class="brand-text">
                <h6 class="fw-bold mb-0" style="letter-spacing: -0.3px; color: var(--app-text-primary);">DompetKu</h6>
                <small style="color: var(--app-text-muted); font-size: 11px;">Catatan Keuangan</small>
            </div>
        </div>

        
        <div class="my-3 flex-grow-1">
            <div class="sidebar-heading">Menu Utama</div>
            
            <a href="#overviewSection" class="nav-link active" title="Dashboard Overview">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard Overview</span>
            </a>
            <a href="#transaksiSection" class="nav-link" title="Riwayat Transaksi">
                <i class="bi bi-receipt"></i>
                <span>Riwayat Transaksi</span>
            </a>
            <a href="#kategoriSection" class="nav-link" title="Master Kategori">
                <i class="bi bi-tags"></i>
                <span>Master Kategori</span>
            </a>
            <a href="#laporanSection" class="nav-link" title="Rekap Laporan Kas">
                <i class="bi bi-file-earmark-text"></i>
                <span>Rekap Laporan Kas</span>
            </a>

            <div class="sidebar-heading mt-4">Integrasi & Ekspor</div>
            
            <a href="<?= base_url('export_excel.php') ?>" class="nav-link" title="Unduh Excel (.xls)">
                <i class="bi bi-file-earmark-excel"></i>
                <span>Unduh Excel (.xls)</span>
            </a>
            <a href="<?= base_url('export_json.php') ?>" class="nav-link" title="Backup JSON">
                <i class="bi bi-download"></i>
                <span>Backup JSON</span>
            </a>
            <a href="#" class="nav-link" data-bs-toggle="modal" data-bs-target="#modalImportJson" title="Restore JSON">
                <i class="bi bi-upload"></i>
                <span>Restore JSON</span>
            </a>
            <a href="#" class="nav-link" data-bs-toggle="modal" data-bs-target="#modalUbahPassword">
                <i class="bi bi-shield-lock"></i>
                <span>Ubah Password</span>
            </a>
            <a href="#" class="nav-link" data-bs-toggle="modal" data-bs-target="#modalPinLock">
                <i class="bi bi-key"></i>
                <span>Kunci PIN 4-Digit</span>
            </a>

            <div class="sidebar-heading mt-4">Versi Tampilan</div>

            <a href="<?= base_url('index.php?view=mobile') ?>" class="nav-link" title="Buka Versi Web Mobile">
                <i class="bi bi-phone"></i>
                <span>Mode Web Mobile</span>
            </a>
        </div>

        
        <div class="sidebar-footer-card">
            <div class="d-flex align-items-center gap-2">
                <div class="d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 34px; height: 34px; border-radius: 10px; background: var(--ios-center-circle-bg); color: var(--ios-center-circle-color); font-size: 13px;">
                    FD
                </div>
                <div>
                    <div class="fw-bold small text-truncate" style="color: var(--app-text-primary); max-width: 140px;">
                        <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Firdaus Dhuha') ?>
                    </div>
                    <small style="color: var(--app-text-muted); font-size: 10.5px;">Sistem Informasi • PBW</small>
                </div>
            </div>
        </div>

    </div>

    
    <div class="macos-main-viewport">

        
        <div class="macos-topbar">
            
            
            <div class="position-relative">
                <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary" style="font-size: 13px;"></i>
                <input type="text" id="topSearchInput" class="topbar-search-input" placeholder="Cari transaksi kas... (/)" onkeyup="filterAdminTransaksi(); document.getElementById('topSearchClear').style.display = this.value ? 'block' : 'none';">
                <button type="button" id="topSearchClear" onclick="const i=document.getElementById('topSearchInput'); i.value=''; this.style.display='none'; filterAdminTransaksi(); i.focus();" style="display:none; position:absolute; right:10px; top:50%; transform:translateY(-50%); border:none; background:transparent; color:var(--app-text-muted); font-size:14px; line-height:1; padding:2px 4px;" aria-label="Bersihkan pencarian">&times;</button>
            </div>

            
            <div class="d-flex align-items-center gap-3">
                
                
                <span class="badge border px-3 py-2 fw-semibold d-none d-md-flex align-items-center gap-2" id="wibClockBadge" style="background-color: var(--app-card-inner); border-color: var(--app-border) !important; color: var(--app-text-secondary); font-size: 12px;">
                    <span class="rounded-circle bg-success" style="width: 7px; height: 7px; display: inline-block;"></span>
                    <span id="liveTimeText"><?= tgl_indo(date('Y-m-d')) ?> • <?= date('H:i:s') ?> WIB</span>
                    <span class="ms-1" style="color: var(--app-text-muted);">• <?= $streak_hari ?>h aktif</span>
                </span>

                <button type="button" id="privacyToggleBtn" onclick="togglePrivacyMode()" class="btn btn-ios-secondary py-1 px-2.5 d-flex align-items-center gap-1" title="Sembunyikan / Tampilkan Saldo (P)">
                    <i class="bi bi-eye fs-6" id="privacyToggleIcon"></i>
                </button>

                <a href="<?= base_url('index.php?view=mobile') ?>" class="btn btn-ios-secondary py-1 px-3 d-flex align-items-center gap-2" title="Buka Versi Web Mobile">
                    <i class="bi bi-phone fs-6"></i>
                    <span class="d-none d-sm-inline small fw-semibold">Web Mobile</span>
                </a>

                <button type="button" class="btn btn-ios-secondary py-1 px-2.5 d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#modalShortcutGuide" title="Panduan Shortcut (?)">
                    <i class="bi bi-question-circle fs-6"></i>
                </button>

                <button type="button" onclick="toggleTheme()" class="btn btn-ios-secondary py-1 px-3 d-flex align-items-center gap-2" title="Ganti Mode Terang / Gelap">
                    <i class="theme-toggle-icon fs-6"></i>
                    <span class="d-none d-sm-inline small fw-semibold" id="themeModeText">Mode Tampilan</span>
                </button>

                
                <div style="width: 1px; height: 26px; background-color: var(--app-border);"></div>

                
                <div class="d-flex align-items-center gap-2">
                    <div class="text-end d-none d-md-block">
                        <div class="fw-bold small" style="color: var(--app-text-primary); line-height: 1.1;">
                            <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Firdaus Dhuha') ?>
                        </div>
                        <small style="color: var(--app-text-muted); font-size: 10.5px;">Mahasiswa (PBW)</small>
                    </div>

                    <a href="<?= base_url('logout.php') ?>" class="btn btn-sm btn-outline-danger p-1 px-2 rounded-3" title="Keluar dari sesi" onclick="return confirm('Keluar dari sesi admin?');">
                        <i class="bi bi-box-arrow-right"></i>
                    </a>
                </div>

            </div>

        </div>

        
        <div class="macos-content-area">
            
            <div id="overviewSection" class="scroll-target mb-4">
                
                <?= $alert_msg ?>

                
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                    <div>
                        <h4 class="fw-bold mb-1" style="letter-spacing: -0.5px; color: var(--app-text-primary);">
                            Ringkasan Keuangan
                        </h4>
                        <p class="small mb-0" style="color: var(--app-text-secondary);">
                            Catatan pemasukan, pengeluaran, dan tagihan bulanan.
                        </p>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <a href="<?= base_url('export_excel.php') ?>" class="btn btn-ios-secondary d-flex align-items-center gap-2">
                            <i class="bi bi-file-earmark-excel"></i>
                            <span>Unduh Excel</span>
                        </a>
                        <button type="button" class="btn btn-ios-primary d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalTambah">
                            <i class="bi bi-plus-lg"></i>
                            <span>Catat Transaksi</span>
                        </button>
                    </div>
                </div>

                
                <div class="row g-3 mb-4">

                    <div class="col-sm-6 col-xl-3">
                        <div class="ios-kpi-card h-100">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="small fw-bold text-uppercase" style="color: var(--app-text-muted); font-size: 11px; letter-spacing: 0.6px;">
                                    Saldo Saat Ini
                                </span>
                                <div class="ios-kpi-pill">
                                    <i class="bi bi-wallet2"></i>
                                </div>
                            </div>
                            <h4 id="deskSaldoHero" data-saldo="<?= (int)$saldo_akhir ?>" class="fw-bold mb-0" style="color: var(--app-text-primary); letter-spacing: -0.5px;">
                                <?= format_rupiah($saldo_akhir) ?>
                            </h4>
                        </div>
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <div class="ios-kpi-card h-100">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="small fw-bold text-uppercase" style="color: var(--app-text-muted); font-size: 11px; letter-spacing: 0.6px;">
                                    Total Pemasukan
                                </span>
                                <div class="ios-kpi-pill">
                                    <i class="bi bi-arrow-down-left"></i>
                                </div>
                            </div>
                            <h4 class="fw-bold mb-0" style="color: var(--app-text-primary); letter-spacing: -0.5px;">
                                + <?= format_rupiah($total_masuk) ?>
                            </h4>
                            <small style="color: var(--app-text-muted); font-size: 11px;">Bulan berjalan • Kas Masuk</small>
                        </div>
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <div class="ios-kpi-card h-100">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="small fw-bold text-uppercase" style="color: var(--app-text-muted); font-size: 11px; letter-spacing: 0.6px;">
                                    Total Pengeluaran
                                </span>
                                <div class="ios-kpi-pill">
                                    <i class="bi bi-arrow-up-right"></i>
                                </div>
                            </div>
                            <h4 class="fw-bold mb-0" style="color: var(--app-text-primary); letter-spacing: -0.5px;">
                                - <?= format_rupiah($total_keluar) ?>
                            </h4>
                            <?php
                            $keluar_hari_ini = 0;
                            $today_ymd = date('Y-m-d');
                            foreach ($daftar_transaksi as $tr) {
                                if ($tr['jenis'] === 'Pengeluaran' && $tr['tanggal'] === $today_ymd) {
                                    $keluar_hari_ini += (float)$tr['jumlah'];
                                }
                            }
                            ?>
                            <small style="color: var(--app-text-muted); font-size: 11px;">Hari ini: <strong><?= format_rupiah($keluar_hari_ini) ?></strong></small>
                        </div>
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <div class="ios-kpi-card h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="small fw-bold text-uppercase" style="color: var(--app-text-muted); font-size: 11px; letter-spacing: 0.6px;">
                                        Total Mutasi
                                    </span>
                                    <div class="ios-kpi-pill">
                                        <i class="bi bi-receipt"></i>
                                    </div>
                                </div>
                                <h4 class="fw-bold mb-1" style="color: var(--app-text-primary); letter-spacing: -0.5px;">
                                    <?= count($daftar_transaksi) ?> Transaksi
                                </h4>
                            </div>
                            <div>
                                <div class="progress my-1.5" style="height: 5px; border-radius: 10px; background: var(--app-border);">
                                    <div class="progress-bar" role="progressbar" style="width: <?= $rasio_simpan ?>%; background-color: var(--ios-green);" aria-valuenow="<?= $rasio_simpan ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <small style="color: var(--app-text-muted); font-size: 10.5px;"><?= $rasio_simpan ?>% efisiensi kas tersimpan</small>
                            </div>
                        </div>
                    </div>

                </div>

            </div>

            <?php
            $persen_budget = $limit_bulanan > 0 ? round(($total_keluar / $limit_bulanan) * 100, 1) : 0;
            $bar_width = min(100, $persen_budget);
            if ($persen_budget >= 100) {
                $b_color = 'var(--ios-red)';
            } elseif ($persen_budget >= 75) {
                $b_color = 'var(--ios-orange)';
            } else {
                $b_color = 'var(--ios-green)';
            }

            $persen_goal = $target_nominal > 0 ? max(0, round(($saldo_akhir / $target_nominal) * 100, 1)) : 0;
            $goal_width  = min(100, $persen_goal);
            $g_color     = $persen_goal >= 100 ? 'var(--ios-green)' : 'var(--app-text-primary)';
            ?>
            <div class="row g-4 mb-4">
                <div class="col-12 col-lg-6">
                    <div class="ios-section-card p-3 p-md-4 h-100 mb-0 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <h6 class="fw-bold mb-0"><i class="bi bi-speedometer2 me-1"></i> Target Limit Pengeluaran</h6>
                            </div>
                            <div class="progress mb-2" style="height: 8px; border-radius: 10px; background: var(--app-border);">
                                <div class="progress-bar" role="progressbar" style="width: <?= $bar_width ?>%; background-color: <?= $b_color ?>; border-radius: 10px;" aria-valuenow="<?= $bar_width ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <small class="d-block mb-3" style="color: var(--app-text-muted); font-size: 12px;">
                                Terpakai <strong><?= format_rupiah($total_keluar) ?></strong> dari batas <strong><?= format_rupiah($limit_bulanan) ?></strong>
                            </small>
                        </div>
                        <form action="dashboard.php" method="POST" class="d-flex align-items-center gap-2 pt-2" style="border-top: 1px solid var(--app-border);">
                            <?= csrf_field() ?>
                            <div class="input-group input-group-sm flex-grow-1">
                                <span class="input-group-text" style="border-radius: 12px 0 0 12px; background: var(--app-input-bg); border-color: var(--app-input-border); color: var(--app-text-muted); font-size: 12px;">Rp</span>
                                <input type="number" name="limit_bulanan" class="form-control" style="border-radius: 0 12px 12px 0; background: var(--app-input-bg); border-color: var(--app-input-border); color: var(--app-text-primary); font-size: 12.5px;" min="1" step="any" value="<?= (int)$limit_bulanan ?>" data-rupiah-preview="deskBudgetPreview" required aria-label="Batas Pengeluaran">
                            </div>
                            <button type="submit" name="simpan_budget" class="btn btn-ios-primary btn-sm px-3 py-1 d-flex align-items-center gap-1" style="white-space: nowrap;">
                                <i class="bi bi-check2-circle"></i> <span>Atur Limit</span>
                            </button>
                        </form>
                        <small id="deskBudgetPreview" class="d-block mt-1" style="color: var(--app-text-muted); font-size: 11px;"></small>
                    </div>
                </div>

                <div class="col-12 col-lg-6">
                    <div class="ios-section-card p-3 p-md-4 h-100 mb-0 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <h6 class="fw-bold mb-0"><i class="bi bi-piggy-bank me-1"></i> Target Tabungan: <?= htmlspecialchars($nama_target) ?></h6>
                            </div>
                            <div class="progress mb-2" style="height: 8px; border-radius: 10px; background: var(--app-border);">
                                <div class="progress-bar" role="progressbar" style="width: <?= $goal_width ?>%; background-color: <?= $g_color ?>; border-radius: 10px;" aria-valuenow="<?= $goal_width ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <small class="d-block mb-3" style="color: var(--app-text-muted); font-size: 12px;">
                                Saldo <strong><?= format_rupiah(max(0, $saldo_akhir)) ?></strong> dari target <strong><?= format_rupiah($target_nominal) ?></strong>
                            </small>
                        </div>
                        <form action="dashboard.php" method="POST" class="d-flex align-items-center gap-2 pt-2" style="border-top: 1px solid var(--app-border);">
                            <?= csrf_field() ?>
                            <input type="text" name="nama_target" class="form-control form-control-sm" style="max-width: 140px; border-radius: 12px; background: var(--app-input-bg); border-color: var(--app-input-border); color: var(--app-text-primary); font-size: 12.5px;" value="<?= htmlspecialchars($nama_target) ?>" placeholder="Nama target" required aria-label="Nama Target">
                            <div class="input-group input-group-sm flex-grow-1">
                                <span class="input-group-text" style="border-radius: 12px 0 0 12px; background: var(--app-input-bg); border-color: var(--app-input-border); color: var(--app-text-muted); font-size: 12px;">Rp</span>
                                <input type="number" name="target_nominal" class="form-control" style="border-radius: 0 12px 12px 0; background: var(--app-input-bg); border-color: var(--app-input-border); color: var(--app-text-primary); font-size: 12.5px;" min="1" step="any" value="<?= (int)$target_nominal ?>" data-rupiah-preview="deskGoalPreview" required aria-label="Nominal Target">
                            </div>
                            <button type="submit" name="simpan_goal" class="btn btn-ios-secondary btn-sm px-3 py-1 d-flex align-items-center gap-1" style="white-space: nowrap;">
                                <i class="bi bi-bookmark-check"></i> <span>Simpan</span>
                            </button>
                        </form>
                        <small id="deskGoalPreview" class="d-block mt-1" style="color: var(--app-text-muted); font-size: 11px;"></small>
                    </div>
                </div>
            </div>

            <?php
            $delta_minggu = $keluar_minggu_ini - $keluar_minggu_lalu;
            $persen_minggu = $keluar_minggu_lalu > 0 ? round((abs($delta_minggu) / $keluar_minggu_lalu) * 100) : ($keluar_minggu_ini > 0 ? 100 : 0);
            $is_hemat = ($delta_minggu <= 0);
            ?>
            <div class="row g-3 mb-4">
                <div class="col-12 col-lg-5">
                    <div class="ios-section-card p-3 p-md-4 h-100 mb-0">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="fw-bold mb-0"><i class="bi bi-calendar-week me-1"></i> Perbandingan Mingguan</h6>
                        </div>
                        <div class="row g-2 mt-1">
                            <div class="col-6">
                                <div class="p-3 rounded-3" style="background: var(--app-card-inner); border: 1px solid var(--app-border);">
                                    <small class="d-block" style="color: var(--app-text-muted); font-size: 11px;">7 Hari Terakhir</small>
                                    <strong style="font-size: 15px; color: var(--app-text-primary);"><?= format_rupiah($keluar_minggu_ini) ?></strong>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded-3" style="background: var(--app-card-inner); border: 1px solid var(--app-border);">
                                    <small class="d-block" style="color: var(--app-text-muted); font-size: 11px;">Minggu Sebelumnya</small>
                                    <strong style="font-size: 15px; color: var(--app-text-secondary);"><?= format_rupiah($keluar_minggu_lalu) ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-7">
                    <div class="ios-section-card p-3 p-md-4 h-100 mb-0">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="fw-bold mb-0"><i class="bi bi-calendar-check me-1"></i> Tagihan Rutin Bulan Ini</h6>
                            <button type="button" class="btn btn-sm btn-ios-secondary py-1 px-2" style="font-size: 11.5px;" data-bs-toggle="collapse" data-bs-target="#deskFormTagihan">+ Tambah Tagihan</button>
                        </div>
                        <div class="collapse mb-2" id="deskFormTagihan">
                            <form action="dashboard.php" method="POST" class="p-2 rounded-3" style="background: var(--app-card-inner); border: 1px solid var(--app-border);">
                                <?= csrf_field() ?>
                                <input type="hidden" name="tambah_tagihan" value="1">
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <input type="text" name="nama_tagihan" class="form-control form-control-sm" style="background: var(--app-input-bg); border-color: var(--app-input-border); color: var(--app-text-primary);" placeholder="Nama (mis: Uang Kos)" required>
                                    </div>
                                    <div class="col-md-3">
                                        <input type="number" name="nominal_tagihan" class="form-control form-control-sm" style="background: var(--app-input-bg); border-color: var(--app-input-border); color: var(--app-text-primary);" placeholder="Nominal" min="1" step="any" required>
                                    </div>
                                    <div class="col-md-3">
                                        <select name="id_kategori_tagihan" class="form-select form-select-sm" style="background: var(--app-input-bg); border-color: var(--app-input-border); color: var(--app-text-primary);" required>
                                            <?php foreach ($kategori_list as $k): if ($k['jenis'] === 'Pengeluaran'): ?>
                                                <option value="<?= $k['id_kategori'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
                                            <?php endif; endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="submit" class="btn btn-ios-primary btn-sm w-100">Simpan</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <?php if (empty($daftar_tagihan)): ?>
                            <small style="color: var(--app-text-muted); font-size: 12px;">Belum ada pengingat tagihan rutin. Klik <strong>+ Tambah Tagihan</strong> untuk kos, WiFi, atau listrik.</small>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($daftar_tagihan as $tg):
                                    $lunas = isset($tagihan_lunas_map[strtolower(trim($tg['nama_tagihan']))]);
                                ?>
                                <div class="d-flex align-items-center justify-content-between gap-2 p-2 px-3 rounded-3" style="background: var(--app-card-inner); border: 1px solid var(--app-border);">
                                    <div class="min-w-0 flex-grow-1">
                                        <span class="fw-semibold" style="font-size: 13px; color: var(--app-text-primary);"><?= htmlspecialchars($tg['nama_tagihan']) ?></span>
                                        <small class="ms-2" style="color: var(--app-text-muted); font-size: 11.5px;"><?= format_rupiah($tg['nominal']) ?> • <?= htmlspecialchars($tg['nama_kategori'] ?? '') ?></small>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                        <?php if ($lunas): ?>
                                            <span class="badge bg-success bg-opacity-25 text-success px-2 py-1" style="font-size: 11px;">Lunas Bulan Ini</span>
                                        <?php else: ?>
                                            <form action="dashboard.php" method="POST" class="m-0">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="bayar_tagihan" value="1">
                                                <input type="hidden" name="id_tagihan" value="<?= $tg['id_tagihan'] ?>">
                                                <button type="submit" class="btn btn-ios-primary btn-sm py-1 px-2" style="font-size: 11px;">Catat 1x Klik</button>
                                            </form>
                                        <?php endif; ?>
                                        <form action="dashboard.php" method="POST" class="m-0" onsubmit="return confirm('Hapus pengingat ini?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="hapus_tagihan" value="1">
                                            <input type="hidden" name="id_tagihan" value="<?= $tg['id_tagihan'] ?>">
                                            <button type="submit" class="btn btn-sm text-secondary p-1"><i class="bi bi-x-lg"></i></button>
                                        </form>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php
            $hari_berjalan = max(1, (int)date('j'));
            $sisa_hari_bln = max(1, (int)date('t') - (int)date('j') + 1);
            $rata_keluar_harian = $total_keluar / $hari_berjalan;
            $sisa_budget = max(0, $limit_bulanan - $total_keluar);
            $batas_aman_harian = $sisa_budget / $sisa_hari_bln;

            $max_keluar_nominal = 0.0;
            $max_keluar_judul   = 'Belum ada pengeluaran';
            foreach ($daftar_transaksi as $t_item) {
                if (($t_item['jenis'] ?? '') === 'Pengeluaran' && (float)$t_item['jumlah'] > $max_keluar_nominal) {
                    $max_keluar_nominal = (float)$t_item['jumlah'];
                    $max_keluar_judul   = $t_item['judul'];
                }
            }
            ?>
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-4">
                    <div class="ios-kpi-card h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="small fw-bold text-uppercase" style="color: var(--app-text-muted); font-size: 11px; letter-spacing: 0.6px;">
                                    Rata-rata Keluar / Hari
                                </span>
                                <div class="ios-kpi-pill">
                                    <i class="bi bi-calendar-day"></i>
                                </div>
                            </div>
                            <h4 class="fw-bold mb-1" style="color: var(--app-text-primary); letter-spacing: -0.5px;"><?= format_rupiah($rata_keluar_harian) ?></h4>
                        </div>
                        <small style="color: var(--app-text-muted); font-size: 11px;">Berdasarkan <?= $hari_berjalan ?> hari berjalan</small>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="ios-kpi-card h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="small fw-bold text-uppercase" style="color: var(--app-text-muted); font-size: 11px; letter-spacing: 0.6px;">
                                    Pengeluaran Terbesar
                                </span>
                                <div class="ios-kpi-pill">
                                    <i class="bi bi-receipt"></i>
                                </div>
                            </div>
                            <h4 class="fw-bold mb-1" style="color: var(--app-text-primary); letter-spacing: -0.5px;"><?= format_rupiah($max_keluar_nominal) ?></h4>
                        </div>
                        <small class="d-block text-truncate" style="color: var(--app-text-muted); font-size: 11px;"><?= htmlspecialchars($max_keluar_judul) ?></small>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="ios-kpi-card h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="small fw-bold text-uppercase" style="color: var(--app-text-muted); font-size: 11px; letter-spacing: 0.6px;">
                                    Saran Aman / Hari
                                </span>
                                <div class="ios-kpi-pill">
                                    <i class="bi bi-shield-check"></i>
                                </div>
                            </div>
                            <h4 class="fw-bold mb-1" style="color: var(--app-text-primary); letter-spacing: -0.5px;"><?= format_rupiah($batas_aman_harian) ?></h4>
                        </div>
                        <small style="color: var(--app-text-muted); font-size: 11px;">Untuk <?= $sisa_hari_bln ?> hari tersisa bulan ini</small>
                    </div>
                </div>
            </div>

            
            <div class="row g-4 mb-4">

                
                <div class="col-12 col-lg-8">
                    <div class="ios-section-card h-100 mb-0">
                        <div class="ios-card-header">
                            <div>
                                <h6 class="fw-bold mb-0">Tren Arus Kas (Pemasukan vs Pengeluaran)</h6>
                                <small style="color: var(--app-text-muted); font-size: 11.5px;">Visualisasi Data Riil Database MySQL</small>
                            </div>
                            <span class="badge px-2 py-1 fw-semibold" style="background-color: var(--app-card-inner); color: var(--app-text-secondary); border: 1px solid var(--app-border); font-size: 11px;">Arus Kas</span>
                        </div>
                        <div class="p-4" style="height: 310px; position: relative;">
                            <canvas id="chartCashflowIos"></canvas>
                        </div>
                    </div>
                </div>

                
                <div class="col-12 col-lg-4">
                    <div class="ios-section-card h-100 mb-0">
                        <div class="ios-card-header">
                            <div>
                                <h6 class="fw-bold mb-0">Proporsi Pengeluaran</h6>
                                <small style="color: var(--app-text-muted); font-size: 11.5px;">Kategori Pengeluaran Terbesar</small>
                            </div>
                            <span class="badge px-2 py-1 fw-semibold" style="background-color: var(--app-card-inner); color: var(--app-text-secondary); border: 1px solid var(--app-border); font-size: 11px;">Kategori</span>
                        </div>
                        <div class="p-3" style="height: 240px; position: relative;">
                            <canvas id="chartCategoryIos"></canvas>
                        </div>
                        <div class="px-3 pb-3 pt-1 text-center small text-secondary" style="font-size: 11px;">
                            <?php if (!empty($donut_labels)): ?>
                                <?php 
                                $palette = ['#E11D48', '#EF4444', '#F43F5E', '#B91C1C', '#64748B'];
                                foreach (array_slice($donut_labels, 0, 4) as $idx => $lbl): 
                                    $col = $palette[$idx % count($palette)];
                                ?>
                                    <span class="me-2 d-inline-block">
                                        <i class="bi bi-circle-fill" style="color: <?= $col ?>;"></i> <?= htmlspecialchars($lbl) ?>
                                    </span>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>

            
            <div id="transaksiSection" class="ios-section-card mb-4">
                <div class="ios-card-header flex-wrap gap-2">
                    <div>
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-receipt me-1"></i> Data Riwayat Transaksi Kas
                        </h6>
                        <small style="color: var(--app-text-muted); font-size: 11.5px;">Daftar pemasukan dan pengeluaran mahasiswa</small>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <input type="text" id="searchAdminTrx" class="form-control form-control-sm" style="width: 185px; border-radius: 12px; background: var(--app-input-bg); border-color: var(--app-input-border); color: var(--app-text-primary);" placeholder="Cari judul / kategori..." oninput="filterAdminTrx()" aria-label="Cari transaksi">
                        <select id="filterJenisTrx" class="form-select form-select-sm" style="width: 135px; border-radius: 12px; background: var(--app-input-bg); border-color: var(--app-input-border); color: var(--app-text-primary);" onchange="filterAdminTrx(); filterByDateRange();" aria-label="Filter jenis transaksi">
                            <option value="Semua">Semua Jenis</option>
                            <option value="Pemasukan">Pemasukan</option>
                            <option value="Pengeluaran">Pengeluaran</option>
                        </select>
                        <input type="date" id="filterTglDari" class="form-control form-control-sm" style="width: 130px; border-radius: 12px; background: var(--app-input-bg); border-color: var(--app-input-border); color: var(--app-text-primary);" onchange="filterByDateRange()" title="Dari Tanggal" aria-label="Dari Tanggal">
                        <input type="date" id="filterTglSampai" class="form-control form-control-sm" style="width: 130px; border-radius: 12px; background: var(--app-input-bg); border-color: var(--app-input-border); color: var(--app-text-primary);" onchange="filterByDateRange()" title="Sampai Tanggal" aria-label="Sampai Tanggal">
                        <button type="button" id="btnResetDateFilter" class="btn btn-ios-secondary btn-sm py-1 px-2 d-none" onclick="document.getElementById('filterTglDari').value=''; document.getElementById('filterTglSampai').value=''; filterByDateRange();" title="Reset Tanggal">&times;</button>
                        <button type="button" id="btnBulkDelete" class="btn btn-outline-danger btn-sm py-1 px-3 d-none align-items-center gap-1" onclick="submitBulkDelete()">
                            <i class="bi bi-trash3"></i> Hapus Terpilih (<span id="bulkCount">0</span>)
                        </button>
                        <button type="button" id="btnTableDensity" onclick="toggleTableDensity()" class="btn btn-ios-secondary btn-sm py-1 px-2.5 d-flex align-items-center gap-1" title="Ubah Kepadatan Tabel">
                            <i class="bi bi-arrows-collapse"></i> <span class="d-none d-sm-inline">Kompak</span>
                        </button>
                        <a href="<?= base_url('export_json.php') ?>" class="btn btn-ios-secondary btn-sm py-1 px-3 d-flex align-items-center gap-1" title="Unduh cadangan data JSON">
                            <i class="bi bi-filetype-json"></i> <span class="d-none d-sm-inline">Backup JSON</span>
                        </a>
                        <button type="button" class="btn btn-ios-primary btn-sm py-1 px-3 d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalTambah">
                            <i class="bi bi-plus-lg"></i> <span>Catat Baru</span>
                        </button>
                    </div>
                </div>

                <form id="bulkDeleteForm" action="dashboard.php" method="POST" class="d-none">
                    <?= csrf_field() ?>
                    <input type="hidden" name="hapus_massal" value="1">
                    <div id="bulkDeleteInputs"></div>
                </form>
                <div class="table-responsive">
                    <table class="table table-ios align-middle" id="tableAdminTrx">
                        <thead>
                            <tr>
                                <th style="width: 3%;" class="text-center"><input type="checkbox" class="form-check-input" id="selectAllTrx" onchange="toggleAllBulkTrx(this)" aria-label="Pilih semua"></th>
                                <th style="width: 5%;" class="text-center">No</th>
                                <th style="width: 14%; cursor: pointer;" onclick="sortTrxTable(2, false)" title="Urutkan Tanggal">Tanggal <i class="bi bi-arrow-down-up opacity-50" style="font-size:10px;"></i></th>
                                <th style="width: 21%; cursor: pointer;" onclick="sortTrxTable(3, false)" title="Urutkan Kategori">Kategori <i class="bi bi-arrow-down-up opacity-50" style="font-size:10px;"></i></th>
                                <th style="width: 30%; cursor: pointer;" onclick="sortTrxTable(4, false)" title="Urutkan Keterangan">Keterangan & Catatan <i class="bi bi-arrow-down-up opacity-50" style="font-size:10px;"></i></th>
                                <th style="width: 10%;" class="text-center">Jenis</th>
                                <th style="width: 12%; cursor: pointer;" class="text-end" onclick="sortTrxTable(6, true)" title="Urutkan Nominal">Nominal <i class="bi bi-arrow-down-up opacity-50" style="font-size:10px;"></i></th>
                                <th style="width: 7%;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($daftar_transaksi)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4" style="color: var(--app-text-muted); font-size: 13px;">
                                    <i class="bi bi-inbox d-block mb-1" style="font-size: 24px; opacity: 0.5;"></i>
                                    Belum ada transaksi kas yang dicatat. Klik tombol <strong>Catat Baru</strong> di atas untuk menambah transaksi manual.
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php $no = 1; foreach ($daftar_transaksi as $row): 
                                $is_masuk = ($row['jenis'] === 'Pemasukan');
                            ?>
                            <tr class="admin-trx-row" data-tanggal="<?= htmlspecialchars($row['tanggal']) ?>" data-jenis="<?= htmlspecialchars($row['jenis']) ?>" data-search="<?= strtolower(htmlspecialchars($row['judul'] . ' ' . $row['nama_kategori'] . ' ' . $row['catatan'])) ?>">
                                <td class="text-center"><input type="checkbox" class="form-check-input trx-bulk-cb" value="<?= (int)$row['id_transaksi'] ?>" onchange="syncBulkDeleteBtn()" aria-label="Pilih transaksi"></td>
                                <td class="text-center" style="color: var(--app-text-muted);"><?= $no++ ?></td>
                                <td>
                                    <span class="table-date-text"><?= tgl_indo($row['tanggal']) ?></span>
                                </td>
                                <td>
                                    <span class="badge-kategori-pill">
                                        <i class="bi <?= htmlspecialchars($row['icon']) ?>"></i>
                                        <?= htmlspecialchars($row['nama_kategori']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="table-title-text"><?= htmlspecialchars($row['judul']) ?></span>
                                    <?php if (!empty($row['catatan'])): ?>
                                        <small class="d-block mt-1" style="color: var(--app-text-muted); font-size: 11.5px;"><?= htmlspecialchars($row['catatan']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= $is_masuk ? 'bg-success' : 'bg-danger' ?> bg-opacity-20 <?= $is_masuk ? 'text-success' : 'text-danger' ?> px-2 py-1" style="font-size: 11px; border-radius: 8px;">
                                        <?= $row['jenis'] ?>
                                    </span>
                                </td>
                                <td class="text-end fw-bold <?= $is_masuk ? 'text-success' : 'text-danger' ?>">
                                    <?= ($is_masuk ? '+' : '-') ?> <?= format_rupiah($row['jumlah']) ?>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-1">
                                        <button type="button" class="btn btn-ios-secondary btn-sm p-1 px-2" onclick='duplicateTrx(<?= json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)' title="Duplikat Transaksi">
                                            <i class="bi bi-copy"></i>
                                        </button>
                                        <button type="button" class="btn btn-ios-secondary btn-sm p-1 px-2" onclick='openEditModal(<?= json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)' title="Sunting Data">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <a href="<?= base_url('dashboard.php?hapus_trx=' . $row['id_transaksi']) ?>" class="btn btn-outline-danger btn-sm p-1 px-2 rounded-3" onclick="return confirm('Hapus transaksi ini?');" title="Hapus">
                                            <i class="bi bi-trash3"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            
            <div id="kategoriSection" class="ios-section-card mb-4">
                <div class="ios-card-header">
                    <div>
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-tags me-1"></i> Master Kategori Transaksi
                        </h6>
                        <small style="color: var(--app-text-muted); font-size: 11.5px;">Relasi Foreign Key dengan Data Transaksi Kas</small>
                    </div>

                    <button type="button" class="btn btn-ios-primary btn-sm py-1 px-3 d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalTambahKat">
                        <i class="bi bi-plus-lg"></i> <span>Kategori Baru</span>
                    </button>
                </div>

                <div class="p-3">
                    <div class="row g-3 row-cols-1 row-cols-md-2 row-cols-xl-4">
                        <?php foreach ($kategori_list as $kat): 
                            $is_in = ($kat['jenis'] === 'Pemasukan');
                            $kid = (int)$kat['id_kategori'];
                            $k_spent = $kat_spent_map[$kid] ?? 0.0;
                            $k_limit = $kat_budget_map[$kid] ?? 0.0;
                            $k_pct = $k_limit > 0 ? min(100, round(($k_spent / $k_limit) * 100)) : 0;
                            $k_bar_col = $k_pct >= 100 ? 'var(--ios-red)' : ($k_pct >= 80 ? 'var(--ios-orange)' : 'var(--ios-green)');
                        ?>
                        <div class="col">
                            <div class="p-3 rounded-4 h-100 d-flex flex-column justify-content-between" style="background-color: var(--app-card-inner); border: 1px solid var(--app-border);">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <div class="ios-kpi-pill flex-shrink-0">
                                            <i class="bi <?= htmlspecialchars($kat['icon']) ?>" style="font-size: 16px;"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="fw-bold small text-truncate" style="color: var(--app-text-primary);"><?= htmlspecialchars($kat['nama_kategori']) ?></div>
                                            <small class="d-block" style="color: var(--app-text-muted); font-size: 11px;">
                                                <?= $kat['jenis'] ?> • <?= $kat['total_trx'] ?> data
                                            </small>
                                        </div>
                                    </div>
                                    <a href="<?= base_url('dashboard.php?hapus_kat=' . $kat['id_kategori']) ?>" 
                                       class="btn btn-outline-danger btn-sm p-1 px-2 rounded-3 flex-shrink-0"
                                       onclick="return confirm('Hapus kategori <?= htmlspecialchars($kat['nama_kategori']) ?>?');"
                                       title="Hapus Kategori">
                                        <i class="bi bi-trash3"></i>
                                    </a>
                                </div>
                                <?php if (!$is_in): ?>
                                <div class="mt-2 pt-2" style="border-top: 1px dashed var(--app-border);">
                                    <?php if ($k_limit > 0): ?>
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <small style="color: var(--app-text-muted); font-size: 10.5px;"><?= format_rupiah($k_spent) ?> / <?= format_rupiah($k_limit) ?></small>
                                        <small class="fw-bold" style="font-size: 10.5px; color: <?= $k_bar_col ?>;"><?= $k_pct ?>%</small>
                                    </div>
                                    <div class="progress mb-2" style="height: 5px; background: var(--app-border); border-radius: 99px;">
                                        <div class="progress-bar" style="width: <?= $k_pct ?>%; background: <?= $k_bar_col ?>; border-radius: 99px;"></div>
                                    </div>
                                    <?php endif; ?>
                                    <form action="dashboard.php" method="POST" class="d-flex gap-1 align-items-center">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="simpan_budget_kategori" value="1">
                                        <input type="hidden" name="id_kategori_budget" value="<?= $kid ?>">
                                        <input type="number" name="limit_kategori" class="form-control form-control-sm" style="background: var(--app-input-bg); border-color: var(--app-input-border); color: var(--app-text-primary); font-size: 11px;" min="0" step="any" value="<?= $k_limit > 0 ? (int)$k_limit : '' ?>" placeholder="Batas/bln">
                                        <button type="submit" class="btn btn-ios-secondary btn-sm px-2 py-1" style="font-size: 10.5px; white-space: nowrap;">Set</button>
                                    </form>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            
            <div id="laporanSection" class="ios-section-card mb-4">
                <div class="ios-card-header">
                    <div>
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-file-earmark-text me-1"></i> Rekapitulasi Laporan Keuangan Kas
                        </h6>
                        <small style="color: var(--app-text-muted); font-size: 11.5px;">Ringkasan agregasi arus kas, beban kategori, & ekspor dokumen resmi</small>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <select id="deskExportPeriode" class="form-select form-select-sm" style="width: auto; border-radius: 10px; background: var(--app-input-bg); border-color: var(--app-input-border); color: var(--app-text-primary); font-size: 12px;" onchange="document.getElementById('deskExportExcelLink').href='<?= base_url('export_excel.php') ?>?periode=' + this.value;">
                            <option value="semua">Semua Periode</option>
                            <option value="bulan_ini">Bulan Ini</option>
                            <option value="bulan_lalu">Bulan Lalu</option>
                            <option value="7_hari">7 Hari Terakhir</option>
                        </select>
                        <a id="deskExportExcelLink" href="<?= base_url('export_excel.php') ?>" class="btn btn-ios-secondary btn-sm py-1 px-3 d-flex align-items-center gap-1">
                            <i class="bi bi-file-earmark-excel text-success"></i> Unduh Excel (.xls)
                        </a>
                        <a href="<?= base_url('export_csv.php') ?>" class="btn btn-ios-secondary btn-sm py-1 px-3 d-flex align-items-center gap-1" title="Unduh CSV untuk Google Sheets">
                            <i class="bi bi-filetype-csv"></i> CSV
                        </a>
                        <button type="button" onclick="copyDeskWaSummary(this)" class="btn btn-ios-secondary btn-sm py-1 px-3 d-flex align-items-center gap-1">
                            <i class="bi bi-whatsapp"></i> Salin WA
                        </button>
                        <button onclick="window.print()" class="btn btn-ios-secondary btn-sm py-1 px-3 d-flex align-items-center gap-1">
                            <i class="bi bi-printer"></i> Cetak Dokumen
                        </button>
                    </div>
                </div>

                <div class="p-4">
                    <div class="p-3 rounded-4 mb-4" style="background: var(--app-card-inner); border: 1px solid var(--app-border);">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold small" style="color: var(--app-text-primary);"><i class="bi bi-bar-chart-line me-1"></i> Kilas Balik Bulan Ini (<?= date('M Y') ?>)</span>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge px-2 py-1" style="font-size: 11px; background: var(--app-card-inner); color: var(--app-text-secondary); border: 1px solid var(--app-border);">Rasio Tabungan: <?= $recap_rasio ?>%</span>
                                <button type="button" class="btn btn-sm btn-ios-secondary py-0 px-2" style="font-size: 11px;" onclick="DompetKuSmart.downloadRecapPng({ bulan: '<?= date('M Y') ?>', nama: '<?= htmlspecialchars(addslashes($_SESSION['nama_lengkap'] ?? 'Mahasiswa')) ?>', masuk: '<?= format_rupiah($recap_masuk) ?>', keluar: '<?= format_rupiah($recap_keluar) ?>', rasio: <?= $recap_rasio ?>, topKat: '<?= htmlspecialchars(addslashes($recap_top_kat)) ?>', streak: <?= $streak_hari ?> })">
                                    <i class="bi bi-image me-1"></i>Simpan PNG
                                </button>
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <small class="d-block" style="color: var(--app-text-muted); font-size: 11px;">Pemasukan Bulan Ini</small>
                                <strong style="font-size: 14px; color: var(--app-text-primary);"><?= format_rupiah($recap_masuk) ?></strong>
                            </div>
                            <div class="col-md-4">
                                <small class="d-block" style="color: var(--app-text-muted); font-size: 11px;">Pengeluaran Bulan Ini</small>
                                <strong style="font-size: 14px; color: var(--app-text-primary);"><?= format_rupiah($recap_keluar) ?></strong>
                            </div>
                            <div class="col-md-4">
                                <small class="d-block" style="color: var(--app-text-muted); font-size: 11px;">Pos Pengeluaran Terbesar</small>
                                <strong style="font-size: 14px; color: var(--app-text-primary);"><?= htmlspecialchars($recap_top_kat) ?></strong>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row g-3 mb-4">
                        <div class="col-6 col-md">
                            <div class="p-3 rounded-3" style="background-color: var(--app-card-inner); border: 1px solid var(--app-border);">
                                <small class="text-uppercase fw-bold d-block mb-1" style="color: var(--app-text-muted); font-size: 10px; letter-spacing: 0.5px;">Total Pemasukan</small>
                                <span class="fw-bold" style="color: var(--app-text-primary); font-size: 15px;">+ <?= format_rupiah($total_masuk) ?></span>
                            </div>
                        </div>
                        <div class="col-6 col-md">
                            <div class="p-3 rounded-3" style="background-color: var(--app-card-inner); border: 1px solid var(--app-border);">
                                <small class="text-uppercase fw-bold d-block mb-1" style="color: var(--app-text-muted); font-size: 10px; letter-spacing: 0.5px;">Total Pengeluaran</small>
                                <span class="fw-bold" style="color: var(--app-text-primary); font-size: 15px;">- <?= format_rupiah($total_keluar) ?></span>
                            </div>
                        </div>
                        <div class="col-6 col-md">
                            <div class="p-3 rounded-3" style="background-color: var(--app-card-inner); border: 1px solid var(--app-border);">
                                <small class="text-uppercase fw-bold d-block mb-1" style="color: var(--app-text-muted); font-size: 10px; letter-spacing: 0.5px;">Surplus Kas Riil</small>
                                <span class="fw-bold" style="color: var(--app-text-primary); font-size: 15px;"><?= format_rupiah($saldo_akhir) ?></span>
                            </div>
                        </div>
                        <div class="col-6 col-md">
                            <div class="p-3 rounded-3" style="background-color: var(--app-card-inner); border: 1px solid var(--app-border);">
                                <small class="text-uppercase fw-bold d-block mb-1" style="color: var(--app-text-muted); font-size: 10px; letter-spacing: 0.5px;">Rasio Tabungan</small>
                                <span class="fw-bold" style="color: var(--app-text-primary); font-size: 15px;"><?= $rasio_simpan ?>% Terjaga</span>
                            </div>
                        </div>
                        <div class="col-12 col-md">
                            <div class="p-3 rounded-3" style="background-color: var(--app-card-inner); border: 1px solid var(--app-border);">
                                <small class="text-uppercase fw-bold d-block mb-1" style="color: var(--app-text-muted); font-size: 10px; letter-spacing: 0.5px;">Status Likuiditas</small>
                                <span class="fw-bold" style="color: var(--app-text-primary); font-size: 15px;">Kas Bersih Aman</span>
                            </div>
                        </div>
                    </div>

                    
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="fw-bold small text-uppercase" style="color: var(--app-text-secondary); letter-spacing: 0.5px;">
                            Distribusi Pengeluaran Berdasarkan Kategori
                        </span>
                        <span class="small" style="color: var(--app-text-muted); font-size: 12px;">
                            Total Beban Kas: <strong><?= format_rupiah($total_keluar) ?></strong>
                        </span>
                    </div>

                    <div class="table-responsive rounded-3 border" style="border-color: var(--app-border) !important;">
                        <table class="table table-ios align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 6%;" class="text-center">No</th>
                                    <th style="width: 28%;">Kategori Pengeluaran</th>
                                    <th style="width: 18%;" class="text-center">Frekuensi Transaksi</th>
                                    <th style="width: 22%;" class="text-end">Total Akumulasi</th>
                                    <th style="width: 26%;">Porsi Beban Finansial</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                if (empty($kat_expenses)): 
                                ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4" style="color: var(--app-text-muted);">
                                            Belum ada data transaksi pengeluaran untuk direkap.
                                        </td>
                                    </tr>
                                <?php 
                                else:
                                    $no_rekap = 1; 
                                    foreach ($kat_expenses as $rekap): 
                                        $nominal = (float)$rekap['total'];
                                        $persen  = ($total_keluar > 0) ? round(($nominal / $total_keluar) * 100, 1) : 0;
                                ?>
                                <tr>
                                    <td class="text-center" style="color: var(--app-text-muted);"><?= $no_rekap++ ?></td>
                                    <td>
                                        <span class="badge-kategori-pill">
                                            <i class="bi <?= htmlspecialchars($rekap['icon'] ?? 'bi-tag') ?>"></i>
                                            <?= htmlspecialchars($rekap['nama_kategori']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge px-2 py-1" style="background: var(--app-card-inner, rgba(148,163,184,0.12)); color: var(--app-text-secondary); border-radius: 6px; font-size: 11.5px;">
                                            <?= (int)$rekap['total_trx'] ?> kali mutasi
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold" style="color: var(--app-text-primary);">
                                        <?= format_rupiah($nominal) ?>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 6px; background-color: var(--app-card-inner); border-radius: 10px;">
                                                <div class="progress-bar" style="width: <?= min(100, $persen) ?>%; background-color: var(--ios-slate); border-radius: 10px;"></div>
                                            </div>
                                            <span class="small fw-semibold" style="color: var(--app-text-muted); min-width: 42px; font-size: 11px;">
                                                <?= $persen ?>%
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                                <?php 
                                    endforeach; 
                                endif;
                                ?>
                            </tbody>
                        </table>
                    </div>

                    <?php
                    $cal_ym = date('Y-m');
                    $cal_days = (int)date('t');
                    $cal_first_dow = (int)date('N', strtotime($cal_ym . '-01'));
                    $cal_map = [];
                    foreach ($daftar_transaksi as $tr) {
                        if (strpos($tr['tanggal'], $cal_ym) === 0) {
                            $d = (int)substr($tr['tanggal'], 8, 2);
                            if (!isset($cal_map[$d])) $cal_map[$d] = ['in' => 0, 'out' => 0];
                            if ($tr['jenis'] === 'Pemasukan') $cal_map[$d]['in'] += (float)$tr['jumlah'];
                            else $cal_map[$d]['out'] += (float)$tr['jumlah'];
                        }
                    }
                    $today_day = (int)date('j');
                    ?>
                    <div class="mt-4 pt-3" style="border-top: 1px solid var(--app-border);">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold mb-0"><i class="bi bi-calendar3 me-1"></i> Kalender Arus Kas (<?= date('M Y') ?>)</h6>
                            <small style="color: var(--app-text-muted); font-size: 11px;">Ringkasan harian</small>
                        </div>
                        <div style="display: grid; grid-template-columns: repeat(7, 1fr); gap: 6px; text-align: center; font-size: 11px;">
                            <?php foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dn): ?>
                                <div class="fw-bold py-1" style="color: var(--app-text-muted);"><?= $dn ?></div>
                            <?php endforeach; ?>
                            <?php for ($e = 1; $e < $cal_first_dow; $e++): ?>
                                <div></div>
                            <?php endfor; ?>
                            <?php for ($d = 1; $d <= $cal_days; $d++):
                                $has_in = ($cal_map[$d]['in'] ?? 0) > 0;
                                $has_out = ($cal_map[$d]['out'] ?? 0) > 0;
                                $is_today = ($d === $today_day);
                            ?>
                                <div class="p-2 rounded-3" style="background: var(--app-card-inner); border: 1px solid <?= $is_today ? 'var(--app-text-primary)' : 'var(--app-border)' ?>; min-height: 48px;">
                                    <div class="fw-bold" style="color: var(--app-text-primary);"><?= $d ?></div>
                                    <?php if ($has_in): ?><div style="font-size: 9px; color: var(--app-text-secondary);">+<?= number_format($cal_map[$d]['in']/1000, 0) ?>k</div><?php endif; ?>
                                    <?php if ($has_out): ?><div style="font-size: 9px; color: var(--app-text-muted);">-<?= number_format($cal_map[$d]['out']/1000, 0) ?>k</div><?php endif; ?>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>

<div class="modal fade" id="modalTambah" tabindex="-1" aria-labelledby="modalTambahLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-ios-content p-3">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="modalTambahLabel" style="color: var(--app-text-primary);">
                    Catat Transaksi Baru
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            
            <form action="dashboard.php" method="POST" id="formCatatTransaksi">
    <?= csrf_field() ?>
                <div class="modal-body py-3">

                    <div class="mb-3 text-center">
                        <label class="form-label small fw-bold d-block mb-1" style="color: var(--app-text-secondary);">Jenis Transaksi</label>
                        <div class="ios-segmented-control-slider-wrap" id="modalDeskJenisWrap">
                            <div class="ios-segmented-slider" id="modalDeskJenisSlider"></div>
                            <button type="button" class="ios-segmented-tab-btn active type-expense" id="btnModalDeskPengeluaran" onclick="selectDeskModalJenis('Pengeluaran')">
                                <i class="bi bi-arrow-up-right me-1"></i> Pengeluaran
                            </button>
                            <button type="button" class="ios-segmented-tab-btn" id="btnModalDeskPemasukan" onclick="selectDeskModalJenis('Pemasukan')">
                                <i class="bi bi-arrow-down-left me-1"></i> Pemasukan
                            </button>
                        </div>
                        <input type="hidden" name="jenis" id="hiddenDeskInputJenis" value="Pengeluaran">
                    </div>

                    <div class="mb-3">
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-ios-secondary flex-fill py-2 d-flex align-items-center justify-content-center gap-1" style="border-radius: 10px; font-size: 12px;" onclick="DompetKuSmart.startVoiceTransaction({ statusId: 'deskSmartStatus', setJenis: selectDeskModalJenis })">
                                <i class="bi bi-mic-fill text-primary"></i> Ngomong (Suara)
                            </button>
                            <label class="btn btn-sm btn-ios-secondary flex-fill py-2 d-flex align-items-center justify-content-center gap-1 mb-0 cursor-pointer" style="border-radius: 10px; font-size: 12px;">
                                <i class="bi bi-camera-fill text-success"></i> Scan Struk / Foto
                                <input type="file" accept="image/*" capture="environment" class="d-none" onchange="DompetKuSmart.scanReceiptImage(this, { statusId: 'deskSmartStatus', setJenis: selectDeskModalJenis })">
                            </label>
                        </div>
                        <div id="deskSmartStatus" style="display: none;"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold" style="color: var(--app-text-secondary);">Nominal (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="jumlah" id="inputJumlah" class="modal-ios-input" placeholder="Contoh: 25000" min="1" step="any" data-rupiah-preview="deskInputJumlahPreview" required>
                        <small id="deskInputJumlahPreview" class="d-block mt-1" style="color: var(--app-text-muted); font-size: 11px;"></small>
                        <div class="d-flex align-items-center justify-content-between gap-1 mt-2">
                            <div class="d-flex flex-wrap gap-1">
                                <button type="button" class="btn btn-sm btn-ios-secondary py-1 px-2" style="font-size: 11px; border-radius: 8px;" onclick="DompetKuSmart.addSmartAmount('inputJumlah', 10000)">+10k</button>
                                <button type="button" class="btn btn-sm btn-ios-secondary py-1 px-2" style="font-size: 11px; border-radius: 8px;" onclick="DompetKuSmart.addSmartAmount('inputJumlah', 20000)">+20k</button>
                                <button type="button" class="btn btn-sm btn-ios-secondary py-1 px-2" style="font-size: 11px; border-radius: 8px;" onclick="DompetKuSmart.addSmartAmount('inputJumlah', 50000)">+50k</button>
                                <button type="button" class="btn btn-sm btn-ios-secondary py-1 px-2" style="font-size: 11px; border-radius: 8px;" onclick="DompetKuSmart.addSmartAmount('inputJumlah', 100000)">+100k</button>
                            </div>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-sm btn-ios-secondary py-1 px-2" style="font-size: 11px; border-radius: 8px;" data-bs-toggle="collapse" data-bs-target="#deskSplitBox">Patungan</button>
                                <button type="button" class="btn btn-sm btn-ios-secondary py-1 px-2 text-danger flex-shrink-0" style="font-size: 11px; border-radius: 8px;" onclick="DompetKuSmart.clearSmartAmount('inputJumlah')">Reset</button>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-1 mt-2">
                            <button type="button" class="btn btn-sm btn-ios-secondary py-0 px-2" style="font-size: 10.5px; border-radius: 999px;" onclick="applyDeskPreset('Kopi', 18000)">Kopi 18rb</button>
                            <button type="button" class="btn btn-sm btn-ios-secondary py-0 px-2" style="font-size: 10.5px; border-radius: 999px;" onclick="applyDeskPreset('Makan Siang', 20000)">Makan 20rb</button>
                            <button type="button" class="btn btn-sm btn-ios-secondary py-0 px-2" style="font-size: 10.5px; border-radius: 999px;" onclick="applyDeskPreset('Parkir', 2000)">Parkir 2rb</button>
                        </div>
                        <div class="collapse mt-2 p-2 rounded-3" id="deskSplitBox" style="background: var(--app-card-inner); border: 1px solid var(--app-border);">
                            <div class="d-flex gap-1 align-items-center">
                                <input type="number" id="deskSplitTotal" class="form-control form-control-sm" style="background: var(--app-input-bg); border-color: var(--app-input-border); color: var(--app-text-primary); font-size: 11.5px;" placeholder="Total Struk" min="1">
                                <input type="number" id="deskSplitPeople" class="form-control form-control-sm" style="width: 70px; background: var(--app-input-bg); border-color: var(--app-input-border); color: var(--app-text-primary); font-size: 11.5px;" value="2" min="2" placeholder="Org">
                                <button type="button" class="btn btn-ios-primary btn-sm px-2 py-1" style="font-size: 11px; white-space: nowrap;" onclick="DompetKuSmart.applySplitBill('deskSplitTotal','deskSplitPeople','inputJumlah','inputCatatan')">Bagi</button>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold d-flex justify-content-between align-items-center" style="color: var(--app-text-secondary);">
                            <span>Pilih Kategori Cepat <span class="text-danger">*</span></span>
                            <small class="fw-normal" style="color: var(--app-text-muted); font-size: 11px;">Klik langsung pilih</small>
                        </label>
                        <div class="d-flex flex-wrap gap-2" id="kategoriChipPicker">
                            <?php foreach ($kategori_list as $kat): ?>
                                <button type="button"
                                    class="btn btn-sm btn-ios-secondary py-1 px-2 d-inline-flex align-items-center gap-1"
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
                        <label class="form-label small fw-bold" style="color: var(--app-text-secondary);">Keterangan / Judul <span class="text-danger">*</span></label>
                        <input type="text" name="judul" id="inputJudul" class="modal-ios-input" placeholder="Contoh: Makan Siang / Kiriman Ortu" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold" style="color: var(--app-text-secondary);">Tanggal Transaksi <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" id="inputTanggal" class="modal-ios-input" value="<?= date('Y-m-d') ?>" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold" style="color: var(--app-text-secondary);">Catatan Tambahan (Opsional)</label>
                        <textarea name="catatan" id="inputCatatan" class="modal-ios-input" rows="2" placeholder="Detail catatan..."></textarea>
                    </div>

                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-ios-secondary w-100 mb-1" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah_transaksi" class="btn btn-ios-primary w-100">
                        Simpan Transaksi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEdit" tabindex="-1" aria-labelledby="modalEditLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-ios-content p-3">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="modalEditLabel" style="color: var(--app-text-primary);">
                    Sunting Data Transaksi
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            
            <form action="dashboard.php" method="POST" id="formEditTransaksi">
    <?= csrf_field() ?>
                <input type="hidden" name="id_transaksi" id="editIdTransaksi">
                
                <div class="modal-body py-3">
                    <div class="mb-3 text-center">
                        <label class="form-label small fw-bold d-block mb-1" style="color: var(--app-text-secondary);">Jenis Transaksi</label>
                        <div class="btn-group w-100 p-1 rounded-3" style="background-color: var(--app-card-inner); border: 1px solid var(--app-border);" role="group">
                            <input type="radio" class="btn-check" name="jenis" id="editRadioPengeluaran" value="Pengeluaran" onchange="filterEditKategoriDropdown('Pengeluaran')">
                            <label class="btn btn-outline-danger fw-bold border-0 rounded-3" for="editRadioPengeluaran">
                                <i class="bi bi-arrow-up-right me-1"></i> Pengeluaran
                            </label>

                            <input type="radio" class="btn-check" name="jenis" id="editRadioPemasukan" value="Pemasukan" onchange="filterEditKategoriDropdown('Pemasukan')">
                            <label class="btn btn-outline-success fw-bold border-0 rounded-3" for="editRadioPemasukan">
                                <i class="bi bi-arrow-down-left me-1"></i> Pemasukan
                            </label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold" style="color: var(--app-text-secondary);">Nominal (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="jumlah" id="editJumlah" class="modal-ios-input" min="100" step="100" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold" style="color: var(--app-text-secondary);">Kategori <span class="text-danger">*</span></label>
                        <select name="id_kategori" id="editSelectKategori" class="modal-ios-input" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($kategori_list as $kat): ?>
                                <option value="<?= $kat['id_kategori'] ?>" data-jenis="<?= $kat['jenis'] ?>">
                                    [<?= $kat['jenis'] ?>] <?= htmlspecialchars($kat['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold" style="color: var(--app-text-secondary);">Keterangan / Judul <span class="text-danger">*</span></label>
                        <input type="text" name="judul" id="editJudul" class="modal-ios-input" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold" style="color: var(--app-text-secondary);">Tanggal Transaksi <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" id="editTanggal" class="modal-ios-input" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold" style="color: var(--app-text-secondary);">Catatan Tambahan (Opsional)</label>
                        <textarea name="catatan" id="editCatatan" class="modal-ios-input" rows="2"></textarea>
                    </div>

                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-ios-secondary w-100 mb-1" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="update_transaksi" class="btn btn-ios-primary w-100">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTambahKat" tabindex="-1" aria-labelledby="modalTambahKatLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-ios-content p-3">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="modalTambahKatLabel" style="color: var(--app-text-primary);">
                    Tambah Kategori Baru
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="dashboard.php" method="POST">
    <?= csrf_field() ?>
                <div class="modal-body py-3">
                    <div class="mb-3 text-center">
                        <label class="form-label small fw-bold d-block mb-1" style="color: var(--app-text-secondary);">Jenis Kategori</label>
                        <div class="btn-group w-100 p-1 rounded-3" style="background-color: var(--app-card-inner); border: 1px solid var(--app-border);" role="group">
                            <input type="radio" class="btn-check" name="jenis" id="katPengeluaran" value="Pengeluaran" checked>
                            <label class="btn btn-outline-danger fw-bold border-0 rounded-3" for="katPengeluaran">Pengeluaran</label>

                            <input type="radio" class="btn-check" name="jenis" id="katPemasukan" value="Pemasukan">
                            <label class="btn btn-outline-success fw-bold border-0 rounded-3" for="katPemasukan">Pemasukan</label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold" style="color: var(--app-text-secondary);">Nama Kategori <span class="text-danger">*</span></label>
                        <input type="text" name="nama_kategori" class="modal-ios-input" placeholder="Contoh: Tabungan / Hiburan" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold" style="color: var(--app-text-secondary);">Ikon Kategori</label>
                        <select name="icon" class="modal-ios-input">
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    function filterAdminTransaksi() {
        const query = (document.getElementById('topSearchInput').value || '').toLowerCase().trim();
        const rows = document.querySelectorAll('.admin-trx-row');

        rows.forEach(row => {
            const text = row.getAttribute('data-search') || '';
            if (query === '' || text.includes(query)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    function selectDeskModalJenis(jenis) {
        const slider = document.getElementById('modalDeskJenisSlider');
        const btnExp = document.getElementById('btnModalDeskPengeluaran');
        const btnInc = document.getElementById('btnModalDeskPemasukan');
        const input = document.getElementById('hiddenDeskInputJenis');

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

    function openEditModal(trx) {
        if (!trx) return;
        document.getElementById('editIdTransaksi').value = trx.id_transaksi;
        document.getElementById('editJudul').value = trx.judul;
        document.getElementById('editJumlah').value = trx.jumlah;
        document.getElementById('editTanggal').value = trx.tanggal;
        document.getElementById('editCatatan').value = trx.catatan || '';

        if (trx.jenis === 'Pemasukan') {
            document.getElementById('editRadioPemasukan').checked = true;
        } else {
            document.getElementById('editRadioPengeluaran').checked = true;
        }
        filterEditKategoriDropdown(trx.jenis);
        document.getElementById('editSelectKategori').value = trx.id_kategori;

        const editModal = new bootstrap.Modal(document.getElementById('modalEdit'));
        editModal.show();
    }

    function filterEditKategoriDropdown(jenisTerpilih) {
        const select = document.getElementById('editSelectKategori');
        const options = select.querySelectorAll('option');
        options.forEach(opt => {
            if (!opt.value) return;
            if (opt.getAttribute('data-jenis') === jenisTerpilih) {
                opt.style.display = 'block';
            } else {
                opt.style.display = 'none';
            }
        });
    }

    function updateWibClock() {
        const now = new Date();
        const options = { 
            timeZone: 'Asia/Jakarta', 
            weekday: 'long', 
            year: 'numeric', 
            month: 'short', 
            day: 'numeric', 
            hour: '2-digit', 
            minute: '2-digit', 
            second: '2-digit' 
        };
        const clockEl = document.getElementById('liveTimeText');
        if (clockEl) {
            clockEl.innerText = now.toLocaleString('id-ID', options) + ' WIB';
        }
    }
    setInterval(updateWibClock, 1000);

    function toggleDesktopSidebar() {
        const sb = document.getElementById('desktopSidebar');
        if (!sb) return;
        const isCollapsed = sb.classList.toggle('collapsed');
        localStorage.setItem('dompetku_sidebar_collapsed', isCollapsed ? '1' : '0');
    }

    function togglePrivacyMode() {
        const active = document.body.classList.toggle('privacy-mode');
        localStorage.setItem('dompetku_privacy', active ? '1' : '0');
        const ic = document.getElementById('privacyToggleIcon');
        if (ic) ic.className = active ? 'bi bi-eye-slash fs-6' : 'bi bi-eye fs-6';
    }

    (function() {
        if (localStorage.getItem('dompetku_privacy') === '1') {
            document.body.classList.add('privacy-mode');
            const ic = document.getElementById('privacyToggleIcon');
            if (ic) ic.className = 'bi bi-eye-slash fs-6';
        }
        document.querySelectorAll('.alert.alert-dismissible').forEach((al) => {
            setTimeout(() => {
                if (window.bootstrap && bootstrap.Alert) {
                    bootstrap.Alert.getOrCreateInstance(al).close();
                } else {
                    al.style.display = 'none';
                }
            }, 4500);
        });
        const sb = document.getElementById('desktopSidebar');
        if (sb && localStorage.getItem('dompetku_sidebar_collapsed') === '1') {
            sb.classList.add('collapsed');
        }
        document.addEventListener('keydown', (e) => {
            const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
            const isTyping = tag === 'input' || tag === 'textarea' || tag === 'select';
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') {
                e.preventDefault();
                toggleDesktopSidebar();
            } else if (!isTyping && e.key === '[') {
                toggleDesktopSidebar();
            } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                const cp = document.getElementById('modalCommandPalette');
                if (cp && window.bootstrap) {
                    e.preventDefault();
                    bootstrap.Modal.getOrCreateInstance(cp).show();
                }
            } else if (!isTyping && e.key === '/') {
                const s = document.getElementById('topSearchInput');
                if (s) { e.preventDefault(); s.focus(); }
            } else if (!isTyping && e.key.toLowerCase() === 'p') {
                e.preventDefault();
                togglePrivacyMode();
            } else if (!isTyping && e.key.toLowerCase() === 'n') {
                const mEl = document.getElementById('modalTambah');
                if (mEl && window.bootstrap) {
                    e.preventDefault();
                    bootstrap.Modal.getOrCreateInstance(mEl).show();
                }
            }
        });
        const modalTambahEl = document.getElementById('modalTambah');
        if (modalTambahEl) {
            modalTambahEl.addEventListener('shown.bs.modal', () => {
                const jEl = document.getElementById('inputJumlah');
                if (jEl) jEl.focus();
            });
        }
    })();

    document.querySelectorAll('.macos-sidebar .nav-link').forEach(link => {
        link.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href && href.startsWith('#')) {
                e.preventDefault();
                const targetId = href.substring(1);
                const targetEl = document.getElementById(targetId);
                const contentArea = document.querySelector('.macos-content-area');
                
                if (targetEl && contentArea) {
                    document.querySelectorAll('.macos-sidebar .nav-link').forEach(l => l.classList.remove('active'));
                    this.classList.add('active');

                    const targetTop = Math.max(0, targetEl.offsetTop - 15);
                    contentArea.scrollTo({
                        top: targetTop,
                        behavior: 'smooth'
                    });
                }
            }
        });
    });

    const rightContentArea = document.querySelector('.macos-content-area');
    const navSections = ['overviewSection', 'transaksiSection', 'kategoriSection', 'laporanSection'];
    
    if (rightContentArea) {
        let isNavClicking = false;
        function toggleDesktopSidebar() {
        const sb = document.getElementById('desktopSidebar');
        if (!sb) return;
        const isCollapsed = sb.classList.toggle('collapsed');
        localStorage.setItem('dompetku_sidebar_collapsed', isCollapsed ? '1' : '0');
    }

    function togglePrivacyMode() {
        const active = document.body.classList.toggle('privacy-mode');
        localStorage.setItem('dompetku_privacy', active ? '1' : '0');
        const ic = document.getElementById('privacyToggleIcon');
        if (ic) ic.className = active ? 'bi bi-eye-slash fs-6' : 'bi bi-eye fs-6';
    }

    (function() {
        if (localStorage.getItem('dompetku_privacy') === '1') {
            document.body.classList.add('privacy-mode');
            const ic = document.getElementById('privacyToggleIcon');
            if (ic) ic.className = 'bi bi-eye-slash fs-6';
        }
        document.querySelectorAll('.alert.alert-dismissible').forEach((al) => {
            setTimeout(() => {
                if (window.bootstrap && bootstrap.Alert) {
                    bootstrap.Alert.getOrCreateInstance(al).close();
                } else {
                    al.style.display = 'none';
                }
            }, 4500);
        });
        const sb = document.getElementById('desktopSidebar');
        if (sb && localStorage.getItem('dompetku_sidebar_collapsed') === '1') {
            sb.classList.add('collapsed');
        }
        document.addEventListener('keydown', (e) => {
            const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
            const isTyping = tag === 'input' || tag === 'textarea' || tag === 'select';
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') {
                e.preventDefault();
                toggleDesktopSidebar();
            } else if (!isTyping && e.key === '[') {
                toggleDesktopSidebar();
            } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                const cp = document.getElementById('modalCommandPalette');
                if (cp && window.bootstrap) {
                    e.preventDefault();
                    bootstrap.Modal.getOrCreateInstance(cp).show();
                }
            } else if (!isTyping && e.key === '/') {
                const s = document.getElementById('topSearchInput');
                if (s) { e.preventDefault(); s.focus(); }
            } else if (!isTyping && e.key.toLowerCase() === 'p') {
                e.preventDefault();
                togglePrivacyMode();
            } else if (!isTyping && e.key.toLowerCase() === 'n') {
                const mEl = document.getElementById('modalTambah');
                if (mEl && window.bootstrap) {
                    e.preventDefault();
                    bootstrap.Modal.getOrCreateInstance(mEl).show();
                }
            }
        });
        const modalTambahEl = document.getElementById('modalTambah');
        if (modalTambahEl) {
            modalTambahEl.addEventListener('shown.bs.modal', () => {
                const jEl = document.getElementById('inputJumlah');
                if (jEl) jEl.focus();
            });
        }
    })();

    document.querySelectorAll('.macos-sidebar .nav-link').forEach(link => {
            link.addEventListener('click', function() {
                isNavClicking = true;
                setTimeout(() => { isNavClicking = false; }, 600);
            });
        });

        rightContentArea.addEventListener('scroll', () => {
            if (isNavClicking) return;

            let current = 'overviewSection';
            const scrollPos = rightContentArea.scrollTop + 80;

            navSections.forEach(secId => {
                const el = document.getElementById(secId);
                if (el && el.offsetTop <= scrollPos) {
                    current = secId;
                }
            });

            function toggleDesktopSidebar() {
        const sb = document.getElementById('desktopSidebar');
        if (!sb) return;
        const isCollapsed = sb.classList.toggle('collapsed');
        localStorage.setItem('dompetku_sidebar_collapsed', isCollapsed ? '1' : '0');
    }

    function togglePrivacyMode() {
        const active = document.body.classList.toggle('privacy-mode');
        localStorage.setItem('dompetku_privacy', active ? '1' : '0');
        const ic = document.getElementById('privacyToggleIcon');
        if (ic) ic.className = active ? 'bi bi-eye-slash fs-6' : 'bi bi-eye fs-6';
    }

    (function() {
        if (localStorage.getItem('dompetku_privacy') === '1') {
            document.body.classList.add('privacy-mode');
            const ic = document.getElementById('privacyToggleIcon');
            if (ic) ic.className = 'bi bi-eye-slash fs-6';
        }
        document.querySelectorAll('.alert.alert-dismissible').forEach((al) => {
            setTimeout(() => {
                if (window.bootstrap && bootstrap.Alert) {
                    bootstrap.Alert.getOrCreateInstance(al).close();
                } else {
                    al.style.display = 'none';
                }
            }, 4500);
        });
        const sb = document.getElementById('desktopSidebar');
        if (sb && localStorage.getItem('dompetku_sidebar_collapsed') === '1') {
            sb.classList.add('collapsed');
        }
        document.addEventListener('keydown', (e) => {
            const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
            const isTyping = tag === 'input' || tag === 'textarea' || tag === 'select';
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') {
                e.preventDefault();
                toggleDesktopSidebar();
            } else if (!isTyping && e.key === '[') {
                toggleDesktopSidebar();
            } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                const cp = document.getElementById('modalCommandPalette');
                if (cp && window.bootstrap) {
                    e.preventDefault();
                    bootstrap.Modal.getOrCreateInstance(cp).show();
                }
            } else if (!isTyping && e.key === '/') {
                const s = document.getElementById('topSearchInput');
                if (s) { e.preventDefault(); s.focus(); }
            } else if (!isTyping && e.key.toLowerCase() === 'p') {
                e.preventDefault();
                togglePrivacyMode();
            } else if (!isTyping && e.key.toLowerCase() === 'n') {
                const mEl = document.getElementById('modalTambah');
                if (mEl && window.bootstrap) {
                    e.preventDefault();
                    bootstrap.Modal.getOrCreateInstance(mEl).show();
                }
            }
        });
        const modalTambahEl = document.getElementById('modalTambah');
        if (modalTambahEl) {
            modalTambahEl.addEventListener('shown.bs.modal', () => {
                const jEl = document.getElementById('inputJumlah');
                if (jEl) jEl.focus();
            });
        }
    })();

    document.querySelectorAll('.macos-sidebar .nav-link').forEach(link => {
                const href = link.getAttribute('href');
                if (href === '#' + current) {
                    link.classList.add('active');
                } else if (href && href.startsWith('#')) {
                    link.classList.remove('active');
                }
            });
        }, { passive: true });
    }

    let cashflowChart = null;
    let categoryChart = null;

    function renderCharts() {
        const isDark = document.documentElement.getAttribute('data-theme') !== 'light';
        const gridColor = isDark ? 'rgba(255, 255, 255, 0.06)' : 'rgba(0, 0, 0, 0.06)';
        const textColor = isDark ? '#94A3B8' : '#64748B';

        Chart.defaults.font.family = '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';
        Chart.defaults.color = textColor;

        const ctxLine = document.getElementById('chartCashflowIos');
        if (ctxLine) {
            if (cashflowChart) cashflowChart.destroy();

            const chartStroke = isDark ? '#CBD5E1' : '#334155';
            const gradient = ctxLine.getContext('2d').createLinearGradient(0, 0, 0, 280);
            gradient.addColorStop(0, isDark ? 'rgba(203, 213, 225, 0.16)' : 'rgba(51, 65, 85, 0.10)');
            gradient.addColorStop(1, 'rgba(0, 0, 0, 0.0)');

            cashflowChart = new Chart(ctxLine, {
                type: 'line',
                data: {
                    labels: ["1 Nov", "4 Nov", "7 Nov", "10 Nov", "13 Nov", "16 Nov", "17 Nov"],
                    datasets: [{
                        label: "Arus Kas (Rp)",
                        lineTension: 0.35,
                        backgroundColor: gradient,
                        borderColor: chartStroke,
                        borderWidth: 2,
                        pointRadius: 3.5,
                        pointBackgroundColor: chartStroke,
                        pointBorderColor: isDark ? "#141620" : "#FFFFFF",
                        pointBorderWidth: 2,
                        pointHoverRadius: 5.5,
                        data: [2500000, 1650000, 2400000, 2275000, 2190000, 2130000, <?= (int)$saldo_akhir ?>],
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: isDark ? 'rgba(20, 22, 32, 0.95)' : 'rgba(255, 255, 255, 0.95)',
                            titleColor: isDark ? '#FFFFFF' : '#0F172A',
                            bodyColor: isDark ? '#E2E8F0' : '#334155',
                            borderColor: isDark ? 'rgba(255, 255, 255, 0.12)' : 'rgba(0, 0, 0, 0.1)',
                            borderWidth: 1,
                            padding: 10,
                            callbacks: {
                                label: function(context) {
                                    return ' Sisa Kas: Rp ' + context.parsed.y.toLocaleString('id-ID');
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: textColor }
                        },
                        y: {
                            grid: { color: gridColor },
                            ticks: {
                                color: textColor,
                                callback: function(value) {
                                    return 'Rp ' + (value / 1000).toLocaleString('id-ID') + 'k';
                                }
                            }
                        }
                    }
                }
            });
        }

        const ctxDonut = document.getElementById('chartCategoryIos');
        if (ctxDonut) {
            if (categoryChart) categoryChart.destroy();

            const donutLabels = <?= json_encode($donut_labels) ?>;
            const donutData   = <?= json_encode($donut_values) ?>;
            const donutPalette = ['#E11D48', '#EF4444', '#F43F5E', '#B91C1C', '#991B1B', '#64748B'];

            categoryChart = new Chart(ctxDonut, {
                type: 'doughnut',
                data: {
                    labels: donutLabels.length > 0 ? donutLabels : ["Kos", "Buku Kuliah", "Makan Minum", "Bensin", "Ngopi"],
                    datasets: [{
                        data: donutData.length > 0 ? donutData : [850000, 125000, 85000, 60000, 45000],
                        backgroundColor: donutPalette,
                        hoverOffset: 4,
                        borderWidth: 2,
                        borderColor: isDark ? '#141620' : '#FFFFFF'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: isDark ? 'rgba(19, 25, 39, 0.95)' : 'rgba(255, 255, 255, 0.95)',
                            titleColor: isDark ? '#FFFFFF' : '#0F172A',
                            bodyColor: isDark ? '#E2E8F0' : '#334155',
                            borderWidth: 1,
                            borderColor: isDark ? 'rgba(255, 255, 255, 0.15)' : 'rgba(0, 0, 0, 0.1)',
                            callbacks: {
                                label: function(context) {
                                    return ' ' + context.label + ': Rp ' + context.parsed.toLocaleString('id-ID');
                                }
                            }
                        }
                    },
                    cutout: '75%'
                }
            });
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const overlay = document.querySelector('.macos-reveal-overlay');
        if (overlay) {
            setTimeout(() => {
                overlay.style.display = 'none';
                overlay.remove();
            }, 1800);
        }
        renderCharts();
    });

    const observer = new MutationObserver(() => {
        renderCharts();
    });
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

    function filterAdminTrx() {
        const q = (document.getElementById('searchAdminTrx')?.value || '').toLowerCase().trim();
        const jenis = document.getElementById('filterJenisTrx')?.value || 'Semua';
        document.querySelectorAll('#tableAdminTrx tbody tr.admin-trx-row').forEach(tr => {
            const txt = tr.getAttribute('data-search') || '';
            const rowJenis = tr.getAttribute('data-jenis') || '';
            const matchText = !q || txt.includes(q);
            const matchJenis = jenis === 'Semua' || rowJenis === jenis;
            tr.style.display = (matchText && matchJenis) ? '' : 'none';
        });
    }
</script>

<!-- Modal Import JSON -->
<div class="modal fade" id="modalImportJson" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-ios-content p-3">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" style="color: var(--app-text-primary);">Restore Backup JSON</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('import_json.php') ?>" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="modal-body py-3">
                    <p class="small" style="color: var(--app-text-secondary);">Pilih file <code>.json</code> hasil ekspor KasMahasiswa untuk memulihkan data tanpa duplikasi.</p>
                    <input type="file" name="backup_json" accept=".json,application/json" class="modal-ios-input" required>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-ios-secondary w-100 mb-1" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-ios-primary w-100">Pulihkan Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Ubah Password -->
<div class="modal fade" id="modalUbahPassword" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-ios-content p-3">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" style="color: var(--app-text-primary);">Ubah Password Akun</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="dashboard.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="ubah_password" value="1">
                <div class="modal-body py-3">
                    <div class="mb-3">
                        <label class="form-label small fw-bold" style="color: var(--app-text-secondary);">Password Lama</label>
                        <input type="password" name="old_password" class="modal-ios-input" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold" style="color: var(--app-text-secondary);">Password Baru (min. 6 karakter)</label>
                        <input type="password" name="new_password" class="modal-ios-input" minlength="6" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold" style="color: var(--app-text-secondary);">Konfirmasi Password Baru</label>
                        <input type="password" name="confirm_password" class="modal-ios-input" minlength="6" required>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-ios-secondary w-100 mb-1" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-ios-primary w-100">Simpan Password Baru</button>
                </div>
            </form>
            <form action="dashboard.php" method="POST" class="px-3 pb-2">
                <?= csrf_field() ?>
                <input type="hidden" name="generate_recovery" value="1">
                <button type="submit" class="btn btn-ios-secondary w-100 py-2" style="font-size: 12.5px;">
                    <i class="bi bi-key me-1"></i> Buat / Perbarui Kode Pemulihan
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Modal Kunci PIN 4-Digit -->
<div class="modal fade" id="modalPinLock" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-ios-content p-3">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" style="color: var(--app-text-primary);">Kunci PIN 4-Digit</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body py-3">
                <p class="small" style="color: var(--app-text-secondary);">Aktifkan PIN 4 digit agar saldo tidak langsung terlihat saat aplikasi baru dibuka.</p>
                <input type="password" inputmode="numeric" maxlength="4" id="deskPinInput" class="modal-ios-input text-center fw-bold mb-2" style="letter-spacing: 8px; font-size: 18px;" placeholder="••••">
                <small id="deskPinStatus" class="d-block text-info mb-2" style="font-size: 11.5px;"></small>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-ios-secondary w-100 mb-1" onclick="DompetKuSmart.disablePinSetting('deskPinStatus')">Nonaktifkan PIN</button>
                <button type="button" class="btn btn-ios-primary w-100" onclick="DompetKuSmart.savePinSetting('deskPinInput','deskPinStatus')">Aktifkan PIN</button>
            </div>
        </div>
    </div>
</div>

<!-- Overlay Layar Terkunci PIN -->
<div id="dompetkuPinOverlay" style="display: none; position: fixed; inset: 0; z-index: 99999; background: rgba(12, 13, 18, 0.94); backdrop-filter: blur(16px); align-items: center; justify-content: center; padding: 24px;">
    <div class="text-center w-100" style="max-width: 320px;">
        <div class="mb-3"><i class="bi bi-shield-lock-fill text-primary" style="font-size: 42px;"></i></div>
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

<!-- Modal Panduan Shortcut (?) -->
<div class="modal fade" id="modalShortcutGuide" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 380px;">
        <div class="modal-content modal-ios-content p-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold mb-0"><i class="bi bi-keyboard me-2"></i>Shortcut Keyboard</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="small" style="color: var(--app-text-secondary);">
                <div class="d-flex justify-content-between py-1 border-bottom" style="border-color: var(--app-border) !important;"><span>Command Palette</span><kbd>Ctrl + K</kbd></div>
                <div class="d-flex justify-content-between py-1 border-bottom" style="border-color: var(--app-border) !important;"><span>Catat Transaksi</span><kbd>N</kbd></div>
                <div class="d-flex justify-content-between py-1 border-bottom" style="border-color: var(--app-border) !important;"><span>Mode Privasi Saldo</span><kbd>P</kbd></div>
                <div class="d-flex justify-content-between py-1 border-bottom" style="border-color: var(--app-border) !important;"><span>Toggle Sidebar</span><kbd>Ctrl + B / [</kbd></div>
                <div class="d-flex justify-content-between py-1"><span>Cari Transaksi</span><kbd>/</kbd></div>
            </div>
        </div>
    </div>
</div>
<!-- Command Palette Modal (Ctrl+K) -->
<div class="modal fade" id="modalCommandPalette" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
        <div class="modal-content modal-ios-content p-3">
            <div class="input-group input-group-sm mb-2">
                <span class="input-group-text border-0" style="background: var(--app-input-bg); color: var(--app-text-muted);"><i class="bi bi-search"></i></span>
                <input type="text" id="cmdPaletteSearch" class="form-control border-0" style="background: var(--app-input-bg); color: var(--app-text-primary); box-shadow: none;" placeholder="Ketik perintah atau tujuan...">
            </div>
            <div class="list-group list-group-flush" id="cmdPaletteList" style="max-height: 280px; overflow-y: auto;">
                <button type="button" class="list-group-item list-group-item-action bg-transparent border-0 rounded-3 py-2 px-3 d-flex align-items-center justify-content-between" style="color: var(--app-text-primary);" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#modalTambah"><span><i class="bi bi-plus-circle me-2"></i>Catat Transaksi Baru</span><kbd class="small opacity-50">N</kbd></button>
                <button type="button" class="list-group-item list-group-item-action bg-transparent border-0 rounded-3 py-2 px-3 d-flex align-items-center justify-content-between" style="color: var(--app-text-primary);" data-bs-dismiss="modal" onclick="togglePrivacyMode()"><span><i class="bi bi-eye-slash me-2"></i>Mode Privasi (Blur Saldo)</span><kbd class="small opacity-50">P</kbd></button>
                <button type="button" class="list-group-item list-group-item-action bg-transparent border-0 rounded-3 py-2 px-3 d-flex align-items-center justify-content-between" style="color: var(--app-text-primary);" data-bs-dismiss="modal" onclick="toggleTheme()"><span><i class="bi bi-moon-stars me-2"></i>Ganti Mode Terang / Gelap</span></button>
                <button type="button" class="list-group-item list-group-item-action bg-transparent border-0 rounded-3 py-2 px-3 d-flex align-items-center justify-content-between" style="color: var(--app-text-primary);" data-bs-dismiss="modal" onclick="toggleDesktopSidebar()"><span><i class="bi bi-layout-sidebar me-2"></i>Perkecil / Perbesar Sidebar</span><kbd class="small opacity-50">[</kbd></button>
                <a href="#transaksiSection" class="list-group-item list-group-item-action bg-transparent border-0 rounded-3 py-2 px-3" style="color: var(--app-text-primary);" onclick="bootstrap.Modal.getInstance(document.getElementById('modalCommandPalette')).hide()"><i class="bi bi-receipt me-2"></i>Lompat ke Riwayat Transaksi</a>
                <a href="#kategoriSection" class="list-group-item list-group-item-action bg-transparent border-0 rounded-3 py-2 px-3" style="color: var(--app-text-primary);" onclick="bootstrap.Modal.getInstance(document.getElementById('modalCommandPalette')).hide()"><i class="bi bi-tags me-2"></i>Lompat ke Master Kategori</a>
                <a href="<?= base_url('export_excel.php') ?>" class="list-group-item list-group-item-action bg-transparent border-0 rounded-3 py-2 px-3" style="color: var(--app-text-primary);"><i class="bi bi-file-earmark-excel me-2"></i>Unduh Laporan Excel</a>
            </div>
        </div>
    </div>
</div>
<script>
function toggleAllBulkTrx(master) {
    document.querySelectorAll('.trx-bulk-cb').forEach(cb => {
        if (cb.closest('tr')?.style.display !== 'none') cb.checked = master.checked;
    });
    syncBulkDeleteBtn();
}
function syncBulkDeleteBtn() {
    const checked = document.querySelectorAll('.trx-bulk-cb:checked');
    const btn = document.getElementById('btnBulkDelete');
    const cnt = document.getElementById('bulkCount');
    if (cnt) cnt.textContent = checked.length;
    if (btn) {
        btn.classList.toggle('d-none', checked.length === 0);
        btn.classList.toggle('d-flex', checked.length > 0);
    }
}
function submitBulkDelete() {
    const checked = Array.from(document.querySelectorAll('.trx-bulk-cb:checked'));
    if (!checked.length || !confirm('Hapus ' + checked.length + ' transaksi terpilih?')) return;
    const box = document.getElementById('bulkDeleteInputs');
    const form = document.getElementById('bulkDeleteForm');
    if (!box || !form) return;
    box.innerHTML = '';
    checked.forEach(cb => {
        const inp = document.createElement('input');
        inp.type = 'hidden'; inp.name = 'bulk_ids[]'; inp.value = cb.value;
        box.appendChild(inp);
    });
    form.submit();
}
function filterByDateRange() {
    const dari = document.getElementById('filterTglDari')?.value || '';
    const sampai = document.getElementById('filterTglSampai')?.value || '';
    const rst = document.getElementById('btnResetDateFilter');
    if (rst) rst.classList.toggle('d-none', !dari && !sampai);
    document.querySelectorAll('#tableAdminTrx tbody tr').forEach(tr => {
        if (tr.cells.length < 5) return;
        const dt = tr.getAttribute('data-tanggal') || '';
        if (!dt) return;
        const okDari = !dari || dt >= dari;
        const okSampai = !sampai || dt <= sampai;
        if (!okDari || !okSampai) tr.style.display = 'none';
        else if (typeof filterAdminTrx === 'function') filterAdminTrx();
    });
}
function duplicateTrx(trx) {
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
}
(function() {
    let lockTimer = null;
    function resetAutoLock() {
        clearTimeout(lockTimer);
        if (localStorage.getItem('dompetku_pin_code') && window.DompetKuSmart && typeof DompetKuSmart.lockScreen === 'function') {
            lockTimer = setTimeout(() => DompetKuSmart.lockScreen(), 180000);
        }
    }
    ['mousemove', 'keydown', 'click', 'scroll'].forEach(ev => document.addEventListener(ev, resetAutoLock, { passive: true }));
    resetAutoLock();
})();
function applyDeskPreset(judul, nominal) {
    const jEl = document.getElementById('inputJudul');
    const nEl = document.getElementById('inputJumlah');
    if (jEl) jEl.value = judul;
    if (nEl) {
        nEl.value = nominal;
        nEl.dispatchEvent(new Event('input', { bubbles: true }));
    }
}
function sortTrxTable(colIdx, isNum) {
    const tb = document.querySelector('#transaksiSection table tbody');
    if (!tb) return;
    const rows = Array.from(tb.querySelectorAll('tr')).filter(r => r.cells.length > 5);
    if (!rows.length) return;
    const asc = tb.getAttribute('data-sort-col') != colIdx || tb.getAttribute('data-sort-dir') === 'desc';
    tb.setAttribute('data-sort-col', colIdx);
    tb.setAttribute('data-sort-dir', asc ? 'asc' : 'desc');
    rows.sort((a, b) => {
        const va = (a.cells[colIdx]?.innerText || '').trim();
        const vb = (b.cells[colIdx]?.innerText || '').trim();
        if (isNum) {
            const na = parseFloat(va.replace(/[^\d.-]/g, '')) || 0;
            const nb = parseFloat(vb.replace(/[^\d.-]/g, '')) || 0;
            return asc ? na - nb : nb - na;
        }
        return asc ? va.localeCompare(vb, 'id') : vb.localeCompare(va, 'id');
    });
    rows.forEach((r, i) => {
        if (r.cells[1]) r.cells[1].textContent = i + 1;
        tb.appendChild(r);
    });
}
function toggleTableDensity() {
    const tbl = document.getElementById('tableAdminTrx');
    if (!tbl) return;
    const compact = tbl.classList.toggle('table-compact');
    localStorage.setItem('dompetku_tbl_compact', compact ? '1' : '0');
}
(function() {
    const tbl = document.getElementById('tableAdminTrx');
    if (tbl && localStorage.getItem('dompetku_tbl_compact') === '1') tbl.classList.add('table-compact');
    const hero = document.getElementById('deskSaldoHero');
    if (hero) {
        const target = parseInt(hero.getAttribute('data-saldo') || '0', 10);
        if (target > 0) {
            let cur = 0;
            const step = Math.max(1, Math.ceil(target / 18));
            const tick = () => {
                cur = Math.min(target, cur + step);
                hero.textContent = 'Rp ' + cur.toLocaleString('id-ID');
                if (cur < target) requestAnimationFrame(tick);
            };
            requestAnimationFrame(tick);
        }
    }
})();
function copyDeskWaSummary(btn) {
    const text = `*Ringkasan DompetKu*\n• Pemasukan: + <?= format_rupiah($total_masuk) ?>\n• Pengeluaran: - <?= format_rupiah($total_keluar) ?>\n• Sisa Saldo: <?= format_rupiah($saldo_akhir) ?>`;
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(() => {
            const orig = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-check2"></i> Tersalin';
            setTimeout(() => { btn.innerHTML = orig; }, 1800);
        });
    }
}
(function() {
    const cp = document.getElementById('modalCommandPalette');
    const cpIn = document.getElementById('cmdPaletteSearch');
    if (cp && cpIn) {
        let activeIdx = -1;
        const getVisible = () => Array.from(document.querySelectorAll('#cmdPaletteList > *')).filter(el => el.style.display !== 'none');
        const highlight = (items) => items.forEach((el, i) => {
            el.style.background = (i === activeIdx) ? 'var(--app-card-inner)' : 'transparent';
        });
        cp.addEventListener('shown.bs.modal', () => { cpIn.value = ''; activeIdx = 0; cpIn.focus(); cpIn.dispatchEvent(new Event('input')); });
        cpIn.addEventListener('input', () => {
            const q = cpIn.value.toLowerCase();
            document.querySelectorAll('#cmdPaletteList > *').forEach(el => {
                el.style.display = el.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
            const vis = getVisible();
            activeIdx = vis.length ? 0 : -1;
            highlight(vis);
        });
        cpIn.addEventListener('keydown', (e) => {
            const vis = getVisible();
            if (!vis.length) return;
            if (e.key === 'ArrowDown') { e.preventDefault(); activeIdx = (activeIdx + 1) % vis.length; highlight(vis); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); activeIdx = (activeIdx - 1 + vis.length) % vis.length; highlight(vis); }
            else if (e.key === 'Enter' && activeIdx >= 0 && vis[activeIdx]) { e.preventDefault(); vis[activeIdx].click(); }
        });
    }
})();
</script>
</body>
</html>
