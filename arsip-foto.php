<?php
declare(strict_types=1);

/**
 * Menyajikan satu foto arsip dari data/arsip/ (folder itu tertutup untuk akses langsung).
 * Hanya untuk admin yang sudah login.
 */
require __DIR__ . '/includes/bootstrap.php';

if (empty($_SESSION['admin'])) {
    http_response_code(403);
    exit('Silakan login admin dulu.');
}
$f = (string) ($_GET['f'] ?? '');
if (!preg_match('/^(sony|iph|pov)_[A-Za-z0-9_]{1,40}$/', $f)) {
    http_response_code(400);
    exit('Permintaan tidak valid.');
}
$path = APP_ROOT . '/data/arsip/' . $f . '.jpg';
if (!is_file($path)) {
    http_response_code(404);
    exit('Foto tidak ditemukan.');
}
header('Content-Type: image/jpeg');
header('Content-Length: ' . (string) filesize($path));
header('Cache-Control: private, max-age=86400');
if (!empty($_GET['dl'])) {
    header('Content-Disposition: attachment; filename="' . substr($f, strpos($f, '_') + 1) . '.jpg"');
}
readfile($path);
