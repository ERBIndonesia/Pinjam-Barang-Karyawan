<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$user_id = (int)($_GET["id"] ?? 0);
if ($user_id <= 0) { header("Location: peminjam.php"); exit; }

$dari   = $_GET["dari"] ?? date("Y-m-01");
$sampai = $_GET["sampai"] ?? date("Y-m-t");

// info user
$stmtU = mysqli_prepare($conn, "SELECT id, nama, username FROM users WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($stmtU, "i", $user_id);
mysqli_stmt_execute($stmtU);
$u = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtU));
if (!$u) { header("Location: peminjam.php"); exit; }

// riwayat peminjaman user ini
$stmt = mysqli_prepare($conn, "
  SELECT p.id, p.tgl_pinjam, p.tgl_estimasi_kembali, p.tgl_kembali,
         p.status, p.kondisi_kembali,
         a.kode_aset, a.nama_aset
  FROM peminjaman p
  JOIN aset a ON a.id = p.aset_id
  WHERE p.user_id=? AND p.tgl_pinjam BETWEEN ? AND ?
  ORDER BY p.id DESC
");
mysqli_stmt_bind_param($stmt, "iss", $user_id, $dari, $sampai);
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
    <h1>Riwayat Peminjaman Peminjam</h1>
    <div class="small">
      Periode: <?= htmlspecialchars($dari) ?> s/d <?= htmlspecialchars($sampai) ?>
    </div>
  </div>

  <!-- Info peminjam -->
  <div class="card" style="margin-bottom:12px;">
    <div class="inner">
      <div>
        <div class="title">Peminjam</div>
        <div class="value" style="font-size:16px;">
          <?= htmlspecialchars($u["nama"]) ?> <span style="color:var(--muted); font-weight:700;">(<?= htmlspecialchars($u["username"]) ?>)</span>
        </div>
      </div>

      <div style="display:flex; gap:10px; flex-wrap:wrap; justify-content:flex-end;">
        <a class="pbtn" href="peminjam.php?dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>">
          ← Kembali
        </a>
        <a class="pbtn" href="export_peminjam_detail_csv.php?id=<?= (int)$user_id ?>&dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>">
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
                <th style="width:160px;">Kode Aset</th>
                <th>Nama Aset</th>
                <th style="width:120px;">Status</th>
                <th style="width:180px;">Kondisi</th>
                <th style="width:110px;">Detail</th>
              </tr>
            </thead>
            <tbody>
              <?php if (mysqli_num_rows($res) === 0): ?>
                <tr>
                  <td colspan="9" class="empty" style="text-align:center;">
                    Tidak ada transaksi untuk peminjam ini pada periode tersebut.
                  </td>
                </tr>
              <?php else: ?>
                <?php while($r = mysqli_fetch_assoc($res)): ?>
                  <tr>
                    <td>#<?= (int)$r["id"] ?></td>
                    <td><?= htmlspecialchars($r["tgl_pinjam"] ?? "-") ?></td>
                    <td><?= htmlspecialchars($r["tgl_estimasi_kembali"] ?? "-") ?></td>
                    <td><?= htmlspecialchars($r["tgl_kembali"] ?? "-") ?></td>
                    <td><?= htmlspecialchars($r["kode_aset"]) ?></td>
                    <td><?= htmlspecialchars($r["nama_aset"]) ?></td>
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
