<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Dompdf\Dompdf;

// filter tanggal
$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';

// QUERY LAPORAN PEMBELIAN CUSTOMER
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

// teks periode
$periode = "Periode: " . ($from ?: '-') . " s/d " . ($to ?: '-');

// =======================
// HTML PDF
// =======================
$html = "
<h2 style='text-align:center;margin-bottom:0;'>Aminah Jaya</h2>
<p style='text-align:center;font-weight:bold;'>Laporan Jumlah Pembelian Customer</p>
<p style='text-align:center;font-size:13px;'>$periode</p>
<hr>

<table border='1' cellpadding='6' cellspacing='0' width='100%'>
<tr style='background:#eee'>
    <th>No</th>
    <th>Nama Customer</th>
    <th>Jumlah Pembelian</th>
    <th>Total Belanja (Rp)</th>
    <th>Status Loyalitas</th>
</tr>
";

$no = 1;
while ($r = mysqli_fetch_assoc($data)) {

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

    $html .= "
    <tr>
        <td>{$no}</td>
        <td>".htmlspecialchars($r['customer_name'])."</td>
        <td>{$r['total_transaksi']}</td>
        <td>".number_format($r['total_belanja'],0,',','.')."</td>
        <td>{$status}</td>
    </tr>
    ";

    $no++;
}

$html .= "</table>";

// =======================
// GENERATE PDF
// =======================
$pdf = new Dompdf();
$pdf->loadHtml($html);
$pdf->setPaper('A4','portrait');
$pdf->render();
$pdf->stream("laporan_pembelian_customer_aminah_jaya.pdf", ["Attachment" => true]);
