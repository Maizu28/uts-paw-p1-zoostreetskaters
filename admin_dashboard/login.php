<?php
session_start();
require_once __DIR__ . '/../koneksi/koneksi.php';

if (isset($_SESSION['admin_id']) && ($_SESSION['admin_role'] ?? '') === 'admin') {
    header('Location: pendaftaran.php');
    exit;
}

$error = '';
$email_value = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_value = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email_value === '' || $password === '') {
        $error = 'Email dan kata sandi wajib diisi.';
    } elseif (!filter_var($email_value, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id_user, nama_lengkap, email, password, role FROM users WHERE email = ? AND role = 'admin' LIMIT 1");
        mysqli_stmt_bind_param($stmt, 's', $email_value);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($res);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $user['id_user'];
            $_SESSION['admin_nama'] = $user['nama_lengkap'];
            $_SESSION['admin_email'] = $user['email'];
            $_SESSION['admin_role'] = $user['role'];
            header('Location: pendaftaran.php');
            exit;
        } else {
            $error = 'Email atau kata sandi admin salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login Admin — Zoo Street Skaters</title>
  <link href="https://fonts.googleapis.com/css2?family=Sofia+Sans+Extra+Condensed:wght@700;800&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Afacad+Flux:wght@400;600;700&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Source+Code+Pro:wght@500&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css?v=3">
</head>
<body class="admin-body">
  <main class="admin-login-layout">
    <!-- Left Brand Showcase -->
    <section class="admin-login-showcase">
      <div class="admin-brand">
        <span class="admin-brand-icon admin-login-brand-icon">
          <span class="material-symbols-outlined">roller_skating</span>
        </span>
        <div>
          <p class="admin-brand-title" data-design-text-token="title-lg">ZOO STREET SKATERS</p>
          <p class="admin-label-sm admin-login-brand-sub" data-design-text-token="label-sm">Portal Administrasi Komunitas</p>
        </div>
      </div>

      <div class="admin-login-hero">
        <h1 class="admin-display-lg admin-login-hero-title" data-design-text-token="display-lg">
          ROLL TOGETHER.<br>GROW TOGETHER.
        </h1>
        <p class="admin-body-lg admin-login-hero-desc admin-pretty" data-design-text-token="body-lg">
          Pusat kendali admin untuk memverifikasi pendaftaran anggota baru, mengunggah dokumentasi galeri, mengatur jadwal latihan rutin, dan mencatat rekap event komunitas.
        </p>
        <div class="admin-login-hero-media">
          <img src="../img/gallery/titiknol_kotalama.jpg" alt="Komunitas Zoo Street Skaters di Titik Nol Kota Lama" class="admin-login-hero-img">
        </div>
      </div>

      <div class="admin-login-showcase-footer">
        <span class="admin-mono-md admin-cell-muted" data-design-text-token="mono-md">zoostreetskaters • users (role: admin)</span>
        <span class="admin-label-sm admin-cell-sub" data-design-text-token="label-sm">Surabaya Inline Skate Community</span>
      </div>
    </section>

    <!-- Right Centered Login Card -->
    <section class="admin-login-panel">
      <div class="admin-login-card">
        <header class="admin-login-header">
          <div class="admin-login-mobile-brand">
            <span class="admin-brand-icon admin-login-mobile-icon">
              <span class="material-symbols-outlined admin-icon-md">roller_skating</span>
            </span>
            <span class="admin-brand-title" data-design-text-token="title-lg">ZOO STREET SKATERS</span>
          </div>
          <h2 class="admin-headline-lg admin-page-title" data-design-text-token="headline-lg">Login Admin</h2>
          <p class="admin-body-md admin-page-desc" data-design-text-token="body-md">
            Masuk menggunakan akun pengelola dengan hak akses admin.
          </p>
        </header>

        <form id="admin-login-form" method="POST" action="login.php" class="admin-form" novalidate>
          <label class="admin-field">
            <span class="admin-label-lg admin-label" data-design-text-token="label-lg">Email Admin</span>
            <div class="admin-input-icon-wrap">
              <span class="material-symbols-outlined admin-input-icon" aria-hidden="true">mail</span>
              <input id="login-email" name="email" type="email" required value="<?= htmlspecialchars($email_value, ENT_QUOTES, 'UTF-8') ?>" placeholder="admin@zoostreetskater.id" inputmode="email" autocomplete="email" class="admin-input admin-input-with-icon">
            </div>
          </label>

          <label class="admin-field">
            <span class="admin-label-lg admin-label" data-design-text-token="label-lg">Kata Sandi</span>
            <div class="admin-input-icon-wrap">
              <span class="material-symbols-outlined admin-input-icon" aria-hidden="true">lock</span>
              <input id="login-password" name="password" type="password" required placeholder="Masukkan kata sandi" autocomplete="current-password" class="admin-input admin-input-with-icon admin-input-with-toggle">
              <button id="toggle-password-btn" type="button" aria-label="Tampilkan kata sandi" class="admin-password-toggle">
                <span id="toggle-password-icon" class="material-symbols-outlined admin-icon-md">visibility</span>
              </button>
            </div>
          </label>

          <?php if ($error !== ''): ?>
            <p id="login-error" role="alert" class="admin-alert-error admin-body-md">
              <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </p>
          <?php endif; ?>

          <button type="submit" class="admin-btn admin-btn-primary admin-btn-block admin-login-submit">
            <span class="material-symbols-outlined admin-icon-md" aria-hidden="true">login</span>
            <span class="admin-label-lg" data-design-text-token="label-lg">Masuk ke Dashboard</span>
          </button>
        </form>

        <footer class="admin-login-footer">
          <span class="admin-label-sm admin-cell-muted" data-design-text-token="label-sm">Akses terbatas untuk role admin</span>
          <span class="admin-mono-md admin-cell-sub" data-design-text-token="mono-md">v1.0</span>
        </footer>
      </div>
    </section>
  </main>

  <script>
    (function () {
      const passInput = document.getElementById('login-password');
      const toggleBtn = document.getElementById('toggle-password-btn');
      const toggleIcon = document.getElementById('toggle-password-icon');

      toggleBtn.addEventListener('click', function () {
        const isPassword = passInput.type === 'password';
        passInput.type = isPassword ? 'text' : 'password';
        toggleIcon.textContent = isPassword ? 'visibility_off' : 'visibility';
        toggleBtn.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
      });
    })();
  </script>
</body>
</html>
