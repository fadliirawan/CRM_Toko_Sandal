<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';
checkRole('admin');

// filter tanggal
$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';

// Query rating + customer + produk
$query = "
    SELECT 
        r.id,
        r.rating,
        r.review,
        r.admin_reply,
        r.created_at,
        u.name AS customer_name,
        p.name AS product_name
    FROM ratings r
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN products p ON r.product_id = p.id
";

// filter jika tanggal diisi
if ($from && $to) {
    $query .= " WHERE DATE(r.created_at) BETWEEN '$from' AND '$to'";
}

$query .= " ORDER BY r.created_at DESC";

$data = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Laporan Rating</title>
    <link rel="stylesheet" href="../../assets/css/style.css">

    <style>
        .card {
            background:#fff;
            border-radius:8px;
            padding:20px;
            box-shadow:0px 2px 5px rgba(0,0,0,0.1);
            margin-bottom:20px;
        }
        table {
            width:100%;
            border-collapse:collapse;
        }
        table th, table td {
            padding:10px;
            border:1px solid #ddd;
        }
        table th {
            background:#f4f4f4;
        }
        .btn {
            padding:7px 15px;
            border-radius:5px;
            text-decoration:none;
            color:#fff;
            margin-right:5px;
        }
        .btn-danger { background:#d9534f; }
        .btn-success { background:#5cb85c; }
        .btn-primary { background:#0275d8; }
        .container { 
            width:90%;
            margin:auto;
            margin-top:20px;
        }
    </style>
</head>
<body>

<div class="container">

    <h2>Laporan Rating Customer</h2>

    <!-- Filter -->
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
        <a href="ratings_export_pdf.php?from=<?= $from; ?>&to=<?= $to; ?>" 
           target="_blank" class="btn btn-danger">Export PDF</a>

        <a href="ratings_export_excel.php?from=<?= $from; ?>&to=<?= $to; ?>" 
           class="btn btn-success">Export Excel</a>
    </div>

    <!-- Tabel Data -->
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Produk</th>
                    <th>Nama Customer</th>
                    <th>Rating</th>
                    <th>Ulasan</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($rt = mysqli_fetch_assoc($data)): ?>
                <tr>
                    <td><?= htmlspecialchars(date('d-m-Y', strtotime($rt['created_at']))); ?></td>
                    <td><?= htmlspecialchars($rt['product_name'] ?? '-'); ?></td>
                    <td><?= htmlspecialchars($rt['customer_name'] ?? 'Tidak diketahui'); ?></td>
                    <td>
                        <?php
                        for ($i = 1; $i <= 5; $i++) {
                            echo $i <= $rt['rating'] ? "⭐" : "☆";
                        }
                        ?>
                    </td>
                    <td><?= htmlspecialchars($rt['review']); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>