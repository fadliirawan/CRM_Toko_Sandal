<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';
checkRole('admin');

// filter tanggal
$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';

// query laporan
$query = "
    SELECT
        u.id,
        u.name AS customer_name,
        COUNT(t.id) AS total_transaksi,
        COALESCE(SUM(t.total_amount),0) AS total_belanja
    FROM users u
    LEFT JOIN transactions t ON t.user_id = u.id
    WHERE u.role = 'customer'
";

if ($from && $to) {
    $query .= " AND DATE(t.date) BETWEEN '$from' AND '$to'";
}

$query .= "
    GROUP BY u.id, u.name
    ORDER BY total_transaksi DESC
";

$data = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Laporan Jumlah Pembelian Customer</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f5f5f5; }
        .container { width:90%; margin:auto; margin-top:20px; }
        .card {
            background:#fff;
            padding:20px;
            margin-bottom:15px;
            border-radius:8px;
            box-shadow:0 2px 5px rgba(0,0,0,.1);
        }
        table {
            width:100%;
            border-collapse:collapse;
        }
        th, td {
            border:1px solid #ddd;
            padding:10px;
            text-align:left;
        }
        th { background:#f0f0f0; }
        .btn {
            padding:8px 15px;
            color:#fff;
            text-decoration:none;
            border-radius:5px;
            margin-right:5px;
            display:inline-block;
        }
        .btn-primary { background:#0275d8; }
        .btn-danger { background:#d9534f; }
        .btn-success { background:#5cb85c; }
    </style>
</head>
<body>

<div class="container">

    <h2>Laporan Jumlah Pembelian Customer</h2>

    <!-- FILTER TANGGAL -->
    <div class="card">
        <form method="GET">
            <label>Dari:</label>
            <input type="date" name="from" value="<?= htmlspecialchars($from) ?>">

            <label style="margin-left:10px;">Sampai:</label>
            <input type="date" name="to" value="<?= htmlspecialchars($to) ?>">

            <button class="btn btn-primary">Filter</button>
        </form>
    </div>

    <!-- TOMBOL EXPORT -->
    <div class="card">
        <a href="export_pembelian_customer_pdf.php?from=<?= urlencode($from) ?>&to=<?= urlencode($to) ?>"
           target="_blank" class="btn btn-danger">
            Export PDF
        </a>

        <a href="export_pembelian_customer_excel.php?from=<?= urlencode($from) ?>&to=<?= urlencode($to) ?>"
           class="btn btn-success">
            Export Excel
        </a>
    </div>

    <!-- KETERANGAN -->
    <div class="card">
        <strong>Kriteria Loyalitas:</strong>
        <ul>
            <li>Loyal: ≥ 5 transaksi</li>
            <li>Cukup Loyal: 2 – 4 transaksi</li>
            <li>Customer Baru: 1 transaksi</li>
        </ul>
    </div>

    <!-- TABEL DATA -->
    <div class="card">
        <table>
            <tr>
                <th>No</th>
                <th>Nama Customer</th>
                <th>Jumlah Pembelian</th>
                <th>Total Belanja (Rp)</th>
                <th>Status Loyalitas</th>
            </tr>

            <?php
            $no = 1;
            while ($r = mysqli_fetch_assoc($data)):
                $total = (int)$r['total_transaksi'];

                if ($total >= 5) {
                    $status = "Loyal";
                } elseif ($total >= 2) {
                    $status = "Cukup Loyal";
                } elseif ($total == 1) {
                    $status = "Customer Baru";
                } else {
                    $status = "Belum Transaksi";
                }
            ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($r['customer_name']) ?></td>
                <td><?= $r['total_transaksi'] ?></td>
                <td><?= number_format($r['total_belanja'],0,',','.') ?></td>
                <td><?= $status ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

</div>
</body>
</html>