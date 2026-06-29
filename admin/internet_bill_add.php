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

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bulan = $_POST['bulan'];
    $tahun = $_POST['tahun'];
    $tagihan = (int) str_replace('.', '', $_POST['tagihan']);
    $status = $_POST['status'];

    if (empty($bulan) || empty($tahun) || $tagihan <= 0) {
        $error = 'Semua field harus diisi dengan benar!';
    } else {
        $stmt = $conn->prepare("INSERT INTO internet_bills (customer_id, bulan, tahun, tagihan, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("isis", $customer_id, $bulan, $tahun, $tagihan, $status);
        if ($stmt->execute()) {
            $success = 'Tagihan berhasil ditambahkan!';
        } else {
            $error = 'Gagal menambah tagihan: ' . $conn->error;
        }
        $stmt->close();
    }
}

$months = [
    '1' => 'Januari', '2' => 'Februari', '3' => 'Maret', '4' => 'April',
    '5' => 'Mei', '6' => 'Juni', '7' => 'Juli', '8' => 'Agustus',
    '9' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Tagihan - <?= htmlspecialchars($customer['nama']) ?></title>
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
        .card .sub { color: #555; margin-bottom: 20px; }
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
            <span class="role-badge">Admin</span>
            <a href="../logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="card">
            <h3>➕ Tambah Tagihan</h3>
            <div class="sub">Pelanggan: <strong><?= htmlspecialchars($customer['nama']) ?></strong> | Paket: <?= htmlspecialchars($customer['package']) ?></div>
            <?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
            <?php if ($success): ?><div class="success"><?= $success ?></div><?php endif; ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label>Bulan</label>
                    <select name="bulan" required>
                        <?php foreach ($months as $key => $val): ?>
                            <option value="<?= $key ?>"><?= $val ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Tahun</label>
                    <select name="tahun" required>
                        <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                            <option value="<?= $y ?>" <?= $y == date('Y') ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Tagihan (Rp)</label>
                    <input type="text" name="tagihan" placeholder="Contoh: 350000" required>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" required>
                        <option value="Belum Bayar">Belum Bayar</option>
                        <option value="Sudah Bayar">Sudah Bayar</option>
                        <option value="Pending">Pending</option>
                    </select>
                </div>
                <button type="submit" class="btn-submit">Simpan Tagihan</button>
            </form>
            <a href="internet_bills.php?customer_id=<?= $customer_id ?>" class="btn-back">← Kembali ke Tagihan</a>
        </div>
    </div>
</body>
</html>