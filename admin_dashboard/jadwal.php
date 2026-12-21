<?php
require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $nama_event = trim($_POST['nama_event'] ?? '');
        $hari = trim($_POST['hari'] ?? '');
        $waktu_mulai = trim($_POST['waktu_mulai'] ?? '');
        $waktu_selesai = trim($_POST['waktu_selesai'] ?? '');
        $lokasi = trim($_POST['lokasi'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if ($nama_event === '' || $hari === '' || $waktu_mulai === '' || $lokasi === '') {
            admin_flash_set('error', 'Nama event, hari, waktu mulai, dan lokasi wajib diisi.');
        } else {
            $waktu_selesai_db = $waktu_selesai !== '' ? $waktu_selesai : null;
            $stmt = mysqli_prepare($conn, "INSERT INTO jadwal (nama_event, deskripsi, hari, waktu_mulai, waktu_selesai, lokasi) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'ssssss', $nama_event, $deskripsi, $hari, $waktu_mulai, $waktu_selesai_db, $lokasi);
            if (mysqli_stmt_execute($stmt)) {
                admin_flash_set('success', 'Jadwal kegiatan berhasil disimpan ke database.');
            } else {
                admin_flash_set('error', 'Gagal menyimpan jadwal kegiatan.');
            }
        }
    } elseif ($action === 'delete') {
        $id_jadwal = (int) ($_POST['id_jadwal'] ?? 0);
        if ($id_jadwal > 0) {
            $stmt = mysqli_prepare($conn, "DELETE FROM jadwal WHERE id_jadwal = ?");
            mysqli_stmt_bind_param($stmt, 'i', $id_jadwal);
            if (mysqli_stmt_execute($stmt)) {
                admin_flash_set('success', 'Jadwal kegiatan berhasil dihapus dari database.');
            } else {
                admin_flash_set('error', 'Gagal menghapus jadwal kegiatan.');
            }
        }
    }

    header('Location: jadwal.php');
    exit;
}

$jadwal_list = [];
$res = mysqli_query($conn, "SELECT * FROM jadwal ORDER BY id_jadwal DESC");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $jadwal_list[] = $row;
    }
}

$flash = admin_flash_get();
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — Input Jadwal Kegiatan | Zoo Street Skaters</title>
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

          <a href="jadwal.php" aria-current="page" class="admin-nav-link is-active">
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
          <h1 class="admin-headline-lg admin-page-title">Input Jadwal Kegiatan</h1>
          <p class="admin-body-md admin-page-desc">
            Atur jadwal latihan rutin, lokasi titik kumpul, dan jam pelaksanaan ke tabel jadwal.
          </p>
        </div>
        <div class="admin-header-actions">
          <span class="admin-mono-md admin-badge-table">TABLE: jadwal</span>
          <button id="open-jadwal-modal" type="button" class="admin-btn admin-btn-primary">
            <span class="material-symbols-outlined admin-icon-md" aria-hidden="true">add_circle</span>
            <span class="admin-label-lg">Tambah Jadwal</span>
          </button>
        </div>
      </header>

      <?php if ($flash): ?>
        <p role="alert" class="<?= $flash['type'] === 'success' ? 'admin-alert-success' : 'admin-alert-error' ?> admin-body-md">
          <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
        </p>
      <?php endif; ?>

      <!-- Daftar Jadwal Kegiatan (Full Width) -->
      <section class="admin-section">
        <h2 class="admin-headline-md admin-section-title">Daftar Jadwal Aktif</h2>
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th scope="col"><span class="admin-label-sm">Kegiatan</span></th>
                <th scope="col"><span class="admin-label-sm">Hari &amp; Waktu</span></th>
                <th scope="col"><span class="admin-label-sm">Lokasi</span></th>
                <th scope="col" class="admin-text-right"><span class="admin-label-sm">Aksi</span></th>
              </tr>
            </thead>
            <tbody id="jadwal-tbody">
              <?php if (empty($jadwal_list)): ?>
                <tr>
                  <td colspan="4" class="admin-empty-cell admin-body-md">Belum ada jadwal kegiatan di database. Klik <strong>Tambah Jadwal</strong> untuk menambahkan.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($jadwal_list as $row): ?>
                  <?php
                    $waktu = $row['waktu_mulai'];
                    if (!empty($row['waktu_selesai'])) {
                        $waktu .= ' - ' . $row['waktu_selesai'];
                    }
                  ?>
                  <tr>
                    <td>
                      <p class="admin-title-md admin-cell-title"><?= htmlspecialchars($row['nama_event'], ENT_QUOTES, 'UTF-8') ?></p>
                      <p class="admin-body-md admin-cell-sub"><?= htmlspecialchars($row['deskripsi'] ?: '-', ENT_QUOTES, 'UTF-8') ?></p>
                    </td>
                    <td>
                      <p class="admin-label-lg admin-cell-day"><?= htmlspecialchars($row['hari'], ENT_QUOTES, 'UTF-8') ?></p>
                      <p class="admin-mono-md admin-cell-sub admin-tabular"><?= htmlspecialchars($waktu, ENT_QUOTES, 'UTF-8') ?></p>
                    </td>
                    <td>
                      <span class="admin-body-md admin-cell-title"><?= htmlspecialchars($row['lokasi'], ENT_QUOTES, 'UTF-8') ?></span>
                    </td>
                    <td class="admin-text-right">
                      <form method="POST" action="jadwal.php" class="admin-inline-form" onsubmit="return confirm('Hapus jadwal ini dari database?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id_jadwal" value="<?= (int) $row['id_jadwal'] ?>">
                        <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm">Hapus</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>

  <!-- Pop-up Modal Input Jadwal -->
  <div id="jadwal-modal" role="dialog" aria-modal="true" aria-labelledby="jadwal-modal-title" hidden class="admin-modal-overlay">
    <div class="admin-modal-dialog">
      <header class="admin-modal-header">
        <h2 id="jadwal-modal-title" class="admin-headline-md admin-modal-title">Tambah Jadwal Baru</h2>
        <button id="close-jadwal-modal" type="button" aria-label="Tutup pop-up" class="admin-icon-btn">
          <span class="material-symbols-outlined admin-icon-md">close</span>
        </button>
      </header>

      <form id="jadwal-form" method="POST" action="jadwal.php" class="admin-form">
        <input type="hidden" name="action" value="create">

        <label class="admin-field">
          <span class="admin-label-lg admin-label">Nama Event / Kegiatan</span>
          <input id="jadwal-nama" name="nama_event" type="text" required placeholder="Contoh: Friday Night Skate" class="admin-input">
        </label>

        <div class="admin-form-grid-3">
          <label class="admin-field">
            <span class="admin-label-lg admin-label">Hari</span>
            <select id="jadwal-hari" name="hari" class="admin-select admin-input-compact">
              <option value="Senin">Senin</option>
              <option value="Selasa">Selasa</option>
              <option value="Rabu">Rabu</option>
              <option value="Kamis">Kamis</option>
              <option value="Jumat" selected>Jumat</option>
              <option value="Sabtu">Sabtu</option>
              <option value="Minggu">Minggu</option>
            </select>
          </label>

          <label class="admin-field">
            <span class="admin-label-lg admin-label">Waktu Mulai</span>
            <input id="jadwal-mulai" name="waktu_mulai" type="text" required value="19:30" placeholder="19:30" class="admin-input admin-input-compact admin-input-mono">
          </label>

          <label class="admin-field">
            <span class="admin-label-lg admin-label">Waktu Selesai</span>
            <input id="jadwal-selesai" name="waktu_selesai" type="text" value="22:00" placeholder="22:00" class="admin-input admin-input-compact admin-input-mono">
          </label>
        </div>

        <label class="admin-field">
          <span class="admin-label-lg admin-label">Lokasi</span>
          <input id="jadwal-lokasi" name="lokasi" type="text" required placeholder="Contoh: Skatepark Ketabang Surabaya" class="admin-input">
        </label>

        <label class="admin-field">
          <span class="admin-label-lg admin-label">Deskripsi Kegiatan</span>
          <textarea id="jadwal-deskripsi" name="deskripsi" rows="3" placeholder="Tuliskan catatan perlengkapan wajib atau rute..." class="admin-textarea"></textarea>
        </label>

        <footer class="admin-modal-footer">
          <button id="cancel-jadwal-modal" type="button" class="admin-btn admin-btn-secondary">
            <span class="admin-label-lg">Batal</span>
          </button>
          <button type="submit" class="admin-btn admin-btn-primary">
            <span class="material-symbols-outlined admin-icon-md" aria-hidden="true">add_circle</span>
            <span class="admin-label-lg">Simpan Jadwal</span>
          </button>
        </footer>
      </form>
    </div>
  </div>

  <script>
    (function () {
      const modal = document.getElementById('jadwal-modal');
      const openBtn = document.getElementById('open-jadwal-modal');
      const closeBtn = document.getElementById('close-jadwal-modal');
      const cancelBtn = document.getElementById('cancel-jadwal-modal');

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
