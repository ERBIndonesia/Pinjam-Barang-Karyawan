<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$aset_id = (int)($_GET["id"] ?? 0);
if ($aset_id <= 0) { header("Location: aset.php"); exit; }

$dari   = $_GET["dari"] ?? date("Y-m-01");
$sampai = $_GET["sampai"] ?? date("Y-m-t");

// Ambil info aset
$stmtA = mysqli_prepare($conn, "SELECT id, kode_aset, nama_aset FROM aset WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($stmtA, "i", $aset_id);
mysqli_stmt_execute($stmtA);
$aset = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtA));
if (!$aset) { header("Location: aset.php"); exit; }

// Riwayat peminjaman aset ini
$stmt = mysqli_prepare($conn, "
  SELECT p.id, p.tgl_pinjam, p.tgl_estimasi_kembali, p.tgl_kembali,
         p.status, p.kondisi_kembali,
         u.nama AS nama_peminjam
  FROM peminjaman p
  JOIN users u ON u.id = p.user_id
  WHERE p.aset_id=? AND p.tgl_pinjam BETWEEN ? AND ?
  ORDER BY p.id DESC
");
mysqli_stmt_bind_param($stmt, "iss", $aset_id, $dari, $sampai);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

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
    <h1>Riwayat Peminjaman Aset</h1>
    <div class="small">
      Periode: <?= htmlspecialchars($dari) ?> s/d <?= htmlspecialchars($sampai) ?>
    </div>
  </div>

  <!-- Info aset -->
  <div class="card" style="margin-bottom:12px;">
    <div class="inner">
      <div>
        <div class="title">Aset</div>
        <div class="value" style="font-size:16px;">
          <?= htmlspecialchars($aset["kode_aset"]) ?> — <?= htmlspecialchars($aset["nama_aset"]) ?>
        </div>
      </div>

      <div style="display:flex; gap:10px; flex-wrap:wrap; justify-content:flex-end;">
        <a class="pbtn" href="aset.php?dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>">
          ← Kembali
        </a>
        <a class="pbtn" href="export_aset_detail_csv.php?id=<?= (int)$aset_id ?>&dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>">
          Export Excel (CSV)
        </a>
      </div>
    </div>
  </div>

  <!-- Table -->
  <div class="section">
    <div class="card" style="grid-column:1 / -1;">
      <h3>Riwayat Transaksi</h3>

      <div style="padding:0 0 0;">
        <div class="tablewrap">
          <table>
            <thead>
              <tr>
                <th style="width:70px;">ID</th>
                <th style="width:130px;">Tgl Pinjam</th>
                <th style="width:150px;">Estimasi</th>
                <th style="width:130px;">Tgl Kembali</th>
                <th style="width:200px;">Peminjam</th>
                <th style="width:120px;">Status</th>
                <th style="width:180px;">Kondisi</th>
                <th style="width:110px;">Detail</th>
              </tr>
            </thead>
            <tbody>
              <?php if (mysqli_num_rows($res) === 0): ?>
                <tr>
                  <td colspan="8" class="empty" style="text-align:center;">
                    Tidak ada transaksi untuk aset ini pada periode tersebut.
                  </td>
                </tr>
              <?php else: ?>
                <?php while($r = mysqli_fetch_assoc($res)): ?>
                  <tr>
                    <td>#<?= (int)$r["id"] ?></td>
                    <td><?= htmlspecialchars($r["tgl_pinjam"] ?? "-") ?></td>
                    <td><?= htmlspecialchars($r["tgl_estimasi_kembali"] ?? "-") ?></td>
                    <td><?= htmlspecialchars($r["tgl_kembali"] ?? "-") ?></td>
                    <td><?= htmlspecialchars($r["nama_peminjam"]) ?></td>
                    <td><?= htmlspecialchars($r["status"]) ?></td>
                    <td><?= htmlspecialchars(labelKondisi($r["kondisi_kembali"] ?? "")) ?></td>
                    <td>
                      <a class="rowbtn" href="../pinjaman/detail.php?id=<?= (int)$r["id"] ?>">Detail</a>
                    </td>
                  </tr>
                <?php endwhile; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>

</div>

<?php include "../../templates/footer.php"; ?>

