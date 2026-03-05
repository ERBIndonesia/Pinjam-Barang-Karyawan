<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
  header("Location: index.php?msg=ID+tidak+valid");
  exit;
}

// (opsional tapi DISARANKAN)
// Cek dulu apakah aset ada
$cek = mysqli_prepare($conn, "SELECT id FROM aset WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($cek, "i", $id);
mysqli_stmt_execute($cek);
$res = mysqli_stmt_get_result($cek);

if (mysqli_num_rows($res) === 0) {
  header("Location: index.php?msg=Aset+tidak+ditemukan");
  exit;
}

// Hapus data aset
$stmt = mysqli_prepare($conn, "DELETE FROM aset WHERE id=?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

header("Location: index.php?msg=Aset+berhasil+dihapus");
exit;
