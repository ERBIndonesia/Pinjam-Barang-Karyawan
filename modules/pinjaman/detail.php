<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$id = (int)($_GET["id"] ?? 0);
if ($id <= 0) {
  header("Location: index.php?msg=ID+tidak+valid");
  exit;
}

// Ambil detail peminjaman
$stmt = mysqli_prepare($conn, "
  SELECT p.*,
         a.kode_aset, a.nama_aset,
         u.nama AS nama_peminjam
  FROM peminjaman p
  JOIN aset a ON a.id = p.aset_id
  JOIN users u ON u.id = p.user_id
  WHERE p.id=?
  LIMIT 1
");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$data) {
  header("Location: index.php?msg=Data+tidak+ditemukan");
  exit;
}

// Ambil foto-foto peminjaman
$fotoRes = mysqli_prepare($conn, "
  SELECT tipe, file_path, created_at
  FROM peminjaman_foto
  WHERE peminjaman_id=?
  ORDER BY id ASC
");
mysqli_stmt_bind_param($fotoRes, "i", $id);
mysqli_stmt_execute($fotoRes);
$fotoQ = mysqli_stmt_get_result($fotoRes);

$fotoAwal = [];
$fotoJaminan = [];
$fotoAkhir = [];

while ($f = mysqli_fetch_assoc($fotoQ)) {
  if ($f["tipe"] === "awal") $fotoAwal[] = $f;
  if ($f["tipe"] === "jaminan") $fotoJaminan[] = $f;
  if ($f["tipe"] === "akhir") $fotoAkhir[] = $f;
}

// helper label kondisi
function labelKondisi($v) {
  if ($v === "tidak_rusak") return "Tidak ada kerusakan";
  if ($v === "rusak_ringan") return "Rusak ringan";
  if ($v === "rusak_berat") return "Rusak berat";
  return "-";
}

include "../../templates/header.php";
include "../../templates/topbar.php";
?>

<div class="wrap">

  <!-- Header -->
  <div class="hello">
    <h1>Detail Peminjaman</h1>
    <div class="small">ID #<?= (int)$data["id"] ?> • <?= htmlspecialchars($data["kode_aset"]) ?></div>
  </div>

  <!-- Info utama (pakai card) -->
  <div class="card" style="max-width:920px;">
    <div style="padding:14px 14px 14px;">
      <table style="margin-top:0;">
        <tbody>
          <tr>
            <th style="width:200px;">ID Peminjaman</th>
            <td>#<?= (int)$data["id"] ?></td>
          </tr>
          <tr>
            <th>Peminjam</th>
            <td><?= htmlspecialchars($data["nama_peminjam"]) ?></td>
          </tr>
          <tr>
            <th>Aset</th>
            <td><?= htmlspecialchars($data["kode_aset"] . " - " . $data["nama_aset"]) ?></td>
          </tr>
          <tr>
            <th>Tanggal Pinjam</th>
            <td><?= htmlspecialchars($data["tgl_pinjam"] ?? "-") ?></td>
          </tr>
          <tr>
            <th>Estimasi Kembali</th>
            <td><?= htmlspecialchars($data["tgl_estimasi_kembali"] ?? "-") ?></td>
          </tr>
          <tr>
            <th>Status</th>
            <td><?= htmlspecialchars($data["status"]) ?></td>
          </tr>
          <tr>
            <th>Alasan</th>
            <td><?= nl2br(htmlspecialchars($data["alasan"] ?? "-")) ?></td>
          </tr>

          <?php if (($data["status"] ?? "") === "dikembalikan"): ?>
            <tr>
              <th>Tanggal Kembali</th>
              <td><?= htmlspecialchars($data["tgl_kembali"] ?? "-") ?></td>
            </tr>
            <tr>
              <th>Kondisi Kembali</th>
              <td><?= htmlspecialchars(labelKondisi($data["kondisi_kembali"] ?? "")) ?></td>
            </tr>
            <tr>
              <th>Catatan Kembali</th>
              <td><?= nl2br(htmlspecialchars($data["catatan_kembali"] ?? "-")) ?></td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="pager">
      <div class="pager-left">
        <a class="pbtn" href="index.php">← Kembali</a>
      </div>
      <div class="pager-right">
        <div class="pinfo">Detail peminjaman & dokumentasi foto</div>
      </div>
    </div>
  </div>

  <!-- FOTO: Kondisi Awal -->
  <div class="card" style="margin-top:12px;">
    <h3>Foto Barang (Kondisi Awal)</h3>
    <div style="padding:0 14px 14px;">
      <?php if (count($fotoAwal) === 0): ?>
        <div class="empty">- Tidak ada foto awal.</div>
      <?php else: ?>
        <div style="display:flex; gap:12px; flex-wrap:wrap; padding-top:10px;">
          <?php foreach ($fotoAwal as $f): ?>
            <a href="../../<?= htmlspecialchars($f["file_path"]) ?>" target="_blank" style="text-decoration:none;">
              <img
                src="../../<?= htmlspecialchars($f["file_path"]) ?>"
                style="width:220px;height:160px;object-fit:cover;border:1px solid rgba(255,255,255,.12);border-radius:12px;"
                alt="Foto awal"
              >
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- FOTO: Jaminan -->
  <div class="card" style="margin-top:12px;">
    <h3>Foto Jaminan</h3>
    <div style="padding:0 14px 14px;">
      <?php if (count($fotoJaminan) === 0): ?>
        <div class="empty">- Tidak ada foto jaminan.</div>
      <?php else: ?>
        <div style="display:flex; gap:12px; flex-wrap:wrap; padding-top:10px;">
          <?php foreach ($fotoJaminan as $f): ?>
            <a href="../../<?= htmlspecialchars($f["file_path"]) ?>" target="_blank" style="text-decoration:none;">
              <img
                src="../../<?= htmlspecialchars($f["file_path"]) ?>"
                style="width:220px;height:160px;object-fit:cover;border:1px solid rgba(255,255,255,.12);border-radius:12px;"
                alt="Foto jaminan"
              >
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- FOTO: Setelah Dikembalikan -->
  <div class="card" style="margin-top:12px;">
    <h3>Foto Barang (Setelah Dikembalikan)</h3>
    <div style="padding:0 14px 14px;">
      <?php if (count($fotoAkhir) === 0): ?>
        <div class="empty">- Belum ada foto akhir (barang belum dikembalikan / belum upload).</div>
      <?php else: ?>
        <div style="display:flex; gap:12px; flex-wrap:wrap; padding-top:10px;">
          <?php foreach ($fotoAkhir as $f): ?>
            <a href="../../<?= htmlspecialchars($f["file_path"]) ?>" target="_blank" style="text-decoration:none;">
              <img
                src="../../<?= htmlspecialchars($f["file_path"]) ?>"
                style="width:220px;height:160px;object-fit:cover;border:1px solid rgba(255,255,255,.12);border-radius:12px;"
                alt="Foto akhir"
              >
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

</div>

<?php include "../../templates/footer.php"; ?>
