<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
  header("Location: index.php?msg=ID+tidak+valid");
  exit;
}

// Ambil data lama
$stmt = mysqli_prepare($conn, "SELECT nama_kategori FROM kategori_aset WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

if (!$data) {
  header("Location: index.php?msg=Data+tidak+ditemukan");
  exit;
}

$error = "";

if (isset($_POST['simpan'])) {
  $nama = trim($_POST['nama_kategori'] ?? "");

  if ($nama === "") {
    $error = "Nama kategori wajib diisi.";
  } else {
    $stmt2 = mysqli_prepare($conn, "UPDATE kategori_aset SET nama_kategori=? WHERE id=?");
    mysqli_stmt_bind_param($stmt2, "si", $nama, $id);
    mysqli_stmt_execute($stmt2);

    header("Location: index.php?msg=Kategori+berhasil+diubah");
    exit;
  }
}

include "../../templates/header.php";
include "../../templates/topbar.php";
?>
<div class="wrap">
  <h1>Edit Kategori</h1>

  <?php if ($error): ?>
    <p style="color:red;"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>

  <form method="post">
    <label>Nama Kategori</label><br>
    <input type="text" name="nama_kategori" required style="width:320px;"
           value="<?= htmlspecialchars($data['nama_kategori']) ?>"><br><br>

    <button type="submit" name="simpan">Simpan</button>
    <a href="index.php" style="margin-left:10px;">Batal</a>
  </form>
</div>

<?php include "../../templates/footer.php"; ?>
