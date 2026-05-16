<?php
require_once __DIR__ . '/../../config/config.php';

// Ambil filter tanggal
$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';

// Query feedback + balasan admin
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

// =======================
// HEADER EXCEL
// =======================
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=laporan_keluhan_aminah_jaya.xls");
header("Pragma: no-cache");
header("Expires: 0");

// =======================
// JUDUL LAPORAN
// =======================
$periode = "Periode: " . ($from ?: '-') . " s/d " . ($to ?: '-');

echo "<table>";
echo "
<tr>
    <td colspan='4' style='font-size:18px;font-weight:bold;'>Aminah Jaya</td>
</tr>
<tr>
    <td colspan='4'>Laporan Keluhan Customer</td>
</tr>
<tr>
    <td colspan='4'>$periode</td>
</tr>
<tr><td colspan='4'></td></tr>
";
echo "</table>";

// =======================
// TABEL DATA
// =======================
echo "<table border='1'>
<tr style='background:#eee;font-weight:bold;'>
    <th>Tanggal</th>
    <th>Nama Customer</th>
    <th>Keluhan</th>
    <th>Reply Keluhan</th>
</tr>";

while ($row = mysqli_fetch_assoc($data)) {

    $tanggal = !empty($row['date']) 
        ? date('d-m-Y', strtotime($row['date'])) 
        : '-';

    $nama = htmlspecialchars($row['customer_name'] ?? 'Tidak diketahui');
    $keluhan = htmlspecialchars($row['message']);
    $balasan = $row['reply'] 
        ? htmlspecialchars($row['reply']) 
        : '-';

    echo "
    <tr>
        <td>{$tanggal}</td>
        <td>{$nama}</td>
        <td>{$keluhan}</td>
        <td>{$balasan}</td>
    </tr>";
}

echo "</table>";
