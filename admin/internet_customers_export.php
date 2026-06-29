<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

// Ambil periode filter
$periode = isset($_GET['periode']) ? trim($_GET['periode']) : '';

// Bangun query dengan filter periode
$query = "SELECT * FROM internet_customers WHERE 1=1";
if (!empty($periode)) {
    $escaped_periode = $conn->real_escape_string($periode);
    $query .= " AND periode LIKE '%$escaped_periode%'";
}
$query .= " ORDER BY id DESC";

$result = $conn->query($query);
$customers = [];
while ($row = $result->fetch_assoc()) {
    $customers[] = $row;
}

// Jika tidak ada data
if (empty($customers)) {
    die('Tidak ada data untuk diexport.');
}

// Set header untuk download CSV
header('Content-Type: text/csv; charset=utf-8');
$filename = 'tagihan_internet';
if (!empty($periode)) {
    $filename .= '_' . str_replace(' ', '_', $periode);
}
$filename .= '_' . date('Y-m-d') . '.csv';
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Buka output stream
$output = fopen('php://output', 'w');

// Tambahkan BOM untuk UTF-8
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Header kolom
fputcsv($output, [
    'No',
    'Nama Pelanggan',
    'Alamat',
    'No HP',
    'Periode',
    'Tagihan',
    'Status'
]);

// Isi data
$no = 1;
foreach ($customers as $c) {
    $status = $c['status'] ?? 'Belum Bayar';
    $tagihan = 'Rp ' . number_format($c['tagihan'] ?? 0, 0, ',', '.');
    
    fputcsv($output, [
        $no++,
        $c['nama'] ?? '',
        $c['alamat'] ?? '',
        $c['no_hp'] ?? '',
        $c['periode'] ?? '-',
        $tagihan,
        $status
    ]);
}

fclose($output);
exit;
?>