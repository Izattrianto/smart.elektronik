<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

// Ambil parameter bulan dan tahun dari GET
$bulan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('m');
$tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');

// Validasi
if ($bulan < 1 || $bulan > 12 || $tahun < 2000 || $tahun > 2100) {
    die('Parameter bulan/tahun tidak valid.');
}

// Nama bulan dalam bahasa Indonesia
$bulan_indo = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$periode_indo = $bulan_indo[$bulan] . ' ' . $tahun;

// Ambil data berdasarkan periode
$escaped_periode = $conn->real_escape_string($periode_indo);
$query = "SELECT * FROM internet_customers WHERE periode LIKE '%$escaped_periode%' ORDER BY id DESC";
$result = $conn->query($query);

$customers = [];
while ($row = $result->fetch_assoc()) {
    $customers[] = $row;
}

// Fungsi format rupiah
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Set header untuk download file Excel
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="Tagihan_Internet_' . $periode_indo . '.xls"');
header('Cache-Control: max-age=0');
header('Pragma: public');
header('Expires: 0');

// Tampilkan data dalam format HTML table (bisa dibuka Excel)
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Tagihan Internet - <?= $periode_indo ?></title>
    <style>
        body { font-family: Arial, sans-serif; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #000; padding: 8px; text-align: left; }
        th { background: #0a3d6b; color: #fff; }
        .belum { color: #b00020; font-weight: bold; }
        .sudah { color: #008000; font-weight: bold; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    <h2>📋 Laporan Tagihan Internet</h2>
    <p><strong>Periode:</strong> <?= $periode_indo ?></p>
    <p><strong>Tanggal Export:</strong> <?= date('d/m/Y H:i:s') ?></p>
    <hr>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Pelanggan</th>
                <th>Alamat</th>
                <th>No HP</th>
                <th>Periode</th>
                <th>Tagihan</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($customers)): ?>
                <tr>
                    <td colspan="7" class="text-center">Tidak ada data untuk periode ini.</td>
                </tr>
            <?php else: ?>
                <?php $no = 1; $total_tagihan = 0; foreach ($customers as $c): 
                    $total_tagihan += $c['tagihan'] ?? 0;
                ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($c['nama'] ?? '') ?></td>
                        <td><?= htmlspecialchars($c['alamat'] ?? '') ?></td>
                        <td><?= htmlspecialchars($c['no_hp'] ?? '') ?></td>
                        <td><?= htmlspecialchars($c['periode'] ?? '-') ?></td>
                        <td><?= formatRupiah($c['tagihan'] ?? 0) ?></td>
                        <td class="<?= strtolower(str_replace(' ', '', $c['status'] ?? 'Belum Bayar')) ?>">
                            <?= $c['status'] ?? 'Belum Bayar' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!empty($customers)): ?>
                    <tr style="font-weight:bold; background:#f0f0f0;">
                        <td colspan="5" style="text-align:right;">TOTAL</td>
                        <td><?= formatRupiah($total_tagihan) ?></td>
                        <td></td>
                    </tr>
                <?php endif; ?>
            <?php endif; ?>
        </tbody>
    </table>
    <p style="margin-top:20px;">* Laporan ini dihasilkan secara otomatis oleh sistem Smart Elektronik.</p>
</body>
</html>