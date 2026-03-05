<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$aset_id = (int)($_GET["id"] ?? 0);
if ($aset_id <= 0) exit;

$dari   = $_GET["dari"] ?? date("Y-m-01");
$sampai = $_GET["sampai"] ?? date("Y-m-t");

// info aset
$stmtA = mysqli_prepare($conn, "SELECT kode_aset, nama_aset FROM aset WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($stmtA, "i", $aset_id);
mysqli_stmt_execute($stmtA);
$aset = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtA));
if (!$aset) exit;

$stmt = mysqli_prepare($conn, "
  SELECT p.id, p.tgl_pinjam, p.tgl_estimasi_kembali, p.tgl_kembali,
         p.status, p.kondisi_kembali,
         u.nama AS nama_peminjam
  FROM peminjaman p
  JOIN users u ON u.id = p.user_id
  WHERE p.aset_id=? AND p.tgl_pinjam BETWEEN ? AND ?
  ORDER BY p.id DESC
");
mysqli_stmt_bind_param($stmt, "iss", $aset_id, $dari, $sampai);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$filename = "riwayat_aset_{$aset['kode_aset']}_{$dari}_sd_{$sampai}.csv";
header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");

$out = fopen("php://output", "w");
fputcsv($out, ["ID", "Tgl Pinjam", "Estimasi", "Tgl Kembali", "Peminjam", "Status", "Kondisi"]);

while ($r = mysqli_fetch_assoc($res)) {
  fputcsv($out, [
    $r["id"],
    $r["tgl_pinjam"],
    $r["tgl_estimasi_kembali"],
    $r["tgl_kembali"],
    $r["nama_peminjam"],
    $r["status"],
    $r["kondisi_kembali"]
  ]);
}
fclose($out);
exit;
