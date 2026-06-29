<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$nama = $_SESSION['nama'];
$username = $_SESSION['username'];

$result = $conn->query("SELECT * FROM products ORDER BY id DESC");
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
    <title>Manajemen Produk - Admin</title>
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
        }
        .header-page h3 { color: #0a3d6b; }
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
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 25px;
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
            height: 180px;
            object-fit: cover;
            background: #e9ecef;
        }
        .product-card .info { padding: 15px; }
        .product-card .info h4 { font-size: 18px; color: #0a3d6b; }
        .product-card .info p { font-size: 14px; color: #666; margin: 5px 0; }
        .product-card .info .harga { font-weight: 700; color: #1a6fb0; font-size: 20px; }
        .product-card .info .stok { font-size: 14px; color: #555; margin-top: 5px; }
        .product-card .actions {
            padding: 10px 15px;
            border-top: 1px solid #eee;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }
        .product-card .actions a {
            padding: 4px 12px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 13px;
            color: #fff;
        }
        .btn-edit { background: #1a6fb0; }
        .btn-edit:hover { background: #0a3d6b; }
        .btn-delete { background: #e74c3c; }
        .btn-delete:hover { background: #c0392b; }
        .btn-featured {
            background: #ffd700;
            color: #0a3d6b !important;
        }
        .btn-featured:hover { background: #f0c000; }
        .btn-unfeature {
            background: #e74c3c;
            color: #fff !important;
        }
        .btn-unfeature:hover { background: #c0392b; }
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
            height: 180px;
            background: #e9ecef;
            color: #999;
            font-size: 14px;
        }
        .featured-star { color: #ffd700; font-size: 18px; }
        .stok-low { color: #e74c3c; font-weight: 700; }
        .stok-medium { color: #f39c12; font-weight: 700; }
        .stok-high { color: #27ae60; font-weight: 700; }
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
            <h3>📦 Daftar Produk</h3>
            <a href="product_add.php" class="btn-add">+ Tambah Produk</a>
        </div>

        <?php if (empty($products)): ?>
            <p style="text-align:center; padding:40px; background:#fff; border-radius:12px;">Belum ada produk.</p>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $p): 
                    $stok_class = '';
                    if ($p['stok'] <= 0) $stok_class = 'stok-low';
                    elseif ($p['stok'] <= 5) $stok_class = 'stok-medium';
                    else $stok_class = 'stok-high';
                ?>
                    <div class="product-card">
                        <?php if ($p['gambar'] && file_exists("../uploads/" . $p['gambar'])): ?>
                            <img src="../uploads/<?= $p['gambar'] ?>" alt="<?= $p['nama'] ?>">
                        <?php else: ?>
                            <div class="no-image">📷 Tidak ada gambar</div>
                        <?php endif; ?>
                        <div class="info">
                            <h4><?= htmlspecialchars($p['nama']) ?>
                                <?php if ($p['is_featured']): ?>
                                    <span class="featured-star">⭐</span>
                                <?php endif; ?>
                            </h4>
                            <p><?= htmlspecialchars($p['deskripsi']) ?></p>
                            <div class="harga"><?= formatRupiah($p['harga']) ?></div>
                            <div class="stok <?= $stok_class ?>">Stok: <?= $p['stok'] ?></div>
                        </div>
                        <div class="actions">
                            <a href="toggle_featured.php?id=<?= $p['id'] ?>" class="<?= $p['is_featured'] ? 'btn-unfeature' : 'btn-featured' ?>">
                                <?= $p['is_featured'] ? '⭐ Hapus Unggulan' : '⭐ Jadikan Unggulan' ?>
                            </a>
                            <a href="product_edit.php?id=<?= $p['id'] ?>" class="btn-edit">✏️ Edit</a>
                            <a href="product_delete.php?id=<?= $p['id'] ?>" class="btn-delete" onclick="return confirm('Yakin hapus produk ini?')">🗑️ Hapus</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <a href="dashboard.php" class="btn-back">← Kembali ke Dashboard</a>
    </div>
</body>
</html>