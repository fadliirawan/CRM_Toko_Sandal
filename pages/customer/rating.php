<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';
checkRole('customer');

$user_id = $_SESSION['user_id'];

// Filter tanggal
$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';

// Ambil data transaksi dan detailnya
$query = "
    SELECT t.id AS transaction_id, t.date, t.total_amount, dt.product_id, dt.quantity, dt.price, dt.total,
           p.name AS product_name, p.size AS product_size, p.image AS product_image
    FROM transactions t
    JOIN detail_transactions dt ON t.id = dt.transaction_id
    JOIN products p ON dt.product_id = p.id
    WHERE t.user_id = ?
";

if ($from && $to) {
    $query .= " AND DATE(t.date) BETWEEN ? AND ?";
}

$query .= " ORDER BY t.date DESC";

$stmt = $conn->prepare($query);

if ($from && $to) {
    $stmt->bind_param("iss", $user_id, $from, $to);
} else {
    $stmt->bind_param("i", $user_id);
}

$stmt->execute();
$data = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Transaksi Saya</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
.card-trx { border-radius:14px; box-shadow:0 4px 12px rgba(0,0,0,0.08); }
.product-img { width:70px; height:70px; object-fit:cover; border-radius:10px; }
.trx-label { font-size:13px; color:#888; }
.btn-rating { font-size:12px; padding:3px 7px; }
</style>
</head>

<body class="bg-light p-4">
<div class="container">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Beri Rating & Ulasan Produk</h3>
        <a href="dashboard.php" class="btn btn-secondary">Kembali</a>
    </div>

    <!-- DATA TRANSAKSI -->
    <?php if ($data->num_rows == 0): ?>
        <div class="alert alert-info">Belum ada transaksi.</div>
    <?php endif; ?>

    <?php while ($t = $data->fetch_assoc()): ?>
        <div class="card card-trx mb-3">
            <div class="card-body">
                <div class="row align-items-center">

                    <!-- GAMBAR -->
                    <div class="col-md-2 text-center">
                        <?php if (!empty($t['product_image'])): ?>
                            <img src="../../assets/images/products/<?= htmlspecialchars($t['product_image']) ?>" class="product-img">
                        <?php else: ?>
                            <span class="text-muted">No Image</span>
                        <?php endif; ?>
                    </div>

                    <!-- PRODUK & UKURAN -->
                    <div class="col-md-4">
                        <h6 class="mb-1"><?= htmlspecialchars($t['product_name']) ?></h6>
                        <div class="trx-label">
                            Ukuran: <strong><?= htmlspecialchars($t['product_size'] ?: '-') ?></strong>
                        </div>
                        <small class="text-muted"><?= date('d M Y', strtotime($t['date'])) ?></small>
                    </div>

                    <!-- JUMLAH -->
                    <div class="col-md-2">
                        <span class="trx-label">Jumlah</span><br>
                        <strong><?= $t['quantity'] ?></strong>
                    </div>

                    <!-- TOTAL -->
                    <div class="col-md-2">
                        <span class="trx-label">Total</span><br>
                        <strong>Rp <?= number_format($t['total'], 0, ',', '.') ?></strong>
                    </div>

                    <div class="col-md-2 text-end">
                        <span class="badge bg-success mb-1">Selesai</span><br>
                        <?php
                        // Cek apakah produk ini sudah di-rating
                        $checkRating = mysqli_query($conn, "
                            SELECT id FROM ratings 
                            WHERE user_id='$user_id' AND product_id={$t['product_id']}
                        ");
                        if (mysqli_num_rows($checkRating) == 0): ?>
                            <a href="rating_add.php?product_id=<?= $t['product_id'] ?>" class="btn btn-sm btn-primary btn-rating mt-1">Beri Rating</a>
                        <?php else: ?>
                            <span class="text-success" style="font-size:12px;">Sudah di-rating</span>
                        <?php endif; ?>
                    </div>

                </div>
            </div>
        </div>
    <?php endwhile; ?>

</div>
</body>
</html>