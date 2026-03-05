<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$msg = $_GET['msg'] ?? "";

include "../../templates/header.php";
include "../../templates/topbar.php";

// Ambil data kategori
$res = mysqli_query($conn, "SELECT id, nama_kategori FROM kategori_aset ORDER BY nama_kategori ASC");
?>
<div class="wrap">

  <div class="hello">
    <div>
      <h1>Kategori Aset</h1>
      <div class="small">Kelola kategori aset (buat ngelompokkan aset).</div>
    </div>
  </div>

  <div class="filterbar">
    <a class="pdfbtn" href="tambah.php">+ Tambah Kategori</a>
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
    <h3>&nbsp;&nbsp;&nbsp;Daftar Kategori</h3>

    <?php if (mysqli_num_rows($res) === 0): ?>
      <div class="empty">Belum ada kategori.</div>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th width="60">No</th>
            <th>Nama Kategori</th>
            <th width="220">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php $no=1; while ($row = mysqli_fetch_assoc($res)): ?>
            <tr>
              <td><?= $no++ ?></td>
              <td><?= htmlspecialchars($row['nama_kategori']) ?></td>
              <td>
                <a class="rowbtn" href="edit.php?id=<?= (int)$row['id'] ?>">Edit</a>
                <a class="rowbtn" href="hapus.php?id=<?= (int)$row['id'] ?>"
                   onclick="return confirm('Yakin hapus kategori ini?');">Hapus</a>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

</div>

<?php include "../../templates/footer.php"; ?>
