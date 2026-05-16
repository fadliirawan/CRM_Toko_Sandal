<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';

checkRole('customer');

$uid = $_SESSION['user_id'];

if (!isset($_GET['id'])) die('ID kupon tidak valid.');

$id = (int)$_GET['id'];
$q = mysqli_query($conn, "SELECT * FROM coupons WHERE id='$id' AND user_id='$uid'");
if (mysqli_num_rows($q) == 0) die('Kupon tidak ditemukan.');

$coupon = mysqli_fetch_assoc($q);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kupon Diskon Profesional</title>

<style>
  body {
    font-family: 'Arial', sans-serif;
    background-color: #f0f0f0;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    margin: 0;
  }

  .coupon {
    width: 350px;
    background: linear-gradient(135deg, #ff7e5f, #feb47b); /* Gradasi utama */
    border-radius: 15px;
    padding: 20px;
    color: #fff;
    position: relative;
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    overflow: hidden;
  }

  /* Efek potongan di sisi kiri dan kanan */
  .coupon::before,
  .coupon::after {
    content: "";
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 30px;
    height: 30px;
    background: #f0f0f0;
    border-radius: 50%;
    z-index: 1;
  }

  .coupon::before { left: -15px; }
  .coupon::after { right: -15px; }

  .coupon-header {
    text-align: center;
    margin-bottom: 20px;
  }

  .coupon-header h2 {
    margin: 0;
    font-size: 24px;
    font-weight: bold;
    letter-spacing: 1px;
    text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
  }

  .coupon-header p {
    margin: 5px 0 0 0;
    font-size: 14px;
    letter-spacing: 0.5px;
  }

  /* Kotak kode promosi belang/gradasi */
  .coupon-code {
    background: linear-gradient(135deg, #ff7e5f, #feb47b, #ff7e5f);
    padding: 10px 0;
    font-size: 22px;
    font-weight: bold;
    text-align: center;
    margin: 20px 0;
    letter-spacing: 2px;
    border-radius: 10px;
    box-shadow: inset 0 0 5px rgba(0,0,0,0.2);
    color: #fff;
  }

  .coupon-footer {
    text-align: center;
    font-size: 12px;
    margin-top: 15px;
    opacity: 0.8;
  }
</style>
</head>
<body>

<div class="coupon">
  <div class="coupon-header">
    <h2>Kupon Eksklusif!</h2>
    <p>Diskon 10%</p>
  </div>

  <div class="coupon-code"><?php echo htmlspecialchars($coupon['code']); ?></div>

  <div class="coupon-footer">
    Berlaku hingga <?php echo date('d F Y', strtotime($coupon['expiry_date'] ?? '2026-12-31')); ?>
  </div>
</div>

</body>
</html>