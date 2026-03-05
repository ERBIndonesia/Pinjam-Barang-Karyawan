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
  $where .= " AND (u.nama LIKE ? OR u.username LIKE ?)";
  $types .= "ss";
  $like = "%".$q."%";
  $params[] = $like;
  $params[] = $like;
}

$sql = "
  SELECT u.nama, u.username,
         COUNT(p.id) AS total_pinjam,
         SUM(CASE WHEN p.status='dipinjam' THEN 1 ELSE 0 END) AS masih_aktif,
         SUM(CASE WHEN p.status='dikembalikan' THEN 1 ELSE 0 END) AS selesai
  FROM peminjaman p
  JOIN users u ON u.id = p.user_id
  $where
  GROUP BY u.id, u.nama, u.username
  ORDER BY total_pinjam DESC, u.nama ASC
  LIMIT $limit
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$filename = "ranking_peminjam_{$dari}_sd_{$sampai}.csv";
header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");

$out = fopen("php://output", "w");
fputcsv($out, ["Nama", "Username", "Total Pinjam", "Aktif", "Selesai"]);

while ($r = mysqli_fetch_assoc($res)) {
  fputcsv($out, [
    $r["nama"],
    $r["username"],
    $r["total_pinjam"],
    $r["masih_aktif"],
    $r["selesai"]
  ]);
}
fclose($out);
exit;
