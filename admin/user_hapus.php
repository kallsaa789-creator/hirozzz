<?php
require_once __DIR__ . '/../config/config.php';
$me = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('admin/users.php');
csrf_check();

$id = (int) ($_POST['id'] ?? 0);
if ($id === (int) $me['id']) {
    flash('error', 'Akun yang sedang dipakai tidak bisa dihapus.');
} else {
    $f = db()->prepare('SELECT foto FROM users WHERE id = ?'); $f->execute([$id]); $fotoLama = $f->fetchColumn();
    $st = db()->prepare('DELETE FROM users WHERE id = ?');
    $st->execute([$id]);
    if ($st->rowCount()) hapus_avatar($fotoLama ?: null);
    flash($st->rowCount() ? 'success' : 'error', $st->rowCount() ? 'Pengguna dihapus.' : 'Pengguna tidak ditemukan.');
}
redirect('admin/users.php');
