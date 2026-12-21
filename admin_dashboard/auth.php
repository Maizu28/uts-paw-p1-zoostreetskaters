<?php
session_start();
require_once __DIR__ . '/../koneksi/koneksi.php';

if (!isset($_SESSION['admin_id']) || ($_SESSION['admin_role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$sidebar_pending_count = 0;
$pending_res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pendaftaran WHERE status_pendaftaran = 'pending'");
if ($pending_res && $pending_row = mysqli_fetch_assoc($pending_res)) {
    $sidebar_pending_count = (int) $pending_row['total'];
}

$admin_nama = $_SESSION['admin_nama'] ?? 'Admin';
$admin_role = $_SESSION['admin_role'] ?? 'admin';

function admin_flash_set(string $type, string $message): void {
    $_SESSION['admin_flash'] = ['type' => $type, 'message' => $message];
}

function admin_flash_get(): ?array {
    if (!isset($_SESSION['admin_flash'])) {
        return null;
    }
    $flash = $_SESSION['admin_flash'];
    unset($_SESSION['admin_flash']);
    return $flash;
}

function admin_format_tanggal(string $datetime): string {
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    ];
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    $d = (int) date('j', $ts);
    $m = (int) date('n', $ts);
    $y = date('Y', $ts);
    return $d . ' ' . ($bulan[$m] ?? date('M', $ts)) . ' ' . $y;
}

function admin_format_tanggal_panjang(string $datetime): string {
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    $d = (int) date('j', $ts);
    $m = (int) date('n', $ts);
    $y = date('Y', $ts);
    return $d . ' ' . ($bulan[$m] ?? date('F', $ts)) . ' ' . $y;
}
