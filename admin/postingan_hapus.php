<?php
require_once __DIR__ . '/../config/config.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('admin/postingan.php');
csrf_check();

$st = db()->prepare('DELETE FROM postingan WHERE id = ?');
$st->execute([(int) ($_POST['id'] ?? 0)]);
flash($st->rowCount() ? 'success' : 'error', $st->rowCount() ? 'Postingan dihapus.' : 'Postingan tidak ditemukan.');
redirect('admin/postingan.php');
