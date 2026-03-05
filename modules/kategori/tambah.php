<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$error = "";

if (isset($_POST['simpan'])) {
  $nama = trim($_POST['nama_kategori'] ?? "");

  if ($nama === "") {
    $error = "Nama kategori wajib diisi.";
  } else {
    $stmt = mysqli_prepare($conn, "INSERT INTO kategori_aset (nama_kategori) VALUES (?)");
    mysqli_stmt_bind_param($stmt, "s", $nama);
    mysqli_stmt_execute($stmt);

    header("Location: index.php?msg=Kategori+berhasil+ditambahkan");
    exit;
  }
}

include "../../templates/header.php";
include "../../templates/topbar.php";
?>

<div class="wrap">

  <!-- Header -->
  <div class="hello">
    <h1>Tambah Kategori</h1>
    <div class="small">Buat kategori aset baru</div>
  </div>

  <?php if ($error): ?>
    <div class="card" style="margin-bottom:12px;">
      <div class="inner">
        <div>
          <div class="title">Error</div>
          <div class="value" style="font-size:14px;font-weight:700;color:#ff8a8a;">
            <?= htmlspecialchars($error) ?>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <div class="card" style="max-width:720px;">
    <h3>&nbsp;&nbsp;&nbsp;Form Kategori</h3>

    <div style="padding:0 14px 14px;">
      <form method="post">

        <div style="margin-top:10px;">
          <div class="title" style="margin-bottom:6px;">Nama Kategori</div>
          <input
            type="text"
            name="nama_kategori"
            required
            style="width:320px;max-width:100%;padding:10px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(0,0,0,.22);color:#e9eef6;"
          >
        </div>

        <div class="filterbar" style="margin-top:14px;">
          <button type="submit" name="simpan">Simpan</button>
          <a class="pbtn" href="index.php">Batal</a>
        </div>

      </form>
    </div>
  </div>

</div>

<?php include "../../templates/footer.php"; ?>
