<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
checkRole('customer');

$uid = $_SESSION['user_id'];
$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;

$rewardCoupon  = null;
$rewardVoucher = null;
$message = "";

// ===============================
// CEK PRODUK & TRANSAKSI CUSTOMER
// ===============================
$cekProduk = mysqli_query($conn, "
    SELECT 
        p.id AS product_id,
        p.name AS product_name,
        t.id AS transaction_id
    FROM products p
    JOIN detail_transactions dt ON p.id = dt.product_id
    JOIN transactions t ON dt.transaction_id = t.id
    WHERE p.id = '$product_id'
      AND t.user_id = '$uid'
    ORDER BY t.created_at DESC
    LIMIT 1
");

if (mysqli_num_rows($cekProduk) == 0) {
    die("<div class='alert alert-danger'>Produk tidak ditemukan atau Anda belum membeli produk ini.</div>");
}

$produk = mysqli_fetch_assoc($cekProduk);
$transaction_id = $produk['transaction_id'];

// ===============================
// SUBMIT RATING
// ===============================
if (isset($_POST['kirim'])) {
    $rating = (int)$_POST['rating'];
    $review = trim($_POST['review']);

    // CEK 1 PRODUK HANYA 1X RATING
    $cek = mysqli_query($conn, "
        SELECT id FROM ratings
        WHERE user_id='$uid'
          AND product_id='$product_id'
    ");

    if (mysqli_num_rows($cek) > 0) {
        $message = "<div class='alert alert-danger'>Produk ini sudah Anda rating.</div>";
    } else {

        // SIMPAN RATING
        mysqli_query($conn, "
            INSERT INTO ratings 
            (user_id, product_id, transaction_id, rating, review)
            VALUES
            ('$uid','$product_id','$transaction_id','$rating','$review')
        ");

        // ===============================
        // KUPON (HANYA 1X DARI RATING)
        // ===============================
        $cekKuponRating = mysqli_query($conn, "
            SELECT id FROM coupons
            WHERE user_id='$uid'
              AND description LIKE '%rating%'
        ");

        if (mysqli_num_rows($cekKuponRating) == 0) {
            $kode    = 'RATE10-' . strtoupper(substr(md5(time()), 0, 5));
            $expired = date('Y-m-d', strtotime('+1 day'));

            mysqli_query($conn, "
                INSERT INTO coupons
                (user_id, code, discount, expired_date, description)
                VALUES
                ('$uid','$kode',10,'$expired','Kupon dari rating pertama')
            ");

            $rewardCoupon = [
                'code'     => $kode,
                'discount' => 10,
                'expired'  => $expired
            ];
        }

        // ===============================
        // HITUNG TOTAL AKTIVITAS
        // ===============================
        $q = mysqli_query($conn, "
            SELECT 
                (SELECT COUNT(*) FROM ratings WHERE user_id='$uid') +
                (SELECT COUNT(*) FROM feedback WHERE user_id='$uid') AS total
        ");
        $total = (int)mysqli_fetch_assoc($q)['total'];

        // ===============================
        // VOUCHER SETIAP KELIPATAN 10
        // ===============================
        if ($total > 0 && $total % 10 == 0) {
            $kode    = 'LOYAL50-' . strtoupper(substr(md5(time()), 0, 5));
            $expired = date('Y-m-d', strtotime('+4 day'));

            mysqli_query($conn, "
                INSERT INTO vouchers
                (user_id, code, amount, expired_date, description)
                VALUES
                ('$uid','$kode',50000,'$expired','Voucher loyal (kelipatan 10 aktivitas)')
            ");

            $rewardVoucher = [
                'code'    => $kode,
                'amount'  => 50000,
                'expired' => $expired
            ];
        }

        $message = "<div class='alert alert-success'>Terima kasih atas ulasan Anda!</div>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Rating Produk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .rating { direction: rtl; display: inline-flex; }
        .rating input { display: none; }
        .rating label { font-size: 30px; color: #ddd; cursor: pointer; }
        .rating input:checked ~ label,
        .rating label:hover,
        .rating label:hover ~ label {
            color: #ffc107;
        }
    </style>
</head>
<body class="bg-light">

<div class="container mt-5 col-md-7">
    <div class="card shadow p-4">

        <h4 class="mb-3">Rating & Ulasan Produk</h4>

        <?= $message ?>

        <form method="post">
            <div class="mb-3">
                <strong>Produk:</strong> <?= htmlspecialchars($produk['product_name']) ?>
            </div>

            <div class="rating mb-3">
                <input type="radio" name="rating" value="5" id="s5" required><label for="s5">★</label>
                <input type="radio" name="rating" value="4" id="s4"><label for="s4">★</label>
                <input type="radio" name="rating" value="3" id="s3"><label for="s3">★</label>
                <input type="radio" name="rating" value="2" id="s2"><label for="s2">★</label>
                <input type="radio" name="rating" value="1" id="s1"><label for="s1">★</label>
            </div>

            <textarea name="review" class="form-control mb-3" required placeholder="Tulis ulasan..."></textarea>

            <div class="d-flex justify-content-between">
                <a href="rating.php" class="btn btn-secondary">Kembali</a>
                <button name="kirim" class="btn btn-primary">Kirim</button>
            </div>
        </form>

        <?php if ($rewardCoupon): ?>
            <div class="alert alert-success mt-4">
                <h6>🎉 Kupon Anda</h6>
                Kode: <strong><?= $rewardCoupon['code'] ?></strong><br>
                Diskon <?= $rewardCoupon['discount'] ?>%<br>
                Berlaku sampai <?= date('d M Y', strtotime($rewardCoupon['expired'])) ?>
            </div>
        <?php endif; ?>

        <?php if ($rewardVoucher): ?>
            <div class="alert alert-warning mt-3">
                <h6>🎁 Voucher Anda</h6>
                Kode: <strong><?= $rewardVoucher['code'] ?></strong><br>
                Nominal Rp<?= number_format($rewardVoucher['amount']) ?><br>
                Berlaku sampai <?= date('d M Y', strtotime($rewardVoucher['expired'])) ?>
            </div>
        <?php endif; ?>

    </div>
</div>

</body>
</html>