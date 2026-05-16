<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';

checkRole('customer');

$uid = $_SESSION['user_id'];

if (!isset($_GET['id'])) die('ID voucher tidak valid.');

$id = (int)$_GET['id'];
$q = mysqli_query($conn, "SELECT * FROM vouchers WHERE id='$id' AND user_id='$uid'");
if (mysqli_num_rows($q) == 0) die('Voucher tidak ditemukan.');

$voucher = mysqli_fetch_assoc($q);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Voucher Profesional</title>

<!-- DOM-to-image-more CDN -->
<script src="https://cdn.jsdelivr.net/npm/dom-to-image-more@2.9.0/dist/dom-to-image-more.min.js"></script>

<style>
  body {
    font-family: 'Arial', sans-serif;
    background-color: #f2f2f2;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    margin: 0;
  }

  .voucher {
    width: 350px;
    background: linear-gradient(135deg, #1e3c72, #2a5298);
    border-radius: 15px;
    padding: 25px;
    color: #fff;
    position: relative;
    text-align: center;
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    overflow: hidden;
  }

  .voucher::before,
  .voucher::after {
    content: "";
    position: absolute;
    width: 20px;
    height: 20px;
    background: #f2f2f2;
    border-radius: 50%;
    top: 50%;
    transform: translateY(-50%);
  }
  .voucher::before { left: -10px; }
  .voucher::after { right: -10px; }

  .voucher h2 { margin: 0 0 10px; font-size: 24px; font-weight: bold; }
  .voucher p { font-size: 16px; margin: 10px 0 20px; }
  .voucher .code {
    font-size: 22px;
    font-weight: bold;
    background-color: rgba(255, 255, 255, 0.2);
    padding: 10px;
    border-radius: 8px;
    letter-spacing: 2px;
    margin-bottom: 10px;
    display: inline-block;
  }
  .voucher .expiry {
    font-size: 14px;
    opacity: 0.8;
  }
</style>
</head>
<body>

<div class="voucher" id="voucher">
    <h2>Voucher Spesial!</h2>
    <p>Dapatkan voucher Rp 50.000</p>
    <div class="code"><?php echo htmlspecialchars($voucher['code']); ?></div>
    <div class="expiry">
        Berlaku hingga <?php echo date('d F Y', strtotime($voucher['expired_date'] ?? '2026-12-31')); ?>
    </div>
</div>

<script>
window.onload = function() {
    const voucher = document.getElementById('voucher');

    // Otomatis mengunduh voucher sebagai JPG begitu halaman dibuka
    domtoimage.toJpeg(voucher, { quality: 1, bgcolor: '#f2f2f2', width: voucher.offsetWidth*2, height: voucher.offsetHeight*2 })
        .then(function (dataUrl) {
            const link = document.createElement('a');
            link.download = 'voucher_<?php echo $voucher["code"]; ?>.jpg';
            link.href = dataUrl;
            link.click();
        })
        .catch(function (error) {
            console.error('Gagal mengunduh voucher:', error);
        });
};
</script>

</body>
</html>