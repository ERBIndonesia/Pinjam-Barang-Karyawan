<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$msg = $_GET["msg"] ?? "";

// tab: aktif | riwayat
$tab = $_GET["tab"] ?? "aktif";
if (!in_array($tab, ["aktif", "riwayat"])) $tab = "aktif";

$status = ($tab === "aktif") ? "dipinjam" : "dikembalikan";

// filter
$dari   = $_GET["dari"] ?? "";
$sampai = $_GET["sampai"] ?? "";
$q      = trim($_GET["q"] ?? "");

// build where (prepared)
$where = "WHERE p.status = ?";
$params = [$status];
$types  = "s";

// filter tanggal pinjam
if ($dari !== "" && $sampai !== "") {
  $where .= " AND p.tgl_pinjam BETWEEN ? AND ?";
  $types .= "ss";
  $params[] = $dari;
  $params[] = $sampai;
} elseif ($dari !== "") {
  $where .= " AND p.tgl_pinjam >= ?";
  $types .= "s";
  $params[] = $dari;
} elseif ($sampai !== "") {
  $where .= " AND p.tgl_pinjam <= ?";
  $types .= "s";
  $params[] = $sampai;
}

// search keyword
if ($q !== "") {
  $where .= " AND (a.kode_aset LIKE ? OR a.nama_aset LIKE ? OR u.nama LIKE ?)";
  $types .= "sss";
  $like = "%".$q."%";
  $params[] = $like;
  $params[] = $like;
  $params[] = $like;
}

$sql = "
  SELECT p.id, p.tgl_pinjam, p.tgl_estimasi_kembali, p.tgl_kembali,
         p.status, p.kondisi_kembali,
         a.kode_aset, a.nama_aset,
         u.nama AS nama_peminjam
  FROM peminjaman p
  JOIN aset a ON a.id = p.aset_id
  JOIN users u ON u.id = p.user_id
  $where
  ORDER BY p.id DESC
";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
  die("Query error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, $types, ...$params);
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

  <div class="hello">
    <div>
      <h1>Peminjaman</h1>
      <div class="small"><?= $tab === "aktif" ? "Daftar peminjaman yang sedang berjalan." : "Riwayat peminjaman yang sudah dikembalikan." ?></div>
    </div>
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

  <!-- Tabs -->
  <div class="filterbar">
    <a class="pdfbtn" href="index.php?tab=aktif">Aktif (Dipinjam)</a>
    <a class="pdfbtn" href="index.php?tab=riwayat">Riwayat (Dikembalikan)</a>

    <span class="small" style="margin-left:auto;">
      Tab: <b><?= htmlspecialchars($tab) ?></b>
    </span>
  </div>

  <!-- Quick actions -->
  <div class="filterbar" style="margin-top:0;">
    <a class="pdfbtn" href="ajukan.php">+ Ajukan Peminjaman</a>
    <a class="pdfbtn" href="../pengembalian/proses.php">+ Proses Pengembalian</a>
    <a class="rowbtn" href="index.php?tab=<?= htmlspecialchars($tab) ?>">Reset</a>
  </div>

  <!-- Filter -->
  <form method="get">
    <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">

    <div class="card" style="margin-top:10px;">
      <div class="inner" style="justify-content:flex-start; flex-wrap:wrap;">
        <div>
          <div class="title">Dari (tgl pinjam)</div>
          <input class="pinput" type="date" name="dari" value="<?= htmlspecialchars($dari) ?>">
        </div>

        <div>
          <div class="title">Sampai (tgl pinjam)</div>
          <input class="pinput" type="date" name="sampai" value="<?= htmlspecialchars($sampai) ?>">
        </div>

        <div style="min-width:280px;">
          <div class="title">Cari (kode/nama/peminjam)</div>
          <input class="pinput" type="text" name="q" value="<?= htmlspecialchars($q) ?>" style="width:320px;" placeholder="AST-001 / Laptop / Budi">
        </div>

        <div style="display:flex; gap:10px; align-items:flex-end;">
          <button class="pgo" type="submit">Terapkan</button>
          <a class="rowbtn" href="index.php?tab=<?= htmlspecialchars($tab) ?>">Reset</a>
        </div>
      </div>
    </div>
  </form>

  <!-- Table -->
  <div class="card" style="margin-top:12px;">
    <div class="inner" style="padding-bottom:0;">
      <div>
        <div class="title"><?= $tab === "aktif" ? "Daftar Peminjaman Aktif" : "Riwayat Peminjaman" ?></div>
        <div class="value" style="font-size:16px; font-weight:800;">
          <?= (int)mysqli_num_rows($res) ?> data
        </div>
      </div>
    </div>

    <?php if (mysqli_num_rows($res) === 0): ?>
      <div class="empty">Data tidak ditemukan.</div>
    <?php else: ?>
    <div class="tablewrap">
      <table>
        <thead>
          <tr>
            <th width="60">ID</th>
            <th width="130">Tgl Pinjam</th>
            <th width="150">Kode Aset</th>
            <th>Nama Aset</th>
            <th width="180">Peminjam</th>

            <?php if ($tab === "aktif"): ?>
              <th width="160">Estimasi Kembali</th>
              <th width="130">Status</th>
            <?php else: ?>
              <th width="130">Tgl Kembali</th>
              <th width="170">Kondisi Kembali</th>
            <?php endif; ?>

            <th width="130">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php while($r = mysqli_fetch_assoc($res)): ?>
            <tr>
              <td>#<?= (int)$r["id"] ?></td>
              <td><?= htmlspecialchars($r["tgl_pinjam"] ?? "-") ?></td>
              <td><?= htmlspecialchars($r["kode_aset"]) ?></td>
              <td><?= htmlspecialchars($r["nama_aset"]) ?></td>
              <td><?= htmlspecialchars($r["nama_peminjam"]) ?></td>

              <?php if ($tab === "aktif"): ?>
                <td><?= htmlspecialchars($r["tgl_estimasi_kembali"] ?? "-") ?></td>
                <td><span class="rowbtn"><?= htmlspecialchars($r["status"]) ?></span></td>
              <?php else: ?>
                <td><?= htmlspecialchars($r["tgl_kembali"] ?? "-") ?></td>
                <td><span class="rowbtn"><?= htmlspecialchars(labelKondisi($r["kondisi_kembali"] ?? "")) ?></span></td>
              <?php endif; ?>

              <td>
                <a class="rowbtn" href="detail.php?id=<?= (int)$r["id"] ?>">Detail</a>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>

      <?php if ($tab === "aktif"): ?>
        <div class="empty">
          Tip: Untuk mengembalikan barang, buka menu <b>Pengembalian</b> → <b>Proses Pengembalian</b>.
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>

</div>

<?php include "../../templates/footer.php"; ?>
