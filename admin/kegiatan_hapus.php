<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('admin/kegiatan.php');
csrf_check();

$id = (int) ($_POST['id'] ?? 0);
$st = db()->prepare('SELECT foto FROM kegiatan WHERE id = ?');
$st->execute([$id]);
if ($row = $st->fetch()) {
    db()->prepare('DELETE FROM kegiatan WHERE id = ?')->execute([$id]);
    hapus_foto($row['foto']);
    flash('success', 'Kegiatan berhasil dihapus.');
} else {
    flash('error', 'Kegiatan tidak ditemukan.');
}
redirect('admin/kegiatan.php');
