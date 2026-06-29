<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: internet_customers.php');
    exit;
}

$stmt = $conn->prepare("SELECT * FROM internet_customers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$customer = $result->fetch_assoc();
$stmt->close();

if (!$customer) {
    header('Location: internet_customers.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama']);
    $alamat = trim($_POST['alamat']);
    $no_hp = trim($_POST['no_hp']);
    $periode = trim($_POST['periode']);
    $tagihan = (int) str_replace('.', '', $_POST['tagihan']);
    $status = $_POST['status'];

    if (empty($nama) || empty($alamat) || empty($no_hp) || empty($periode) || $tagihan <= 0) {
        $error = 'Semua field harus diisi dengan benar!';
    } else {
        $stmt = $conn->prepare("UPDATE internet_customers SET nama=?, alamat=?, no_hp=?, periode=?, tagihan=?, status=? WHERE id=?");
        $stmt->bind_param("ssssisi", $nama, $alamat, $no_hp, $periode, $tagihan, $status, $id);
        if ($stmt->execute()) {
            $success = 'Data pelanggan berhasil diupdate!';
            $customer['nama'] = $nama;
            $customer['alamat'] = $alamat;
            $customer['no_hp'] = $no_hp;
            $customer['periode'] = $periode;
            $customer['tagihan'] = $tagihan;
            $customer['status'] = $status;
        } else {
            $error = 'Gagal update: ' . $conn->error;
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
    <title>Edit Pelanggan Internet - Admin</title>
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
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 16px;
        }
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
    </style>
</head>
<body>
    <div class="navbar">
        <h2>⚡ Smart<span>Elektronik</span></h2>
        <div class="user-info">
            <span>Halo, <strong><?= htmlspecialchars($_SESSION['nama']) ?></strong></span>
            <a href="internet_customers.php" style="color:#fff; background:#1a6fb0; padding:6px 15px; border-radius:20px; text-decoration:none;">🌐 Tagihan</a>
            <span class="role-badge">Admin</span>
            <a href="../logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="card">
            <h3>✏️ Edit Pelanggan Internet</h3>
            <?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
            <?php if ($success): ?><div class="success"><?= $success ?></div><?php endif; ?>
            <form method="POST">
                <div class="form-group">
                    <label>Nama Pelanggan</label>
                    <input type="text" name="nama" value="<?= htmlspecialchars($customer['nama'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <input type="text" name="alamat" value="<?= htmlspecialchars($customer['alamat'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>No HP</label>
                    <input type="text" name="no_hp" value="<?= htmlspecialchars($customer['no_hp'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Periode Tagihan</label>
                    <input type="text" name="periode" value="<?= htmlspecialchars($customer['periode'] ?? '') ?>" placeholder="Contoh: Januari 2024" required>
                </div>
                <div class="form-group">
                    <label>Tagihan (Rp)</label>
                    <input type="text" name="tagihan" value="<?= $customer['tagihan'] ?? '' ?>" required>
                </div>
                <div class="form-group">
                    <label>Status Pembayaran</label>
                    <select name="status">
                        <option value="Belum Bayar" <?= (isset($customer['status']) && $customer['status'] == 'Belum Bayar') ? 'selected' : '' ?>>Belum Bayar</option>
                        <option value="Sudah Bayar" <?= (isset($customer['status']) && $customer['status'] == 'Sudah Bayar') ? 'selected' : '' ?>>Sudah Bayar</option>
                    </select>
                </div>
                <button type="submit" class="btn-submit">Update</button>
            </form>
            <a href="internet_customers.php" class="btn-back">← Kembali ke Daftar</a>
        </div>
    </div>
</body>
</html>