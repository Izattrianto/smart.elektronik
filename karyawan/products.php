<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'karyawan') {
    header('Location: ../index.php');
    exit;
}

$nama = $_SESSION['nama'];
$username = $_SESSION['username'];

// Ambil keyword search
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$query = "SELECT * FROM products";
if ($search) {
    $query .= " WHERE nama LIKE '%" . $conn->real_escape_string($search) . "%'";
}
$query .= " ORDER BY id DESC";
$result = $conn->query($query);
$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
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
    <title>Daftar Produk - Karyawan</title>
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
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        .header-page h3 { color: #0a3d6b; }
        .search-form {
            display: flex;
            gap: 10px;
        }
        .search-form input {
            padding: 8px 15px;
            border: 1px solid #ccc;
            border-radius: 30px;
            font-size: 16px;
            width: 250px;
        }
        .search-form button {
            background: #1a6fb0;
            color: #fff;
            border: none;
            padding: 8px 20px;
            border-radius: 30px;
            cursor: pointer;
        }
        .search-form button:hover { background: #0a3d6b; }
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 20px;
        }
        .product-card {
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            transition: 0.3s;
        }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
        .product-card img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            background: #e9ecef;
        }
        .product-card .info {
            padding: 15px;
        }
        .product-card .info h4 { font-size: 16px; color: #0a3d6b; }
        .product-card .info p { font-size: 13px; color: #666; margin: 5px 0; }
        .product-card .info .harga { font-weight: 700; color: #1a6fb0; font-size: 18px; }
        .product-card .actions {
            padding: 10px 15px;
            border-top: 1px solid #eee;
        }
        .btn-add-cart {
            background: #ffd700;
            color: #0a3d6b;
            border: none;
            padding: 8px 0;
            width: 100%;
            border-radius: 30px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }
        .btn-add-cart:hover { background: #f0c000; }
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
        .no-image {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 150px;
            background: #e9ecef;
            color: #999;
            font-size: 14px;
        }
        .empty-msg {
            text-align: center;
            padding: 40px;
            background: #fff;
            border-radius: 12px;
        }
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
        <div class="header-page">
            <h3>📦 Daftar Produk</h3>
            <form class="search-form" method="GET" action="">
                <input type="text" name="search" placeholder="Cari produk..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit">🔍</button>
                <?php if ($search): ?>
                    <a href="products.php" style="color:#1a6fb0; text-decoration:none; display:flex; align-items:center;">Reset</a>
                <?php endif; ?>
            </form>
            <a href="transaction_add.php" style="background:#1a6fb0; color:#fff; padding:8px 20px; border-radius:30px; text-decoration:none;">🛒 Lihat Nota</a>
        </div>

        <?php if (empty($products)): ?>
            <div class="empty-msg">Tidak ada produk ditemukan.</div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $p): ?>
                    <div class="product-card">
                        <?php if ($p['gambar'] && file_exists("../uploads/" . $p['gambar'])): ?>
                            <img src="../uploads/<?= $p['gambar'] ?>" alt="<?= $p['nama'] ?>">
                        <?php else: ?>
                            <div class="no-image">📷 No Image</div>
                        <?php endif; ?>
                        <div class="info">
                            <h4><?= htmlspecialchars($p['nama']) ?></h4>
                            <p><?= htmlspecialchars($p['deskripsi']) ?></p>
                            <div class="harga"><?= formatRupiah($p['harga']) ?></div>
                        </div>
                        <div class="actions">
                            <a href="transaction_add.php?add=<?= $p['id'] ?>" class="btn-add-cart" style="display:block; text-align:center; text-decoration:none;">➕ Tambah ke Nota</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <a href="dashboard.php" class="btn-back">← Kembali ke Dashboard</a>
    </div>
</body>
</html>