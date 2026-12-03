<?php
require_once __DIR__ . '/config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . base_url("login.php"));
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$periode = $_GET['periode'] ?? 'semua';
$where_extra = '';
$params = [$user_id];

if ($periode === 'bulan_ini') {
    $where_extra = " AND t.tanggal BETWEEN ? AND ?";
    $params[] = date('Y-m-01');
    $params[] = date('Y-m-t');
} elseif ($periode === 'bulan_lalu') {
    $where_extra = " AND t.tanggal BETWEEN ? AND ?";
    $params[] = date('Y-m-01', strtotime('first day of last month'));
    $params[] = date('Y-m-t', strtotime('last day of last month'));
} elseif ($periode === '7_hari') {
    $where_extra = " AND t.tanggal BETWEEN ? AND ?";
    $params[] = date('Y-m-d', strtotime('-6 days'));
    $params[] = date('Y-m-d');
}

$stmt = $pdo->prepare("
    SELECT t.tanggal, k.nama_kategori, t.judul, t.jenis, t.jumlah, t.catatan
    FROM transaksi t
    JOIN kategori k ON t.id_kategori = k.id_kategori
    WHERE t.id_user = ? {$where_extra}
    ORDER BY t.tanggal DESC, t.id_transaksi DESC
");
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$filename = 'DompetKu_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['Tanggal', 'Kategori', 'Judul', 'Jenis', 'Nominal', 'Catatan']);
foreach ($rows as $r) {
    fputcsv($out, [
        $r['tanggal'],
        $r['nama_kategori'],
        $r['judul'],
        $r['jenis'],
        (float)$r['jumlah'],
        $r['catatan'] ?? ''
    ]);
}
fclose($out);
exit;
