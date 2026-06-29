<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: products.php');
    exit;
}

// Ambil data produk untuk menghapus gambar
$stmt = $conn->prepare("SELECT gambar FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();
$stmt->close();

if (!$product) {
    header('Location: products.php');
    exit;
}

// Hapus gambar jika ada
if ($product['gambar'] && file_exists("../uploads/" . $product['gambar'])) {
    unlink("../uploads/" . $product['gambar']);
}

// Hapus semua item transaksi yang terkait dengan produk ini (mencegah foreign key error)
$stmt = $conn->prepare("DELETE FROM transaction_items WHERE product_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();

// Hapus produk
$stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
if ($stmt->execute()) {
    // Berhasil
} else {
    // Jika masih error, tampilkan pesan (misal untuk debugging)
    // echo "Gagal hapus: " . $stmt->error;
}
$stmt->close();

// Redirect kembali ke daftar produk
header('Location: products.php');
exit;
?>