<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// =======================
// SET OPTION DOMPDF
// =======================
$options = new Options();
$options->set('defaultFont', 'DejaVu Sans'); // wajib untuk unicode
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);

// =======================
// FILTER TANGGAL
// =======================
$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';

// =======================
// QUERY DATA RATING
// =======================
$query = "
    SELECT 
        r.rating,
        r.review,
        r.created_at,
        u.name AS customer_name,
        p.name AS product_name
    FROM ratings r
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN products p ON r.product_id = p.id
";

if ($from && $to) {
    $query .= " WHERE DATE(r.created_at) BETWEEN '$from' AND '$to'";
}

$query .= " ORDER BY r.created_at DESC";

$data = mysqli_query($conn, $query);

// =======================
// HTML PDF
// =======================
$periode_text = "Periode: " . ($from ?: '-') . " - " . ($to ?: '-');

$html = "
<!DOCTYPE html>
<html>
<head>
<meta charset='UTF-8'>
<style>
    body { font-family: 'DejaVu Sans', sans-serif; }
    table { width:100%; border-collapse: collapse; }
    th, td { border:1px solid #000; padding:6px; }
    th { background:#eee; }
</style>
</head>
<body>

<h2 style='text-align:center;'>Aminah Jaya</h2>
<p style='text-align:center;font-weight:bold;'>Laporan Rating Customer</p>
<p style='text-align:center;font-size:13px;'>$periode_text</p>
<hr><br>

<table>
<thead>
<tr>
    <th>Tanggal</th>
    <th>Customer</th>
    <th>Produk</th>
    <th>Rating</th>
    <th>Ulasan</th>
</tr>
</thead>
<tbody>
";

while ($row = mysqli_fetch_assoc($data)) {

    $rating = (int)$row['rating'];
    $stars  = str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);

    $tanggal = date('d-m-Y', strtotime($row['created_at']));

    $html .= "
    <tr>
        <td>$tanggal</td>
        <td>{$row['customer_name']}</td>
        <td>{$row['product_name']}</td>
        <td style='text-align:center;font-size:16px;'>$stars</td>
        <td>{$row['review']}</td>
    </tr>
    ";
}

$html .= "
</tbody>
</table>

</body>
</html>
";

// =======================
// RENDER PDF
// =======================
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("laporan_rating_aminah_jaya.pdf", ["Attachment" => true]);
?>