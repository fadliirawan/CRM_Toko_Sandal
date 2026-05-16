<?php
require_once __DIR__ . '/../../config/config.php';

if (!isset($_GET['id'])) {
    die("ID transaksi tidak ditemukan.");
}

$id = intval($_GET['id']);

// Ambil data master transaksi + user
$q = mysqli_query($conn, "
    SELECT t.id, t.date, t.total_amount, u.name AS customer_name
    FROM transactions t
    JOIN users u ON t.user_id = u.id
    WHERE t.id = $id
");
$data = mysqli_fetch_assoc($q);
if (!$data) {
    die("Transaksi tidak ditemukan.");
}

$tanggal = date('d-m-Y', strtotime($data['date']));

// Ambil detail transaksi
$details = mysqli_query($conn, "
    SELECT dt.quantity, dt.price, p.name AS product_name
    FROM detail_transactions dt
    JOIN products p ON dt.product_id = p.id
    WHERE dt.transaction_id = $id
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Invoice Transaksi</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 30px; background: #f6f6f6; }
        .invoice-box { background: #fff; padding: 25px 30px; border-radius: 8px; max-width: 450px; margin: auto; box-shadow: 0 0 8px rgba(0,0,0,0.15); }
        .title { text-align: center; font-size: 26px; font-weight: bold; letter-spacing: 1px; margin-bottom: 10px; }
        .subtitle { text-align: center; font-size: 14px; margin-bottom: 20px; color: #444; }
        table { width: 100%; margin-top: 15px; border-collapse: collapse; }
        table td, table th { padding: 5px 0; font-size: 14px; }
        table th { text-align: left; border-bottom: 1px solid #000; }
        .total-box { margin-top: 15px; padding: 10px; border-top: 2px solid #000; font-size: 16px; font-weight: bold; }
        .footer { margin-top: 25px; text-align: center; font-size: 12px; color: #555; }
        .signature { margin-top: 40px; text-align: right; }
    </style>
</head>

<body onload="window.print()">
<div class="invoice-box">
    <div class="title">Aminah Jaya</div>
    <div class="subtitle">Invoice</div>

    <table>
        <tr>
            <td>Tanggal</td>
            <td>: <?= $tanggal; ?></td>
        </tr>
        <tr>
            <td>Nama</td>
            <td>: <?= htmlspecialchars($data['customer_name']); ?></td>
        </tr>
    </table>

    <table style="margin-top: 20px;">
        <tr>
            <th>Produk</th>
            <th>Qty</th>
            <th>Harga</th>
            <th>Subtotal</th>
        </tr>
        <?php while($row = mysqli_fetch_assoc($details)): ?>
        <tr>
            <td><?= htmlspecialchars($row['product_name']); ?></td>
            <td><?= $row['quantity']; ?></td>
            <td>Rp <?= number_format($row['price'],0,',','.'); ?></td>
            <td>Rp <?= number_format($row['quantity'] * $row['price'],0,',','.'); ?></td>
        </tr>
        <?php endwhile; ?>
    </table>

    <div class="total-box">
        Total : Rp <?= number_format($data['total_amount'],0,',','.'); ?>
    </div>

    <div class="signature">
        Hormat kami,<br><br><br>
        <strong>Aminah Jaya</strong>
    </div>

    <div class="footer">
        Terima kasih telah bertransaksi dengan kami.<br>
        Simpan invoice ini sebagai bukti pembayaran.
    </div>
</div>
</body>
</html>