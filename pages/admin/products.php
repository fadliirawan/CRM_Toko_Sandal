<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';
checkRole('admin');

// handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    // hapus file gambar juga
    $q = mysqli_query($conn, "SELECT image FROM products WHERE id=$id");
    if ($img = mysqli_fetch_assoc($q)) {
        if (!empty($img['image'])) {
            $path = __DIR__ . '/../../assets/images/products/' . $img['image'];
            if (file_exists($path)) unlink($path);
        }
    }

    $stmt = mysqli_prepare($conn, 'DELETE FROM products WHERE id=?');
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    header('Location: products.php'); exit;
}

$res = mysqli_query($conn, 'SELECT * FROM products ORDER BY created_at DESC');
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Produk - Admin</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">

    <style>
        .product-name {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .product-thumb {
            width: 55px;
            height: 55px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #ddd;
            background: #f8f9fa;
        }
    </style>
</head>

<body class="bg-light">

<div class="container mt-4">

    <h3 class="mb-3">Manajemen Produk</h3>

    <a class="btn btn-success mb-3" href="product_form.php">Input Produk</a>

    <div class="card shadow-sm">
        <div class="card-body p-0">

            <table class="table table-striped mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nama Produk</th>
                        <th>Ukuran</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th width="150">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                <?php while ($p = mysqli_fetch_assoc($res)) { ?>
                    <tr>

                        <!-- NAMA + GAMBAR -->
                        <td>
                            <div class="product-name">
                                <span><?= htmlspecialchars($p['name']) ?></span>

                                <?php if (!empty($p['image'])): ?>
                                    <img src="../../assets/images/products/<?= htmlspecialchars($p['image']) ?>"
                                         class="product-thumb">
                                <?php else: ?>
                                    <div class="product-thumb d-flex align-items-center justify-content-center text-muted">
                                        <small>No Image</small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </td>

                        <!-- UKURAN -->
                        <td><?= htmlspecialchars($p['size']) ?></td>

                        <!-- HARGA -->
                        <td>Rp <?= number_format($p['price'], 0, ',', '.') ?></td>

                        <!-- STOK -->
                        <td>
                            <?php if ($p['stock'] < 5): ?>
                                <span class="badge bg-danger"><?= (int)$p['stock'] ?></span>
                            <?php else: ?>
                                <span class="badge bg-success"><?= (int)$p['stock'] ?></span>
                            <?php endif; ?>
                        </td>

                        <!-- AKSI -->
                        <td>
                            <a class="btn btn-sm btn-primary"
                               href="product_form.php?id=<?= (int)$p['id'] ?>">
                               Edit
                            </a>

                            <a class="btn btn-sm btn-danger"
                               href="products.php?delete=<?= (int)$p['id'] ?>"
                               onclick="return confirm('Hapus produk ini?')">
                               Hapus
                            </a>
                        </td>

                    </tr>
                <?php } ?>
                </tbody>
            </table>

        </div>
    </div>

    <a href="dashboard.php" class="btn btn-link mt-3">Kembali</a>

</div>

</body>
</html>