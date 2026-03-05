<?php
include "../../inc/cek_login.php";
include "../../inc/koneksi.php";

include "../../templates/header.php";
include "../../templates/topbar.php";

// ====== STAT CARDS ======
$qTotalAset      = mysqli_query($conn, "SELECT COUNT(*) c FROM aset");
$qTersedia       = mysqli_query($conn, "SELECT COUNT(*) c FROM aset WHERE status='tersedia'");
$qDipinjamAset    = mysqli_query($conn, "SELECT COUNT(*) c FROM aset WHERE status='dipinjam'");
$qBermasalah      = mysqli_query($conn, "SELECT COUNT(*) c FROM aset WHERE status='bermasalah'");
$qPinjamAktif     = mysqli_query($conn, "SELECT COUNT(*) c FROM peminjaman WHERE status='dipinjam'");

$totalAset   = (int) mysqli_fetch_assoc($qTotalAset)['c'];
$tersedia    = (int) mysqli_fetch_assoc($qTersedia)['c'];
$dipinjam    = (int) mysqli_fetch_assoc($qDipinjamAset)['c'];
$bermasalah  = (int) mysqli_fetch_assoc($qBermasalah)['c'];
$pinjamAktif = (int) mysqli_fetch_assoc($qPinjamAktif)['c'];

// ====== RECENT LOANS ======
$recent = mysqli_query($conn, "
  SELECT p.id, p.tgl_pinjam, p.status,
         a.kode_aset, a.nama_aset,
         u.nama AS nama_peminjam
  FROM peminjaman p
  JOIN aset a ON a.id = p.aset_id
  JOIN users u ON u.id = p.user_id
  ORDER BY p.id DESC
  LIMIT 5
");
?>
<div class="wrap">

  <!-- Header -->
  <div class="hello">
    <div>
      <h1>Dashboard</h1>
      <div class="small">Halo, <b><?= htmlspecialchars($_SESSION['nama']) ?></b> 👋</div>
    </div>
  </div>

  <!-- Quick Actions -->
  <div class="filterbar">
    <a class="pdfbtn" href="../aset/tambah.php">+ Tambah Aset</a>
    <a class="pdfbtn" href="../kategori/tambah.php">+ Tambah Kategori</a>
    <a class="pdfbtn" href="../pinjaman/ajukan.php">+ Ajukan Peminjaman</a>
  </div>

  <!-- Stat Cards -->
  <div class="grid">
    <div class="card">
      <div class="inner">
        <div>
          <div class="title">Total Aset</div>
          <div class="value"><?= $totalAset ?></div>
        </div>
        <a class="btn" href="../aset/index.php">Lihat</a>
      </div>
    </div>

    <div class="card">
      <div class="inner">
        <div>
          <div class="title">Tersedia</div>
          <div class="value"><?= $tersedia ?></div>
        </div>
        <a class="btn" href="../aset/index.php">Lihat</a>
      </div>
    </div>

    <div class="card">
      <div class="inner">
        <div>
          <div class="title">Dipinjam</div>
          <div class="value"><?= $dipinjam ?></div>
        </div>
        <a class="btn" href="../pinjaman/index.php">Lihat</a>
      </div>
    </div>

    <div class="card">
      <div class="inner">
        <div>
          <div class="title">Bermasalah</div>
          <div class="value"><?= $bermasalah ?></div>
        </div>
        <a class="btn" href="../aset/index.php">Lihat</a>
      </div>
    </div>

    <div class="card">
      <div class="inner">
        <div>
          <div class="title">Peminjaman Aktif</div>
          <div class="value"><?= $pinjamAktif ?></div>
        </div>
        <a class="btn" href="../pinjaman/index.php">Lihat</a>
      </div>
    </div>
  </div>

  <!-- Recent Loans -->
  <div class="section">
    <div class="card">
      <div class="inner" style="padding-bottom:0;">
        <div>
          <div class="title">Peminjaman Terbaru</div>
          <div class="value" style="font-size:16px; font-weight:800;">5 transaksi terakhir</div>
        </div>
        <a class="btn" href="../pinjaman/index.php">Lihat semua</a>
      </div>

      <?php if (mysqli_num_rows($recent) === 0): ?>
        <div class="empty">Belum ada data peminjaman.</div>
      <?php else: ?>
        <div class="tablewrap">
        <table>
          <thead>
            <tr>
              <th width="60">ID</th>
              <th width="140">Tanggal Pinjam</th>
              <th width="160">Kode Aset</th>
              <th>Nama Aset</th>
              <th width="180">Peminjam</th>
              <th width="130">Status</th>
            </tr>
          </thead>
          <tbody>
            <?php while($r = mysqli_fetch_assoc($recent)): ?>
              <tr>
                <td><?= (int)$r['id'] ?></td>
                <td><?= htmlspecialchars($r['tgl_pinjam'] ?? '-') ?></td>
                <td><?= htmlspecialchars($r['kode_aset']) ?></td>
                <td><?= htmlspecialchars($r['nama_aset']) ?></td>
                <td><?= htmlspecialchars($r['nama_peminjam']) ?></td>
                <td><span class="rowbtn"><?= htmlspecialchars($r['status']) ?></span></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
        </div>
      <?php endif; ?>
    </div>

    <!-- Panel kanan kosong (biar section 2 kolom kepake). Kalau lu gak mau, hapus div ini -->
    <div class="card">
      <h3>Ringkasan</h3>
      <div class="empty">
        Tambahin nanti: aset paling sering dipinjam, peminjam terbanyak, dll.
      </div>
    </div>
  </div>

</div>
<?php include "../../templates/footer.php"; ?>

