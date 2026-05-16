<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/config.php';
checkRole('admin');

$id = $_GET['id'] ?? null;
$name=''; $size=''; $price=0; $stock=0; $image=null;

/* ================= AMBIL DATA JIKA EDIT ================= */
if($id){
    $stmt = mysqli_prepare($conn, 'SELECT * FROM products WHERE id=?');
    mysqli_stmt_bind_param($stmt,'i',$id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $p = mysqli_fetch_assoc($res);
    if($p){
        $name  = $p['name'];
        $size  = $p['size'];
        $price = $p['price'];
        $stock = $p['stock'];
        $image = $p['image'];
    }
}

/* ================= PROSES SIMPAN ================= */
if($_SERVER['REQUEST_METHOD']==='POST'){

    $name  = $_POST['name'];
    $size  = $_POST['size'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $imageName = $image; 

    /* ========== UPLOAD GAMBAR BARU ========== */
    if(!empty($_FILES['image']['name'])){

        $allowed = ['jpg','jpeg','png'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

        if(!in_array($ext, $allowed)){
            die('Format gambar harus JPG / PNG');
        }

        if($_FILES['image']['size'] > 2 * 1024 * 1024){
            die('Ukuran gambar maksimal 2MB');
        }

        if($image && file_exists(__DIR__.'/../../assets/images/products/'.$image)){
            unlink(__DIR__.'/../../assets/images/products/'.$image);
        }

        // Upload gambar baru
        $imageName = time().'_'.$_FILES['image']['name'];
        $uploadPath = __DIR__.'/../../assets/images/products/'.$imageName;
        move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath);
    }

    /* ========== SIMPAN KE DATABASE ========== */
    if(!empty($_POST['id'])){
        $stmt = mysqli_prepare($conn,
            'UPDATE products SET name=?, size=?, price=?, stock=?, image=? WHERE id=?'
        );
        mysqli_stmt_bind_param(
            $stmt,'ssdisi',
            $name,$size,$price,$stock,$imageName,$_POST['id']
        );
        mysqli_stmt_execute($stmt);
    } else {
        $stmt = mysqli_prepare($conn,
            'INSERT INTO products (name,size,price,stock,image) VALUES (?,?,?,?,?)'
        );
        mysqli_stmt_bind_param(
            $stmt,'ssdis',
            $name,$size,$price,$stock,$imageName
        );
        mysqli_stmt_execute($stmt);
    }

    header('Location: products.php');
    exit;
}
?>

<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Form Produk</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>

<body class="bg-light">

<div class="container mt-4">

<h3><?= $id ? 'Edit' : 'Tambah'; ?> Produk</h3>

<form method="post" enctype="multipart/form-data">

<input type="hidden" name="id" value="<?= htmlspecialchars($id); ?>">

<div class="mb-3">
    <label>Nama Produk</label>
    <input name="name" class="form-control" value="<?= htmlspecialchars($name); ?>" required>
</div>

<div class="mb-3">
    <label>Ukuran</label>
    <input name="size" class="form-control" value="<?= htmlspecialchars($size); ?>">
</div>

<div class="mb-3">
    <label>Harga</label>
    <input name="price" type="number" class="form-control"
           value="<?= htmlspecialchars($price); ?>" required>
</div>

<div class="mb-3">
    <label>Stok</label>
    <input name="stock" type="number" class="form-control"
           value="<?= htmlspecialchars($stock); ?>" required>
</div>

<div class="mb-3">
    <label>Gambar Produk</label>
    <input type="file" name="image" class="form-control" accept="image/*">
    <small class="text-muted">JPG / PNG · Maks 2MB</small>

    <?php if($image): ?>
        <div class="mt-2">
            <img src="../../assets/images/products/<?= htmlspecialchars($image); ?>"
                 width="120" class="rounded border">
        </div>
    <?php endif; ?>
</div>

<button class="btn btn-primary">Simpan</button>
<a class="btn btn-secondary" href="products.php">Batal</a>

</form>

</div>

</body>
</html>