<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$user_id = (int)($_GET["id"] ?? 0);
if ($user_id <= 0) exit;

$dari   = $_GET["dari"] ?? date("Y-m-01");
$sampai = $_GET["sampai"] ?? date("Y-m-t");

// info user
$stmtU = mysqli_prepare($conn, "SELECT nama, username FROM users WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($stmtU, "i", $user_id);
mysqli_stmt_execute($stmtU);
$u = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtU));
if (!$u) exit;

$stmt = mysqli_prepare($conn, "
  SELECT p.id, p.tgl_pinjam, p.tgl_estimasi_kembali, p.tgl_kembali,
         p.status, p.kondisi_kembali,
         a.kode_aset, a.nama_aset
  FROM peminjaman p
  JOIN aset a ON a.id = p.aset_id
  WHERE p.user_id=? AND p.tgl_pinjam BETWEEN ? AND ?
  ORDER BY p.id DESC
");
mysqli_stmt_bind_param($stmt, "iss", $user_id, $dari, $sampai);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$filename = "riwayat_peminjam_{$u['username']}_{$dari}_sd_{$sampai}.csv";
header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");

$out = fopen("php://output", "w");
fputcsv($out, ["ID", "Tgl Pinjam", "Estimasi", "Tgl Kembali", "Kode Aset", "Nama Aset", "Status", "Kondisi"]);

while ($r = mysqli_fetch_assoc($res)) {
  fputcsv($out, [
    $r["id"],
    $r["tgl_pinjam"],
    $r["tgl_estimasi_kembali"],
    $r["tgl_kembali"],
    $r["kode_aset"],
    $r["nama_aset"],
    $r["status"],
    $r["kondisi_kembali"]
  ]);
}
fclose($out);
exit;
