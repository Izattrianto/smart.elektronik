<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$nama = $_SESSION['nama'];
$username = $_SESSION['username'];

// Ambil keyword filter dari URL
$filter_nama = isset($_GET['filter_nama']) ? trim($_GET['filter_nama']) : '';
$filter_alamat = isset($_GET['filter_alamat']) ? trim($_GET['filter_alamat']) : '';

// Ambil periode untuk tampilan (bisa juga untuk filter)
$bulan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('m');
$tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');

// Bangun query dengan filter nama dan alamat
$query = "SELECT * FROM internet_customers WHERE 1=1";
if (!empty($filter_nama)) {
    $escaped_nama = $conn->real_escape_string($filter_nama);
    $query .= " AND nama LIKE '%$escaped_nama%'";
}
if (!empty($filter_alamat)) {
    $escaped_alamat = $conn->real_escape_string($filter_alamat);
    $query .= " AND alamat LIKE '%$escaped_alamat%'";
}
$query .= " ORDER BY id DESC";

$result = $conn->query($query);
$customers = [];
while ($row = $result->fetch_assoc()) {
    $customers[] = $row;
}

function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tagihan Internet - Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #f4f7fc; }
        .navbar {
            background: #0a3d6b;
            color: #fff;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .navbar h2 { font-size: 22px; }
        .navbar h2 span { color: #ffd700; }
        .navbar .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }
        .navbar .user-info .role-badge {
            background: #ffd700;
            color: #0a3d6b;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 600;
        }
        .navbar a {
            color: #fff;
            text-decoration: none;
            background: #e74c3c;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 14px;
        }
        .navbar a:hover { background: #c0392b; }
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        .header-page {
            background: #fff;
            padding: 20px 30px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        .header-page h3 { color: #0a3d6b; }
        .filter-form {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        .filter-form input, .filter-form select {
            padding: 8px 15px;
            border: 1px solid #ccc;
            border-radius: 30px;
            font-size: 16px;
            min-width: 150px;
        }
        .filter-form button {
            background: #1a6fb0;
            color: #fff;
            border: none;
            padding: 8px 20px;
            border-radius: 30px;
            cursor: pointer;
            font-size: 16px;
        }
        .filter-form button:hover { background: #0a3d6b; }
        .filter-form .reset-link {
            color: #1a6fb0;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 30px;
            border: 1px solid #1a6fb0;
        }
        .filter-form .reset-link:hover {
            background: #1a6fb0;
            color: #fff;
        }
        .btn-add {
            background: #1a6fb0;
            color: #fff;
            border: none;
            padding: 10px 25px;
            border-radius: 30px;
            font-size: 16px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-add:hover { background: #0a3d6b; }
        .btn-export {
            background: #27ae60;
            color: #fff;
            border: none;
            padding: 10px 25px;
            border-radius: 30px;
            font-size: 16px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-export:hover { background: #219a52; }
        table {
            width: 100%;
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            border-collapse: collapse;
        }
        th {
            background: #0a3d6b;
            color: #fff;
            padding: 12px 15px;
            text-align: left;
        }
        td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }
        tr:hover { background: #f8f9fa; }
        .btn-edit {
            background: #1a6fb0;
            color: #fff;
            padding: 4px 12px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 13px;
        }
        .btn-edit:hover { background: #0a3d6b; }
        .btn-delete {
            background: #e74c3c;
            color: #fff;
            padding: 4px 12px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 13px;
        }
        .btn-delete:hover { background: #c0392b; }
        
        /* Status Badge */
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            display: inline-block;
        }
        .status-badge.belum {
            background: #ffe0e0;
            color: #b00020;
        }
        .status-badge.sudah {
            background: #e0ffe0;
            color: #008000;
        }
        
        .btn-back {
            display: inline-block;
            margin-top: 20px;
            background: #1a6fb0;
            color: #fff;
            padding: 8px 20px;
            border-radius: 20px;
            text-decoration: none;
        }
        .btn-back:hover { background: #0a3d6b; }
        .empty-msg {
            text-align: center;
            padding: 40px;
            background: #fff;
            border-radius: 12px;
        }
        .table-responsive { overflow-x: auto; }
        .export-section {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
            background: #f8f9fa;
            padding: 12px 20px;
            border-radius: 12px;
            margin-top: 10px;
        }
        .export-section label { font-weight: 600; }
        @media (max-width: 768px) {
            .header-page { flex-direction: column; align-items: stretch; }
            .filter-form { flex-direction: column; align-items: stretch; }
            .filter-form input { min-width: auto; }
            .export-section { flex-direction: column; align-items: stretch; }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>⚡ Smart<span>Elektronik</span></h2>
        <div class="user-info">
            <span>Halo, <strong><?= htmlspecialchars($nama) ?></strong></span>
            <a href="products.php" style="color:#fff; background:#1a6fb0; padding:6px 15px; border-radius:20px; text-decoration:none;">📦 Produk</a>
            <a href="internet_customers.php" style="color:#fff; background:#1a6fb0; padding:6px 15px; border-radius:20px; text-decoration:none;">🌐 Tagihan Internet</a>
            <a href="transactions.php" style="color:#fff; background:#1a6fb0; padding:6px 15px; border-radius:20px; text-decoration:none;">📊 Transaksi</a>
            <span class="role-badge">Admin</span>
            <a href="../logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="header-page">
            <h3>🌐 Daftar Tagihan Internet</h3>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <form class="filter-form" method="GET" action="">
                    <input type="text" name="filter_nama" placeholder="Cari nama pelanggan..." value="<?= htmlspecialchars($filter_nama) ?>">
                    <input type="text" name="filter_alamat" placeholder="Cari alamat..." value="<?= htmlspecialchars($filter_alamat) ?>">
                    <button type="submit">🔍 Cari</button>
                    <?php if (!empty($filter_nama) || !empty($filter_alamat)): ?>
                        <a href="internet_customers.php" class="reset-link">Reset</a>
                    <?php endif; ?>
                </form>
                <a href="internet_customer_add.php" class="btn-add">+ Tambah Pelanggan</a>
            </div>
        </div>

        <!-- Form Export Excel dengan Pilihan Bulan & Tahun -->
        <div class="export-section">
            <label>📤 Export Excel</label>
            <form method="GET" action="export_internet_excel.php" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                <select name="bulan">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= ($m == $bulan) ? 'selected' : '' ?>>
                            <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                        </option>
                    <?php endfor; ?>
                </select>
                <select name="tahun">
                    <?php for ($y = date('Y') - 5; $y <= date('Y') + 1; $y++): ?>
                        <option value="<?= $y ?>" <?= ($y == $tahun) ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
                <button type="submit" class="btn-export">📥 Export Excel</button>
            </form>
        </div>

        <?php if (empty($customers)): ?>
            <div class="empty-msg">Belum ada data pelanggan internet.</div>
        <?php else: ?>
            <div class="table-responsive">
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
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($customers as $c): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($c['nama'] ?? '') ?></td>
                                <td><?= htmlspecialchars($c['alamat'] ?? '') ?></td>
                                <td><?= htmlspecialchars($c['no_hp'] ?? '') ?></td>
                                <td><?= htmlspecialchars($c['periode'] ?? '-') ?></td>
                                <td><?= formatRupiah($c['tagihan'] ?? 0) ?></td>
                                <td>
                                    <?php 
                                        $status = $c['status'] ?? 'Belum Bayar';
                                        $status_class = ($status == 'Sudah Bayar') ? 'sudah' : 'belum';
                                    ?>
                                    <span class="status-badge <?= $status_class ?>">
                                        <?= $status ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="internet_customer_edit.php?id=<?= $c['id'] ?>" class="btn-edit">✏️ Edit</a>
                                    <a href="internet_customer_delete.php?id=<?= $c['id'] ?>" class="btn-delete" onclick="return confirm('Yakin hapus data ini?')">🗑️ Hapus</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <a href="dashboard.php" class="btn-back">← Kembali ke Dashboard</a>
    </div>
</body>
</html>