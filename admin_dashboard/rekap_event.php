<?php
require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $tanggal = trim($_POST['tanggal'] ?? '');
        $ringkasan = trim($_POST['ringkasan'] ?? '');
        $dokumentasi_url = trim($_POST['dokumentasi_url'] ?? '');

        if ($tanggal === '' || $ringkasan === '') {
            admin_flash_set('error', 'Tanggal dan ringkasan event wajib diisi.');
        } else {
            $url_db = $dokumentasi_url !== '' ? $dokumentasi_url : null;
            $stmt = mysqli_prepare($conn, "INSERT INTO rekap_event (tanggal, ringkasan, dokumentasi_url) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'sss', $tanggal, $ringkasan, $url_db);
            if (mysqli_stmt_execute($stmt)) {
                admin_flash_set('success', 'Rekap event berhasil disimpan ke database.');
            } else {
                admin_flash_set('error', 'Gagal menyimpan rekap event.');
            }
        }
    } elseif ($action === 'delete') {
        $id_rekap = (int) ($_POST['id_rekap'] ?? 0);
        if ($id_rekap > 0) {
            $stmt = mysqli_prepare($conn, "DELETE FROM rekap_event WHERE id_rekap = ?");
            mysqli_stmt_bind_param($stmt, 'i', $id_rekap);
            if (mysqli_stmt_execute($stmt)) {
                admin_flash_set('success', 'Rekap event berhasil dihapus dari database.');
            } else {
                admin_flash_set('error', 'Gagal menghapus rekap event.');
            }
        }
    }

    header('Location: rekap_event.php');
    exit;
}

$rekap_list = [];
$res = mysqli_query($conn, "SELECT * FROM rekap_event ORDER BY tanggal DESC, id_rekap DESC");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $rekap_list[] = $row;
    }
}

$flash = admin_flash_get();
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — Input Rekap Event | Zoo Street Skaters</title>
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

          <a href="gallery.php" class="admin-nav-link">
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

          <a href="rekap_event.php" aria-current="page" class="admin-nav-link is-active">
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
          <h1 class="admin-headline-lg admin-page-title">Input Rekap Event</h1>
          <p class="admin-body-md admin-page-desc">
            Catat laporan ringkasan pelaksanaan event dan tautan dokumentasi ke tabel rekap_event.
          </p>
        </div>
        <div class="admin-header-actions">
          <span class="admin-mono-md admin-badge-table">TABLE: rekap_event</span>
          <button id="open-rekap-modal" type="button" class="admin-btn admin-btn-primary">
            <span class="material-symbols-outlined admin-icon-md" aria-hidden="true">add_circle</span>
            <span class="admin-label-lg">Catat Rekap Event</span>
          </button>
        </div>
      </header>

      <?php if ($flash): ?>
        <p role="alert" class="<?= $flash['type'] === 'success' ? 'admin-alert-success' : 'admin-alert-error' ?> admin-body-md">
          <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
        </p>
      <?php endif; ?>

      <!-- Arsip Rekap Event (Full Width) -->
      <section class="admin-section">
        <h2 class="admin-headline-md admin-section-title">Arsip Rekap Event</h2>
        <div id="rekap-list" class="admin-rekap-grid">
          <?php if (empty($rekap_list)): ?>
            <div class="admin-empty-state admin-body-md">
              Belum ada rekap event di database. Klik <strong>Catat Rekap Event</strong> untuk menambahkan.
            </div>
          <?php else: ?>
            <?php foreach ($rekap_list as $row): ?>
              <article class="admin-rekap-card">
                <div class="admin-rekap-body">
                  <header class="admin-rekap-header">
                    <div class="admin-rekap-date-wrap">
                      <span class="material-symbols-outlined admin-icon-primary">event_note</span>
                      <h3 class="admin-title-lg admin-rekap-date admin-tabular"><?= htmlspecialchars(admin_format_tanggal_panjang($row['tanggal']), ENT_QUOTES, 'UTF-8') ?></h3>
                    </div>
                    <span class="admin-mono-md admin-rekap-id">#REKAP-<?= (int) $row['id_rekap'] ?></span>
                  </header>
                  <p class="admin-body-md admin-rekap-desc admin-pretty"><?= htmlspecialchars($row['ringkasan'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <footer class="admin-rekap-footer">
                  <?php if (!empty($row['dokumentasi_url'])): ?>
                    <a href="<?= htmlspecialchars($row['dokumentasi_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="admin-mono-md admin-rekap-url"><?= htmlspecialchars($row['dokumentasi_url'], ENT_QUOTES, 'UTF-8') ?></a>
                  <?php else: ?>
                    <span class="admin-mono-md admin-cell-muted">Belum ada tautan dokumentasi</span>
                  <?php endif; ?>
                  <form method="POST" action="rekap_event.php" class="admin-inline-form" onsubmit="return confirm('Hapus rekap event ini dari database?');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id_rekap" value="<?= (int) $row['id_rekap'] ?>">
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

  <!-- Pop-up Modal Input Rekap Event -->
  <div id="rekap-modal" role="dialog" aria-modal="true" aria-labelledby="rekap-modal-title" hidden class="admin-modal-overlay">
    <div class="admin-modal-dialog">
      <header class="admin-modal-header">
        <h2 id="rekap-modal-title" class="admin-headline-md admin-modal-title">Catat Rekap Baru</h2>
        <button id="close-rekap-modal" type="button" aria-label="Tutup pop-up" class="admin-icon-btn">
          <span class="material-symbols-outlined admin-icon-md">close</span>
        </button>
      </header>

      <form id="rekap-form" method="POST" action="rekap_event.php" class="admin-form">
        <input type="hidden" name="action" value="create">

        <label class="admin-field">
          <span class="admin-label-lg admin-label">Tanggal Pelaksanaan</span>
          <input id="rekap-tanggal" name="tanggal" type="date" required value="<?= date('Y-m-d') ?>" class="admin-input admin-input-mono">
        </label>

        <label class="admin-field">
          <span class="admin-label-lg admin-label">Ringkasan Event</span>
          <textarea id="rekap-ringkasan" name="ringkasan" rows="4" required placeholder="Tuliskan jumlah peserta hadir, rute yang dilalui, dan catatan evaluasi kegiatan..." class="admin-textarea"></textarea>
        </label>

        <label class="admin-field">
          <span class="admin-label-lg admin-label">URL Dokumentasi (Opsional)</span>
          <div class="admin-input-icon-wrap">
            <span class="material-symbols-outlined admin-input-icon" aria-hidden="true">link</span>
            <input id="rekap-url" name="dokumentasi_url" type="url" placeholder="https://drive.google.com/drive/folders/..." class="admin-input admin-input-mono admin-input-with-icon">
          </div>
        </label>

        <footer class="admin-modal-footer">
          <button id="cancel-rekap-modal" type="button" class="admin-btn admin-btn-secondary">
            <span class="admin-label-lg">Batal</span>
          </button>
          <button type="submit" class="admin-btn admin-btn-primary">
            <span class="material-symbols-outlined admin-icon-md" aria-hidden="true">save</span>
            <span class="admin-label-lg">Simpan Rekap Event</span>
          </button>
        </footer>
      </form>
    </div>
  </div>

  <script>
    (function () {
      const modal = document.getElementById('rekap-modal');
      const openBtn = document.getElementById('open-rekap-modal');
      const closeBtn = document.getElementById('close-rekap-modal');
      const cancelBtn = document.getElementById('cancel-rekap-modal');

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
