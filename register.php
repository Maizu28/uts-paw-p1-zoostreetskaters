<?php
declare(strict_types=1);

$errors = [];
$old = [
    'nama_lengkap' => '',
    'email' => '',
    'no_hp' => '',
    'alasan_bergabung' => '',
    'agree_terms' => false,
];

function zss_str_len(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function zss_esc(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['nama_lengkap'] = trim((string) ($_POST['nama_lengkap'] ?? ''));
    $old['email'] = trim((string) ($_POST['email'] ?? ''));
    $old['no_hp'] = trim((string) ($_POST['no_hp'] ?? ''));
    $old['alasan_bergabung'] = trim((string) ($_POST['alasan_bergabung'] ?? ''));
    $old['agree_terms'] = isset($_POST['agree_terms']);

    if ($old['nama_lengkap'] === '') {
        $errors[] = 'Nama lengkap wajib diisi.';
    } elseif (zss_str_len($old['nama_lengkap']) > 100) {
        $errors[] = 'Nama lengkap maksimal 100 karakter.';
    }

    if ($old['email'] === '') {
        $errors[] = 'Email wajib diisi.';
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    } elseif (zss_str_len($old['email']) > 100) {
        $errors[] = 'Email maksimal 100 karakter.';
    }

    $digits_only = preg_replace('/\D+/', '', $old['no_hp']) ?? '';
    if ($old['no_hp'] === '') {
        $errors[] = 'No. HP / WhatsApp wajib diisi.';
    } elseif (zss_str_len($old['no_hp']) > 20 || !preg_match('/^[0-9+\-\s()]+$/', $old['no_hp']) || strlen($digits_only) < 8) {
        $errors[] = 'No. HP / WhatsApp tidak valid (minimal 8 digit, maksimal 20 karakter).';
    }

    if (!$old['agree_terms']) {
        $errors[] = 'Silakan centang persetujuan terlebih dahulu.';
    }

    if (empty($errors)) {
        require_once __DIR__ . '/koneksi/koneksi.php';

        try {
            $check = mysqli_prepare($conn, 'SELECT id_pendaftaran FROM pendaftaran WHERE email = ? LIMIT 1');
            mysqli_stmt_bind_param($check, 's', $old['email']);
            mysqli_stmt_execute($check);
            $check_res = mysqli_stmt_get_result($check);
            $exists = mysqli_fetch_assoc($check_res);
            mysqli_stmt_close($check);

            if ($exists) {
                $errors[] = 'Email ini sudah terdaftar. Gunakan email lain atau hubungi admin jika ingin mengecek status pendaftaran.';
            } else {
                $alasan_db = $old['alasan_bergabung'] === '' ? null : $old['alasan_bergabung'];
                $status = 'pending';

                $stmt = mysqli_prepare(
                    $conn,
                    'INSERT INTO pendaftaran (nama_lengkap, email, no_hp, alasan_bergabung, status_pendaftaran) VALUES (?, ?, ?, ?, ?)'
                );
                mysqli_stmt_bind_param(
                    $stmt,
                    'sssss',
                    $old['nama_lengkap'],
                    $old['email'],
                    $old['no_hp'],
                    $alasan_db,
                    $status
                );
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                header('Location: terima-kasih.html');
                exit;
            }
        } catch (mysqli_sql_exception $e) {
            if ((int) $e->getCode() === 1062) {
                $errors[] = 'Email ini sudah terdaftar. Gunakan email lain atau hubungi admin jika ingin mengecek status pendaftaran.';
            } else {
                $errors[] = 'Terjadi kendala saat menyimpan pendaftaran. Silakan coba beberapa saat lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Register | Zoo Street Skaters</title>
  <meta name="description" content="Daftar menjadi anggota komunitas inline skating Zoo Street Skaters Surabaya. Roll together. Grow together.">
  <link rel="icon" type="image/png" href="img/logo/Logo_zoo_lama.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
  <link href="css/style.css" rel="stylesheet">
  <style>
    .register-card-alert {
      display: flex;
      align-items: flex-start;
      gap: 0.75rem;
      padding: 1rem 1.15rem;
      margin-bottom: 1.5rem;
      border-radius: var(--radius-md);
      background-color: rgba(240, 68, 155, 0.12);
      border: 1px solid rgba(240, 68, 155, 0.55);
      color: var(--white);
      font-size: 0.95rem;
    }

    .register-card-alert i {
      color: var(--pink);
      font-size: 1.15rem;
      line-height: 1.4;
      flex-shrink: 0;
    }

    .register-card-alert ul {
      margin: 0.35rem 0 0;
      padding-left: 1.1rem;
    }

    .register-step-badge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 2rem;
      height: 2rem;
      border-radius: var(--radius-sm);
      background: var(--purple);
      color: var(--white);
      font-family: var(--font-heading);
      font-weight: 700;
      font-size: 0.95rem;
      margin-bottom: 0.85rem;
    }

    @media (max-width: 575.98px) {
      .register-card {
        padding: 1.5rem;
      }

      .register-actions {
        flex-direction: column;
        align-items: stretch;
      }

      .register-submit-btn {
        width: 100%;
        min-width: 0;
      }
    }
  </style>
</head>
<body data-bs-theme="dark">
  <a class="skip-link" href="#main">Lewati ke konten utama</a>

  <!-- Global Header Navigation -->
  <header>
    <nav class="navbar navbar-expand-lg sticky-top zss-nav" aria-label="Navigasi utama">
      <div class="container">
        <a class="navbar-brand" href="index.html">ZOO STREET SKATERS</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Buka menu">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
          <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
            <li class="nav-item">
              <a class="nav-link" href="index.html">Home</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="activities.html">Activities</a>
            </li>
            <li class="nav-item">
              <a class="nav-link active" href="register.html" aria-current="page">Register</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="about.html">About</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="gallery.html">Gallery</a>
            </li>
            <li class="nav-item ms-lg-3">
              <a class="btn btn-zss" href="register.html">Join Community</a>
            </li>
          </ul>
        </div>
      </div>
    </nav>
  </header>

  <main id="main">
    <!-- Section 1: Page Hero -->
    <section class="page-hero">
      <div class="container">
        <h1 class="display-font">JOIN THE SKATE COMMUNITY.</h1>
        <p class="lead">Daftar sebagai anggota baru Zoo Street Skaters Surabaya. Terbuka untuk semua usia dan level—dari pemula sampai skater berpengalaman.</p>
      </div>
    </section>

    <!-- Section 2: Registration Form -->
    <section class="section" aria-labelledby="form-heading">
      <div class="container">
        <!-- Quick Connect Bar -->
        <div class="register-connect-bar">
          <div class="register-connect-bar-info">
            <span class="register-connect-bar-badge">
              <i class="bi bi-lightning-charge-fill" aria-hidden="true"></i> Info Cepat
            </span>
            <p class="register-connect-bar-text mb-0">
              Ada pertanyaan sebelum mendaftar? Hubungi admin lewat WhatsApp atau DM Instagram:
            </p>
          </div>
          <div class="register-connect-bar-actions flex-wrap">
            <a
              class="register-bar-btn register-bar-btn-wa"
              href="https://wa.me/6285850131912?text=Halo%20min,%20mau%20tanya%20soal%20pendaftaran%20Zoo%20Street%20Skaters!"
              target="_blank"
              rel="noopener noreferrer"
            >
              <i class="bi bi-whatsapp" aria-hidden="true"></i> WhatsApp
            </a>
            <a
              class="register-bar-btn register-bar-btn-ig"
              href="https://ig.me/m/zoostreetskaters"
              target="_blank"
              rel="noopener noreferrer"
            >
              <i class="bi bi-instagram" aria-hidden="true"></i> Instagram
            </a>
          </div>
        </div>

        <div class="register-direct-divider">
          <span>Formulir Pendaftaran Anggota</span>
        </div>

        <div class="register-layout">
          <div class="register-card">
            <header class="register-form-header">
              <span class="site-eyebrow">
                <i class="bi bi-person-plus-fill" aria-hidden="true"></i> Registrasi Baru
              </span>
              <h2 class="register-form-title mt-2" id="form-heading">Gabung Zoo Street Skaters</h2>
              <p class="text-secondary mb-0">
                Lengkapi data diri di bawah ini. Pendaftaranmu akan masuk antrean verifikasi admin dengan status <strong>pending</strong>.
              </p>
            </header>

            <?php if (!empty($errors)): ?>
              <div class="register-card-alert" role="alert">
                <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                <div>
                  <strong>Pendaftaran belum dapat disimpan:</strong>
                  <ul>
                    <?php foreach ($errors as $error): ?>
                      <li><?= zss_esc($error) ?></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              </div>
            <?php endif; ?>

            <form class="register-form" action="register.php" method="post">
              <div class="register-field">
                <label for="reg-nama" class="register-label">
                  Nama Lengkap <span class="register-required" aria-hidden="true">*</span>
                </label>
                <input
                  type="text"
                  id="reg-nama"
                  name="nama_lengkap"
                  class="register-input"
                  placeholder="Contoh: Budi Santoso"
                  maxlength="100"
                  required
                  autocomplete="name"
                  value="<?= zss_esc($old['nama_lengkap']) ?>"
                >
              </div>

              <div class="register-grid-2col">
                <div class="register-field">
                  <label for="reg-email" class="register-label">
                    Email <span class="register-required" aria-hidden="true">*</span>
                  </label>
                  <input
                    type="email"
                    id="reg-email"
                    name="email"
                    class="register-input"
                    placeholder="nama@email.com"
                    maxlength="100"
                    required
                    autocomplete="email"
                    aria-describedby="email-help"
                    value="<?= zss_esc($old['email']) ?>"
                  >
                  <span id="email-help" class="register-help">
                    Gunakan email aktif. Satu email hanya dapat dipakai untuk satu pendaftaran.
                  </span>
                </div>

                <div class="register-field">
                  <label for="reg-hp" class="register-label">
                    No. HP / WhatsApp <span class="register-required" aria-hidden="true">*</span>
                  </label>
                  <input
                    type="tel"
                    id="reg-hp"
                    name="no_hp"
                    class="register-input"
                    placeholder="Contoh: 081234567890"
                    maxlength="20"
                    pattern="[0-9+\-\s()]{8,20}"
                    required
                    autocomplete="tel"
                    aria-describedby="hp-help"
                    value="<?= zss_esc($old['no_hp']) ?>"
                  >
                  <span id="hp-help" class="register-help">
                    Nomor aktif untuk konfirmasi verifikasi dari pengurus komunitas.
                  </span>
                </div>
              </div>

              <div class="register-field">
                <label for="reg-alasan" class="register-label">
                  Alasan Bergabung <span class="text-secondary fw-normal small">(Opsional)</span>
                </label>
                <textarea
                  id="reg-alasan"
                  name="alasan_bergabung"
                  class="register-textarea"
                  rows="4"
                  placeholder="Ceritakan singkat motivasimu ingin bergabung, pengalaman skating, atau sesi yang ingin dicoba..."
                  aria-describedby="alasan-help"
                ><?= zss_esc($old['alasan_bergabung']) ?></textarea>
                <span id="alasan-help" class="register-help">
                  Pemula sangat diterima—tuliskan juga kalau kamu baru ingin belajar dari nol.
                </span>
              </div>

              <div class="register-agree-box">
                <label class="register-agree-label" for="reg-agree">
                  <input
                    type="checkbox"
                    id="reg-agree"
                    name="agree_terms"
                    value="1"
                    class="register-choice-input"
                    required
                    <?= $old['agree_terms'] ? 'checked' : '' ?>
                  >
                  <span>
                    Saya menyatakan data yang diisi benar, bersedia dihubungi admin untuk proses verifikasi, serta siap menjaga keselamatan dan etika bersama komunitas. <span class="register-required" aria-hidden="true">*</span>
                  </span>
                </label>
              </div>

              <div class="register-actions flex-wrap gap-3">
                <button type="submit" class="btn site-btn site-btn-primary register-submit-btn">
                  Kirim Pendaftaran <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                </button>
                <a class="btn site-btn site-btn-secondary" href="activities.html">
                  <i class="bi bi-calendar-event me-2" aria-hidden="true"></i> Lihat Jadwal
                </a>
              </div>
            </form>
          </div>
        </div>

        <!-- Section 3: Alur Pendaftaran -->
        <div class="row g-4 mt-5">
          <div class="col-md-4">
            <article class="zss-info-card h-100">
              <span class="register-step-badge">1</span>
              <h3 class="h5 text-uppercase mb-2">Isi Formulir</h3>
              <p class="text-secondary small mb-0">Lengkapi nama lengkap, email unik, nomor WhatsApp aktif, dan alasan bergabung.</p>
            </article>
          </div>
          <div class="col-md-4">
            <article class="zss-info-card h-100">
              <span class="register-step-badge">2</span>
              <h3 class="h5 text-uppercase mb-2">Verifikasi Admin</h3>
              <p class="text-secondary small mb-0">Data masuk dengan status pending dan akan ditinjau pengurus untuk diterima sebagai anggota.</p>
            </article>
          </div>
          <div class="col-md-4">
            <article class="zss-info-card h-100">
              <span class="register-step-badge">3</span>
              <h3 class="h5 text-uppercase mb-2">Ikut Sesi Bareng</h3>
              <p class="text-secondary small mb-0">Setelah terverifikasi, kamu siap meluncur di sesi rutin. Cek lokasi dan hari di <a href="activities.html">halaman Activities</a>.</p>
            </article>
          </div>
        </div>
      </div>
    </section>
  </main>

  <!-- Global Footer -->
  <footer class="zss-footer">
    <div class="container">
      <div class="row g-4">
        <div class="col-md-5">
          <p class="display-font fs-2 mb-2">ROLL TOGETHER.<br>GROW TOGETHER.</p>
          <p class="text-secondary">Komunitas inline skating di Surabaya, Indonesia.</p>
        </div>
        <div class="col-6 col-md-3">
          <h2 class="fs-6">Menu</h2>
          <ul class="list-unstyled">
            <li><a href="index.html">Home</a></li>
            <li><a href="activities.html">Activities</a></li>
            <li><a href="register.html">Register</a></li>
            <li><a href="about.html">About</a></li>
            <li><a href="gallery.html">Gallery</a></li>
          </ul>
        </div>
        <div class="col-6 col-md-4">
          <h2 class="fs-6">Hubungi kami</h2>
          <ul class="list-unstyled">
            <li><a href="https://www.instagram.com/zoostreetskaters/">Instagram</a></li>
            <li><a href="https://wa.me/085850131912">WhatsApp</a></li>
            <li>Surabaya, Indonesia</li>
          </ul>
        </div>
      </div>
      <p class="small text-secondary mt-4 mb-0">&copy; 2026 Zoo Street Skaters. Hak cipta dilindungi.</p>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
