<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
checkRole('customer');

$user_id   = $_SESSION['user_id'];
$rating_id = intval($_GET['id']);

// Cegah like ke rating sendiri
$cekOwner = mysqli_query($conn,
    "SELECT id FROM ratings WHERE id='$rating_id' AND user_id='$user_id'"
);

if (mysqli_num_rows($cekOwner) == 0) {

    // Cegah double like
    $cek = mysqli_query($conn,
        "SELECT id FROM rating_likes 
         WHERE rating_id='$rating_id' AND user_id='$user_id'"
    );

    if (mysqli_num_rows($cek) == 0) {
        mysqli_query($conn,
            "INSERT INTO rating_likes (rating_id, user_id)
             VALUES ('$rating_id', '$user_id')"
        );
    }
}

header('Location: ratings_product.php');
exit;