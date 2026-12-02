<?php
require_once __DIR__ . '/config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . base_url("login.php"));
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$is_mobile = (($_POST['view'] ?? '') === 'mobile');
$redirect_base = base_url($is_mobile ? 'index.php' : 'dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token()) {
    header("Location: {$redirect_base}?msg=error");
    exit;
}

if (empty($_FILES['backup_json']['tmp_name']) || ($_FILES['backup_json']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    header("Location: {$redirect_base}?msg=import_invalid");
    exit;
}

if (($_FILES['backup_json']['size'] ?? 0) > 2 * 1024 * 1024) {
    header("Location: {$redirect_base}?msg=import_invalid");
    exit;
}

$raw = file_get_contents($_FILES['backup_json']['tmp_name']);
$data = json_decode($raw, true);
if (!is_array($data) || !isset($data['transaksi']) || !is_array($data['transaksi'])) {
    header("Location: {$redirect_base}?msg=import_invalid");
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt_kat = $pdo->query("SELECT id_kategori, nama_kategori, jenis FROM kategori");
    $kat_rows = $stmt_kat->fetchAll();

    $kat_map = [];
    $fallback_kat = ['Pengeluaran' => null, 'Pemasukan' => null];
    foreach ($kat_rows as $k) {
        $key = strtolower(trim($k['nama_kategori'])) . '|' . $k['jenis'];
        $kat_map[$key] = (int)$k['id_kategori'];
        if ($fallback_kat[$k['jenis']] === null) {
            $fallback_kat[$k['jenis']] = (int)$k['id_kategori'];
        }
    }

    $stmt_dup = $pdo->prepare("SELECT id_transaksi FROM transaksi WHERE id_user = ? AND tanggal = ? AND judul = ? AND jenis = ? AND jumlah = ? LIMIT 1");
    $stmt_ins = $pdo->prepare("INSERT INTO transaksi (id_user, id_kategori, tanggal, judul, jenis, jumlah, catatan) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt_new_kat = $pdo->prepare("INSERT INTO kategori (nama_kategori, jenis, icon) VALUES (?, ?, ?)");

    $imported_count = 0;
    foreach ($data['transaksi'] as $item) {
        if (!is_array($item)) continue;

        $jenis = (($item['jenis'] ?? '') === 'Pemasukan') ? 'Pemasukan' : 'Pengeluaran';
        $judul = trim((string)($item['judul'] ?? ''));
        $tanggal = trim((string)($item['tanggal'] ?? ''));
        $jumlah = (float)($item['jumlah'] ?? 0);
        $catatan = trim((string)($item['catatan'] ?? ''));
        $nama_kat = trim((string)($item['nama_kategori'] ?? ''));
        $icon_kat = trim((string)($item['icon'] ?? 'bi-tags-fill'));

        if ($judul === '' || $jumlah <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            continue;
        }

        $kat_id = null;
        if ($nama_kat !== '') {
            $lookup = strtolower($nama_kat) . '|' . $jenis;
            if (isset($kat_map[$lookup])) {
                $kat_id = $kat_map[$lookup];
            } else {
                $stmt_new_kat->execute([$nama_kat, $jenis, $icon_kat ?: 'bi-tags-fill']);
                $kat_id = (int)$pdo->lastInsertId();
                $kat_map[$lookup] = $kat_id;
                if ($fallback_kat[$jenis] === null) {
                    $fallback_kat[$jenis] = $kat_id;
                }
            }
        }

        if ($kat_id === null) {
            $kat_id = $fallback_kat[$jenis];
            if ($kat_id === null) {
                $default_name = $jenis === 'Pemasukan' ? 'Pemasukan Lainnya' : 'Pengeluaran Lainnya';
                $stmt_new_kat->execute([$default_name, $jenis, 'bi-tags-fill']);
                $kat_id = (int)$pdo->lastInsertId();
                $fallback_kat[$jenis] = $kat_id;
            }
        }

        $stmt_dup->execute([$user_id, $tanggal, $judul, $jenis, $jumlah]);
        if ($stmt_dup->fetch()) {
            continue;
        }

        $stmt_ins->execute([$user_id, $kat_id, $tanggal, $judul, $jenis, $jumlah, $catatan]);
        $imported_count++;
    }

    if (!empty($data['budget_limit']['limit_bulanan']) && (float)$data['budget_limit']['limit_bulanan'] > 0) {
        $limit = (float)$data['budget_limit']['limit_bulanan'];
        $chk_b = $pdo->prepare("SELECT id_user FROM budget_settings WHERE id_user = ?");
        $chk_b->execute([$user_id]);
        if ($chk_b->fetch()) {
            $pdo->prepare("UPDATE budget_settings SET limit_bulanan = ? WHERE id_user = ?")->execute([$limit, $user_id]);
        } else {
            $pdo->prepare("INSERT INTO budget_settings (id_user, limit_bulanan) VALUES (?, ?)")->execute([$user_id, $limit]);
        }
    }

    if (!empty($data['savings_goal']['target_nominal']) && (float)$data['savings_goal']['target_nominal'] > 0) {
        $nama_target = trim((string)($data['savings_goal']['nama_target'] ?? 'Target Tabungan')) ?: 'Target Tabungan';
        $target_nom = (float)$data['savings_goal']['target_nominal'];
        $chk_g = $pdo->prepare("SELECT id_user FROM savings_goals WHERE id_user = ?");
        $chk_g->execute([$user_id]);
        if ($chk_g->fetch()) {
            $pdo->prepare("UPDATE savings_goals SET nama_target = ?, target_nominal = ? WHERE id_user = ?")->execute([$nama_target, $target_nom, $user_id]);
        } else {
            $pdo->prepare("INSERT INTO savings_goals (id_user, nama_target, target_nominal) VALUES (?, ?, ?)")->execute([$user_id, $nama_target, $target_nom]);
        }
    }

    $pdo->commit();
    header("Location: {$redirect_base}?msg=import_ok&count={$imported_count}");
    exit;
} catch (Throwable $e) {
    if ($pdo && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Gagal impor JSON: " . $e->getMessage());
    header("Location: {$redirect_base}?msg=import_invalid");
    exit;
}
