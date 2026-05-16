<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';
checkRole('admin');

$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';

// ==============================
// QUERY TRANSAKSI + CUSTOMER
// ==============================
$query = "
    SELECT 
        t.id AS transaction_id,
        t.date,
        COALESCE(u.name, 'Customer Tidak Diketahui') AS customer_name,
        t.total_amount,
        t.created_at
    FROM transactions t
    INNER JOIN users u ON t.user_id = u.id
";

if ($from && $to) {
    $query .= " WHERE t.date BETWEEN '$from' AND '$to'";
}

$query .= " ORDER BY t.id DESC";

$data = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Transaksi - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light p-4">

<div class="container">

<h2>Transaksi</h2>

<a href="transactions_add.php" class="btn btn-primary mb-3">Input Transaksi</a>

<!-- FILTER -->
<div class="card p-3 mb-3">
    <form method="GET" class="row g-3">
        <div class="col-md-3">
            <input type="date" name="from" value="<?= htmlspecialchars($from); ?>" class="form-control">
        </div>
        <div class="col-md-3">
            <input type="date" name="to" value="<?= htmlspecialchars($to); ?>" class="form-control">
        </div>
        <div class="col-md-2">
            <button class="btn btn-secondary">Filter</button>
        </div>
    </form>
</div>

<!-- TABEL -->
<div class="card p-3">
<table class="table table-bordered table-hover align-middle">
    <thead class="table-light">
        <tr>
            <th>Tanggal</th>
            <th>Pelanggan</th>
            <th>Produk</th>
            <th>Total</th>
            <th width="120">Aksi</th>
        </tr>
    </thead>
    <tbody>

    <?php if (mysqli_num_rows($data) == 0): ?>
        <tr>
            <td colspan="5" class="text-center text-muted">Tidak ada data transaksi</td>
        </tr>
    <?php endif; ?>

    <?php while ($row = mysqli_fetch_assoc($data)): ?>
        <tr>
            <td><?= htmlspecialchars($row['date']); ?></td>
            <td><?= htmlspecialchars($row['customer_name']); ?></td>

            <!-- DETAIL PRODUK -->
            <td>
                <?php
                $transaction_id = (int)$row['transaction_id'];
                $detail_q = mysqli_query($conn, "
                    SELECT d.quantity, d.total, p.name, p.image
                    FROM detail_transactions d
                    JOIN products p ON d.product_id = p.id
                    WHERE d.transaction_id = '$transaction_id'
                ");
                while ($d = mysqli_fetch_assoc($detail_q)):
                ?>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <?php if (!empty($d['image'])): ?>
                        <img src="../../assets/images/products/<?= htmlspecialchars($d['image']); ?>"
                             width="50" height="50"
                             style="object-fit:cover;border-radius:6px;">
                    <?php else: ?>
                        <div class="bg-secondary text-white d-flex align-items-center justify-content-center"
                             style="width:50px;height:50px;border-radius:6px;font-size:12px;">
                            No Image
                        </div>
                    <?php endif; ?>
                    <span><?= htmlspecialchars($d['name']); ?> (<?= (int)$d['quantity']; ?>)</span>
                </div>
                <?php endwhile; ?>
            </td>

            <td>Rp <?= number_format($row['total_amount'], 0, ',', '.'); ?></td>

            <td>
                <a href="print_invoice.php?id=<?= $transaction_id; ?>"
                   target="_blank"
                   class="btn btn-sm btn-primary">
                    Cetak
                </a>
            </td>
        </tr>
    <?php endwhile; ?>

    </tbody>
</table>
</div>

<a href="dashboard.php" class="btn btn-link mt-3">Kembali</a>

</div>

</body>
</html>