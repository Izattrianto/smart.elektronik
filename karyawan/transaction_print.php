<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'karyawan') {
    header('Location: ../index.php');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: transactions.php');
    exit;
}

// Ambil data transaksi
$stmt = $conn->prepare("SELECT * FROM transactions WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$transaction = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$transaction) {
    header('Location: transactions.php');
    exit;
}

// Ambil item transaksi
$items = [];
$stmt = $conn->prepare("SELECT ti.*, p.nama FROM transaction_items ti JOIN products p ON ti.product_id = p.id WHERE ti.transaction_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}
$stmt->close();

function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota #<?= $transaction['invoice_number'] ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Courier New', monospace;
            background: #f4f7fc;
            padding: 20px;
        }
        .nota {
            max-width: 400px;
            margin: 0 auto;
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            border-bottom: 2px dashed #333;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .header h2 { font-size: 24px; }
        .header h2 span { color: #1a6fb0; }
        .header .sub { font-size: 14px; color: #555; }
        .info {
            margin-bottom: 15px;
            font-size: 14px;
        }
        .info div { margin: 3px 0; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
        }
        th, td {
            padding: 8px 5px;
            text-align: left;
            border-bottom: 1px dotted #ccc;
        }
        th { background: #f0f0f0; }
        .total {
            text-align: right;
            font-size: 18px;
            font-weight: bold;
            margin-top: 10px;
            border-top: 2px solid #333;
            padding-top: 10px;
        }
        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 12px;
            color: #777;
            border-top: 1px dashed #ccc;
            padding-top: 10px;
        }
        .btn-print {
            display: block;
            width: 200px;
            margin: 20px auto;
            padding: 10px;
            background: #1a6fb0;
            color: #fff;
            border: none;
            border-radius: 30px;
            font-size: 16px;
            cursor: pointer;
            text-align: center;
        }
        .btn-print:hover { background: #0a3d6b; }
        .btn-back {
            display: block;
            text-align: center;
            margin-top: 10px;
            color: #1a6fb0;
            text-decoration: none;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .nota { box-shadow: none; }
            .btn-print, .btn-back, .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="nota">
        <div class="header">
            <h2>⚡ Smart<span>Elektronik</span></h2>
            <div class="sub">Jl. Teknologi No. 123, Jakarta</div>
            <div class="sub">Telp: (021) 1234-5678</div>
        </div>

        <div class="info">
            <div><strong>Invoice:</strong> <?= $transaction['invoice_number'] ?></div>
            <div><strong>Tanggal:</strong> <?= date('d/m/Y H:i', strtotime($transaction['created_at'])) ?></div>
            <div><strong>Pelanggan:</strong> <?= htmlspecialchars($transaction['customer_name']) ?></div>
            <div><strong>Kasir:</strong> <?= htmlspecialchars($_SESSION['nama']) ?></div>
            <div><strong>Metode Bayar:</strong> <?= htmlspecialchars($transaction['payment_method']) ?></div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th style="text-align:right;">Qty</th>
                    <th style="text-align:right;">Harga</th>
                    <th style="text-align:right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['nama']) ?></td>
                        <td style="text-align:right;"><?= $item['quantity'] ?></td>
                        <td style="text-align:right;"><?= formatRupiah($item['price']) ?></td>
                        <td style="text-align:right;"><?= formatRupiah($item['price'] * $item['quantity']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="total">
            Total: <?= formatRupiah($transaction['total_price']) ?>
        </div>

        <div class="footer">
            Terima kasih telah berbelanja!<br>
            Barang yang sudah dibeli tidak dapat dikembalikan.
        </div>
    </div>

    <button onclick="window.print()" class="btn-print">🖨️ Cetak Nota</button>
    <a href="transactions.php" class="btn-back">← Kembali ke Riwayat</a>
</body>
</html>