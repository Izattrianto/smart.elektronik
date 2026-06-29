<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'karyawan') {
    header('Location: ../index.php');
    exit;
}

// Inisialisasi keranjang
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Tambah produk ke keranjang (dari modal atau URL)
if (isset($_GET['add'])) {
    $product_id = (int)$_GET['add'];
    if ($product_id > 0) {
        // Ambil stok produk dari database
        $stmt = $conn->prepare("SELECT id, nama, harga, stok FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
        $stmt->close();

        if ($product) {
            // Cek apakah produk sudah ada di keranjang
            $found = false;
            $current_qty = 0;
            foreach ($_SESSION['cart'] as &$item) {
                if ($item['id'] == $product_id) {
                    $current_qty = $item['qty'];
                    $found = true;
                    break;
                }
            }

            // Cek apakah stok mencukupi untuk penambahan
            if ($product['stok'] <= 0) {
                $error = "Stok produk '{$product['nama']}' habis!";
            } elseif ($found && $current_qty >= $product['stok']) {
                $error = "Stok produk '{$product['nama']}' tidak mencukupi (tersisa: {$product['stok']})";
            } else {
                if ($found) {
                    // Tambah quantity
                    foreach ($_SESSION['cart'] as &$item) {
                        if ($item['id'] == $product_id) {
                            $item['qty']++;
                            break;
                        }
                    }
                } else {
                    // Tambah produk baru ke keranjang
                    $_SESSION['cart'][] = [
                        'id' => $product['id'],
                        'nama' => $product['nama'],
                        'harga' => $product['harga'],
                        'qty' => 1
                    ];
                }
            }
        }
    }
    // Redirect untuk menghilangkan parameter add
    header('Location: transaction_add.php' . (isset($error) ? '?error=' . urlencode($error) : ''));
    exit;
}

// Tampilkan error dari URL (jika ada)
if (isset($_GET['error'])) {
    $error = urldecode($_GET['error']);
}

// Hapus item
if (isset($_GET['remove'])) {
    $index = (int)$_GET['remove'];
    if (isset($_SESSION['cart'][$index])) {
        unset($_SESSION['cart'][$index]);
        $_SESSION['cart'] = array_values($_SESSION['cart']);
    }
    header('Location: transaction_add.php');
    exit;
}

// Update quantity
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST['qty'] as $index => $qty) {
        $qty = (int)$qty;
        if ($qty <= 0) {
            unset($_SESSION['cart'][$index]);
        } else {
            $_SESSION['cart'][$index]['qty'] = $qty;
        }
    }
    $_SESSION['cart'] = array_values($_SESSION['cart']);
    header('Location: transaction_add.php');
    exit;
}

// Simpan transaksi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_transaction'])) {
    $customer_name = trim($_POST['customer_name']);
    $payment_method = $_POST['payment_method'] ?? 'Tunai';
    if (empty($customer_name)) {
        $error = 'Nama pelanggan harus diisi!';
    } elseif (empty($_SESSION['cart'])) {
        $error = 'Keranjang kosong!';
    } else {
        // Cek stok untuk setiap item di keranjang
        $error = '';
        $stmt_cek = $conn->prepare("SELECT id, nama, stok FROM products WHERE id = ?");
        foreach ($_SESSION['cart'] as $item) {
            $stmt_cek->bind_param("i", $item['id']);
            $stmt_cek->execute();
            $result_cek = $stmt_cek->get_result();
            $row_cek = $result_cek->fetch_assoc();
            if (!$row_cek) {
                $error = "Produk tidak ditemukan!";
                break;
            }
            if ($row_cek['stok'] < $item['qty']) {
                $error = "Stok produk '{$row_cek['nama']}' tidak mencukupi (tersisa: {$row_cek['stok']})";
                break;
            }
        }
        $stmt_cek->close();

        if (!$error) {
            $total = 0;
            foreach ($_SESSION['cart'] as $item) {
                $total += $item['harga'] * $item['qty'];
            }
            $invoice = 'INV-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
            $user_id = $_SESSION['user_id'];
            $stmt = $conn->prepare("INSERT INTO transactions (invoice_number, customer_name, total_price, payment_method, created_by) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssisi", $invoice, $customer_name, $total, $payment_method, $user_id);
            if ($stmt->execute()) {
                $transaction_id = $stmt->insert_id;
                $stmt->close();

                // Insert items
                $stmt_item = $conn->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                foreach ($_SESSION['cart'] as $item) {
                    $stmt_item->bind_param("iiii", $transaction_id, $item['id'], $item['qty'], $item['harga']);
                    $stmt_item->execute();
                }
                $stmt_item->close();

                // Kurangi stok produk
                $update_stok = $conn->prepare("UPDATE products SET stok = stok - ? WHERE id = ?");
                foreach ($_SESSION['cart'] as $item) {
                    $update_stok->bind_param("ii", $item['qty'], $item['id']);
                    $update_stok->execute();
                }
                $update_stok->close();

                $_SESSION['cart'] = [];
                header("Location: transaction_print.php?id=$transaction_id");
                exit;
            } else {
                $error = 'Gagal menyimpan transaksi: ' . $conn->error;
            }
        }
    }
}

// Hitung total sementara
$total_cart = 0;
foreach ($_SESSION['cart'] as $item) {
    $total_cart += $item['harga'] * $item['qty'];
}

function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Untuk modal search produk (ambil juga gambar dan stok)
$search_modal = isset($_GET['search_modal']) ? trim($_GET['search_modal']) : '';
$product_query = "SELECT id, nama, harga, gambar, stok FROM products";
if ($search_modal) {
    $product_query .= " WHERE nama LIKE '%" . $conn->real_escape_string($search_modal) . "%'";
}
$product_query .= " ORDER BY id DESC";
$product_result = $conn->query($product_query);
$products_modal = [];
while ($row = $product_result->fetch_assoc()) {
    $products_modal[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Nota - Karyawan</title>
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
            max-width: 1000px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .card {
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .card h3 { color: #0a3d6b; margin-bottom: 15px; }
        .table-cart {
            width: 100%;
            border-collapse: collapse;
        }
        .table-cart th {
            background: #0a3d6b;
            color: #fff;
            padding: 10px;
            text-align: left;
        }
        .table-cart td {
            padding: 10px;
            border-bottom: 1px solid #eee;
        }
        .table-cart .qty-input {
            width: 60px;
            padding: 5px;
            border: 1px solid #ccc;
            border-radius: 6px;
            text-align: center;
        }
        .btn-remove {
            background: #e74c3c;
            color: #fff;
            border: none;
            padding: 4px 10px;
            border-radius: 20px;
            cursor: pointer;
            text-decoration: none;
            font-size: 13px;
        }
        .btn-remove:hover { background: #c0392b; }
        .btn-update {
            background: #1a6fb0;
            color: #fff;
            border: none;
            padding: 8px 20px;
            border-radius: 30px;
            cursor: pointer;
        }
        .btn-update:hover { background: #0a3d6b; }
        .btn-submit {
            background: #ffd700;
            color: #0a3d6b;
            border: none;
            padding: 12px 30px;
            border-radius: 30px;
            font-weight: 700;
            font-size: 16px;
            cursor: pointer;
        }
        .btn-submit:hover { background: #f0c000; }
        .btn-find-product {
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
        .btn-find-product:hover { background: #0a3d6b; }
        .form-group {
            margin: 15px 0;
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: center;
        }
        .form-group label {
            font-weight: 600;
            margin-right: 5px;
        }
        .form-group input, .form-group select {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 16px;
            flex: 1;
            min-width: 200px;
        }
        .total-display {
            font-size: 24px;
            font-weight: 700;
            color: #1a6fb0;
        }
        .btn-back {
            display: inline-block;
            margin-top: 20px;
            color: #1a6fb0;
            text-decoration: none;
        }
        .btn-back:hover { text-decoration: underline; }
        .error {
            background: #ffe0e0;
            color: #b00020;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 15px;
        }
        .empty-cart {
            text-align: center;
            padding: 30px;
            color: #888;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
            overflow-y: auto;
            padding: 20px;
        }
        .modal.show { display: flex; }
        .modal-content {
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            width: 100%;
            max-width: 650px;
            max-height: 80vh;
            overflow-y: auto;
            position: relative;
            animation: slideDown 0.3s ease;
        }
        @keyframes slideDown {
            from { transform: translateY(-30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .modal-content .close {
            position: sticky;
            top: 0;
            float: right;
            font-size: 28px;
            font-weight: 700;
            color: #888;
            cursor: pointer;
            background: #fff;
            padding: 0 10px;
        }
        .modal-content .close:hover { color: #333; }
        .modal-content h3 { color: #0a3d6b; margin-bottom: 15px; }
        .modal-search {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }
        .modal-search input {
            flex: 1;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 30px;
            font-size: 16px;
        }
        .modal-search button {
            background: #1a6fb0;
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 30px;
            cursor: pointer;
        }
        .modal-search button:hover { background: #0a3d6b; }
        .modal-product-list {
            list-style: none;
            padding: 0;
        }
        .modal-product-list li {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px;
            border-bottom: 1px solid #eee;
            gap: 12px;
        }
        .modal-product-list li:last-child { border: none; }
        .modal-product-list .product-thumb {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            background: #e9ecef;
            flex-shrink: 0;
        }
        .modal-product-list .product-info {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .modal-product-list .product-name { font-weight: 600; }
        .modal-product-list .product-price { color: #1a6fb0; font-size: 14px; }
        .modal-product-list .product-stok {
            font-size: 13px;
            color: #555;
        }
        .modal-product-list .product-stok.habisi { color: #e74c3c; font-weight: 700; }
        .modal-product-list .product-stok.sedikit { color: #f39c12; font-weight: 700; }
        .modal-product-list .product-stok.banyak { color: #27ae60; font-weight: 700; }
        .btn-add-to-cart {
            background: #ffd700;
            color: #0a3d6b;
            border: none;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            font-size: 13px;
            white-space: nowrap;
        }
        .btn-add-to-cart:hover { background: #f0c000; }
        .btn-add-to-cart.disabled {
            opacity: 0.5;
            cursor: not-allowed;
            background: #ccc;
            color: #666;
        }
        .modal-empty {
            text-align: center;
            padding: 20px;
            color: #888;
        }
        @media print { .no-print { display: none; } }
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
        <div class="card">
            <h3>🧾 Buat Nota Penjualan</h3>
            <?php if (isset($error)): ?>
                <div class="error"><?= $error ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label>Nama Pelanggan</label>
                    <input type="text" name="customer_name" placeholder="Masukkan nama pelanggan" required>
                </div>
                <div class="form-group">
                    <label>Metode Pembayaran</label>
                    <select name="payment_method">
                        <option value="Tunai">💵 Tunai</option>
                        <option value="Debit">💳 Debit</option>
                        <option value="Kredit">💳 Kredit</option>
                        <option value="QRIS">📱 QRIS</option>
                        <option value="Transfer Bank">🏦 Transfer Bank</option>
                    </select>
                </div>

                <?php if (empty($_SESSION['cart'])): ?>
                    <div class="empty-cart">🛒 Keranjang kosong.</div>
                    <div style="margin-top:15px;">
                        <button type="button" class="btn-find-product" onclick="openModal()">🔍 Cari Produk</button>
                    </div>
                <?php else: ?>
                    <div style="margin-bottom:15px;">
                        <button type="button" class="btn-find-product" onclick="openModal()">🔍 Cari & Tambah Produk Lain</button>
                    </div>
                    <table class="table-cart">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Harga</th>
                                <th>Qty</th>
                                <th>Subtotal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($_SESSION['cart'] as $index => $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['nama']) ?></td>
                                    <td><?= formatRupiah($item['harga']) ?></td>
                                    <td>
                                        <input type="number" name="qty[<?= $index ?>]" value="<?= $item['qty'] ?>" min="1" class="qty-input">
                                    </td>
                                    <td><?= formatRupiah($item['harga'] * $item['qty']) ?></td>
                                    <td>
                                        <a href="?remove=<?= $index ?>" class="btn-remove">Hapus</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div style="margin: 15px 0;">
                        <button type="submit" name="update_cart" class="btn-update">🔄 Update Keranjang</button>
                    </div>
                    <div style="text-align:right; font-size:20px; margin:10px 0;">
                        <strong>Total: </strong><span class="total-display"><?= formatRupiah($total_cart) ?></span>
                    </div>
                    <button type="submit" name="submit_transaction" class="btn-submit">💾 Simpan & Cetak Nota</button>
                <?php endif; ?>
            </form>

            <?php if (!empty($_SESSION['cart'])): ?>
                <div style="margin-top:10px;">
                    <button type="button" class="btn-find-product" onclick="openModal()">🔍 Cari Produk Lain</button>
                </div>
            <?php endif; ?>

            <a href="products.php" class="btn-back">← Kembali ke Daftar Produk</a>
        </div>
    </div>

    <!-- MODAL CARI PRODUK -->
    <div id="productModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h3>🔍 Cari Produk</h3>
            <form method="GET" action="transaction_add.php" class="modal-search">
                <input type="text" name="search_modal" placeholder="Cari nama produk..." value="<?= htmlspecialchars($search_modal) ?>">
                <button type="submit">Cari</button>
                <?php if ($search_modal): ?>
                    <a href="transaction_add.php" style="display:flex; align-items:center; color:#1a6fb0; text-decoration:none;">Reset</a>
                <?php endif; ?>
            </form>

            <ul class="modal-product-list">
                <?php if (empty($products_modal)): ?>
                    <li class="modal-empty">Tidak ada produk ditemukan.</li>
                <?php else: ?>
                    <?php foreach ($products_modal as $p): 
                        $image_path = '../uploads/' . $p['gambar'];
                        $image_url = (file_exists($image_path) && $p['gambar']) ? $image_path : 'https://via.placeholder.com/60x60?text=No+Image';
                        $stok_class = '';
                        $stok_label = "Stok: {$p['stok']}";
                        if ($p['stok'] <= 0) {
                            $stok_class = 'habisi';
                            $stok_label = 'Stok Habis!';
                        } elseif ($p['stok'] <= 5) {
                            $stok_class = 'sedikit';
                            $stok_label = "Stok: {$p['stok']} (tersisa sedikit)";
                        } else {
                            $stok_class = 'banyak';
                        }
                        $disabled = ($p['stok'] <= 0) ? 'disabled' : '';
                    ?>
                        <li>
                            <img src="<?= $image_url ?>" alt="<?= htmlspecialchars($p['nama']) ?>" class="product-thumb">
                            <div class="product-info">
                                <span class="product-name"><?= htmlspecialchars($p['nama']) ?></span>
                                <span class="product-price"><?= formatRupiah($p['harga']) ?></span>
                                <span class="product-stok <?= $stok_class ?>"><?= $stok_label ?></span>
                            </div>
                            <?php if ($disabled): ?>
                                <span class="btn-add-to-cart disabled">🚫 Habis</span>
                            <?php else: ?>
                                <a href="?add=<?= $p['id'] ?>" class="btn-add-to-cart">➕ Tambah</a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>
    </div>

    <script>
        function openModal() {
            document.getElementById('productModal').classList.add('show');
        }
        function closeModal() {
            document.getElementById('productModal').classList.remove('show');
        }
        window.onclick = function(event) {
            if (event.target === document.getElementById('productModal')) {
                closeModal();
            }
        }
        <?php if (isset($_GET['search_modal'])): ?>
            window.onload = function() { openModal(); };
        <?php endif; ?>
    </script>
</body>
</html>