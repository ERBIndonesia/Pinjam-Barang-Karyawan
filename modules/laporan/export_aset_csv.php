<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$dari   = $_GET["dari"] ?? date("Y-m-01");
$sampai = $_GET["sampai"] ?? date("Y-m-t");
$q      = trim($_GET["q"] ?? "");
$limit  = (int)($_GET["limit"] ?? 200);
if ($limit < 5) $limit = 5;
if ($limit > 2000) $limit = 2000;

$where = "WHERE p.tgl_pinjam BETWEEN ? AND ?";
$params = [$dari, $sampai];
$types  = "ss";

if ($q !== "") {
  $where .= " AND (a.kode_aset LIKE ? OR a.nama_aset LIKE ?)";
  $types .= "ss";
  $like = "%".$q."%";
  $params[] = $like;
  $params[] = $like;
}

$sql = "
  SELECT a.kode_aset, a.nama_aset,
         COUNT(p.id) AS total_pinjam,
         SUM(CASE WHEN p.status='dipinjam' THEN 1 ELSE 0 END) AS sedang_dipinjam,
         SUM(CASE WHEN p.status='dikembalikan' THEN 1 ELSE 0 END) AS sudah_dikembalikan
  FROM peminjaman p
  JOIN aset a ON a.id = p.aset_id
  $where
  GROUP BY a.id, a.kode_aset, a.nama_aset
  ORDER BY total_pinjam DESC, a.nama_aset ASC
  LIMIT $limit
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$filename = "ranking_aset_{$dari}_sd_{$sampai}.csv";
header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");

$out = fopen("php://output", "w");
fputcsv($out, ["Kode Aset", "Nama Aset", "Total Dipinjam", "Sedang Dipinjam", "Sudah Dikembalikan"]);

while ($r = mysqli_fetch_assoc($res)) {
  fputcsv($out, [
    $r["kode_aset"],
    $r["nama_aset"],
    $r["total_pinjam"],
    $r["sedang_dipinjam"],
    $r["sudah_dikembalikan"]
  ]);
}
fclose($out);
exit;
