<?php
require_once __DIR__ . '/../../config/config.php';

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
        r.created_at,
        u.name AS customer_name,
        p.name AS product_name,
        r.rating,
        r.review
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
// HEADER EXCEL
// =======================
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=laporan_rating_aminah_jaya.xls");
header("Pragma: no-cache");
header("Expires: 0");

// =======================
// OUTPUT TABLE
// =======================
echo "<table border='1'>
<tr>
    <th>Tanggal</th>
    <th>Nama Customer</th>
    <th>Produk</th>
    <th>Rating</th>
    <th>Ulasan</th>
</tr>";

while ($row = mysqli_fetch_assoc($data)) {

    $tanggal = date('d-m-Y', strtotime($row['created_at']));

    $ratingText = "'" . (int)$row['rating'] . "/5";

    echo "
    <tr>
        <td>$tanggal</td>
        <td>{$row['customer_name']}</td>
        <td>{$row['product_name']}</td>
        <td style='text-align:center;'>$ratingText</td>
        <td>{$row['review']}</td>
    </tr>";
}

echo "</table>";
?>