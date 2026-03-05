<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$id = (int)($_GET["id"] ?? 0);
if ($id <= 0) { header("Location: index.php?msg=ID+tidak+valid"); exit; }

// ambil data aset
$stmt = mysqli_prepare($conn, "SELECT * FROM aset WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$data) { header("Location: index.php?msg=Data+tidak+ditemukan"); exit; }

$error = "";

// kategori dropdown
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
    $stmt2 = mysqli_prepare($conn, "
      UPDATE aset
      SET kode_aset=?, nama_aset=?, kategori_id=?, kondisi_awal=?, status=?
      WHERE id=?
    ");
    mysqli_stmt_bind_param($stmt2, "ssissi", $kode, $nama, $kat_id, $kondisi, $status, $id);

    if (!mysqli_stmt_execute($stmt2)) {
      $error = "Gagal update. Kemungkinan kode aset bentrok dengan aset lain.";
    } else {
      header("Location: index.php?msg=Aset+berhasil+diubah");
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
    <h1>Edit Aset</h1>
    <div class="small">ID #<?= (int)$data["id"] ?> • <?= htmlspecialchars($data["kode_aset"]) ?></div>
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

  <div class="card" style="max-width:920px;">
    <h3>Form Edit</h3>

    <div style="padding:0 14px 14px;">
      <form method="post">

        <div class="filterbar" style="margin:10px 0 0;">
          <div style="width:320px;max-width:100%;">
            <div class="title" style="margin-bottom:6px;">Kode Aset</div>
            <input
              type="text"
              name="kode_aset"
              required
              value="<?= htmlspecialchars($data["kode_aset"]) ?>"
              style="width:100%;padding:10px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(0,0,0,.22);color:#e9eef6;"
            >
          </div>

          <div style="width:420px;max-width:100%;">
            <div class="title" style="margin-bottom:6px;">Nama Aset</div>
            <input
              type="text"
              name="nama_aset"
              required
              value="<?= htmlspecialchars($data["nama_aset"]) ?>"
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
                <option value="<?= (int)$k["id"] ?>"
                  <?= ((int)$data["kategori_id"] === (int)$k["id"]) ? "selected" : "" ?>>
                  <?= htmlspecialchars($k["nama_kategori"]) ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>

          <div style="width:220px;max-width:100%;">
            <div class="title" style="margin-bottom:6px;">Status</div>
            <select name="status" style="width:100%;">
              <?php
              $opts = ["tersedia","dipinjam","bermasalah"];
              foreach ($opts as $o) {
                $sel = ($data["status"] === $o) ? "selected" : "";
                echo "<option value=\"$o\" $sel>$o</option>";
              }
              ?>
            </select>
          </div>
        </div>

        <div style="margin-top:10px;">
          <div class="title" style="margin-bottom:6px;">Kondisi Awal</div>
          <textarea
            name="kondisi_awal"
            rows="3"
            style="width:520px;max-width:100%;padding:10px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(0,0,0,.22);color:#e9eef6;resize:vertical;"
          ><?= htmlspecialchars($data["kondisi_awal"] ?? "") ?></textarea>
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
