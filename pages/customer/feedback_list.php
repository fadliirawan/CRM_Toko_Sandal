<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';
checkRole('admin');

// ==== PENCARIAN ====
$q = $_GET['q'] ?? '';
$searchQuery = "";
if ($q != '') {
    $safe = mysqli_real_escape_string($conn, $q);
    $searchQuery = "WHERE f.message LIKE '%$safe%' OR u.name LIKE '%$safe%'";
}

// ==== QUERY FEEDBACK ====
$res = mysqli_query(
    $conn,
    "SELECT f.*, u.name 
     FROM feedback f 
     JOIN users u ON f.user_id = u.id 
     $searchQuery
     ORDER BY f.created_at DESC"
);

// ==== PROSES BALASAN ====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reply'])) {
    $id = (int)$_POST['id'];
    $reply = $_POST['reply'] ?? '';

    $stmt = mysqli_prepare($conn, 'UPDATE feedback SET reply=? WHERE id=?');
    mysqli_stmt_bind_param($stmt, 'si', $reply, $id);
    mysqli_stmt_execute($stmt);

    header('Location: feedback_list.php');
    exit;
}

// ==== PROSES HAPUS ====
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM feedback WHERE id=$id");

    header('Location: feedback_list.php');
    exit;
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Balasan Admin</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>

<body class="bg-light">

<div class="container mt-4">

    <h3>Reply Keluhan</h3>

    <!-- FORM PENCARIAN -->
    <form method="get" class="mb-3 d-flex gap-2">
        <input type="text"
               name="q"
               class="form-control"
               placeholder="Cari nama atau pesan..."
               value="<?= htmlspecialchars($q) ?>">

        <button class="btn btn-secondary">Cari</button>
        <a href="feedback_list.php" class="btn btn-outline-dark">Reset</a>
    </form>

    <?php
    while ($f = mysqli_fetch_assoc($res)) {

        // Pastikan reply selalu string (tidak null)
        $replyText = $f['reply'] ?? '';

        // Tentukan warna berdasarkan status balasan
        $bgClass = trim($replyText) === ''
            ? 'bg-warning-subtle'
            : 'bg-success-subtle';

        echo '
        <div class="card mb-3 p-3 ' . $bgClass . '">

            <div class="d-flex justify-content-between">
                <strong>'
                    . htmlspecialchars($f['name']) . ' - ' . htmlspecialchars($f['created_at']) .
                '</strong>

                <a class="btn btn-sm btn-danger"
                   href="feedback_list.php?delete=' . (int)$f['id'] . '"
                   onclick="return confirm(\'Yakin ingin menghapus feedback ini?\')">
                    Hapus
                </a>
            </div>

            <p class="mt-2">'
                . nl2br(htmlspecialchars($f['message'])) .
            '</p>

            <form method="post">
                <input type="hidden" name="id" value="' . (int)$f['id'] . '">

                <textarea name="reply"
                          class="form-control"
                          placeholder="Balas...">' 
                          . htmlspecialchars($replyText) . 
                '</textarea>

                <button class="btn btn-primary mt-2">Kirim Balasan</button>
            </form>

        </div>';
    }
    ?>

</div>

</body>
</html>