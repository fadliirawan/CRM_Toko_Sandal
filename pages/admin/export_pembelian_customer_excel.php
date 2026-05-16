<?php
require_once __DIR__ . '/../../config/config.php';

// ambil filter tanggal
$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';

// =======================
// QUERY LAPORAN PEMBELIAN
// =======================
$query = "
    SELECT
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

// =======================
// HEADER EXCEL
// =======================
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=laporan_pembelian_customer_aminah_jaya.xls");
header("Pragma: no-cache");
header("Expires: 0");

// =======================
// JUDUL LAPORAN
// =======================
$periode = "Periode: " . ($from ?: '-') . " s/d " . ($to ?: '-');

echo "<table>";
echo "
<tr>
    <td colspan='5' style='font-size:18px;font-weight:bold;'>Aminah Jaya</td>
</tr>
<tr>
    <td colspan='5'>Laporan Jumlah Pembelian Customer</td>
</tr>
<tr>
    <td colspan='5'>$periode</td>
</tr>

<tr><td colspan='5'></td></tr>
";
echo "</table>";

// =======================
// TABEL DATA
// =======================
echo "
<table border='1'>
<tr style='background:#eee;font-weight:bold;'>
    <th>No</th>
    <th>Nama Customer</th>
    <th>Jumlah Pembelian</th>
    <th>Total Belanja (Rp)</th>
    <th>Status Loyalitas</th>
</tr>
";

$no = 1;
while ($row = mysqli_fetch_assoc($data)) {

    $total = (int)$row['total_transaksi'];

    if ($total >= 5) {
        $status = "Loyal";
    } elseif ($total >= 2) {
        $status = "Cukup Loyal";
    } elseif ($total == 1) {
        $status = "Customer Baru";
    } else {
        $status = "Belum Transaksi";
    }

    echo "
    <tr>
        <td>{$no}</td>
        <td>".htmlspecialchars($row['customer_name'])."</td>
        <td>{$row['total_transaksi']}</td>
        <td>".number_format($row['total_belanja'],0,',','.')."</td>
        <td>{$status}</td>
    </tr>
    ";

    $no++;
}

echo "</table>";