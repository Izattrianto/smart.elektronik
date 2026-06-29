<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

// Cek struktur tabel saat ini
$result = $conn->query("DESCRIBE internet_customers");
$columns = [];
while ($row = $result->fetch_assoc()) {
    $columns[] = $row['Field'];
}

echo "<h2>Struktur Tabel Saat Ini:</h2>";
echo "<pre>";
print_r($columns);
echo "</pre>";

// Tambahkan kolom yang hilang
$missing = [];

if (!in_array('alamat', $columns)) {
    $missing[] = 'alamat';
    $conn->query("ALTER TABLE internet_customers ADD COLUMN alamat VARCHAR(255) NOT NULL AFTER nama");
    echo "✅ Kolom 'alamat' ditambahkan.<br>";
}

if (!in_array('no_hp', $columns)) {
    $missing[] = 'no_hp';
    $conn->query("ALTER TABLE internet_customers ADD COLUMN no_hp VARCHAR(20) NOT NULL AFTER alamat");
    echo "✅ Kolom 'no_hp' ditambahkan.<br>";
}

if (!in_array('tagihan', $columns)) {
    $missing[] = 'tagihan';
    $conn->query("ALTER TABLE internet_customers ADD COLUMN tagihan INT NOT NULL DEFAULT 0 AFTER no_hp");
    echo "✅ Kolom 'tagihan' ditambahkan.<br>";
}

if (!in_array('status', $columns)) {
    $missing[] = 'status';
    $conn->query("ALTER TABLE internet_customers ADD COLUMN status ENUM('Belum Bayar','Sudah Bayar') NOT NULL DEFAULT 'Belum Bayar' AFTER tagihan");
    echo "✅ Kolom 'status' ditambahkan.<br>";
}

// Cek apakah ada kolom 'lokasi' (harus dihapus atau diubah)
if (in_array('lokasi', $columns)) {
    // Cek apakah ada data di kolom lokasi, pindahkan ke alamat
    $conn->query("UPDATE internet_customers SET alamat = lokasi WHERE alamat = ''");
    $conn->query("ALTER TABLE internet_customers DROP COLUMN lokasi");
    echo "✅ Kolom 'lokasi' dihapus (data dipindahkan ke 'alamat').<br>";
}

// Cek apakah ada kolom 'total_tagihan'
if (in_array('total_tagihan', $columns)) {
    $conn->query("UPDATE internet_customers SET tagihan = total_tagihan WHERE tagihan = 0");
    $conn->query("ALTER TABLE internet_customers DROP COLUMN total_tagihan");
    echo "✅ Kolom 'total_tagihan' dihapus (data dipindahkan ke 'tagihan').<br>";
}

echo "<br><strong>Perbaikan selesai!</strong> Silakan <a href='internet_customers.php'>kembali ke daftar</a>.";
?>