<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Dompdf\Dompdf;

$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';

$query = "
    SELECT 
        f.message,
        f.reply,
        f.date,
        u.name AS customer_name
    FROM feedback f
    LEFT JOIN users u ON f.user_id = u.id
";

if ($from && $to) {
    $query .= " WHERE DATE(f.date) BETWEEN '$from' AND '$to'";
}

$query .= " ORDER BY f.date DESC";

$data = mysqli_query($conn, $query);

$periode = "Periode: " . ($from ?: '-') . " s/d " . ($to ?: '-');

$html = "
<h2 style='text-align:center;margin-bottom:0;'>Aminah Jaya</h2>
<p style='text-align:center;font-weight:bold;'>Laporan Keluhan Customer</p>
<p style='text-align:center;font-size:13px;'>$periode</p>
<hr>

<table border='1' cellpadding='6' cellspacing='0' width='100%'>
<tr style='background:#eee'>
<th>Tanggal</th>
<th>Customer</th>
<th>Keluhan</th>
<th>Reply Keluhan</th>
</tr>
";

while ($r = mysqli_fetch_assoc($data)) {
    $html .= "
    <tr>
        <td>".date('d-m-Y', strtotime($r['date']))."</td>
        <td>".htmlspecialchars($r['customer_name'] ?: '-')."</td>
        <td>".htmlspecialchars($r['message'])."</td>
        <td>".($r['reply'] ? htmlspecialchars($r['reply']) : '-')."</td>
    </tr>
    ";
}

$html .= "</table>";

$pdf = new Dompdf();
$pdf->loadHtml($html);
$pdf->setPaper('A4','portrait');
$pdf->render();
$pdf->stream("laporan_keluhan_aminah_jaya.pdf", ["Attachment"=>true]);