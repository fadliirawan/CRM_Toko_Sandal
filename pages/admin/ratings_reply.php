<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';
checkRole('admin');

// VALIDASI ID
if (!isset($_GET['id'])) {
    header("Location: ratings.php");
    exit;
}

$id = $_GET['id'];

// AMBIL DATA RATING
$query = mysqli_query($conn, "
    SELECT r.*, p.name AS product_name, u.name AS customer_name
    FROM ratings r
    LEFT JOIN products p ON r.product_id = p.id
    LEFT JOIN users u ON r.user_id = u.id
    WHERE r.id = '$id'
");

$rating = mysqli_fetch_assoc($query);

// JIKA DATA TIDAK ADA
if (!$rating) {
    header("Location: ratings.php");
    exit;
}

// PROSES BALASAN ADMIN
if (isset($_POST['reply'])) {
    $reply = mysqli_real_escape_string($conn, $_POST['admin_reply']);

    mysqli_query($conn, "
        UPDATE ratings 
        SET admin_reply = '$reply'
        WHERE id = '$id'
    ");

    echo "<script>
        alert('Balasan berhasil disimpan');
        window.location='ratings.php?status=replied';
    </script>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Balas Rating</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="p-4">

<h3>Balas Rating Customer</h3>

<a href="ratings.php" class="btn btn-secondary mb-3">Kembali</a>

<div class="card">
    <div class="card-body">

        <p><strong>Produk:</strong> <?= $rating['product_name']; ?></p>
        <p><strong>Customer:</strong> <?= $rating['customer_name']; ?></p>
        <p><strong>Rating:</strong> <?= $rating['rating']; ?> / 5 ⭐</p>
        <p><strong>Ulasan:</strong><br><?= nl2br($rating['review']); ?></p>

        <form method="POST">
            <div class="mb-3">
                <label>Balasan Admin</label>
                <textarea name="admin_reply" class="form-control" rows="4" required><?= $rating['admin_reply']; ?></textarea>
            </div>

            <button type="submit" name="reply" class="btn btn-success">
                Simpan Balasan
            </button>
        </form>

    </div>
</div>

</body>
</html>