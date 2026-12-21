<?php
require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id_pendaftaran = (int) ($_POST['id_pendaftaran'] ?? 0);

    if ($action === 'update_status' && $id_pendaftaran > 0) {
        $status = $_POST['status'] ?? '';
        if (in_array($status, ['diterima', 'ditolak'], true)) {
            $stmt = mysqli_prepare($conn, "UPDATE pendaftaran SET status_pendaftaran = ? WHERE id_pendaftaran = ?");
            mysqli_stmt_bind_param($stmt, 'si', $status, $id_pendaftaran);
            if (mysqli_stmt_execute($stmt)) {
                admin_flash_set('success', 'Status pendaftaran berhasil diperbarui menjadi "' . $status . '".');
            } else {
                admin_flash_set('error', 'Gagal memperbarui status pendaftaran.');
            }
        }
    }
    header('Location: pendaftaran.php');
    exit;
}

$kpi_pending = (int) mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM pendaftaran WHERE status_pendaftaran = 'pending'"))[0];
$kpi_diterima = (int) mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM pendaftaran WHERE status_pendaftaran = 'diterima'"))[0];
$kpi_jadwal = (int) mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM jadwal"))[0];
$kpi_galeri = (int) mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM galery"))[0];
$kpi_rekap = (int) mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM rekap_event"))[0];
$kpi_dokumentasi = $kpi_galeri + $kpi_rekap;

$pendaftaran_list = [];
$res = mysqli_query($conn, "SELECT * FROM pendaftaran ORDER BY tanggal_daftar DESC, id_pendaftaran DESC");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $pendaftaran_list[] = $row;
    }
}

$flash = admin_flash_get();
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — Pengecekan Pendaftaran | Zoo Street Skaters</title>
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
          <a href="pendaftaran.php" aria-current="page" class="admin-nav-link is-active">
            <span class="admin-nav-link-content">
              <span class="material-symbols-outlined admin-icon-md">how_to_reg</span>
              <span class="admin-label-lg" data-design-text-token="label-lg">Pengecekan Pendaftaran</span>
            </span>
            <span id="sidebar-pending-count" class="admin-nav-badge">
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
          <h1 class="admin-headline-lg admin-page-title">Pengecekan Pendaftaran Anggota</h1>
          <p class="admin-body-md admin-page-desc">
            Verifikasi calon anggota komunitas dari tabel pendaftaran (pending, diterima, ditolak).
          </p>
        </div>
        <div class="admin-header-actions">
          <span class="admin-mono-md admin-badge-table">TABLE: pendaftaran</span>
        </div>
      </header>

      <?php if ($flash): ?>
        <p role="alert" class="<?= $flash['type'] === 'success' ? 'admin-alert-success' : 'admin-alert-error' ?> admin-body-md">
          <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
        </p>
      <?php endif; ?>

      <!-- 4 KPI Overview Cards -->
      <section aria-label="Ringkasan Komunitas" class="admin-kpi-grid">
        <article class="admin-kpi-card">
          <header class="admin-kpi-header">
            <h2 class="admin-label-lg admin-kpi-title">Pendaftar Pending</h2>
            <span class="material-symbols-outlined admin-icon-warning">hourglass_top</span>
          </header>
          <div>
            <p id="kpi-pending" class="admin-headline-lg admin-kpi-value admin-tabular"><?= $kpi_pending ?></p>
            <p class="admin-body-md admin-kpi-desc">Menunggu keputusan admin</p>
          </div>
        </article>

        <article class="admin-kpi-card">
          <header class="admin-kpi-header">
            <h2 class="admin-label-lg admin-kpi-title">Anggota Diterima</h2>
            <span class="material-symbols-outlined admin-icon-success">verified_user</span>
          </header>
          <div>
            <p id="kpi-diterima" class="admin-headline-lg admin-kpi-value admin-tabular"><?= $kpi_diterima ?></p>
            <p class="admin-body-md admin-kpi-desc">Aktif bergabung di komunitas</p>
          </div>
        </article>

        <article class="admin-kpi-card">
          <header class="admin-kpi-header">
            <h2 class="admin-label-lg admin-kpi-title">Jadwal Kegiatan</h2>
            <span class="material-symbols-outlined admin-icon-primary">event_available</span>
          </header>
          <div>
            <p class="admin-headline-lg admin-kpi-value admin-tabular"><?= $kpi_jadwal ?></p>
            <p class="admin-body-md admin-kpi-desc">Sesi mingguan terdaftar</p>
          </div>
        </article>

        <article class="admin-kpi-card">
          <header class="admin-kpi-header">
            <h2 class="admin-label-lg admin-kpi-title">Galeri &amp; Rekap</h2>
            <span class="material-symbols-outlined admin-icon-primary">photo_library</span>
          </header>
          <div>
            <p class="admin-headline-lg admin-kpi-value admin-tabular"><?= $kpi_dokumentasi ?></p>
            <p class="admin-body-md admin-kpi-desc">Dokumentasi event tersimpan</p>
          </div>
        </article>
      </section>

      <!-- Filter Bar & Table Section -->
      <section class="admin-section">
        <div class="admin-toolbar">
          <div class="admin-filter-group" role="group" aria-label="Filter status pendaftaran">
            <button type="button" data-filter="all" class="filter-btn admin-filter-btn is-active">Semua</button>
            <button type="button" data-filter="pending" class="filter-btn admin-filter-btn">Pending</button>
            <button type="button" data-filter="diterima" class="filter-btn admin-filter-btn">Diterima</button>
            <button type="button" data-filter="ditolak" class="filter-btn admin-filter-btn">Ditolak</button>
          </div>

          <div class="admin-search-wrap">
            <span class="material-symbols-outlined admin-input-icon admin-input-icon-center" aria-hidden="true">search</span>
            <input id="search-pendaftaran" type="search" placeholder="Cari nama atau email..." class="admin-input admin-input-with-icon admin-input-search">
          </div>
        </div>

        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th scope="col"><span class="admin-label-sm">Nama Lengkap</span></th>
                <th scope="col"><span class="admin-label-sm">Email &amp; No. HP</span></th>
                <th scope="col"><span class="admin-label-sm">Alasan Bergabung</span></th>
                <th scope="col"><span class="admin-label-sm">Tanggal Daftar</span></th>
                <th scope="col"><span class="admin-label-sm">Status</span></th>
                <th scope="col" class="admin-text-right"><span class="admin-label-sm">Aksi Verifikasi</span></th>
              </tr>
            </thead>
            <tbody id="pendaftaran-tbody">
              <?php if (empty($pendaftaran_list)): ?>
                <tr data-empty="true">
                  <td colspan="6" class="admin-empty-cell admin-body-md">Belum ada data pendaftaran di database.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($pendaftaran_list as $row): ?>
                  <?php
                    $status = $row['status_pendaftaran'];
                    $badge_class = 'admin-badge-pending';
                    $badge_label = 'Pending';
                    if ($status === 'diterima') {
                        $badge_class = 'admin-badge-diterima';
                        $badge_label = 'Diterima';
                    } elseif ($status === 'ditolak') {
                        $badge_class = 'admin-badge-ditolak';
                        $badge_label = 'Ditolak';
                    }
                  ?>
                  <tr data-status="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>">
                    <td>
                      <p class="admin-title-md admin-cell-title"><?= htmlspecialchars($row['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?></p>
                      <p class="admin-mono-md admin-cell-muted">#REG-<?= (int) $row['id_pendaftaran'] ?></p>
                    </td>
                    <td>
                      <p class="admin-body-md admin-cell-title"><?= htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8') ?></p>
                      <p class="admin-mono-md admin-cell-sub admin-tabular"><?= htmlspecialchars($row['no_hp'], ENT_QUOTES, 'UTF-8') ?></p>
                    </td>
                    <td class="admin-cell-max">
                      <p class="admin-body-md admin-cell-sub admin-pretty"><?= htmlspecialchars($row['alasan_bergabung'] ?: '-', ENT_QUOTES, 'UTF-8') ?></p>
                    </td>
                    <td>
                      <span class="admin-body-md admin-cell-sub admin-tabular"><?= htmlspecialchars(admin_format_tanggal($row['tanggal_daftar']), ENT_QUOTES, 'UTF-8') ?></span>
                    </td>
                    <td class="status-cell">
                      <span role="status" class="admin-badge <?= $badge_class ?>">
                        <span class="admin-label-sm"><?= $badge_label ?></span>
                      </span>
                    </td>
                    <td class="admin-text-right">
                      <?php if ($status === 'pending'): ?>
                        <div class="admin-table-actions">
                          <form method="POST" action="pendaftaran.php" class="admin-inline-form">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="id_pendaftaran" value="<?= (int) $row['id_pendaftaran'] ?>">
                            <input type="hidden" name="status" value="diterima">
                            <button type="submit" class="admin-btn admin-btn-success">Terima</button>
                          </form>
                          <form method="POST" action="pendaftaran.php" class="admin-inline-form">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="id_pendaftaran" value="<?= (int) $row['id_pendaftaran'] ?>">
                            <input type="hidden" name="status" value="ditolak">
                            <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm">Tolak</button>
                          </form>
                        </div>
                      <?php elseif ($status === 'diterima'): ?>
                        <span class="admin-label-sm admin-cell-muted">Terverifikasi</span>
                      <?php else: ?>
                        <span class="admin-label-sm admin-cell-muted">Selesai</span>
                      <?php endif; ?>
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

  <script>
    (function () {
      const filterBtns = document.querySelectorAll('.filter-btn');
      const searchInput = document.getElementById('search-pendaftaran');
      let activeFilter = 'all';

      function applyFilters() {
        const q = searchInput.value.toLowerCase();
        document.querySelectorAll('#pendaftaran-tbody tr').forEach(row => {
          if (row.dataset.empty === 'true') return;
          const matchStatus = activeFilter === 'all' || row.dataset.status === activeFilter;
          const matchQuery = !q || row.textContent.toLowerCase().includes(q);
          row.hidden = !(matchStatus && matchQuery);
        });
      }

      filterBtns.forEach(btn => {
        btn.addEventListener('click', function () {
          activeFilter = this.dataset.filter;
          filterBtns.forEach(b => b.classList.remove('is-active'));
          this.classList.add('is-active');
          applyFilters();
        });
      });

      searchInput.addEventListener('input', applyFilters);
    })();
  </script>
</body>
</html>
