<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$nama = $_SESSION['nama'];
$username = $_SESSION['username'];

$total_users = 0;
$res = $conn->query("SELECT COUNT(*) as total FROM users");
if ($res) $total_users = $res->fetch_assoc()['total'];

$total_products = 0;
$res2 = $conn->query("SELECT COUNT(*) as total FROM products");
if ($res2) $total_products = $res2->fetch_assoc()['total'];

$featured_count = 0;
$res3 = $conn->query("SELECT COUNT(*) as total FROM products WHERE is_featured = 1");
if ($res3) $featured_count = $res3->fetch_assoc()['total'];

$total_transactions = 0;
$res4 = $conn->query("SELECT COUNT(*) as total FROM transactions");
if ($res4) $total_transactions = $res4->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Smart Elektronik</title>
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
        .navbar .nav-link {
            background: #1a6fb0;
            color: #fff;
        }
        .navbar .nav-link:hover { background: #0a3d6b; }
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        .welcome {
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        .welcome h3 { font-size: 26px; color: #0a3d6b; }
        .welcome p { color: #555; margin-top: 5px; }
        .card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .card {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            text-align: center;
        }
        .card .icon { font-size: 40px; margin-bottom: 10px; }
        .card .number { font-size: 28px; font-weight: 700; color: #1a6fb0; }
        .card .label { color: #666; margin-top: 5px; }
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
        .menu-list ul li a { color: #0a3d6b; text-decoration: none; }
        .menu-list ul li a:hover { text-decoration: underline; }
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
            <a href="products.php" class="nav-link">📦 Produk</a>
            <a href="internet_customers.php" style="color:#fff; background:#1a6fb0; padding:6px 15px; border-radius:20px; text-decoration:none;">🌐 Tagihan Internet</a>
            <a href="transactions.php" class="nav-link">📊 Transaksi</a>
            <span class="role-badge">Admin</span>
            <a href="../logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="welcome">
            <h3>Dashboard Admin</h3>
            <p>Selamat datang, <?= htmlspecialchars($nama) ?> (<?= htmlspecialchars($username) ?>)</p>
            <a href="../index.php" class="btn-back">← Kembali ke Toko</a>
        </div>

        <div class="card-grid">
            <div class="card">
                <div class="icon">👥</div>
                <div class="number"><?= $total_users ?></div>
                <div class="label">Total User</div>
            </div>
            <div class="card">
                <div class="icon">📦</div>
                <div class="number"><?= $total_products ?></div>
                <div class="label">Total Produk</div>
            </div>
            <div class="card">
                <div class="icon">⭐</div>
                <div class="number"><?= $featured_count ?></div>
                <div class="label">Produk Unggulan</div>
            </div>
            <div class="card">
                <div class="icon">📊</div>
                <div class="number"><?= $total_transactions ?></div>
                <div class="label">Total Transaksi</div>
            </div>
        </div>

        <div class="menu-list">
            <h4>📌 Menu Admin</h4>
            <ul>
                <li><a href="products.php">📦 Manajemen Produk (CRUD + Unggulan)</a></li>
                <li><a href="transactions.php">📊 Laporan Transaksi</a></li>
                <li>👥 Manajemen User (Tambah/Edit/Hapus) - Coming Soon</li>
                <li>⚙️ Pengaturan Sistem - Coming Soon</li>
            </ul>
        </div>
    </div>
</body>
</html>