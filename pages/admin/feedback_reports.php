<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';
checkRole('admin');

// filter tanggal
$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';

// Query feedback + nama customer dari tabel users
$query = "
    SELECT 
        f.id,
        f.message,
        f.reply,
        f.date,
        u.name AS customer_name
    FROM feedback f
    LEFT JOIN users u ON f.user_id = u.id
";

// filter jika tanggal diisi
if ($from && $to) {
    $query .= " WHERE DATE(f.date) BETWEEN '$from' AND '$to'";
}

$query .= " ORDER BY f.date DESC";

$data = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Laporan Keluhan</title>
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
            vertical-align:top;
        }
        table th {
            background:#f4f4f4;
        }
        .reply {
            background:#f9f9f9;
            border-left:4px solid #0275d8;
            padding:8px;
        }
        .no-reply {
            font-style:italic;
            color:#999;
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

    <h2>Laporan Keluhan</h2>

    <!-- Filter -->
    <div class="card">
        <form method="GET">
            <label>Dari:</label>
            <input type="date" name="from" value="<?= htmlspecialchars($from); ?>">

            <label style="margin-left:10px;">Sampai:</label>
            <input type="date" name="to" value="<?= htmlspecialchars($to); ?>">

            <button type="submit" class="btn btn-primary">Filter</button>
        </form>
    </div>

    <!-- Tombol Export -->
    <div class="card">
        <a href="export_feedback_pdf.php?from=<?= urlencode($from); ?>&to=<?= urlencode($to); ?>" 
           target="_blank" class="btn btn-danger">Export PDF</a>

        <a href="export_feedback_excel.php?from=<?= urlencode($from); ?>&to=<?= urlencode($to); ?>" 
           class="btn btn-success">Export Excel</a>
    </div>

    <!-- Tabel Data -->
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Nama Customer</th>
                    <th>Keluhan</th>
                    <th>Reply Keluhan</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($fd = mysqli_fetch_assoc($data)): ?>
                <tr>
                    <td><?= htmlspecialchars(date('d-m-Y H:i', strtotime($fd['date']))); ?></td>
                    <td><?= htmlspecialchars($fd['customer_name'] ?? 'Tidak diketahui'); ?></td>
                    <td><?= htmlspecialchars($fd['message']); ?></td>
                    <td>
                        <?php if (!empty($fd['reply'])): ?>
                            <div class="reply">
                                <?= htmlspecialchars($fd['reply']); ?>
                            </div>
                        <?php else: ?>
                            <span class="no-reply">Belum ada balasan</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>