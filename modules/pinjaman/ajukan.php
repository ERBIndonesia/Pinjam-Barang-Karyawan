<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$error = "";
$success = "";

// Ambil aset yang tersedia untuk dropdown
$asetRes = mysqli_query($conn, "
  SELECT id, kode_aset, nama_aset
  FROM aset
  WHERE status='tersedia'
  ORDER BY nama_aset ASC
");

// helper upload (aman & simple)
function upload_image($file, $targetDirRelative) {
  // $targetDirRelative contoh: "../../uploads/barang/"
  if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) return [false, "File upload error."];

  $allowed = ["jpg","jpeg","png","webp"];
  $maxSize = 3 * 1024 * 1024; // 3MB

  if ($file['size'] > $maxSize) return [false, "Ukuran file maksimal 3MB."];

  $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
  if (!in_array($ext, $allowed)) return [false, "Format file harus jpg/jpeg/png/webp."];

  // Pastikan folder ada
  if (!is_dir($targetDirRelative)) {
    return [false, "Folder upload tidak ditemukan: $targetDirRelative"];
  }

  // Nama file unik
  $newName = date("Ymd_His") . "_" . bin2hex(random_bytes(4)) . "." . $ext;
  $dest = rtrim($targetDirRelative, "/") . "/" . $newName;

  if (!move_uploaded_file($file['tmp_name'], $dest)) {
    return [false, "Gagal memindahkan file upload."];
  }

  // Return path yang disimpan ke DB (relative dari root project)
  $publicPath = str_replace("../../", "", $dest); // jadi "uploads/barang/xxx.jpg"
  return [true, $publicPath];
}

if (isset($_POST["simpan"])) {
  $aset_id = (int)($_POST["aset_id"] ?? 0);
  $alasan  = trim($_POST["alasan"] ?? "");
  $tgl_pinjam = $_POST["tgl_pinjam"] ?? date("Y-m-d");
  $tgl_estimasi = $_POST["tgl_estimasi_kembali"] ?? null;

  if ($aset_id <= 0) {
    $error = "Pilih aset yang akan dipinjam.";
  } elseif ($alasan === "") {
    $error = "Alasan peminjaman wajib diisi.";
  } else {
    // Double-check: aset masih tersedia?
    $chk = mysqli_prepare($conn, "SELECT status FROM aset WHERE id=? LIMIT 1");
    mysqli_stmt_bind_param($chk, "i", $aset_id);
    mysqli_stmt_execute($chk);
    $asetRow = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));

    if (!$asetRow) {
      $error = "Aset tidak ditemukan.";
    } elseif ($asetRow["status"] !== "tersedia") {
      $error = "Aset sudah tidak tersedia (mungkin baru saja dipinjam orang lain).";
    } else {
      // mulai transaksi biar aman
      mysqli_begin_transaction($conn);

      try {
        $user_id = (int)($_SESSION["user_id"]);

        // insert peminjaman
        $stmt = mysqli_prepare($conn, "
          INSERT INTO peminjaman (aset_id, user_id, alasan, tgl_pinjam, tgl_estimasi_kembali, status)
          VALUES (?, ?, ?, ?, ?, 'dipinjam')
        ");
        mysqli_stmt_bind_param($stmt, "iisss", $aset_id, $user_id, $alasan, $tgl_pinjam, $tgl_estimasi);
        mysqli_stmt_execute($stmt);

        $peminjaman_id = mysqli_insert_id($conn);
        if ($peminjaman_id <= 0) throw new Exception("Gagal membuat data peminjaman.");

        // upload foto barang (WAJIB)
        if (!isset($_FILES["foto_barang"]) || $_FILES["foto_barang"]["error"] === UPLOAD_ERR_NO_FILE) {
          throw new Exception("Foto barang (kondisi awal) wajib diupload.");
        }
        [$okBarang, $pathBarang] = upload_image($_FILES["foto_barang"], "../../uploads/barang");
        if (!$okBarang) throw new Exception($pathBarang);

        $stmtFoto1 = mysqli_prepare($conn, "
          INSERT INTO peminjaman_foto (peminjaman_id, tipe, file_path)
          VALUES (?, 'awal', ?)
        ");
        mysqli_stmt_bind_param($stmtFoto1, "is", $peminjaman_id, $pathBarang);
        mysqli_stmt_execute($stmtFoto1);

        // upload foto jaminan (OPSIONAL)
        if (isset($_FILES["foto_jaminan"]) && $_FILES["foto_jaminan"]["error"] !== UPLOAD_ERR_NO_FILE) {
          [$okJam, $pathJam] = upload_image($_FILES["foto_jaminan"], "../../uploads/jaminan");
          if (!$okJam) throw new Exception($pathJam);

          $stmtFoto2 = mysqli_prepare($conn, "
            INSERT INTO peminjaman_foto (peminjaman_id, tipe, file_path)
            VALUES (?, 'jaminan', ?)
          ");
          mysqli_stmt_bind_param($stmtFoto2, "is", $peminjaman_id, $pathJam);
          mysqli_stmt_execute($stmtFoto2);
        }

        // update status aset jadi dipinjam
        $up = mysqli_prepare($conn, "UPDATE aset SET status='dipinjam' WHERE id=?");
        mysqli_stmt_bind_param($up, "i", $aset_id);
        mysqli_stmt_execute($up);

        mysqli_commit($conn);
        header("Location: index.php?msg=Peminjaman+berhasil+dibuat");
        exit;

      } catch (Exception $e) {
        mysqli_rollback($conn);
        $error = $e->getMessage();
      }
    }
  }
}

include "../../templates/header.php";
include "../../templates/topbar.php";
?>

<div class="wrap">

  <!-- Header -->
  <div class="hello">
    <h1>Ajukan Peminjaman</h1>
    <div class="small">Isi form lalu klik simpan</div>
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

  <?php if (mysqli_num_rows($asetRes) === 0): ?>
    <div class="card">
      <div class="inner" style="align-items:flex-start;">
        <div>
          <div class="title">Aset Tersedia</div>
          <div class="value" style="font-size:14px;font-weight:700;">
            Tidak ada aset yang tersedia.
          </div>
          <div class="small" style="margin-top:6px;">
            Tambahkan aset dulu atau kembalikan aset yang sedang dipinjam.
          </div>
        </div>
        <a class="btn" href="../aset/tambah.php">+ Tambah Aset</a>
      </div>
    </div>

  <?php else: ?>

    <div class="card" style="max-width:920px;">
      <h3>&nbsp;&nbsp;&nbsp;Form Peminjaman</h3>

      <div style="padding:0 14px 14px;">
        <form method="post" enctype="multipart/form-data">

          <!-- Pilih aset -->
          <div class="filterbar" style="margin:10px 0 0;">
            <div style="width:520px;max-width:100%;">
              <div class="title" style="margin-bottom:6px;">Pilih Aset (tersedia)</div>
              <select name="aset_id" required style="width:100%;">
                <option value="">- Pilih Aset -</option>
                <?php while($a = mysqli_fetch_assoc($asetRes)): ?>
                  <option value="<?= (int)$a["id"] ?>">
                    <?= htmlspecialchars($a["kode_aset"] . " - " . $a["nama_aset"]) ?>
                  </option>
                <?php endwhile; ?>
              </select>
            </div>
          </div>

          <!-- Alasan -->
          <div style="margin-top:10px;">
            <div class="title" style="margin-bottom:6px;">Alasan Peminjaman</div>
            <textarea
              name="alasan"
              rows="3"
              required
              placeholder="Contoh: Dipakai untuk presentasi meeting."
              style="width:520px;max-width:100%;padding:10px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(0,0,0,.22);color:#e9eef6;resize:vertical;"
            ></textarea>
          </div>

          <!-- Tanggal -->
          <div class="filterbar" style="margin-top:10px;">
            <div>
              <div class="title" style="margin-bottom:6px;">Tanggal Pinjam</div>
              <input
                type="date"
                name="tgl_pinjam"
                value="<?= htmlspecialchars(date("Y-m-d")) ?>"
                required
                style="padding:10px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(0,0,0,.22);color:#e9eef6;"
              >
            </div>

            <div>
              <div class="title" style="margin-bottom:6px;">Estimasi Tanggal Kembali (opsional)</div>
              <input
                type="date"
                name="tgl_estimasi_kembali"
                style="padding:10px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(0,0,0,.22);color:#e9eef6;"
              >
            </div>
          </div>

          <!-- Upload foto -->
          <div style="margin-top:10px;">
            <div class="title" style="margin-bottom:6px;">
              Foto Barang (kondisi awal) <span style="color:#ff8a8a;font-weight:900;">*</span>
            </div>
            <input
              type="file"
              name="foto_barang"
              accept=".jpg,.jpeg,.png,.webp"
              required
              style="padding:10px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(0,0,0,.22);color:#e9eef6;width:520px;max-width:100%;"
            >
            <div class="small" style="margin-top:6px;">Format: jpg/jpeg/png/webp, max 3MB</div>
          </div>

          <div style="margin-top:10px;">
            <div class="title" style="margin-bottom:6px;">Foto Jaminan (opsional)</div>
            <input
              type="file"
              name="foto_jaminan"
              accept=".jpg,.jpeg,.png,.webp"
              style="padding:10px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(0,0,0,.22);color:#e9eef6;width:520px;max-width:100%;"
            >
            <div class="small" style="margin-top:6px;">Format: jpg/jpeg/png/webp, max 3MB</div>
          </div>

          <!-- Actions -->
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
