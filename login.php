<?php
session_start();
include "inc/koneksi.php";

$error = "";

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = md5($_POST['password']);

    $query = mysqli_query(
        $conn,
        "SELECT * FROM users 
         WHERE username='$username' 
         AND password='$password' 
         LIMIT 1"
    );

    if (mysqli_num_rows($query) === 1) {
        $user = mysqli_fetch_assoc($query);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['role']    = $user['role'];

        header("Location: modules/dashboard/index.php");
        exit;
    } else {
        $error = "Username atau password salah!";
    }
}

include "templates/header.php";
?>

<div class="wrap" style="max-width:420px; margin-top:90px;">

  <!-- Brand / Intro -->
  <div class="hello" style="margin-bottom:14px;">
    <h1 style="font-size:22px;">PINJAM ASET</h1>
    <div class="small">
      Sistem Internal Manajemen Aset & Barang Kantor<br>
      <b>KINGSA</b>
    </div>
  </div>

  <div class="card">
    <div class="inner" style="align-items:flex-start; gap:14px;">
      <div style="width:100%;">

        <div class="title" style="margin-bottom:10px;">
          Silakan login untuk melanjutkan
        </div>

        <?php if ($error): ?>
          <div
            class="card"
            style="margin-bottom:12px; background:rgba(255,0,0,.08); border-color:rgba(255,0,0,.25);"
          >
            <div class="inner" style="padding:10px;">
              <div class="value" style="font-size:14px; color:#ff8a8a;">
                <?= htmlspecialchars($error) ?>
              </div>
            </div>
          </div>
        <?php endif; ?>

        <form method="post">

          <div style="margin-bottom:12px;">
            <div class="title" style="margin-bottom:6px;">Username</div>
            <input
              type="text"
              name="username"
              required
              placeholder="Masukkan username"
              style="
                width:100%;
                padding:10px;
                border-radius:12px;
                border:1px solid rgba(255,255,255,.12);
                background:rgba(0,0,0,.22);
                color:#e9eef6;
              "
            >
          </div>

          <div style="margin-bottom:14px;">
            <div class="title" style="margin-bottom:6px;">Password</div>
            <input
              type="password"
              name="password"
              required
              placeholder="Masukkan password"
              style="
                width:100%;
                padding:10px;
                border-radius:12px;
                border:1px solid rgba(255,255,255,.12);
                background:rgba(0,0,0,.22);
                color:#e9eef6;
              "
            >
          </div>

          <button
            type="submit"
            name="login"
            class="pdfbtn"
            style="width:100%;
                   display:flex;
                   align-items:center;
                   justify-content:center;
                   text-align:center;"
          >
            Masuk Sistem
          </button>

        </form>

      </div>
    </div>
  </div>

  <!-- Footer kecil -->
  <div class="small" style="margin-top:14px; text-align:center;">
    © <?= date("Y") ?> KINGSA Corporation • Internal System
  </div>

</div>

<?php include "templates/footer.php"; ?>
