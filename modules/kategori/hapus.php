<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
  header("Location: index.php?msg=ID+tidak+valid");
  exit;
}

// Hapus
$stmt = mysqli_prepare($conn, "DELETE FROM kategori_aset WHERE id=?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

header("Location: index.php?msg=Kategori+berhasil+dihapus");
exit;
