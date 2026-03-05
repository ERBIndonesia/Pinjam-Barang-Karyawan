<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$id = (int)($_GET["id"] ?? 0);
if ($id <= 0) {
  header("Location: index.php?msg=ID+tidak+valid");
  exit;
}

$res = mysqli_query($conn, "
  SELECT a.*, k.nama_kategori
  FROM aset a
  LEFT JOIN kategori_aset k ON k.id = a.kategori_id
  WHERE a.id=$id
  LIMIT 1
");
$data = mysqli_fetch_assoc($res);
if (!$data) {
  header("Location: index.php?msg=Data+tidak+ditemukan");
  exit;
}

include "../../templates/header.php";
include "../../templates/topbar.php";
?>

<div class="wrap">

  <!-- Header -->
  <div class="hello">
    <h1>Detail Aset</h1>
    <div class="small">Kode: <?= htmlspecialchars($data["kode_aset"]) ?></div>
  </div>

  <!-- Card Detail -->
  <div class="card" style="max-width:920px;">
    <div class="inner">
      <div>
        <div class="title">Informasi Aset</div>
        <div class="value" style="font-size:16px;">
          <?= htmlspecialchars($data["nama_aset"]) ?>
        </div>
      </div>

      <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <a class="btn" href="edit.php?id=<?= (int)$data["id"] ?>">Edit</a>
        <a class="pbtn" href="index.php">Kembali</a>
      </div>
    </div>

    <div style="padding:0 14px 14px;">
      <table>
        <tbody>
          <tr>
            <th style="width:200px;">Kode Aset</th>
            <td><?= htmlspecialchars($data["kode_aset"]) ?></td>
          </tr>
          <tr>
            <th>Nama Aset</th>
            <td><?= htmlspecialchars($data["nama_aset"]) ?></td>
          </tr>
          <tr>
            <th>Kategori</th>
            <td><?= htmlspecialchars($data["nama_kategori"] ?? "-") ?></td>
          </tr>
          <tr>
            <th>Status</th>
            <td><?= htmlspecialchars($data["status"]) ?></td>
          </tr>
          <tr>
            <th>Kondisi Awal</th>
            <td><?= nl2br(htmlspecialchars($data["kondisi_awal"] ?? "-")) ?></td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="pager">
      <div class="pager-left">
        <div class="pinfo">Detail lengkap aset</div>
      </div>
      <div class="pager-right">
        <a class="pbtn" href="index.php">← Kembali ke daftar</a>
      </div>
    </div>
  </div>

</div>

<?php include "../../templates/footer.php"; ?>
