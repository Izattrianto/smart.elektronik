<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'smart_elektronik';

$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) die("Koneksi gagal: " . $conn->connect_error);

$conn->query("CREATE DATABASE IF NOT EXISTS $dbname");
$conn->select_db($dbname);

// Tabel users
$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','karyawan','teknisi','user') NOT NULL,
    nama VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Tabel products (dengan stok)
$conn->query("CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(255) NOT NULL,
    harga INT NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    gambar VARCHAR(255) DEFAULT NULL,
    deskripsi TEXT,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Cek dan tambah kolom is_featured jika belum ada
$check_col = $conn->query("SHOW COLUMNS FROM products LIKE 'is_featured'");
if ($check_col->num_rows == 0) {
    $conn->query("ALTER TABLE products ADD COLUMN is_featured TINYINT(1) NOT NULL DEFAULT 0");
}

// Cek dan tambah kolom stok jika belum ada
$check_stok = $conn->query("SHOW COLUMNS FROM products LIKE 'stok'");
if ($check_stok->num_rows == 0) {
    $conn->query("ALTER TABLE products ADD COLUMN stok INT NOT NULL DEFAULT 0 AFTER harga");
}

// Tabel transactions
$conn->query("CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(50) UNIQUE NOT NULL,
    customer_name VARCHAR(100),
    total_price INT NOT NULL,
    payment_method VARCHAR(50) NOT NULL DEFAULT 'Tunai',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_by INT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
)");

// Cek dan tambah kolom payment_method jika belum ada
$check_col2 = $conn->query("SHOW COLUMNS FROM transactions LIKE 'payment_method'");
if ($check_col2->num_rows == 0) {
    $conn->query("ALTER TABLE transactions ADD COLUMN payment_method VARCHAR(50) NOT NULL DEFAULT 'Tunai' AFTER total_price");
}

// Tabel transaction_items
$conn->query("CREATE TABLE IF NOT EXISTS transaction_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT,
    product_id INT,
    quantity INT NOT NULL,
    price INT NOT NULL,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
)");

// Data contoh users
$check = $conn->query("SELECT COUNT(*) as total FROM users");
$row = $check->fetch_assoc();
if ($row['total'] == 0) {
    $users = [
        ['admin', 'admin123', 'admin', 'Administrator'],
        ['karyawan', 'karyawan123', 'karyawan', 'Karyawan Toko'],
        ['teknisi', 'teknisi123', 'teknisi', 'Teknisi Service'],
        ['user', 'user123', 'user', 'Pelanggan Setia']
    ];
    $stmt = $conn->prepare("INSERT INTO users (username, password, role, nama) VALUES (?, ?, ?, ?)");
    foreach ($users as $u) {
        $hash = password_hash($u[1], PASSWORD_DEFAULT);
        $stmt->bind_param("ssss", $u[0], $hash, $u[2], $u[3]);
        $stmt->execute();
    }
    $stmt->close();
}

// Data contoh produk (dengan stok)
$check_prod = $conn->query("SELECT COUNT(*) as total FROM products");
$prod_row = $check_prod->fetch_assoc();
if ($prod_row['total'] == 0) {
    $products = [
        ['Smartphone Galaxy S24', 12999000, 10, 'galaxy_s24.jpg', 'Layar Dynamic AMOLED 2X, kamera 200MP', 1],
        ['Smartwatch Pro 5', 3499000, 15, 'watch_pro5.jpg', 'Layar selalu menyala, monitor detak jantung', 1],
        ['Laptop Ultra Slim X', 15750000, 5, 'laptop_x.jpg', 'Intel Core i7, RAM 16GB, SSD 512GB', 0],
        ['Tablet Tab S9', 9899000, 8, 'tab_s9.jpg', 'Layar 11", S Pen included', 0],
        ['Headphone ANC', 2199000, 20, 'headphone.jpg', 'Noise cancelling, baterai 40 jam', 0]
    ];
    $stmt = $conn->prepare("INSERT INTO products (nama, harga, stok, gambar, deskripsi, is_featured) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($products as $p) {
        $stmt->bind_param("siissi", $p[0], $p[1], $p[2], $p[3], $p[4], $p[5]);
        $stmt->execute();
    }
    $stmt->close();
}

// Di dalam config/database.php, setelah tabel transaction_items, tambahkan:

// Tabel internet_customers
$conn->query("CREATE TABLE IF NOT EXISTS internet_customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    alamat TEXT NOT NULL,
    no_hp VARCHAR(20) NOT NULL,
    package VARCHAR(50) NOT NULL DEFAULT 'Standar',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Tabel internet_bills
$conn->query("CREATE TABLE IF NOT EXISTS internet_bills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    bulan VARCHAR(20) NOT NULL,
    tahun YEAR NOT NULL,
    tagihan INT NOT NULL,
    status ENUM('Belum Bayar','Sudah Bayar','Pending') NOT NULL DEFAULT 'Belum Bayar',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES internet_customers(id) ON DELETE CASCADE
)");

$conn->query("CREATE TABLE IF NOT EXISTS internet_customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    alamat VARCHAR(255) NOT NULL,   -- Ganti lokasi menjadi alamat
    no_hp VARCHAR(20) NOT NULL,
    tagihan INT NOT NULL,
    status ENUM('Belum Bayar','Sudah Bayar') NOT NULL DEFAULT 'Belum Bayar',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Tambahkan setelah tabel products
$conn->query("CREATE TABLE IF NOT EXISTS internet_customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    lokasi VARCHAR(255) NOT NULL,
    no_hp VARCHAR(20) NOT NULL,
    tagihan INT NOT NULL,
    status ENUM('Belum Bayar','Sudah Bayar') NOT NULL DEFAULT 'Belum Bayar',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
// Cek dan tambah kolom tagihan jika belum ada
$check_tagihan = $conn->query("SHOW COLUMNS FROM internet_customers LIKE 'tagihan'");
if ($check_tagihan->num_rows == 0) {
    $conn->query("ALTER TABLE internet_customers ADD COLUMN tagihan INT NOT NULL DEFAULT 0 AFTER no_hp");
}
// Cek dan tambah kolom periode jika belum ada
$check_periode = $conn->query("SHOW COLUMNS FROM internet_customers LIKE 'periode'");
if ($check_periode->num_rows == 0) {
    $conn->query("ALTER TABLE internet_customers ADD COLUMN periode VARCHAR(20) DEFAULT NULL AFTER no_hp");
}
?>