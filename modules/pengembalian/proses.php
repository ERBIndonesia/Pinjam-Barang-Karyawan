<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$error = "";

// Ambil daftar peminjaman yang masih aktif
$pinjamRes = mysqli_query($conn, "
  SELECT p.id, p.tgl_pinjam, p.alasan,
         a.kode_aset, a.nama_aset,
         u.nama AS nama_peminjam
  FROM peminjaman p
  JOIN aset a ON a.id = p.aset_id
  JOIN users u ON u.id = p.user_id
  WHERE p.status='dipinjam'
  ORDER BY p.id DESC
");

// helper upload
function upload_image($file, $targetDirRelative) {
  if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) return [false, "File upload error."];

  $allowed = ["jpg","jpeg","png","webp"];
  $maxSize = 3 * 1024 * 1024;

  if ($file['size'] > $maxSize) return [false, "Ukuran file maksimal 3MB."];

  $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
  if (!in_array($ext, $allowed)) return [false, "Format file harus jpg/jpeg/png/webp."];

  if (!is_dir($targetDirRelative)) {
    return [false, "Folder upload tidak ditemukan."];
  }

  $newName = date("Ymd_His") . "_" . bin2hex(random_bytes(4)) . "." . $ext;
  $dest = rtrim($targetDirRelative, "/") . "/" . $newName;

  if (!move_uploaded_file($file['tmp_name'], $dest)) {
    return [false, "Gagal memindahkan file upload."];
  }

  $publicPath = str_replace("../../", "", $dest);
  return [true, $publicPath];
}

if (isset($_POST["simpan"])) {
  $peminjaman_id = (int)($_POST["peminjaman_id"] ?? 0);
  $kondisi = $_POST["kondisi_kembali"] ?? "tidak_rusak";
  $catatan = trim($_POST["catatan_kembali"] ?? "");
  $tgl_kembali = $_POST["tgl_kembali"] ?? date("Y-m-d");

  $allowedKondisi = ["tidak_rusak","rusak_ringan","rusak_berat"];

  if ($peminjaman_id <= 0) {
    $error = "Pilih data peminjaman yang akan dikembalikan.";
  } elseif (!in_array($kondisi, $allowedKondisi)) {
    $error = "Kondisi kembali tidak valid.";
  } else {
    $stmt = mysqli_prepare($conn, "
      SELECT p.id, p.aset_id, p.status, a.kode_aset, a.nama_aset
      FROM peminjaman p
      JOIN aset a ON a.id = p.aset_id
      WHERE p.id=? LIMIT 1
    ");
    mysqli_stmt_bind_param($stmt, "i", $peminjaman_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$row) {
      $error = "Data peminjaman tidak ditemukan.";
    } elseif ($row["status"] !== "dipinjam") {
      $error = "Peminjaman ini sudah tidak berstatus dipinjam.";
    } else {
      if (!isset($_FILES["foto_barang_akhir"]) || $_FILES["foto_barang_akhir"]["error"] === UPLOAD_ERR_NO_FILE) {
        $error = "Foto barang setelah dikembalikan wajib diupload.";
      } else {
        mysqli_begin_transaction($conn);
        try {
          [$okAkhir, $pathAkhir] = upload_image($_FILES["foto_barang_akhir"], "../../uploads/barang");
          if (!$okAkhir) throw new Exception($pathAkhir);

          $stmtFoto = mysqli_prepare($conn, "
            INSERT INTO peminjaman_foto (peminjaman_id, tipe, file_path)
            VALUES (?, 'akhir', ?)
          ");
          mysqli_stmt_bind_param($stmtFoto, "is", $peminjaman_id, $pathAkhir);
          mysqli_stmt_execute($stmtFoto);

          $up1 = mysqli_prepare($conn, "
            UPDATE peminjaman
            SET status='dikembalikan',
                kondisi_kembali=?,
                catatan_kembali=?,
                tgl_kembali=?
            WHERE id=?
          ");
          mysqli_stmt_bind_param($up1, "sssi", $kondisi, $catatan, $tgl_kembali, $peminjaman_id);
          mysqli_stmt_execute($up1);

          $aset_id = (int)$row["aset_id"];
          $up2 = mysqli_prepare($conn, "UPDATE aset SET status='tersedia' WHERE id=?");
          mysqli_stmt_bind_param($up2, "i", $aset_id);
          mysqli_stmt_execute($up2);

          mysqli_commit($conn);
          header("Location: index.php?msg=Pengembalian+berhasil+diproses");
          exit;

        } catch (Exception $e) {
          mysqli_rollback($conn);
          $error = $e->getMessage();
        }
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
    <h1>Proses Pengembalian</h1>
    <div class="small">Input data pengembalian aset</div>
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

  <?php if (mysqli_num_rows($pinjamRes) === 0): ?>

    <div class="card">
      <div class="inner" style="align-items:flex-start;">
        <div>
          <div class="title">Status</div>
          <div class="value" style="font-size:14px;font-weight:800;">
            Tidak ada peminjaman aktif.
          </div>
          <div class="small" style="margin-top:6px;">
            Semua aset saat ini tersedia.
          </div>
        </div>
        <a class="btn" href="../pinjaman/ajukan.php">+ Ajukan Peminjaman</a>
      </div>
    </div>

  <?php else: ?>

    <div class="card" style="max-width:920px;">
      <h3>&nbsp;&nbsp;&nbsp;Form Pengembalian</h3>

      <div style="padding:0 14px 14px;">
        <form method="post" enctype="multipart/form-data">

          <div class="filterbar" style="margin-top:10px;">
            <div style="width:100%;">
              <div class="title" style="margin-bottom:6px;">Pilih Peminjaman (status: dipinjam)</div>
              <select name="peminjaman_id" required style="width:100%;">
                <option value="">- Pilih Data -</option>
                <?php while($p = mysqli_fetch_assoc($pinjamRes)): ?>
                  <option value="<?= (int)$p["id"] ?>">
                    <?= htmlspecialchars(
                      "#".$p["id"]." | ".$p["kode_aset"]." - ".$p["nama_aset"].
                      " | ".$p["nama_peminjam"]." | ".$p["tgl_pinjam"]
                    ) ?>
                  </option>
                <?php endwhile; ?>
              </select>
            </div>
          </div>

          <div class="filterbar" style="margin-top:10px;">
            <div>
              <div class="title" style="margin-bottom:6px;">Tanggal Kembali</div>
              <input
                type="date"
                name="tgl_kembali"
                value="<?= date("Y-m-d") ?>"
                required
                style="padding:10px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(0,0,0,.22);color:#e9eef6;"
              >
            </div>

            <div>
              <div class="title" style="margin-bottom:6px;">Kondisi Saat Kembali</div>
              <select name="kondisi_kembali" style="width:260px;">
                <option value="tidak_rusak">Tidak ada kerusakan</option>
                <option value="rusak_ringan">Rusak ringan</option>
                <option value="rusak_berat">Rusak berat</option>
              </select>
            </div>
          </div>

          <div style="margin-top:10px;">
            <div class="title" style="margin-bottom:6px;">Catatan Pengembalian (opsional)</div>
            <textarea
              name="catatan_kembali"
              rows="3"
              placeholder="Contoh: Aman, tidak ada lecet."
              style="width:520px;max-width:100%;padding:10px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(0,0,0,.22);color:#e9eef6;resize:vertical;"
            ></textarea>
          </div>

          <div style="margin-top:10px;">
            <div class="title" style="margin-bottom:6px;">
              Foto Barang Setelah Dikembalikan <span style="color:#ff8a8a;font-weight:900;">*</span>
            </div>
            <input
              type="file"
              name="foto_barang_akhir"
              accept=".jpg,.jpeg,.png,.webp"
              required
              style="padding:10px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(0,0,0,.22);color:#e9eef6;width:520px;max-width:100%;"
            >
            <div class="small" style="margin-top:6px;">
              Format: jpg/jpeg/png/webp, max 3MB
            </div>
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
