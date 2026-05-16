<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
checkRole('admin');

$data = mysqli_query($conn,"
    SELECT 
        r.*,
        u.name AS customer,
        p.name AS product,
        p.image AS product_image
    FROM ratings r
    JOIN users u ON r.user_id = u.id
    LEFT JOIN products p ON r.product_id = p.id
    ORDER BY r.created_at DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Rating & Ulasan Customer</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

<style>
body { background:#f4f6f9; }
.product-img {
    width:60px;
    height:60px;
    object-fit:cover;
    border-radius:10px;
}
.rating-stars { color:#ffc107; font-size:1.1rem; }
.card { border-radius:14px; }
</style>
</head>

<body class="p-4">

<div class="container">

    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4>
            <i class="bi bi-star-fill text-warning"></i>
            Rating & Ulasan Customer
        </h4>
        <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>

    <?php if (mysqli_num_rows($data) == 0): ?>
        <div class="alert alert-info">Belum ada rating dari customer.</div>
    <?php endif; ?>

    <!-- LIST RATING -->
    <?php while ($r = mysqli_fetch_assoc($data)): ?>
        <div class="card mb-3 shadow-sm">
            <div class="card-body">

                <div class="row align-items-center">

                    <!-- GAMBAR PRODUK -->
                    <div class="col-md-1 text-center">
                        <?php
                        $imgFile = $r['product_image'];
                        $imgPath = "../../assets/images/products/" . $imgFile;
                        $imgServerPath = __DIR__ . "/../../assets/images/products/" . $imgFile;

                        if (!empty($imgFile) && file_exists($imgServerPath)):
                        ?>
                            <img src="<?= $imgPath ?>" class="product-img">
                        <?php else: ?>
                            <img src="../../assets/no-image.png" class="product-img">
                        <?php endif; ?>
                    </div>

                    <!-- PRODUK & CUSTOMER -->
                    <div class="col-md-3">
                        <strong><?= htmlspecialchars($r['product'] ?? 'Produk dihapus') ?></strong><br>
                        <small class="text-muted">
                            <i class="bi bi-person"></i>
                            <?= htmlspecialchars($r['customer']) ?>
                        </small>
                    </div>

                    <!-- RATING -->
                    <div class="col-md-2 rating-stars">
                        <?= str_repeat('⭐', (int)$r['rating']) ?>
                    </div>

                    <!-- ULASAN -->
                    <div class="col-md-3">
                        <span class="text-muted">Ulasan:</span><br>
                        <?= $r['review']
                            ? nl2br(htmlspecialchars($r['review']))
                            : '<span class="badge bg-secondary">Tidak ada ulasan</span>'; ?>
                    </div>

                    <!-- BALASAN ADMIN -->
                    <div class="col-md-2">
                        <span class="text-muted">Balasan Admin:</span><br>
                        <?= $r['admin_reply']
                            ? nl2br(htmlspecialchars($r['admin_reply']))
                            : '<span class="badge bg-warning text-dark">Belum dibalas</span>'; ?>
                    </div>

                    <!-- AKSI -->
                    <div class="col-md-1 text-end">
                        <a href="ratings_reply.php?id=<?= (int)$r['id'] ?>"
                           class="btn btn-sm btn-primary">
                            <i class="bi bi-reply"></i>
                        </a>
                    </div>

                </div>

            </div>
        </div>
    <?php endwhile; ?>

</div>

</body>
</html>