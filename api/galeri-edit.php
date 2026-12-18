<?php
declare(strict_types=1);

/**
 * Atur foto galeri "Momen Akad" (khusus admin): sembunyikan / tampilkan, atau ubah keterangan.
 * Perubahan disimpan di data/gallery-edits.json (tidak masuk git), jadi aman terhadap `git pull`.
 */
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/gallery.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function out(int $code, array $data): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    out(405, ['ok' => false, 'error' => 'Metode tidak diizinkan.']);
}
if (empty($_SESSION['admin'])) {
    out(403, ['ok' => false, 'error' => 'Silakan login admin dulu.']);
}
if (!csrf_valid($_POST['csrf'] ?? null)) {
    out(403, ['ok' => false, 'error' => 'Sesi kedaluwarsa. Muat ulang halaman.']);
}

$id = (string) ($_POST['id'] ?? '');
$action = (string) ($_POST['action'] ?? '');
if (!preg_match('/^p?[a-f0-9]{9,10}$/', $id)) {
    out(400, ['ok' => false, 'error' => 'Kode foto tidak valid.']);
}
$known = array_column(gallery_collect(false)['items'], 'id');
if (!in_array($id, $known, true)) {
    out(404, ['ok' => false, 'error' => 'Foto tidak ada di galeri.']);
}

$cap = trim(preg_replace('/\s+/u', ' ', (string) ($_POST['cap'] ?? '')));
$cap = mb_substr($cap, 0, 160);

if (!in_array($action, ['hide', 'show', 'cap'], true)) {
    out(400, ['ok' => false, 'error' => 'Aksi tidak dikenal.']);
}
$ok = gallery_json_write(gallery_edits_file(), function (array $d) use ($id, $action, $cap) {
    $row = is_array($d[$id] ?? null) ? $d[$id] : [];
    if ($action === 'hide') { $row['hide'] = true; }
    if ($action === 'show') { unset($row['hide']); }
    if ($action === 'cap') { if ($cap === '') { unset($row['cap']); } else { $row['cap'] = $cap; } }
    if ($row) { $d[$id] = $row; } else { unset($d[$id]); }
    return $d;
});
if (!$ok) {
    out(500, ['ok' => false, 'error' => 'Gagal menyimpan.']);
}
$hidden = 0;
foreach (gallery_collect(false)['items'] as $it) { if ($it['hide']) { $hidden++; } }
out(200, ['ok' => true, 'hidden' => $hidden]);
