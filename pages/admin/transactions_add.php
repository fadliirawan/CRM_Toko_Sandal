<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';
checkRole('admin');

$users    = mysqli_query($conn, "SELECT * FROM users ORDER BY name ASC");
$products = mysqli_query($conn, "SELECT * FROM products ORDER BY name ASC");

$selectedUser = $_POST['pelanggan'] ?? '';

if ($selectedUser) {
    $coupons = mysqli_query($conn,"
        SELECT * FROM coupons
        WHERE user_id='$selectedUser'
          AND expired_date >= CURDATE()
          AND is_used = 0
    ");

    $vouchers = mysqli_query($conn,"
        SELECT * FROM vouchers
        WHERE user_id='$selectedUser'
          AND expired_date >= CURDATE()
          AND is_used = 0
    ");
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Input Transaksi</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<script>
function setItemHarga(el){
    let harga = el.selectedOptions[0].dataset.harga || 0;
    let row = el.closest('tr');
    row.querySelector('.harga').value = harga;
    hitungTotal();
}

function togglePromo(){
    let type = document.querySelector('input[name="promo_type"]:checked').value;
    document.getElementById('box_coupon').style.display  = type === 'coupon'  ? 'block' : 'none';
    document.getElementById('box_voucher').style.display = type === 'voucher' ? 'block' : 'none';
    hitungTotal();
}

function hitungTotal(){
    let total = 0;

    document.querySelectorAll('#itemRows tr').forEach(row=>{
        let harga = row.querySelector('.harga').value || 0;
        let qty   = row.querySelector('.qty').value || 0;
        let sub   = harga * qty;
        row.querySelector('.subtotal').value = sub;
        total += sub;
    });

    let promo = document.querySelector('input[name="promo_type"]:checked').value;

    if (promo==='coupon'){
        let c = document.getElementById('coupon');
        if (c && c.value){
            total -= total * c.selectedOptions[0].dataset.discount / 100;
        }
    }

    if (promo==='voucher'){
        let v = document.getElementById('voucher');
        if (v && v.value){
            total -= v.selectedOptions[0].dataset.amount;
        }
    }

    if (total < 0) total = 0;
    document.getElementById('total').value = Math.floor(total);
}

function addRow(){
    let tbody = document.getElementById('itemRows');
    let row = tbody.rows[0].cloneNode(true);
    row.querySelectorAll('input').forEach(i=>i.value='');
    row.querySelector('.qty').value = 1;
    tbody.appendChild(row);
}

function removeRow(btn){
    let tbody = document.getElementById('itemRows');
    if (tbody.rows.length > 1){
        btn.closest('tr').remove();
        hitungTotal();
    }
}
</script>
</head>

<body class="bg-light p-4">
<div class="container">

<h4 class="mb-3">Input Transaksi</h4>

<form method="POST">

<!-- TANGGAL & CUSTOMER -->
<div class="row mb-3">
    <div class="col-md-6">
        <label>Tanggal</label>
        <input type="date" name="tanggal" class="form-control" required>
    </div>
    <div class="col-md-6">
        <label>Customer</label>
        <select name="pelanggan" class="form-select" required onchange="this.form.submit()">
            <option value="">-- Pilih --</option>
            <?php while($u=mysqli_fetch_assoc($users)){ ?>
                <option value="<?= $u['id'] ?>" <?= ($selectedUser==$u['id'])?'selected':'' ?>>
                    <?= $u['name'] ?>
                </option>
            <?php } ?>
        </select>
    </div>
</div>

<!-- PRODUK MULTI -->
<div class="mb-3">
<label>Produk</label>

<table class="table table-bordered">
    <thead>
        <tr>
            <th>Produk</th>
            <th width="120">Harga</th>
            <th width="100">Qty</th>
            <th width="120">Subtotal</th>
            <th width="40"></th>
        </tr>
    </thead>
    <tbody id="itemRows">
        <tr>
            <td>
                <select name="produk_id[]" class="form-select" onchange="setItemHarga(this)" required>
                    <option value="">-- Pilih --</option>
                    <?php mysqli_data_seek($products,0); while($p=mysqli_fetch_assoc($products)){ ?>
                        <option value="<?= $p['id'] ?>" data-harga="<?= $p['price'] ?>">
                            <?= $p['name'] ?> - Rp<?= number_format($p['price']) ?>
                        </option>
                    <?php } ?>
                </select>
            </td>
            <td>
                <input type="number" name="harga[]" class="form-control harga" readonly>
            </td>
            <td>
                <input type="number" name="qty[]" class="form-control qty" value="1" min="1" oninput="hitungTotal()">
            </td>
            <td>
                <input type="number" class="form-control subtotal" readonly>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)">×</button>
            </td>
        </tr>
    </tbody>
</table>

<button type="button" class="btn btn-secondary btn-sm" onclick="addRow()">+ Tambah Produk</button>
</div>

<!-- TOTAL -->
<div class="row mb-3">
    <div class="col-md-4 offset-md-8">
        <label>Total</label>
        <input type="number" id="total" name="total" class="form-control fw-bold" readonly>
    </div>
</div>

<?php if ($selectedUser): ?>
<!-- PROMO -->
<div class="mb-3">
<label class="form-label">Promo</label><br>
<div class="form-check form-check-inline">
    <input class="form-check-input" type="radio" name="promo_type" value="none" checked onclick="togglePromo()">
    <label class="form-check-label">Tidak Pakai</label>
</div>
<div class="form-check form-check-inline">
    <input class="form-check-input" type="radio" name="promo_type" value="coupon" onclick="togglePromo()">
    <label class="form-check-label">Kupon</label>
</div>
<div class="form-check form-check-inline">
    <input class="form-check-input" type="radio" name="promo_type" value="voucher" onclick="togglePromo()">
    <label class="form-check-label">Voucher</label>
</div>
</div>

<div id="box_coupon" style="display:none">
<select name="coupon_id" id="coupon" class="form-select mb-3" onchange="hitungTotal()">
    <option value="">-- Pilih Kupon --</option>
    <?php while($c=mysqli_fetch_assoc($coupons)){ ?>
        <option value="<?= $c['id'] ?>" data-discount="<?= $c['discount'] ?>">
            <?= $c['code'] ?> (<?= $c['discount'] ?>%)
        </option>
    <?php } ?>
</select>
</div>

<div id="box_voucher" style="display:none">
<select name="voucher_id" id="voucher" class="form-select mb-3" onchange="hitungTotal()">
    <option value="">-- Pilih Voucher --</option>
    <?php while($v=mysqli_fetch_assoc($vouchers)){ ?>
        <option value="<?= $v['id'] ?>" data-amount="<?= $v['amount'] ?>">
            <?= $v['code'] ?> (Rp<?= number_format($v['amount']) ?>)
        </option>
    <?php } ?>
</select>
</div>
<?php endif; ?>

<button name="add" class="btn btn-success w-100 mt-3">Simpan Transaksi</button>
</form>
</div>

<?php
// ================= SIMPAN =================
if (isset($_POST['add'])) {

    $date    = $_POST['tanggal'];
    $uid     = $_POST['pelanggan'];
    $promo   = $_POST['promo_type'];
    $coupon  = $_POST['coupon_id'] ?? null;
    $voucher = $_POST['voucher_id'] ?? null;

    $produk_ids = $_POST['produk_id'];
    $qtys       = $_POST['qty'];

    $total = 0;

    // cek stok & hitung total
    foreach ($produk_ids as $i=>$pid) {
        $q = (int)$qtys[$i];
        $p = mysqli_fetch_assoc(mysqli_query($conn,"
            SELECT price, stock FROM products WHERE id='$pid'
        "));
        if ($p['stock'] < $q) {
            echo "<script>alert('Stok tidak mencukupi');</script>";
            exit;
        }
        $total += $p['price'] * $q;
    }

    // promo
    if ($promo==='coupon' && $coupon){
        $c=mysqli_fetch_assoc(mysqli_query($conn,"SELECT discount FROM coupons WHERE id='$coupon'"));
        $total -= $total * $c['discount']/100;
        mysqli_query($conn,"UPDATE coupons SET is_used=1, used_at=NOW() WHERE id='$coupon'");
    }

    if ($promo==='voucher' && $voucher){
        $v=mysqli_fetch_assoc(mysqli_query($conn,"SELECT amount FROM vouchers WHERE id='$voucher'"));
        $total -= $v['amount'];
        mysqli_query($conn,"UPDATE vouchers SET is_used=1, used_at=NOW() WHERE id='$voucher'");
    }

    if ($total < 0) $total = 0;

    $uname = mysqli_fetch_assoc(mysqli_query($conn,"
        SELECT name FROM users WHERE id='$uid'
    "))['name'];

    // insert transaksi
    mysqli_query($conn,"
        INSERT INTO transactions
        (date,user_id,customer_name,total_amount,created_at)
        VALUES
        ('$date','$uid','$uname','$total',NOW())
    ");
    $tid = mysqli_insert_id($conn);

    // detail + update stok
    foreach ($produk_ids as $i=>$pid){
        $q = (int)$qtys[$i];
        $p = mysqli_fetch_assoc(mysqli_query($conn,"SELECT price FROM products WHERE id='$pid'"));

        mysqli_query($conn,"
            INSERT INTO detail_transactions
            (transaction_id,product_id,quantity,price)
            VALUES
            ('$tid','$pid','$q','".$p['price']."')
        ");
        mysqli_query($conn,"
            UPDATE products SET stock=stock-$q WHERE id='$pid'
        ");
    }

    echo "<script>alert('Transaksi berhasil');location.href='transactions.php';</script>";
}
?>
</body>
</html>