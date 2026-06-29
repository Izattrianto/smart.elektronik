<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header('Location: products.php'); exit; }

$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();
$stmt->close();

if (!$product) { header('Location: products.php'); exit; }

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama']);
    $harga = (int) str_replace('.', '', $_POST['harga']);
    $stok = (int) $_POST['stok'];
    $deskripsi = trim($_POST['deskripsi']);
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $gambar_lama = $product['gambar'];

    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['gambar']['tmp_name'];
        $file_name = time() . '_' . basename($_FILES['gambar']['name']);
        $upload_dir = '../uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        if (move_uploaded_file($file_tmp, $upload_dir . $file_name)) {
            if ($gambar_lama && file_exists($upload_dir . $gambar_lama)) {
                unlink($upload_dir . $gambar_lama);
            }
            $gambar = $file_name;
        } else {
            $error = 'Gagal upload gambar.';
        }
    } else {
        $gambar = $gambar_lama;
    }

    if (empty($nama) || $harga <= 0 || $stok < 0) {
        $error = 'Nama, harga, dan stok harus diisi dengan benar.';
    }

    if (!$error) {
        $stmt = $conn->prepare("UPDATE products SET nama=?, harga=?, stok=?, gambar=?, deskripsi=?, is_featured=? WHERE id=?");
        $stmt->bind_param("siissii", $nama, $harga, $stok, $gambar, $deskripsi, $is_featured, $id);
        if ($stmt->execute()) {
            $success = 'Produk berhasil diupdate!';
            $product['nama'] = $nama;
            $product['harga'] = $harga;
            $product['stok'] = $stok;
            $product['deskripsi'] = $deskripsi;
            $product['gambar'] = $gambar;
            $product['is_featured'] = $is_featured;
        } else {
            $error = 'Gagal update produk: ' . $conn->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk - Admin</title>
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
        .container { max-width: 600px; margin: 40px auto; padding: 0 20px; }
        .card {
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        .card h3 { color: #0a3d6b; margin-bottom: 20px; }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 5px; }
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 16px;
        }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .form-group .checkbox-label {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 400;
        }
        .form-group .checkbox-label input { width: auto; }
        .btn-submit {
            background: #1a6fb0;
            color: #fff;
            border: none;
            padding: 12px 25px;
            border-radius: 30px;
            font-size: 16px;
            cursor: pointer;
        }
        .btn-submit:hover { background: #0a3d6b; }
        .btn-back {
            display: inline-block;
            margin-top: 15px;
            color: #1a6fb0;
            text-decoration: none;
        }
        .btn-back:hover { text-decoration: underline; }
        .error { color: #b00020; background: #ffe0e0; padding: 10px; border-radius: 6px; margin-bottom: 15px; }
        .success { color: #008000; background: #e0ffe0; padding: 10px; border-radius: 6px; margin-bottom: 15px; }
        .current-image { margin: 10px 0; }
        .current-image img { max-width: 150px; max-height: 150px; border-radius: 8px; }
    </style>
</head>
<body>
    <div class="navbar">
        <h2>⚡ Smart<span>Elektronik</span></h2>
        <div class="user-info">
            <span>Halo, <strong><?= htmlspecialchars($_SESSION['nama']) ?></strong></span>
            <a href="products.php" style="color:#fff; background:#1a6fb0; padding:6px 15px; border-radius:20px; text-decoration:none;">📦 Produk</a>
            <a href="transactions.php" style="color:#fff; background:#1a6fb0; padding:6px 15px; border-radius:20px; text-decoration:none;">📊 Transaksi</a>
            <span class="role-badge">Admin</span>
            <a href="../logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="card">
            <h3>✏️ Edit Produk</h3>
            <?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
            <?php if ($success): ?><div class="success"><?= $success ?></div><?php endif; ?>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Nama Produk</label>
                    <input type="text" name="nama" value="<?= htmlspecialchars($product['nama']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Harga (Rp)</label>
                    <input type="text" name="harga" value="<?= $product['harga'] ?>" required>
                </div>
                <div class="form-group">
                    <label>Stok</label>
                    <input type="number" name="stok" value="<?= $product['stok'] ?>" min="0" required>
                </div>
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="deskripsi"><?= htmlspecialchars($product['deskripsi']) ?></textarea>
                </div>
                <div class="form-group">
                    <label>Gambar Saat Ini</label>
                    <?php if ($product['gambar'] && file_exists("../uploads/" . $product['gambar'])): ?>
                        <div class="current-image">
                            <img src="../uploads/<?= $product['gambar'] ?>" alt="Gambar produk">
                        </div>
                    <?php else: ?>
                        <p>Tidak ada gambar</p>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label>Ganti Gambar (kosongkan jika tidak ingin mengganti)</label>
                    <input type="file" name="gambar" accept="image/*">
                </div>
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_featured" value="1" <?= $product['is_featured'] ? 'checked' : '' ?>> ⭐ Produk Unggulan
                    </label>
                </div>
                <button type="submit" class="btn-submit">Update Produk</button>
            </form>
            <a href="products.php" class="btn-back">← Kembali ke Daftar Produk</a>
        </div>
    </div>
</body>
</html>