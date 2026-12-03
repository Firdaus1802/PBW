<?php
/**
 * Unit Test Helper DompetKu (tanpa koneksi database).
 * Jalankan: php tests/uji_unit.php
 */

function test_sanitize($data) {
    if (is_array($data)) {
        return array_map('test_sanitize', $data);
    }
    return htmlspecialchars(trim($data ?? ''), ENT_QUOTES, 'UTF-8');
}

function test_format_rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function test_tgl_indo($tanggal) {
    if (empty($tanggal) || $tanggal === '0000-00-00') return '-';
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $timestamp = strtotime($tanggal);
    $hari = date('d', $timestamp);
    $bln = (int)date('m', $timestamp);
    $tahun = date('Y', $timestamp);
    return $hari . ' ' . ($bulan[$bln] ?? '') . ' ' . $tahun;
}

$cases = [
    ['format_rupiah(0)', test_format_rupiah(0) === 'Rp 0'],
    ['format_rupiah(1500000)', test_format_rupiah(1500000) === 'Rp 1.500.000'],
    ['sanitize XSS', test_sanitize(' <script>alert(1)</script> ') === '&lt;script&gt;alert(1)&lt;/script&gt;'],
    ['sanitize array', test_sanitize([' a ', '"b"']) === ['a', '&quot;b&quot;']],
    ['tgl_indo valid', test_tgl_indo('2026-12-03') === '03 Desember 2026'],
    ['tgl_indo empty', test_tgl_indo('') === '-'],
    ['tgl_indo zero date', test_tgl_indo('0000-00-00') === '-'],
];

$passed = 0;
foreach ($cases as [$name, $ok]) {
    echo sprintf("%-28s : %s\n", $name, $ok ? 'PASS' : 'FAIL');
    if ($ok) $passed++;
}
echo "\nTotal: {$passed}/" . count($cases) . " lulus.\n";
exit($passed === count($cases) ? 0 : 1);
