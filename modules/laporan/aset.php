<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$dari   = $_GET["dari"] ?? date("Y-m-01");
$sampai = $_GET["sampai"] ?? date("Y-m-t");
$q      = trim($_GET["q"] ?? "");
$limit  = (int)($_GET["limit"] ?? 20);
if ($limit < 5) $limit = 5;
if ($limit > 200) $limit = 200;

$where = "WHERE p.tgl_pinjam BETWEEN ? AND ?";
$params = [$dari, $sampai];
$types  = "ss";

if ($q !== "") {
  $where .= " AND (a.kode_aset LIKE ? OR a.nama_aset LIKE ?)";
  $types .= "ss";
  $like = "%".$q."%";
  $params[] = $like;
  $params[] = $like;
}

$sql = "
  SELECT
    a.id,
    a.kode_aset,
    a.nama_aset,
    COUNT(p.id) AS total_pinjam,
    SUM(CASE WHEN p.status='dipinjam' THEN 1 ELSE 0 END) AS sedang_dipinjam,
    SUM(CASE WHEN p.status='dikembalikan' THEN 1 ELSE 0 END) AS sudah_dikembalikan
  FROM peminjaman p
  JOIN aset a ON a.id = p.aset_id
  $where
  GROUP BY a.id, a.kode_aset, a.nama_aset
  ORDER BY total_pinjam DESC, a.nama_aset ASC
  LIMIT $limit
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

include "../../templates/header.php";
include "../../templates/topbar.php";
?>

<div class="wrap">

  <!-- Header -->
  <div class="hello">
    <h1>Laporan Per Aset</h1>
    <div class="small">
      Ranking aset paling sering dipinjam • <?= htmlspecialchars($dari) ?> s/d <?= htmlspecialchars($sampai) ?>
      <?php if ($q !== ""): ?> • Filter: "<?= htmlspecialchars($q) ?>"<?php endif; ?>
    </div>
  </div>

  <!-- Filter -->
  <form method="get">
    <div class="filterbar">
      <div>
        <div class="title" style="margin-bottom:6px;">Dari</div>
        <input
          type="date"
          name="dari"
          value="<?= htmlspecialchars($dari) ?>"
          required
          style="padding:10px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(0,0,0,.22);color:#e9eef6;"
        >
      </div>

      <div>
        <div class="title" style="margin-bottom:6px;">Sampai</div>
        <input
          type="date"
          name="sampai"
          value="<?= htmlspecialchars($sampai) ?>"
          required
          style="padding:10px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(0,0,0,.22);color:#e9eef6;"
        >
      </div>

      <div>
        <div class="title" style="margin-bottom:6px;">Cari aset</div>
        <input
          type="text"
          name="q"
          value="<?= htmlspecialchars($q) ?>"
          placeholder="AST-001 / Laptop"
          style="width:280px;max-width:78vw;padding:10px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(0,0,0,.22);color:#e9eef6;"
        >
      </div>

      <div>
        <div class="title" style="margin-bottom:6px;">Limit</div>
        <input
          type="number"
          name="limit"
          value="<?= (int)$limit ?>"
          min="5"
          max="200"
          style="width:110px;padding:10px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(0,0,0,.22);color:#e9eef6;"
        >
      </div>

      <button type="submit">Terapkan</button>
      <a class="pbtn" href="aset.php">Reset</a>

      <a class="pbtn"
         href="export_aset_csv.php?dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>&q=<?= urlencode($q) ?>&limit=<?= (int)$limit ?>">
        Export Excel (CSV)
      </a>
    </div>
  </form>

  <!-- Content -->
  <div class="section">
    <div class="card" style="grid-column:1 / -1;">
      <h3>Ranking Aset</h3>

      <div style="padding:0 0 0;">
        <div class="tablewrap">
          <table>
            <thead>
              <tr>
                <th style="width:60px;">Rank</th>
                <th style="width:160px;">Kode Aset</th>
                <th>Nama Aset</th>
                <th style="width:140px;">Total Dipinjam</th>
                <th style="width:150px;">Sedang Dipinjam</th>
                <th style="width:160px;">Sudah Dikembalikan</th>
              </tr>
            </thead>
            <tbody>
              <?php if (mysqli_num_rows($res) === 0): ?>
                <tr>
                  <td colspan="6" class="empty" style="text-align:center;">
                    Tidak ada data pada periode ini.
                  </td>
                </tr>
              <?php else: ?>
                <?php $rank=1; while($r=mysqli_fetch_assoc($res)): ?>
                  <tr>
                    <td><?= $rank++ ?></td>
                    <td>
                      <a class="rowbtn"
                         href="aset_detail.php?id=<?= (int)$r["id"] ?>&dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>">
                        <?= htmlspecialchars($r["kode_aset"]) ?>
                      </a>
                    </td>
                    <td>
                      <a href="aset_detail.php?id=<?= (int)$r["id"] ?>&dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>">
                        <?= htmlspecialchars($r["nama_aset"]) ?>
                      </a>
                    </td>
                    <td><?= (int)$r["total_pinjam"] ?></td>
                    <td><?= (int)$r["sedang_dipinjam"] ?></td>
                    <td><?= (int)$r["sudah_dikembalikan"] ?></td>
                  </tr>
                <?php endwhile; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="pager" style="margin-top:0;">
        <div class="pager-left">
          <div class="pinfo">
            Menampilkan maksimal <?= (int)$limit ?> baris (Top Ranking).
          </div>
        </div>
        <div class="pager-right">
          <a class="pbtn" href="index.php">← Kembali</a>
          <a class="pbtn" href="peminjam.php">Laporan Per Peminjam →</a>
        </div>
      </div>

    </div>
  </div>

</div>

<?php include "../../templates/footer.php"; ?>
