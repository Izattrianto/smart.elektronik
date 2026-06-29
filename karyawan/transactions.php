<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'karyawan') {
    header('Location: ../index.php');
    exit;
}

// Ambil parameter filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_type = isset($_GET['filter_type']) ? $_GET['filter_type'] : 'today';
$custom_date = isset($_GET['custom_date']) ? $_GET['custom_date'] : '';

// Bangun kondisi WHERE
$where_conditions = [];

if ($search) {
    $search_escaped = $conn->real_escape_string($search);
    $where_conditions[] = "(t.invoice_number LIKE '%$search_escaped%' OR t.customer_name LIKE '%$search_escaped%')";
}

switch ($filter_type) {
    case 'today':
        $where_conditions[] = "DATE(t.created_at) = CURDATE()";
        break;
    case 'month':
        $where_conditions[] = "MONTH(t.created_at) = MONTH(CURDATE()) AND YEAR(t.created_at) = YEAR(CURDATE())";
        break;
    case 'year':
        $where_conditions[] = "YEAR(t.created_at) = YEAR(CURDATE())";
        break;
    case 'custom':
        if ($custom_date) {
            $custom_date_escaped = $conn->real_escape_string($custom_date);
            $where_conditions[] = "DATE(t.created_at) = '$custom_date_escaped'";
        }
        break;
    default:
        $where_conditions[] = "DATE(t.created_at) = CURDATE()";
}

$where_sql = '';
if (!empty($where_conditions)) {
    $where_sql = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Query untuk mengambil transaksi dengan filter
$query = "SELECT t.*, u.nama as kasir FROM transactions t 
          LEFT JOIN users u ON t.created_by = u.id
          $where_sql
          ORDER BY t.created_at DESC";
$result = $conn->query($query);
$transactions = [];
while ($row = $result->fetch_assoc()) {
    $transactions[] = $row;
}

// Hitung total pendapatan dan jumlah transaksi
$total_income = 0;
$total_count = count($transactions);
foreach ($transactions as $t) {
    $total_income += $t['total_price'];
}

// Hitung total item terjual (quantity dari semua transaksi dalam periode)
$total_items = 0;
if (!empty($transactions)) {
    $ids = array_column($transactions, 'id');
    $ids_str = implode(',', $ids);
    $qty_query = "SELECT SUM(quantity) as total_qty FROM transaction_items WHERE transaction_id IN ($ids_str)";
    $qty_result = $conn->query($qty_query);
    if ($qty_result) {
        $total_items = $qty_result->fetch_assoc()['total_qty'] ?? 0;
    }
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
    <title>Riwayat Transaksi - Karyawan</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background: #f4f7fc;
        }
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
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .header-page {
            background: #fff;
            padding: 20px 30px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        .header-page h3 { color: #0a3d6b; margin-bottom: 15px; }
        .filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: center;
        }
        .filter-form select, .filter-form input {
            padding: 8px 15px;
            border: 1px solid #ccc;
            border-radius: 30px;
            font-size: 16px;
        }
        .filter-form button {
            background: #1a6fb0;
            color: #fff;
            border: none;
            padding: 8px 20px;
            border-radius: 30px;
            cursor: pointer;
        }
        .filter-form button:hover { background: #0a3d6b; }
        .summary {
            display: flex;
            gap: 30px;
            margin: 20px 0;
            flex-wrap: wrap;
        }
        .summary-item {
            background: #f8f9fa;
            padding: 12px 20px;
            border-radius: 8px;
            border-left: 4px solid #1a6fb0;
        }
        .summary-item .label { font-size: 14px; color: #555; }
        .summary-item .value { font-size: 22px; font-weight: 700; color: #0a3d6b; }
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
        .btn-print {
            background: #1a6fb0;
            color: #fff;
            border: none;
            padding: 4px 12px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 13px;
        }
        .btn-print:hover { background: #0a3d6b; }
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
        .reset-link {
            color: #1a6fb0;
            text-decoration: none;
        }
        .reset-link:hover { text-decoration: underline; }
        @media (max-width: 768px) {
            .filter-form { flex-direction: column; align-items: stretch; }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>⚡ Smart<span>Elektronik</span></h2>
        <div class="user-info">
            <span>Halo, <strong><?= htmlspecialchars($_SESSION['nama']) ?></strong></span>
            <a href="products.php" style="color:#fff; background:#1a6fb0; padding:6px 15px; border-radius:20px; text-decoration:none;">📦 Produk</a>
            <a href="transaction_add.php" style="color:#fff; background:#1a6fb0; padding:6px 15px; border-radius:20px; text-decoration:none;">🧾 Buat Nota</a>
            <a href="transactions.php" style="color:#fff; background:#1a6fb0; padding:6px 15px; border-radius:20px; text-decoration:none;">📋 Riwayat</a>
            <span class="role-badge">Karyawan</span>
            <a href="../logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="header-page">
            <h3>📋 Riwayat Transaksi</h3>
            <form class="filter-form" method="GET" action="">
                <select name="filter_type">
                    <option value="today" <?= $filter_type == 'today' ? 'selected' : '' ?>>Hari Ini</option>
                    <option value="month" <?= $filter_type == 'month' ? 'selected' : '' ?>>Bulan Ini</option>
                    <option value="year" <?= $filter_type == 'year' ? 'selected' : '' ?>>Tahun Ini</option>
                    <option value="custom" <?= $filter_type == 'custom' ? 'selected' : '' ?>>Pilih Tanggal</option>
                </select>
                <input type="date" name="custom_date" value="<?= htmlspecialchars($custom_date) ?>" <?= $filter_type == 'custom' ? '' : 'disabled' ?>>
                <input type="text" name="search" placeholder="Cari invoice / pelanggan..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit">🔍 Filter</button>
                <?php if ($search || $filter_type != 'today'): ?>
                    <a href="transactions.php" class="reset-link">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <?php if (!empty($transactions)): ?>
            <div class="summary">
                <div class="summary-item">
                    <div class="label">Total Transaksi</div>
                    <div class="value"><?= $total_count ?></div>
                </div>
                <div class="summary-item">
                    <div class="label">Total Pendapatan</div>
                    <div class="value"><?= formatRupiah($total_income) ?></div>
                </div>
                <div class="summary-item">
                    <div class="label">Total Item Terjual</div>
                    <div class="value"><?= $total_items ?></div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (empty($transactions)): ?>
            <div class="empty-msg">Belum ada transaksi untuk periode ini.</div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Pelanggan</th>
                        <th>Total</th>
                        <th>Metode</th>
                        <th>Kasir</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $t): ?>
                        <tr>
                            <td><strong><?= $t['invoice_number'] ?></strong></td>
                            <td><?= htmlspecialchars($t['customer_name']) ?></td>
                            <td><?= formatRupiah($t['total_price']) ?></td>
                            <td><?= htmlspecialchars($t['payment_method']) ?></td>
                            <td><?= htmlspecialchars($t['kasir']) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></td>
                            <td>
                                <a href="transaction_print.php?id=<?= $t['id'] ?>" class="btn-print" target="_blank">🖨️ Cetak</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <a href="dashboard.php" class="btn-back">← Kembali ke Dashboard</a>
    </div>

    <script>
        // Enable/disable custom date input berdasarkan pilihan filter
        document.querySelector('select[name="filter_type"]').addEventListener('change', function() {
            const dateInput = document.querySelector('input[name="custom_date"]');
            if (this.value === 'custom') {
                dateInput.disabled = false;
            } else {
                dateInput.disabled = true;
            }
        });
    </script>
</body>
</html>