<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'karyawan') {
    header('Location: ../index.php');
    exit;
}

$nama = $_SESSION['nama'];
$username = $_SESSION['username'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Karyawan Dashboard - Smart Elektronik</title>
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
        }
        .navbar .user-info .role-badge {
            background: #ffd700;
            color: #0a3d6b;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 600;
            text-transform: capitalize;
        }
        .navbar a {
            color: #fff;
            text-decoration: none;
            background: #e74c3c;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 14px;
            transition: 0.3s;
        }
        .navbar a:hover { background: #c0392b; }
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .welcome {
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        .welcome h3 { font-size: 26px; color: #0a3d6b; }
        .welcome p { color: #555; margin-top: 5px; }
        .menu-list {
            background: #fff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            margin-top: 20px;
        }
        .menu-list h4 { color: #0a3d6b; margin-bottom: 10px; }
        .menu-list ul { list-style: none; padding: 0; }
        .menu-list ul li { padding: 8px 0; border-bottom: 1px solid #eee; }
        .menu-list ul li:last-child { border: none; }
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
    </style>
</head>
<body>
    <div class="navbar">
        <h2>⚡ Smart<span>Elektronik</span></h2>
        <div class="user-info">
            <span>Halo, <strong><?= htmlspecialchars($nama) ?></strong></span>
            <a href="products.php" style="color:#fff; background:#1a6fb0; padding:6px 15px; border-radius:20px; text-decoration:none;">📦 Produk</a>
            <a href="transaction_add.php" style="color:#fff; background:#1a6fb0; padding:6px 15px; border-radius:20px; text-decoration:none;">🧾 Buat Nota</a>
            <a href="transactions.php" style="color:#fff; background:#1a6fb0; padding:6px 15px; border-radius:20px; text-decoration:none;">📋 Riwayat</a>
            <span class="role-badge">Karyawan</span>
            <a href="../logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="welcome">
            <h3>Dashboard Karyawan</h3>
            <p>Selamat datang, <?= htmlspecialchars($nama) ?> (<?= htmlspecialchars($username) ?>)</p>
            <a href="../index.php" class="btn-back">← Kembali ke Toko</a>
        </div>

        <div class="menu-list">
            <h4>📌 Menu Karyawan</h4>
            <ul>
                <li>🛍️ Transaksi Penjualan</li>
                <li>📋 Cek Stok Barang</li>
                <li>📝 Input Pesanan Pelanggan</li>
                <li>📦 Bantuan Pengiriman</li>
            </ul>
        </div>
    </div>
</body>
</html>