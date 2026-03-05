<?php
include "../../inc/cek_login.php";
$msg = $_GET["msg"] ?? "";
include "../../templates/header.php";
include "../../templates/topbar.php";
?>

<div class="wrap">

  <!-- Header -->
  <div class="hello">
    <h1>Pengembalian</h1>
    <div class="small">Manajemen proses pengembalian aset</div>
  </div>

  <?php if ($msg): ?>
    <div class="card" style="margin-bottom:12px;">
      <div class="inner">
        <div>
          <div class="title">Info</div>
          <div class="value" style="font-size:14px;font-weight:600;color:#7CFF9A;">
            <?= htmlspecialchars($msg) ?>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- Action -->
  <div class="section">
    <div class="card">
      <h3>Aksi</h3>
      <div style="padding:14px;">
        <a class="btn" href="proses.php">+ Proses Pengembalian</a>
      </div>
    </div>

    <!-- placeholder biar layout .section balance -->
    <div class="card">
      <h3>Catatan</h3>
      <div class="empty">
        Gunakan menu <b>Proses Pengembalian</b> untuk mencatat aset yang sudah dikembalikan oleh peminjam.
      </div>
    </div>
  </div>

</div>

<?php include "../../templates/footer.php"; ?>
