<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$msg = $_GET["msg"] ?? "";

include "../../templates/header.php";
include "../../templates/topbar.php";

$res = mysqli_query($conn, "
  SELECT a.id, a.kode_aset, a.nama_aset, a.status, a.created_at,
         k.nama_kategori
  FROM aset a
  LEFT JOIN kategori_aset k ON k.id = a.kategori_id
  ORDER BY a.id DESC
");
?>
<div class="wrap">

  <div class="hello">
    <div>
      <h1>Data Aset</h1>
      <div class="small">Kelola aset perusahaan (tersedia / dipinjam / bermasalah).</div>
    </div>
  </div>

  <div class="filterbar">
    <a class="pdfbtn" href="tambah.php">+ Tambah Aset</a>
    <span class="small" style="margin-left:auto;">Total: <b><?= (int)mysqli_num_rows($res) ?></b></span>
  </div>

  <?php if ($msg): ?>
    <div class="card" style="margin-bottom:12px;">
      <div class="inner">
        <div>
          <div class="title">Info</div>
          <div class="value" style="font-size:14px; font-weight:800;"><?= htmlspecialchars($msg) ?></div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <div class="card">
    <h3>&nbsp;&nbsp;&nbsp;Daftar Aset</h3>

    <?php if (mysqli_num_rows($res) === 0): ?>
      <div class="empty">Belum ada aset.</div>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th width="60">No</th>
            <th width="140">Kode</th>
            <th>Nama Aset</th>
            <th width="180">Kategori</th>
            <th width="130">Status</th>
            <th width="240">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php $no=1; while($r = mysqli_fetch_assoc($res)): ?>
            <tr>
              <td><?= $no++ ?></td>
              <td><?= htmlspecialchars($r["kode_aset"]) ?></td>
              <td><?= htmlspecialchars($r["nama_aset"]) ?></td>
              <td><?= htmlspecialchars($r["nama_kategori"] ?? "-") ?></td>
              <td><span class="rowbtn"><?= htmlspecialchars($r["status"]) ?></span></td>
              <td>
                <a class="rowbtn" href="detail.php?id=<?= (int)$r["id"] ?>">Detail</a>
                <a class="rowbtn" href="edit.php?id=<?= (int)$r["id"] ?>">Edit</a>
                <a class="rowbtn" href="hapus.php?id=<?= (int)$r["id"] ?>"
                   onclick="return confirm('Yakin hapus aset ini?');">Hapus</a>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

</div>

<?php include "../../templates/footer.php"; ?>
