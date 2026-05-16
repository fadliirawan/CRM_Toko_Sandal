<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';
checkRole('customer');

$uid = $_SESSION['user_id'];
$successMsg = $errorMsg = "";

/* ===============================
   UPDATE PROFIL
================================ */
if (isset($_POST['update_profile'])) {

    $name    = trim($_POST['name']);
    $address = trim($_POST['address']);

    if ($name === "" || $address === "") {
        $errorMsg = "Nama dan alamat wajib diisi.";
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE users SET name=?, address=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "ssi", $name, $address, $uid);
        mysqli_stmt_execute($stmt);

        $_SESSION['user_name'] = $name;
        $successMsg = "Profil berhasil diperbarui.";
    }
}

/* ===============================
   GANTI PASSWORD
================================ */
if (isset($_POST['change_password'])) {

    $old     = $_POST['old_password'];
    $new     = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    $q = mysqli_prepare($conn, "SELECT password FROM users WHERE id=?");
    mysqli_stmt_bind_param($q, "i", $uid);
    mysqli_stmt_execute($q);
    $u = mysqli_fetch_assoc(mysqli_stmt_get_result($q));

    if (!password_verify($old, $u['password'])) {
        $errorMsg = "Password lama salah.";
    } elseif (strlen($new) < 6) {
        $errorMsg = "Password minimal 6 karakter.";
    } elseif ($new !== $confirm) {
        $errorMsg = "Konfirmasi password tidak cocok.";
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);

        $up = mysqli_prepare($conn, "UPDATE users SET password=? WHERE id=?");
        mysqli_stmt_bind_param($up, "si", $hash, $uid);
        mysqli_stmt_execute($up);

        $successMsg = "Password berhasil diubah.";
    }
}

/* ===============================
   DATA USER
================================ */
$stmt = mysqli_prepare($conn, "SELECT name,email,address FROM users WHERE id=?");
mysqli_stmt_bind_param($stmt, "i", $uid);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

/* ===============================
   DATA KUPON & VOUCHER
================================ */
$today    = date('Y-m-d');
$coupons  = mysqli_query($conn, "SELECT * FROM coupons WHERE user_id='$uid' ORDER BY id DESC");
$vouchers = mysqli_query($conn, "SELECT * FROM vouchers WHERE user_id='$uid' ORDER BY id DESC");
?>

<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Profil Customer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-4">
    <div class="card shadow rounded-4 p-4">

        <h3 class="mb-3">Akun Saya</h3>

        <!-- ALERT -->
        <?php if ($successMsg): ?>
            <div class="alert alert-success"><?= $successMsg ?></div>
        <?php endif; ?>

        <?php if ($errorMsg): ?>
            <div class="alert alert-danger"><?= $errorMsg ?></div>
        <?php endif; ?>

        <!-- NAV TABS -->
        <ul class="nav nav-tabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" data-bs-toggle="tab" href="#profil" role="tab">Profil</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#password" role="tab">Password</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#kupon" role="tab">Kupon</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#voucher" role="tab">Voucher</a>
            </li>
        </ul>

        <div class="tab-content mt-3">

            <!-- ================= PROFIL ================= -->
            <div class="tab-pane fade show active" id="profil" role="tabpanel">
                <form method="post">
                    <input type="hidden" name="update_profile">

                    <label class="fw-bold">Nama</label>
                    <input name="name" class="form-control mb-2"
                           value="<?= htmlspecialchars($user['name']) ?>" required>

                    <label class="fw-bold">Email</label>
                    <input class="form-control mb-2"
                           value="<?= htmlspecialchars($user['email']) ?>" disabled>

                    <label class="fw-bold">Alamat</label>
                    <textarea name="address" class="form-control mb-3"
                              required><?= htmlspecialchars($user['address']) ?></textarea>

                    <button class="btn btn-primary">Simpan Perubahan</button>
                </form>
            </div>

            <!-- ================= PASSWORD ================= -->
            <div class="tab-pane fade" id="password" role="tabpanel">
                <form method="post">
                    <input type="hidden" name="change_password">

                    <input type="password" name="old_password"
                           class="form-control mb-2"
                           placeholder="Password Lama" required>

                    <input type="password" name="new_password"
                           class="form-control mb-2"
                           placeholder="Password Baru" required>

                    <input type="password" name="confirm_password"
                           class="form-control mb-3"
                           placeholder="Konfirmasi Password" required>

                    <button class="btn btn-primary">
                        Ubah Password
                    </button>
                </form>
            </div>

            <!-- ================= KUPON ================= -->
            <div class="tab-pane fade" id="kupon" role="tabpanel">
                <?php if (mysqli_num_rows($coupons) == 0): ?>
                    <div class="alert alert-info">Belum ada kupon.</div>
                <?php endif; ?>

                <?php while ($k = mysqli_fetch_assoc($coupons)):
                    $expired = ($k['expired_date'] < $today);
                ?>
                    <div class="card mb-2 p-3 border <?= $expired ? 'border-danger' : 'border-success' ?>">
                        <strong><?= $k['code'] ?></strong><br>
                        <?= $k['description'] ?><br>
                        Diskon <?= $k['discount'] ?>%<br>
                        <small>
                            Berlaku sampai:
                            <strong><?= date('d M Y', strtotime($k['expired_date'])) ?></strong>
                        </small><br>

                        <span class="badge <?= $expired ? 'bg-danger' : 'bg-success' ?>">
                            <?= $expired ? 'EXPIRED' : 'AKTIF' ?>
                        </span>

                        <a href="download_coupon.php?id=<?= $k['id'] ?>"
                           class="btn btn-primary btn-sm mt-2 <?= $expired ? 'disabled' : '' ?>">
                            Lihat Kupon
                        </a>
                    </div>
                <?php endwhile; ?>
            </div>

            <!-- ================= VOUCHER ================= -->
            <div class="tab-pane fade" id="voucher" role="tabpanel">
                <?php if (mysqli_num_rows($vouchers) == 0): ?>
                    <div class="alert alert-info">Belum ada voucher.</div>
                <?php endif; ?>

                <?php while ($v = mysqli_fetch_assoc($vouchers)):
                    $expired = ($v['expired_date'] < $today);
                ?>
                    <div class="card mb-2 p-3 border <?= $expired ? 'border-danger' : 'border-primary' ?>">
                        <strong><?= $v['code'] ?></strong><br>
                        <?= $v['description'] ?><br>
                        Nominal Rp<?= number_format($v['amount']) ?><br>
                        <small>
                            Berlaku sampai:
                            <strong><?= date('d M Y', strtotime($v['expired_date'])) ?></strong>
                        </small><br>

                        <span class="badge <?= $expired ? 'bg-danger' : 'bg-primary' ?>">
                            <?= $expired ? 'EXPIRED' : 'AKTIF' ?>
                        </span>

                        <a href="download_voucher.php?id=<?= $v['id'] ?>"
                           class="btn btn-primary btn-sm mt-2 <?= $expired ? 'disabled' : '' ?>">
                            Lihat Voucher
                        </a>
                    </div>
                <?php endwhile; ?>
            </div>

        </div>

        <div class="text-end mt-4">
            <a href="../../public/logout.php" class="btn btn-danger">Logout</a>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- AUTO AKTIF TAB DARI HASH -->
<script>
document.addEventListener("DOMContentLoaded", function () {
    const hash = window.location.hash;
    if (hash) {
        const tabTrigger = document.querySelector(`a[href="${hash}"]`);
        if (tabTrigger) {
            new bootstrap.Tab(tabTrigger).show();
        }
    }
});
</script>

</body>
</html>