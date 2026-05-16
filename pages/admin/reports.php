<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';
checkRole('admin');
require_once __DIR__ . '/../../vendor/autoload.php';

use Dompdf\Dompdf;

// Ambil filter tanggal
$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';

// Ambil transaksi master
$q = "SELECT t.id, t.date, t.total_amount, u.name AS customer_name
      FROM transactions t
      JOIN users u ON t.user_id = u.id";

if ($from && $to) {
    $q .= " WHERE t.date BETWEEN '$from' AND '$to'";
}
$q .= " ORDER BY t.date DESC";

$trans = mysqli_query($conn, $q);

// Ambil detail transaksi
$transactions_data = [];
while ($r = mysqli_fetch_assoc($trans)) {
    $details_q = mysqli_query($conn, "
        SELECT dt.quantity, dt.price, p.name AS product_name
        FROM detail_transactions dt
        JOIN products p ON dt.product_id = p.id
        WHERE dt.transaction_id = {$r['id']}
    ");

    $details = [];
    while ($d = mysqli_fetch_assoc($details_q)) {
        $details[] = $d;
    }

    $transactions_data[] = [
        'master' => $r,
        'details' => $details
    ];
}

// ==========================
// EXPORT CSV (Excel)
// ==========================
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="laporan_penjualan.csv"');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Tanggal', 'Pelanggan', 'Produk', 'Jumlah', 'Harga', 'Subtotal']);

    foreach ($transactions_data as $t) {
        $tanggal = date('d-m-Y', strtotime($t['master']['date'])); // format dd-mm-yyyy
        foreach ($t['details'] as $d) {
            fputcsv($output, [
                $tanggal,
                $t['master']['customer_name'],
                $d['product_name'],
                $d['quantity'],
                $d['price'],
                $d['quantity'] * $d['price']
            ]);
        }
    }

    fclose($output);
    exit;
}

// ==========================
// EXPORT PDF
// ==========================
if (isset($_GET['export']) && $_GET['export'] == 'pdf') {
    $periode_text = "Periode: " . ($from ? date('d-m-Y', strtotime($from)) : '-') . " s/d " . ($to ? date('d-m-Y', strtotime($to)) : '-');

    $html = "
        <h2 style='text-align:center; margin-bottom:0;'>Aminah Jaya</h2>
        <p style='text-align:center; font-weight:bold;'>Laporan Penjualan</p>
        <p style='text-align:center; font-size:14px;'>$periode_text</p>
        <hr style='border:1px solid #000; margin-top:5px; margin-bottom:15px;'>
        <table border='1' cellspacing='0' cellpadding='6' width='100%'>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Produk</th>
                    <th>Jumlah</th>
                    <th>Harga</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
    ";

    foreach ($transactions_data as $t) {
        $tanggal = date('d-m-Y', strtotime($t['master']['date'])); // format dd-mm-yyyy
        foreach ($t['details'] as $d) {
            $html .= "<tr>
                        <td>{$tanggal}</td>
                        <td>".htmlspecialchars($t['master']['customer_name'])."</td>
                        <td>".htmlspecialchars($d['product_name'])."</td>
                        <td>{$d['quantity']}</td>
                        <td>Rp ".number_format($d['price'],0,',','.')."</td>
                        <td>Rp ".number_format($d['quantity'] * $d['price'],0,',','.')."</td>
                      </tr>";
        }
    }

    $html .= "</tbody></table>";

    $dompdf = new Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();
    $dompdf->stream("laporan_penjualan.pdf", ["Attachment" => true]);
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Laporan Penjualan</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .card { background:#fff; border-radius:8px; padding:20px; box-shadow:0 2px 5px rgba(0,0,0,0.1); margin-bottom:20px; }
        table { width:100%; border-collapse:collapse; }
        table th, table td { padding:10px; border:1px solid #ddd; }
        table th { background:#f4f4f4; }
        .btn { padding:7px 15px; border-radius:5px; text-decoration:none; color:#fff; }
        .btn-danger { background:#d9534f; }
        .btn-success { background:#5cb85c; }
        .btn-primary { background:#0275d8; }
    </style>
</head>
<body>
<div class="container">
    <h2>Laporan Penjualan</h2>

    <!-- Form Filter -->
    <div class="card">
        <form method="GET">
            <label>Dari:</label>
            <input type="date" name="from" value="<?= $from; ?>">
            <label style="margin-left:10px;">Sampai:</label>
            <input type="date" name="to" value="<?= $to; ?>">
            <button type="submit" class="btn btn-primary">Filter</button>
        </form>
    </div>

    <!-- Tombol Export -->
    <div class="card">
        <a href="?from=<?= $from; ?>&to=<?= $to; ?>&export=pdf" class="btn btn-danger" target="_blank">Export PDF</a>
        <a href="?from=<?= $from; ?>&to=<?= $to; ?>&export=excel" class="btn btn-success">Export Excel</a>
    </div>

    <!-- Tabel -->
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Customer</th>
                    <th>Produk</th>
                    <th>Jumlah</th>
                    <th>Harga</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($transactions_data as $t): ?>
                    <?php $tanggal = date('d-m-Y', strtotime($t['master']['date'])); ?>
                    <?php foreach($t['details'] as $d): ?>
                    <tr>
                        <td><?= $tanggal; ?></td>
                        <td><?= htmlspecialchars($t['master']['customer_name']); ?></td>
                        <td><?= htmlspecialchars($d['product_name']); ?></td>
                        <td><?= $d['quantity']; ?></td>
                        <td>Rp <?= number_format($d['price'],0,',','.'); ?></td>
                        <td>Rp <?= number_format($d['quantity'] * $d['price'],0,',','.'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>