<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$customer_id = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;
if ($customer_id <= 0) {
    header('Location: internet_customers.php');
    exit;
}

// Ambil data pelanggan
$stmt = $conn->prepare("SELECT * FROM internet_customers WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$customer) {
    header('Location: internet_customers.php');
    exit;
}

// Ambil tagihan pelanggan
$stmt = $conn->prepare("SELECT * FROM internet_bills WHERE customer_id = ? ORDER BY tahun DESC, bulan DESC");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$bills = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Bulan
$months = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tagihan Internet - <?= htmlspecialchars($customer['nama']) ?></title>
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
        }
        .header-page h3 { color: #0a3d6b; }
        .header-page .sub { color: #555; margin-top: 5px; }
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
        table {
            width: 100%;
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            border-collapse: collapse;
        }
        th { background: #0a3d6b; color: #fff; padding: 12px 15px; text-align: left; }
        td { padding: 12px 15px; border-bottom: 1px solid #eee; }
        tr:hover { background: #f8f9fa; }
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }
        .status-badge.belum { background: #ffe0e0; color: #b00020; }
        .status-badge.sudah { background: #e0ffe0; color: #008000; }
        .status-badge.pending { background: #fff3cd; color: #856404; }
        .btn-edit { background: #1a6fb0; color: #fff; padding: 4px 12px; border-radius: 20px; text-decoration: none; font-size: 13px; }
        .btn-edit:hover { background: #0a3d6b; }
        .btn-delete { background: #e74c3c; color: #fff; padding: 4px 12px; border-radius: 20px; text-decoration: none; font-size: 13px; }
        .btn-delete:hover { background: #c0392b; }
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
        .empty-msg { text-align: center; padding: 40px; background: #fff; border-radius: 12px; }
        .customer-info {
            background: #f8f9fa;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .customer-info span { font-weight: 600; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>⚡ Smart<span>Elektronik</span></h2>
        <div class="user-info">
            <span>Halo, <strong><?= htmlspecialchars($_SESSION['nama']) ?></strong></span>
            <a href="products.php" style="color:#fff; background:#1a6fb0; padding:6px 15px; border-radius:20px; text-decoration:none;">📦 Produk</a>
            <a href="internet_customers.php" style="color:#fff; background:#1a6fb0; padding:6px 15px; border-radius:20px; text-decoration:none;">🌐 Tagihan RT/RW Net</a>
            <a href="transactions.php" style="color:#fff; background:#1a6fb0; padding:6px 15px; border-radius:20px; text-decoration:none;">📊 Transaksi</a>
            <span class="role-badge">Admin</span>
            <a href="../logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="header-page">
            <h3>📋 Tagihan Internet - <?= htmlspecialchars($customer['nama']) ?></h3>
            <div class="sub">Pelanggan: <?= htmlspecialchars($customer['nama']) ?> | Paket: <?= htmlspecialchars($customer['package']) ?> | No HP: <?= htmlspecialchars($customer['no_hp']) ?></div>
            <div style="margin-top:15px;">
                <a href="internet_bill_add.php?customer_id=<?= $customer_id ?>" class="btn-add">+ Tambah Tagihan</a>
            </div>
        </div>

        <div class="customer-info">
            <div><span>Alamat:</span> <?= htmlspecialchars($customer['alamat']) ?></div>
        </div>

        <?php if (empty($bills)): ?>
            <div class="empty-msg">Belum ada tagihan untuk pelanggan ini.</div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Bulan</th>
                        <th>Tahun</th>
                        <th>Tagihan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bills as $b): 
                        $status_class = strtolower(str_replace(' ', '', $b['status']));
                    ?>
                        <tr>
                            <td><?= $months[(int)$b['bulan'] - 1] ?></td>
                            <td><?= $b['tahun'] ?></td>
                            <td><?= formatRupiah($b['tagihan']) ?></td>
                            <td>
                                <span class="status-badge <?= $status_class ?>"><?= $b['status'] ?></span>
                            </td>
                            <td>
                                <a href="internet_bill_edit.php?id=<?= $b['id'] ?>&customer_id=<?= $customer_id ?>" class="btn-edit">✏️ Edit</a>
                                <a href="internet_bill_delete.php?id=<?= $b['id'] ?>&customer_id=<?= $customer_id ?>" class="btn-delete" onclick="return confirm('Yakin hapus tagihan ini?')">🗑️ Hapus</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <a href="internet_customers.php" class="btn-back">← Kembali ke Daftar Pelanggan</a>
    </div>
</body>
</html>