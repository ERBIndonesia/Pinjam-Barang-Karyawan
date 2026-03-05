<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

$dari   = $_GET["dari"] ?? date("Y-m-01");
$sampai = $_GET["sampai"] ?? date("Y-m-t");
$q      = trim($_GET["q"] ?? "");

/* ===== PAGINATION ===== */
$limit  = 10;
$page   = max(1, (int)($_GET["page"] ?? 1));
$offset = ($page - 1) * $limit;

// WHERE untuk periode (pakai tgl_pinjam)
$where = "WHERE p.tgl_pinjam BETWEEN ? AND ?";
$params = [$dari, $sampai];
$types  = "ss";

// search keyword
if ($q !== "") {
  $where .= " AND (a.kode_aset LIKE ? OR a.nama_aset LIKE ? OR u.nama LIKE ?)";
  $types .= "sss";
  $like = "%".$q."%";
  $params[] = $like;
  $params[] = $like;
  $params[] = $like;
}

/* ===== TOTAL DATA (buat pagination) ===== */
$sqlCount = "
  SELECT COUNT(*) AS total
  FROM peminjaman p
  JOIN aset a ON a.id = p.aset_id
  JOIN users u ON u.id = p.user_id
  $where
";
$stmtC = mysqli_prepare($conn, $sqlCount);
mysqli_stmt_bind_param($stmtC, $types, ...$params);
mysqli_stmt_execute($stmtC);
$rowCount = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtC));
$totalData = (int)($rowCount["total"] ?? 0);
$totalPage = max(1, (int)ceil($totalData / $limit));
if ($page > $totalPage) { $page = $totalPage; $offset = ($page - 1) * $limit; }

// ====== Rekap angka ======
$sqlRekap = "
  SELECT
    COUNT(*) AS total_transaksi,
    SUM(CASE WHEN p.status='dipinjam' THEN 1 ELSE 0 END) AS total_aktif,
    SUM(CASE WHEN p.status='dikembalikan' THEN 1 ELSE 0 END) AS total_selesai,
    SUM(CASE WHEN p.status='dikembalikan' AND p.kondisi_kembali='rusak_ringan' THEN 1 ELSE 0 END) AS rusak_ringan,
    SUM(CASE WHEN p.status='dikembalikan' AND p.kondisi_kembali='rusak_berat' THEN 1 ELSE 0 END) AS rusak_berat
  FROM peminjaman p
  JOIN aset a ON a.id = p.aset_id
  JOIN users u ON u.id = p.user_id
  $where
";
$stmtR = mysqli_prepare($conn, $sqlRekap);
mysqli_stmt_bind_param($stmtR, $types, ...$params);
mysqli_stmt_execute($stmtR);
$rekap = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtR)) ?: [];

// ====== Detail tabel (PAKAI LIMIT/OFFSET) ======
$sqlDetail = "
  SELECT p.id, p.tgl_pinjam, p.tgl_estimasi_kembali, p.tgl_kembali,
         p.status, p.kondisi_kembali, p.catatan_kembali,
         a.kode_aset, a.nama_aset,
         u.nama AS nama_peminjam
  FROM peminjaman p
  JOIN aset a ON a.id = p.aset_id
  JOIN users u ON u.id = p.user_id
  $where
  ORDER BY p.id DESC
  LIMIT ? OFFSET ?
";
$typesDetail  = $types . "ii";
$paramsDetail = array_merge($params, [$limit, $offset]);

$stmtD = mysqli_prepare($conn, $sqlDetail);
mysqli_stmt_bind_param($stmtD, $typesDetail, ...$paramsDetail);
mysqli_stmt_execute($stmtD);
$res = mysqli_stmt_get_result($stmtD);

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

  <!-- Header Title (pakai .hello biar sesuai css) -->
  <div class="hello">
    <h1>Laporan Peminjaman</h1>
    <div class="small">
      Periode: <?= htmlspecialchars($dari) ?> s/d <?= htmlspecialchars($sampai) ?>
      <?php if ($q !== ""): ?> • Filter: "<?= htmlspecialchars($q) ?>"<?php endif; ?>
    </div>
  </div>

  <!-- Filterbar (pakai class CSS lu) -->
  <form method="get">
    <div class="filterbar">
      <!-- reset page kalau filter berubah -->
      <input type="hidden" name="page" value="1">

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
        <div class="title" style="margin-bottom:6px;">Cari (kode/nama/peminjam)</div>
        <input
          type="text"
          name="q"
          value="<?= htmlspecialchars($q) ?>"
          placeholder="AST-001 / Laptop / Nama"
          style="width:320px;max-width:78vw;padding:10px;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(0,0,0,.22);color:#e9eef6;"
        >
      </div>

      <button type="submit">Terapkan</button>

      <a class="pbtn" href="index.php">Reset</a>

      <a
        class="pdfbtn"
        href="export_pdf.php?dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>&q=<?= urlencode($q) ?>"
        target="_blank"
      >Export PDF</a>

      <a
        class="pbtn"
        href="export_excel.php?dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>&q=<?= urlencode($q) ?>"
      >Export Excel (CSV)</a>
    </div>

    <div class="filterbar" style="margin-top:0;">
      <a class="pbtn" href="aset.php?dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>">
        Laporan Per Aset (Ranking)
      </a>
      <a class="pbtn" href="peminjam.php?dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>">
        Laporan Per Peminjam (Ranking)
      </a>
    </div>
  </form>

  <!-- Rekap (pakai .grid + .card + .inner + .title + .value) -->
  <div class="hello" style="margin-top:6px;">
    <h1 style="font-size:16px;margin:0;">Rekap</h1>
    <div class="small">Ringkasan transaksi pada periode terpilih</div>
  </div>

  <div class="grid">
    <?php
      function rekapCard($title, $value){
        $v = is_null($value) ? 0 : (int)$value;
        echo '
          <div class="card">
            <div class="inner">
              <div>
                <div class="title">'.htmlspecialchars($title).'</div>
                <div class="value">'.$v.'</div>
              </div>
              <a class="btn" href="#">—</a>
            </div>
          </div>
        ';
      }
      rekapCard("Total Transaksi", $rekap["total_transaksi"] ?? 0);
      rekapCard("Aktif (Dipinjam)", $rekap["total_aktif"] ?? 0);
      rekapCard("Selesai (Dikembalikan)", $rekap["total_selesai"] ?? 0);
      rekapCard("Rusak Ringan", $rekap["rusak_ringan"] ?? 0);
      rekapCard("Rusak Berat", $rekap["rusak_berat"] ?? 0);
    ?>
  </div>

  <!-- Detail (dibungkus card + table style udah ikut CSS lu) -->
  <div class="section">
    <div class="card">
      <h3>Detail Transaksi</h3>

      <div style="padding:0 0px 0px;">
        <div class="tablewrap">
          <table>
            <thead>
              <tr>
                <th style="width:70px;">ID</th>
                <th style="width:120px;">Tgl Pinjam</th>
                <th style="width:140px;">Kode Aset</th>
                <th>Nama Aset</th>
                <th style="width:120px;">Status</th>
                <th style="width:130px;">Tgl Kembali</th>
                <th style="width:170px;">Kondisi Kembali</th>
                <th style="width:110px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (mysqli_num_rows($res) === 0): ?>
                <tr>
                  <td colspan="8" class="empty" style="text-align:center;">
                    Tidak ada data pada periode ini.
                  </td>
                </tr>
              <?php else: ?>
                <?php while($r = mysqli_fetch_assoc($res)): ?>
                  <tr>
                    <td>#<?= (int)$r["id"] ?></td>
                    <td><?= htmlspecialchars($r["tgl_pinjam"] ?? "-") ?></td>
                    <td><?= htmlspecialchars($r["kode_aset"]) ?></td>
                    <td><?= htmlspecialchars($r["nama_aset"]) ?></td>
                    <td><?= htmlspecialchars($r["status"]) ?></td>
                    <td><?= htmlspecialchars($r["tgl_kembali"] ?? "-") ?></td>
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

      <!-- Pagination AKTIF -->
      <div class="pager">
        <div class="pager-left">
          <a
            class="pbtn <?= ($page <= 1 ? "disabled" : "") ?>"
            href="?page=<?= $page - 1 ?>&dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>&q=<?= urlencode($q) ?>"
          >← Prev</a>

          <div class="pinfo">
            Halaman <?= $page ?> / <?= $totalPage ?>
            • Data <?= ($totalData === 0 ? 0 : ($offset + 1)) ?>–<?= min($offset + $limit, $totalData) ?> dari <?= $totalData ?>
          </div>

          <a
            class="pbtn <?= ($page >= $totalPage ? "disabled" : "") ?>"
            href="?page=<?= $page + 1 ?>&dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>&q=<?= urlencode($q) ?>"
          >Next →</a>
        </div>

        <div class="pager-right">
          <form method="get" style="display:flex;gap:8px;">
            <input type="hidden" name="dari" value="<?= htmlspecialchars($dari) ?>">
            <input type="hidden" name="sampai" value="<?= htmlspecialchars($sampai) ?>">
            <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">

            <input
              class="pinput"
              type="number"
              name="page"
              min="1"
              max="<?= $totalPage ?>"
              placeholder="Page"
            >
            <button class="pgo" type="submit">Go</button>
          </form>
        </div>
      </div>
    </div>

    <!-- Kolom kanan (opsional). Biar layout .section kepake -->
    <div class="card">
      <h3>Catatan</h3>
      <div class="empty">
        • Gunakan filter di atas untuk mempersempit data.<br>
        • Export PDF/Excel tersedia di tombol kanan filter.
      </div>
    </div>
  </div>

</div>

<?php include "../../templates/footer.php"; ?>
