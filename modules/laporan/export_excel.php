<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$dari   = $_GET["dari"] ?? date("Y-m-01");
$sampai = $_GET["sampai"] ?? date("Y-m-t");
$q      = trim($_GET["q"] ?? "");

// WHERE
$where = "WHERE p.tgl_pinjam BETWEEN ? AND ?";
$params = [$dari, $sampai];
$types  = "ss";

if ($q !== "") {
  $where .= " AND (a.kode_aset LIKE ? OR a.nama_aset LIKE ? OR u.nama LIKE ?)";
  $types .= "sss";
  $like = "%".$q."%";
  $params[] = $like; $params[] = $like; $params[] = $like;
}

$sql = "
  SELECT p.id, p.tgl_pinjam, p.tgl_estimasi_kembali, p.tgl_kembali,
         p.status, p.kondisi_kembali, p.catatan_kembali,
         a.kode_aset, a.nama_aset,
         u.nama AS nama_peminjam
  FROM peminjaman p
  JOIN aset a ON a.id = p.aset_id
  JOIN users u ON u.id = p.user_id
  $where
  ORDER BY p.id DESC
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$filename = "laporan_peminjaman_{$dari}_sd_{$sampai}.csv";
header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");

$out = fopen("php://output", "w");

// header kolom
fputcsv($out, [
  "ID", "Tgl Pinjam", "Estimasi Kembali", "Tgl Kembali",
  "Status", "Kondisi Kembali", "Catatan Kembali",
  "Kode Aset", "Nama Aset", "Peminjam"
]);

while ($r = mysqli_fetch_assoc($res)) {
  fputcsv($out, [
    $r["id"],
    $r["tgl_pinjam"],
    $r["tgl_estimasi_kembali"],
    $r["tgl_kembali"],
    $r["status"],
    $r["kondisi_kembali"],
    $r["catatan_kembali"],
    $r["kode_aset"],
    $r["nama_aset"],
    $r["nama_peminjam"]
  ]);
}

fclose($out);
exit;
