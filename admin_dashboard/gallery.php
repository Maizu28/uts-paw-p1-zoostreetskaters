<?php
require_once __DIR__ . '/auth.php';

$upload_dir = dirname(__DIR__) . '/img/gallery/';
$allowed_ext = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
$max_size = 5 * 1024 * 1024; // 5 MB

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $judul = trim($_POST['judul'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if ($judul === '') {
            admin_flash_set('error', 'Judul gambar wajib diisi.');
        } elseif (!isset($_FILES['file_media']) || $_FILES['file_media']['error'] !== UPLOAD_ERR_OK) {
            admin_flash_set('error', 'Silakan pilih file gambar yang valid untuk diunggah.');
        } elseif ($_FILES['file_media']['size'] > $max_size) {
            admin_flash_set('error', 'Ukuran file melebihi batas maksimal 5 MB.');
        } else {
            $original_name = $_FILES['file_media']['name'];
            $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
            $img_info = @getimagesize($_FILES['file_media']['tmp_name']);

            if (!in_array($ext, $allowed_ext, true) || $img_info === false) {
                admin_flash_set('error', 'Format file tidak didukung. Gunakan JPG, PNG, WEBP, atau GIF.');
            } else {
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0775, true);
                }
                $new_filename = 'upload_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $target_path = $upload_dir . $new_filename;

                if (move_uploaded_file($_FILES['file_media']['tmp_name'], $target_path)) {
                    $stmt = mysqli_prepare($conn, "INSERT INTO galery (judul, file_media, deskripsi) VALUES (?, ?, ?)");
                    mysqli_stmt_bind_param($stmt, 'sss', $judul, $new_filename, $deskripsi);
                    if (mysqli_stmt_execute($stmt)) {
                        admin_flash_set('success', 'Gambar berhasil diunggah ke img/gallery/ dan disimpan ke database.');
                    } else {
                        @unlink($target_path);
                        admin_flash_set('error', 'Gagal menyimpan data gambar ke database.');
                    }
                } else {
                    admin_flash_set('error', 'Gagal memindahkan file gambar ke folder img/gallery/.');
                }
            }
        }
    } elseif ($action === 'delete') {
        $id_galery = (int) ($_POST['id_galery'] ?? 0);
        if ($id_galery > 0) {
            $sel = mysqli_prepare($conn, "SELECT file_media FROM galery WHERE id_galery = ? LIMIT 1");
            mysqli_stmt_bind_param($sel, 'i', $id_galery);
            mysqli_stmt_execute($sel);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($sel));

            if ($row) {
                $del = mysqli_prepare($conn, "DELETE FROM galery WHERE id_galery = ?");
                mysqli_stmt_bind_param($del, 'i', $id_galery);
                if (mysqli_stmt_execute($del)) {
                    $file = basename($row['file_media']);
                    // Hanya hapus file hasil upload agar aset bawaan img/gallery/ tetap aman
                    if (strpos($file, 'upload_') === 0 && is_file($upload_dir . $file)) {
                        @unlink($upload_dir . $file);
                    }
                    admin_flash_set('success', 'Gambar berhasil dihapus dari database.');
                } else {
                    admin_flash_set('error', 'Gagal menghapus gambar dari database.');
                }
            }
        }
    }

    header('Location: gallery.php');
    exit;
}

$galery_list = [];
$res = mysqli_query($conn, "SELECT * FROM galery ORDER BY uploaded_at DESC, id_galery DESC");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $galery_list[] = $row;
    }
}

$flash = admin_flash_get();
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — Input Gambar Galeri | Zoo Street Skaters</title>
  <link href="https://fonts.googleapis.com/css2?family=Sofia+Sans+Extra+Condensed:wght@700;800&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Afacad+Flux:wght@400;600;700&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Source+Code+Pro:wght@500&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css?v=3">
</head>
<body class="admin-body">
  <div class="admin-shell">
    <!-- Persistent Sidebar Shell -->
    <aside class="admin-sidebar">
      <div class="admin-sidebar-top">
        <div class="admin-brand">
          <span class="admin-brand-icon">
            <span class="material-symbols-outlined admin-icon-md">roller_skating</span>
          </span>
          <div>
            <p class="admin-brand-title" data-design-text-token="title-lg">ZOO STREET SKATERS</p>
            <p class="admin-brand-sub" data-design-text-token="mono-md">zoostreetskaters</p>
          </div>
        </div>

        <nav aria-label="Menu Admin Dashboard" class="admin-nav">
          <a href="pendaftaran.php" class="admin-nav-link">
            <span class="admin-nav-link-content">
              <span class="material-symbols-outlined admin-icon-md">how_to_reg</span>
              <span class="admin-label-lg" data-design-text-token="label-lg">Pengecekan Pendaftaran</span>
            </span>
            <span class="admin-nav-badge">
              <span class="admin-label-sm"><?= $sidebar_pending_count ?></span>
            </span>
          </a>

          <a href="gallery.php" aria-current="page" class="admin-nav-link is-active">
            <span class="admin-nav-link-content">
              <span class="material-symbols-outlined admin-icon-md">add_photo_alternate</span>
              <span class="admin-label-lg" data-design-text-token="label-lg">Input Gambar Galeri</span>
            </span>
          </a>

          <a href="jadwal.php" class="admin-nav-link">
            <span class="admin-nav-link-content">
              <span class="material-symbols-outlined admin-icon-md">calendar_month</span>
              <span class="admin-label-lg" data-design-text-token="label-lg">Input Jadwal Kegiatan</span>
            </span>
          </a>

          <a href="rekap_event.php" class="admin-nav-link">
            <span class="admin-nav-link-content">
              <span class="material-symbols-outlined admin-icon-md">summarize</span>
              <span class="admin-label-lg" data-design-text-token="label-lg">Input Rekap Event</span>
            </span>
          </a>
        </nav>
      </div>

      <footer class="admin-sidebar-footer">
        <div class="admin-user-info">
          <p class="admin-label-lg admin-user-name"><?= htmlspecialchars($admin_nama, ENT_QUOTES, 'UTF-8') ?></p>
          <p class="admin-mono-md admin-user-role">role: <?= htmlspecialchars($admin_role, ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <a href="logout.php" aria-label="Keluar ke halaman login" class="admin-icon-btn">
          <span class="material-symbols-outlined admin-icon-md">logout</span>
        </a>
      </footer>
    </aside>

    <!-- Main Content Area -->
    <main class="admin-main">
      <header class="admin-page-header">
        <div>
          <h1 class="admin-headline-lg admin-page-title">Input Gambar Galeri</h1>
          <p class="admin-body-md admin-page-desc">
            Tambahkan foto dokumentasi kegiatan komunitas ke tabel galery (tersimpan di folder img/gallery/).
          </p>
        </div>
        <div class="admin-header-actions">
          <span class="admin-mono-md admin-badge-table">TABLE: galery</span>
          <button id="open-galeri-modal" type="button" class="admin-btn admin-btn-primary">
            <span class="material-symbols-outlined admin-icon-md" aria-hidden="true">add_photo_alternate</span>
            <span class="admin-label-lg">Tambah Gambar</span>
          </button>
        </div>
      </header>

      <?php if ($flash): ?>
        <p role="alert" class="<?= $flash['type'] === 'success' ? 'admin-alert-success' : 'admin-alert-error' ?> admin-body-md">
          <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
        </p>
      <?php endif; ?>

      <!-- Daftar Galeri Tersimpan (Full Width) -->
      <section class="admin-section">
        <div class="admin-section-header">
          <h2 class="admin-headline-md admin-section-title">Galeri Tersimpan</h2>
          <span id="galeri-count" class="admin-mono-md admin-section-meta admin-tabular"><?= count($galery_list) ?> item</span>
        </div>

        <div id="galeri-grid" class="admin-gallery-grid">
          <?php if (empty($galery_list)): ?>
            <div class="admin-empty-state admin-body-md">
              Belum ada gambar di database. Klik <strong>Tambah Gambar</strong> untuk mengunggah ke <code>img/gallery/</code>.
            </div>
          <?php else: ?>
            <?php foreach ($galery_list as $item): ?>
              <article class="admin-media-card">
                <img src="../img/gallery/<?= htmlspecialchars(basename($item['file_media']), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($item['judul'], ENT_QUOTES, 'UTF-8') ?>" class="admin-media-img">
                <div class="admin-media-body">
                  <h3 class="admin-title-lg admin-media-title"><?= htmlspecialchars($item['judul'], ENT_QUOTES, 'UTF-8') ?></h3>
                  <p class="admin-mono-md admin-media-meta"><?= htmlspecialchars(basename($item['file_media']), ENT_QUOTES, 'UTF-8') ?> • <?= htmlspecialchars(admin_format_tanggal($item['uploaded_at']), ENT_QUOTES, 'UTF-8') ?></p>
                  <p class="admin-body-md admin-media-desc"><?= htmlspecialchars($item['deskripsi'] ?: '-', ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <footer class="admin-media-footer">
                  <form method="POST" action="gallery.php" class="admin-inline-form" onsubmit="return confirm('Hapus gambar ini dari database?');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id_galery" value="<?= (int) $item['id_galery'] ?>">
                    <button type="submit" class="admin-btn admin-btn-danger">Hapus</button>
                  </form>
                </footer>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </section>
    </main>
  </div>

  <!-- Pop-up Modal Input Gambar -->
  <div id="galeri-modal" role="dialog" aria-modal="true" aria-labelledby="galeri-modal-title" hidden class="admin-modal-overlay">
    <div class="admin-modal-dialog">
      <header class="admin-modal-header">
        <h2 id="galeri-modal-title" class="admin-headline-md admin-modal-title">Unggah Media Baru</h2>
        <button id="close-galeri-modal" type="button" aria-label="Tutup pop-up" class="admin-icon-btn">
          <span class="material-symbols-outlined admin-icon-md">close</span>
        </button>
      </header>

      <form id="galeri-form" method="POST" action="gallery.php" enctype="multipart/form-data" class="admin-form">
        <input type="hidden" name="action" value="create">

        <label class="admin-field">
          <span class="admin-label-lg admin-label">Judul Gambar</span>
          <input id="galeri-judul" name="judul" type="text" required placeholder="Contoh: Night Skate Kota Lama" class="admin-input">
        </label>

        <label class="admin-field">
          <span class="admin-label-lg admin-label">File Media (file_media)</span>
          <div class="admin-upload-box">
            <span class="material-symbols-outlined admin-upload-icon">cloud_upload</span>
            <p class="admin-body-md admin-upload-title">Pilih file JPG, PNG, WEBP, atau GIF</p>
            <p class="admin-label-sm admin-upload-hint">Maksimal 5 MB • Disimpan ke img/gallery/</p>
            <input id="galeri-file" name="file_media" type="file" accept="image/*" required class="admin-label-sm admin-file-input">
          </div>
        </label>

        <label class="admin-field">
          <span class="admin-label-lg admin-label">Deskripsi</span>
          <textarea id="galeri-deskripsi" name="deskripsi" rows="3" placeholder="Tuliskan keterangan singkat momen kegiatan..." class="admin-textarea"></textarea>
        </label>

        <footer class="admin-modal-footer">
          <button id="cancel-galeri-modal" type="button" class="admin-btn admin-btn-secondary">
            <span class="admin-label-lg">Batal</span>
          </button>
          <button type="submit" class="admin-btn admin-btn-primary">
            <span class="material-symbols-outlined admin-icon-md" aria-hidden="true">add_photo_alternate</span>
            <span class="admin-label-lg">Unggah Gambar</span>
          </button>
        </footer>
      </form>
    </div>
  </div>

  <script>
    (function () {
      const modal = document.getElementById('galeri-modal');
      const openBtn = document.getElementById('open-galeri-modal');
      const closeBtn = document.getElementById('close-galeri-modal');
      const cancelBtn = document.getElementById('cancel-galeri-modal');

      function openModal() { modal.hidden = false; }
      function closeModal() { modal.hidden = true; }

      openBtn.addEventListener('click', openModal);
      closeBtn.addEventListener('click', closeModal);
      cancelBtn.addEventListener('click', closeModal);
      modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) closeModal(); });
    })();
  </script>
</body>
</html>
