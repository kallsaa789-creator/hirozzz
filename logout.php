<?php
require_once __DIR__ . '/config/config.php';
$_SESSION = [];
session_regenerate_id(true);
flash('success', 'Anda sudah keluar. Sampai jumpa lagi.');
redirect('login.php');
