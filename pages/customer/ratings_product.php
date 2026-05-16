<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';
checkRole('customer');

$user_id = $_SESSION['user_id'];

// Ambil data rating beserta informasi customer, produk, dan jumlah like
$data = mysqli_query($conn,
    "SELECT r.*, 
            u.name AS customer, 
            p.name AS product,
            p.image AS product_image,
            COUNT(l.id) AS total_like,
            SUM(l.user_id = $user_id) AS liked
     FROM ratings r
     JOIN users u ON r.user_id = u.id
     JOIN products p ON r.product_id = p.id
     LEFT JOIN rating_likes l ON r.id = l.rating_id
     GROUP BY r.id
     ORDER BY r.created_at DESC"
);
?>

<!DOCTYPE html>
<html>
<head>
<title>Rating & Ulasan Produk</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
.rating-star { color:#f5c518; font-size:18px; }
.card-rating { border-radius:14px; box-shadow:0 4px 12px rgba(0,0,0,0.08); }
.product-img {
    width:80px;
    height:80px;
    object-fit:cover;
    border-radius:10px;
    border:1px solid #ddd;
}
.admin-reply {
    background:#f8f9fa;
    border-left:4px solid #0d6efd;
    padding:10px;
    border-radius:6px;
    margin-top:8px;
}
.helpful-btn { font-size:14px; }
</style>
</head>

<body class="bg-light p-4">

<div class="container">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3>Rating & Ulasan Produk</h3>
    </div>

    <div class="row">
        <?php if (mysqli_num_rows($data) == 0): ?>
            <div class="col-12">
                <div class="alert alert-info">
                    Belum ada rating dari customer.
                </div>
            </div>
        <?php endif; ?>

        <?php while($r = mysqli_fetch_assoc($data)) { ?>
        <div class="col-md-6 mb-4">
            <div class="card card-rating h-100">
                <div class="card-body">

                    <!-- HEADER PRODUK -->
                    <div class="d-flex align-items-center mb-2 gap-3">
                        <?php
                        $image_path = '../../assets/images/products/' . ($r['product_image'] ?: 'no-image.png');
                        if(file_exists($image_path)): ?>
                            <img src="<?= $image_path ?>" class="product-img" alt="<?= htmlspecialchars($r['product']) ?>">
                        <?php else: ?>
                            <img src='../../assets/images/products/no-image.png' class="product-img" alt="No Image">
                        <?php endif; ?>

                        <div>
                            <h5 class="mb-0"><?= htmlspecialchars($r['product']) ?></h5>
                            <small class="text-muted">
                                Oleh <?= htmlspecialchars($r['customer']) ?> ·
                                <?= date('d M Y', strtotime($r['created_at'])) ?>
                            </small>
                        </div>
                    </div>

                    <!-- RATING -->
                    <div class="my-2">
                        <?php
                        for ($i = 1; $i <= 5; $i++) {
                            echo $i <= $r['rating']
                                ? "<span class='rating-star'>★</span>"
                                : "<span class='rating-star text-secondary'>☆</span>";
                        }
                        ?>
                    </div>

                    <!-- ULASAN CUSTOMER -->
                    <label class="fw-semibold">Ulasan dari Customer</label>
                    <p><?= nl2br(htmlspecialchars($r['review'])) ?></p>

                    <!-- BALASAN ADMIN -->
                    <?php if (!empty($r['admin_reply'])): ?>
                        <div class="admin-reply">
                            <strong>Balasan Admin:</strong><br>
                            <?= nl2br(htmlspecialchars($r['admin_reply'])) ?>
                        </div>
                    <?php else: ?>
                        <small class="text-muted fst-italic">
                            Belum ada balasan admin
                        </small>
                    <?php endif; ?>

                    <!-- HELPFUL -->
                    <div class="mt-3 d-flex align-items-center gap-2">
                        <?php if ($r['liked']): ?>
                            <span class="badge bg-success">
                                👍 Helpful (<?= $r['total_like'] ?>)
                            </span>
                        <?php else: ?>
                            <?php if ($r['user_id'] != $user_id): ?>
                                <a href="rating_like.php?id=<?= $r['id'] ?>" 
                                   class="btn btn-sm btn-outline-success helpful-btn">
                                   👍 Helpful (<?= $r['total_like'] ?>)
                                </a>
                            <?php else: ?>
                                <span class="text-muted">
                                    👍 <?= $r['total_like'] ?> orang merasa ulasan ini membantu
                                </span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                </div>
            </div>
        </div>
        <?php } ?>
    </div>

    <a href="dashboard.php" class="btn btn-link mt-3">Kembali</a>

</div>

</body>
</html> 