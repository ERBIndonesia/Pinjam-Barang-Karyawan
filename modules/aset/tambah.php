<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$error = "";

// ambil kategori untuk dropdown
$katRes = mysqli_query($conn, "SELECT id, nama_kategori FROM kategori_aset ORDER BY nama_kategori ASC");

if (isset($_POST["simpan"])) {
  $kode   = trim($_POST["kode_aset"] ?? "");
  $nama   = trim($_POST["nama_aset"] ?? "");
  $kat_id = (int)($_POST["kategori_id"] ?? 0);
  $kondisi = trim($_POST["kondisi_awal"] ?? "");
  $status = $_POST["status"] ?? "tersedia";

  if ($kode === "" || $nama === "") {
    $error = "Kode aset dan nama aset wajib diisi.";
  } else {
    $stmt = mysqli_prepare($conn, "
      INSERT INTO aset (kode_aset, nama_aset, kategori_id, kondisi_awal, status)
      VALUES (?, ?, ?, ?, ?)
    ");
    mysqli_stmt_bind_param($stmt, "ssiss", $kode, $nama, $kat_id, $kondisi, $status);

    if (!mysqli_stmt_execute($stmt)) {
      $error = "Gagal simpan. Kemungkinan kode aset sudah dipakai.";
    } else {
      header("Location: index.php?msg=Aset+berhasil+ditambahkan");
      exit;
    }
  }
}

include "../../templates/header.php";
include "../../templates/topbar.php";
?>

<div class="wrap">

  <!-- Header -->
  <div class="hello">
    <h1>Tambah Aset</h1>
    <div class="small">Input data aset baru</div>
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

  <?php if (mysqli_num_rows($katRes) === 0): ?>
    <div class="card" style="max-width:920px;">
      <div class="inner" style="align-items:flex-start;">
        <div>
          <div class="title">Kategori Aset</div>
          <div class="value" style="font-size:14px;font-weight:800;">
            Belum ada kategori.
          </div>
          <div class="small" style="margin-top:6px;">
            Tambahkan dulu di menu <b>Kategori Aset</b>.
          </div>
        </div>
        <a class="btn" href="../kategori/tambah.php">+ Tambah Kategori</a>
      </div>
    </div>

  <?php else: ?>

    <div class="card" style="max-width:920px;">
      <h3>&nbsp;&nbsp;&nbsp;Form Aset</h3>

      <div style="padding:0 14px 14px;">
        <form method="post">

          <div class="filterbar" style="margin:10px 0 0;">
            <div style="width:320px;max-width:100%;">
              <div class="title" style="margin-bottom:6px;">Kode Aset</div>
              <input
                type="text"
                name="kode_aset"
                required
                placeholder="Contoh: AST-001"
                style="width:100%;padding:10px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(0,0,0,.22);color:#e9eef6;"
              >
            </div>

            <div style="width:420px;max-width:100%;">
              <div class="title" style="margin-bottom:6px;">Nama Aset</div>
              <input
                type="text"
                name="nama_aset"
                required
                placeholder="Contoh: Laptop Asus"
                style="width:100%;padding:10px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(0,0,0,.22);color:#e9eef6;"
              >
            </div>
          </div>

          <div class="filterbar" style="margin-top:10px;">
            <div style="width:320px;max-width:100%;">
              <div class="title" style="margin-bottom:6px;">Kategori</div>
              <select name="kategori_id" style="width:100%;">
                <option value="0">- Pilih Kategori -</option>
                <?php while($k = mysqli_fetch_assoc($katRes)): ?>
                  <option value="<?= (int)$k["id"] ?>"><?= htmlspecialchars($k["nama_kategori"]) ?></option>
                <?php endwhile; ?>
              </select>
            </div>

            <div style="width:220px;max-width:100%;">
              <div class="title" style="margin-bottom:6px;">Status</div>
              <select name="status" style="width:100%;">
                <option value="tersedia">tersedia</option>
                <option value="dipinjam">dipinjam</option>
                <option value="bermasalah">bermasalah</option>
              </select>
            </div>
          </div>

          <div style="margin-top:10px;">
            <div class="title" style="margin-bottom:6px;">Kondisi Awal</div>
            <textarea
              name="kondisi_awal"
              rows="3"
              placeholder="Contoh: Baik, ada sticker kecil di pojok."
              style="width:520px;max-width:100%;padding:10px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(0,0,0,.22);color:#e9eef6;resize:vertical;"
            ></textarea>
          </div>

          <div class="filterbar" style="margin-top:14px;">
            <button type="submit" name="simpan">Simpan</button>
            <a class="pbtn" href="index.php">Batal</a>
          </div>

        </form>
      </div>
    </div>

  <?php endif; ?>

</div>

<?php include "../../templates/footer.php"; ?>
