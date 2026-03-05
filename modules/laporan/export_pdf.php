<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

// sesuaikan path FPDF lu:
require_once __DIR__ . "/../../lib/fpdf/fpdf.php";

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
  SELECT p.id, p.tgl_pinjam, p.tgl_kembali, p.status, p.kondisi_kembali,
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

$pdf = new FPDF("L","mm","A4");
$pdf->AddPage();
$pdf->SetFont("Arial","B",14);
$pdf->Cell(0,8,"Laporan Peminjaman Aset",0,1,"L");
$pdf->SetFont("Arial","",10);
$pdf->Cell(0,6,"Periode: $dari s/d $sampai",0,1,"L");
if ($q !== "") $pdf->Cell(0,6,"Filter: $q",0,1,"L");
$pdf->Ln(3);

// Header tabel
$pdf->SetFont("Arial","B",9);
$pdf->Cell(12,7,"ID",1);
$pdf->Cell(25,7,"Tgl Pinjam",1);
$pdf->Cell(25,7,"Tgl Kembali",1);
$pdf->Cell(28,7,"Kode Aset",1);
$pdf->Cell(70,7,"Nama Aset",1);
$pdf->Cell(55,7,"Peminjam",1);
$pdf->Cell(25,7,"Status",1);
$pdf->Cell(40,7,"Kondisi",1);
$pdf->Ln();

$pdf->SetFont("Arial","",9);
while ($r = mysqli_fetch_assoc($res)) {
  $pdf->Cell(12,7,"#".$r["id"],1);
  $pdf->Cell(25,7,$r["tgl_pinjam"] ?: "-",1);
  $pdf->Cell(25,7,$r["tgl_kembali"] ?: "-",1);
  $pdf->Cell(28,7,$r["kode_aset"],1);
  $pdf->Cell(70,7,substr($r["nama_aset"],0,35),1);
  $pdf->Cell(55,7,substr($r["nama_peminjam"],0,28),1);
  $pdf->Cell(25,7,$r["status"],1);
  $pdf->Cell(40,7,$r["kondisi_kembali"] ?: "-",1);
  $pdf->Ln();
}

$pdf->Output("I", "laporan_peminjaman_{$dari}_sd_{$sampai}.pdf");
exit;
