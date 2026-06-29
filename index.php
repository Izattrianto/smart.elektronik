<?php
session_start();
require_once 'config/database.php';

// Ambil produk unggulan (is_featured = 1) dari database
$query = "SELECT * FROM products WHERE is_featured = 1 ORDER BY id DESC";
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
    <title>Smart Elektronik - Toko Elektronik Cerdas</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f7fc;
            color: #333;
            line-height: 1.6;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* HEADER */
        header {
            background: linear-gradient(135deg, #0a3d6b, #1a6fb0);
            color: #fff;
            padding: 20px 0;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }
        header .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .logo h1 {
            font-size: 28px;
            font-weight: 700;
            letter-spacing: 1px;
        }
        .logo span { color: #ffd700; }

        nav ul {
            display: flex;
            list-style: none;
            gap: 25px;
            align-items: center;
        }
        nav ul li a {
            color: #fff;
            text-decoration: none;
            font-weight: 500;
            font-size: 18px;
            transition: color 0.3s;
        }
        nav ul li a:hover { color: #ffd700; }

        .btn-login-nav {
            background: #ffd700;
            color: #0a3d6b !important;
            padding: 6px 18px;
            border-radius: 30px;
            font-weight: 700 !important;
        }
        .btn-login-nav:hover {
            background: #f0c000;
            color: #0a3d6b !important;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .user-info .role-badge {
            background: #ffd700;
            color: #0a3d6b;
            padding: 4px 14px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 14px;
            text-transform: capitalize;
        }
        .user-info a {
            color: #fff;
            text-decoration: none;
            background: #e74c3c;
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 14px;
            transition: 0.3s;
        }
        .user-info a:hover { background: #c0392b; }

        /* BANNER */
        .banner {
            background: linear-gradient(135deg, #1a6fb0, #0a3d6b);
            color: #fff;
            padding: 40px 20px;
            margin: 30px 0;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }
        .banner h2 { font-size: 32px; margin-bottom: 10px; }
        .banner p { font-size: 18px; opacity: 0.9; }

        /* PRODUK */
        .section-title {
            font-size: 28px;
            margin: 30px 0 20px;
            border-left: 5px solid #1a6fb0;
            padding-left: 15px;
            color: #0a3d6b;
        }
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }
        .product-card {
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            display: flex;
            flex-direction: column;
            position: relative;
        }
        .product-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.15);
        }
        .product-card img {
            width: 100%;
            height: 220px;
            object-fit: cover;
            background: #e9ecef;
        }
        .product-card .no-image {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 220px;
            background: #e9ecef;
            color: #999;
            font-size: 16px;
        }
        .product-info {
            padding: 18px 20px 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .product-info h3 {
            font-size: 20px;
            margin-bottom: 6px;
            color: #0a3d6b;
        }
        .product-info .deskripsi {
            font-size: 14px;
            color: #666;
            margin-bottom: 12px;
            flex: 1;
        }
        .product-info .harga {
            font-size: 22px;
            font-weight: 700;
            color: #1a6fb0;
            margin-bottom: 15px;
        }
        .btn-beli {
            background: #ffd700;
            color: #0a3d6b;
            border: none;
            padding: 12px 0;
            font-size: 16px;
            font-weight: 600;
            border-radius: 30px;
            cursor: pointer;
            transition: background 0.3s, transform 0.2s;
            width: 100%;
            text-align: center;
        }
        .btn-beli:hover {
            background: #f0c000;
            transform: scale(1.02);
        }
        .featured-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            background: #ffd700;
            color: #0a3d6b;
            padding: 4px 14px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 13px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }

        /* FOOTER */
        footer {
            background: #0a3d6b;
            color: #ddd;
            padding: 30px 0;
            margin-top: 30px;
        }
        footer .container {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
        }
        footer .footer-col h4 {
            color: #fff;
            margin-bottom: 10px;
            font-size: 18px;
        }
        footer .footer-col p, footer .footer-col a {
            color: #bbb;
            text-decoration: none;
            line-height: 1.8;
        }
        footer .footer-col a:hover { color: #ffd700; }
        footer .copyright {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #1a6fb0;
            margin-top: 20px;
            width: 100%;
            color: #aaa;
            font-size: 14px;
        }

        .empty-msg {
            text-align: center;
            padding: 60px 20px;
            background: #fff;
            border-radius: 12px;
            color: #888;
            font-size: 18px;
            margin-bottom: 40px;
        }

        @media (max-width: 768px) {
            header .container {
                flex-direction: column;
                gap: 15px;
            }
            nav ul {
                gap: 15px;
                flex-wrap: wrap;
                justify-content: center;
            }
            .banner h2 { font-size: 24px; }
            .product-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            }
        }
        @media (max-width: 480px) {
            .product-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <!-- HEADER -->
    <header>
        <div class="container">
            <div class="logo">
                <h1>⚡ Smart<span>Elektronik</span></h1>
            </div>
            <nav>
                <ul>
                    <li><a href="#">Home</a></li>
                    <li><a href="#">Produk</a></li>
                    <li><a href="#">Tentang</a></li>
                    <li><a href="#">Kontak</a></li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="user-info">
                            <span>Halo, <strong><?= htmlspecialchars($_SESSION['nama']) ?></strong></span>
                            <span class="role-badge"><?= $_SESSION['role'] ?></span>
                            <a href="<?= $_SESSION['role'] ?>/dashboard.php">Dashboard</a>
                            <a href="logout.php">Logout</a>
                        </li>
                    <?php else: ?>
                        <li><a href="login.php" class="btn-login-nav">Login</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <!-- MAIN CONTENT -->
    <div class="container">
        <div class="banner">
            <h2>✨ Diskon Spesial Akhir Tahun!</h2>
            <p>Dapatkan potongan harga hingga 30% untuk semua produk smart electronics. Belanja sekarang!</p>
        </div>

        <h2 class="section-title">⭐ Produk Unggulan</h2>
        <?php if (empty($products)): ?>
            <div class="empty-msg">
                <p>😕 Belum ada produk unggulan.</p>
                <p style="font-size:14px; margin-top:10px;">Silakan admin menandai produk sebagai unggulan di dashboard admin.</p>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product): 
                    // Tentukan path gambar
                    $image_path = !empty($product['gambar']) && file_exists('uploads/' . $product['gambar']) 
                        ? 'uploads/' . $product['gambar'] 
                        : 'https://via.placeholder.com/300x300?text=No+Image';
                ?>
                    <div class="product-card">
                        <div class="featured-badge">⭐ Unggulan</div>
                        <img src="<?= $image_path ?>" alt="<?= htmlspecialchars($product['nama']) ?>">
                        <div class="product-info">
                            <h3><?= htmlspecialchars($product['nama']) ?></h3>
                            <p class="deskripsi"><?= htmlspecialchars($product['deskripsi']) ?></p>
                            <div class="harga"><?= formatRupiah($product['harga']) ?></div>
                            <button class="btn-beli">Beli Sekarang</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- FOOTER -->
    <footer>
        <div class="container">
            <div class="footer-col">
                <h4>Smart Elektronik</h4>
                <p>Jalan Teknologi No. 123, Jakarta<br>Email: info@smartelektronik.com<br>Telepon: (021) 1234-5678</p>
            </div>
            <div class="footer-col">
                <h4>Informasi</h4>
                <a href="#">Tentang Kami</a><br>
                <a href="#">Cara Pembelian</a><br>
                <a href="#">Kebijakan Privasi</a><br>
                <a href="#">Hubungi Kami</a>
            </div>
            <div class="footer-col">
                <h4>Ikuti Kami</h4>
                <a href="#">Instagram</a><br>
                <a href="#">Facebook</a><br>
                <a href="#">YouTube</a><br>
                <a href="#">TikTok</a>
            </div>
            <div class="copyright">
                &copy; 2025 Smart Elektronik. All rights reserved.
            </div>
        </div>
    </footer>
</body>
</html>