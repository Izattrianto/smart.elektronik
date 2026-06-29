<?php
session_start();
require_once 'config/database.php';

// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];
    $nama = trim($_POST['nama']);

    // Validasi
    if (empty($username) || empty($password) || empty($confirm_password) || empty($role) || empty($nama)) {
        $error = 'Semua field harus diisi!';
    } elseif ($password !== $confirm_password) {
        $error = 'Password dan konfirmasi password tidak cocok!';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } else {
        // Cek apakah username sudah ada
        $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check->bind_param("s", $username);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $error = 'Username sudah digunakan!';
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            // Insert user
            $stmt = $conn->prepare("INSERT INTO users (username, password, role, nama) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $username, $hashed_password, $role, $nama);
            if ($stmt->execute()) {
                $success = 'Registrasi berhasil! Silakan login.';
                // Kosongkan form (opsional)
                $username = $password = $confirm_password = $role = $nama = '';
            } else {
                $error = 'Gagal registrasi: ' . $conn->error;
            }
            $stmt->close();
        }
        $check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - Smart Elektronik</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background: linear-gradient(135deg, #0a3d6b, #1a6fb0);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .register-container {
            background: #fff;
            border-radius: 12px;
            padding: 40px 35px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .register-container h2 {
            text-align: center;
            color: #0a3d6b;
            margin-bottom: 10px;
            font-size: 28px;
        }
        .register-container .sub {
            text-align: center;
            color: #666;
            margin-bottom: 25px;
            font-size: 14px;
        }
        .register-container .logo {
            text-align: center;
            font-size: 48px;
            margin-bottom: 10px;
        }
        .form-group {
            margin-bottom: 18px;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 16px;
            transition: 0.3s;
        }
        .form-group input:focus, .form-group select:focus {
            border-color: #1a6fb0;
            outline: none;
            box-shadow: 0 0 0 3px rgba(26,111,176,0.2);
        }
        .btn-register {
            width: 100%;
            padding: 12px;
            background: #ffd700;
            color: #0a3d6b;
            border: none;
            border-radius: 30px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.3s;
        }
        .btn-register:hover {
            background: #f0c000;
        }
        .error {
            background: #ffe0e0;
            color: #b00020;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 15px;
            text-align: center;
        }
        .success {
            background: #e0ffe0;
            color: #008000;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 15px;
            text-align: center;
        }
        .login-link {
            text-align: center;
            margin-top: 18px;
            font-size: 14px;
        }
        .login-link a {
            color: #1a6fb0;
            text-decoration: none;
            font-weight: 600;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
        .role-info {
            margin-top: 15px;
            font-size: 13px;
            color: #888;
            text-align: center;
            border-top: 1px solid #eee;
            padding-top: 15px;
        }
        .role-info span {
            display: inline-block;
            margin: 0 4px;
            background: #f0f0f0;
            padding: 2px 10px;
            border-radius: 12px;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 12px;
            color: #1a6fb0;
            text-decoration: none;
            font-size: 14px;
        }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="logo">📝</div>
        <h2>Buat Akun Baru</h2>
        <p class="sub">Daftar sebagai member Smart Elektronik</p>

        <?php if ($error): ?>
            <div class="error"><?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success"><?= $success ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama" placeholder="Masukkan nama lengkap" value="<?= isset($nama) ? htmlspecialchars($nama) : '' ?>" required>
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="Pilih username" value="<?= isset($username) ? htmlspecialchars($username) : '' ?>" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Minimal 6 karakter" required>
            </div>
            <div class="form-group">
                <label>Konfirmasi Password</label>
                <input type="password" name="confirm_password" placeholder="Ulangi password" required>
            </div>
            <div class="form-group">
                <label>Pilih Role</label>
                <select name="role" required>
                    <option value="">-- Pilih Role --</option>
                    <option value="admin" <?= (isset($role) && $role == 'admin') ? 'selected' : '' ?>>Admin</option>
                    <option value="karyawan" <?= (isset($role) && $role == 'karyawan') ? 'selected' : '' ?>>Karyawan</option>
                    <option value="teknisi" <?= (isset($role) && $role == 'teknisi') ? 'selected' : '' ?>>Teknisi</option>
                    <option value="user" <?= (isset($role) && $role == 'user') ? 'selected' : '' ?>>User (Pelanggan)</option>
                </select>
            </div>
            <button type="submit" class="btn-register">Daftar Sekarang</button>
        </form>

        <div class="role-info">
            <strong>Role yang tersedia:</strong><br>
            <span>admin</span> <span>karyawan</span> <span>teknisi</span> <span>user</span>
        </div>
        <div class="login-link">
            Sudah punya akun? <a href="login.php">Login di sini</a>
        </div>
        <a href="index.php" class="back-link">← Kembali ke Toko</a>
    </div>
</body>
</html>