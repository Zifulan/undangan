<?php
declare(strict_types=1);

/**
 * Pilih / lepas foto dari Arsip Foto untuk galeri "Momen Akad" (khusus admin).
 * Aksi: add (pilih), cap (ubah keterangan), remove (lepas).
 * Salinan publik disimpan di assets/img/up/g-{kode}.jpg; daftar pilihan di data/gallery-picks.json.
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

$f = (string) ($_POST['f'] ?? '');
$action = (string) ($_POST['action'] ?? '');
if (!preg_match('/^(sony|iph|pov)_[A-Za-z0-9_]{1,40}$/', $f)) {
    out(400, ['ok' => false, 'error' => 'Kode foto tidak valid.']);
}

// Hanya foto yang ada di indeks arsip yang boleh dipilih.
$idx = json_decode((string) @file_get_contents(APP_ROOT . '/data/arsip/index.json'), true);
$meta = null;
foreach (is_array($idx) ? $idx : [] as $p) {
    if (($p['f'] ?? '') === $f) { $meta = $p; break; }
}
if (!$meta) {
    out(404, ['ok' => false, 'error' => 'Foto tidak ada di arsip.']);
}

$cap = trim(preg_replace('/\s+/u', ' ', (string) ($_POST['cap'] ?? '')));
$cap = mb_substr($cap, 0, 160);
$dst = gallery_pick_public_path($f);

if ($action === 'add') {
    $src = APP_ROOT . '/data/arsip/' . $f . '.jpg';
    $dir = dirname($dst);
    if (!is_file($src)) {
        out(404, ['ok' => false, 'error' => 'Berkas foto tidak ditemukan.']);
    }
    if ((!is_dir($dir) && !@mkdir($dir, 0755, true)) || !@copy($src, $dst)) {
        out(500, ['ok' => false, 'error' => 'Gagal menyalin foto ke galeri.']);
    }
    $ok = gallery_picks_write(function (array $d) use ($f, $meta, $cap) {
        foreach ($d as $k => $row) {
            if (($row['f'] ?? '') === $f) { $d[$k]['cap'] = $cap !== '' ? $cap : (string) ($row['cap'] ?? ''); return $d; }
        }
        $d[] = ['f' => $f, 't' => substr((string) $meta['t'], 0, 8), 'n' => (string) ($meta['n'] ?? ''), 'cap' => $cap];
        return $d;
    });
} elseif ($action === 'cap') {
    $ok = gallery_picks_write(function (array $d) use ($f, $cap) {
        foreach ($d as $k => $row) {
            if (($row['f'] ?? '') === $f) { $d[$k]['cap'] = $cap; }
        }
        return $d;
    });
} elseif ($action === 'remove') {
    $ok = gallery_picks_write(fn (array $d) => array_values(array_filter($d, fn ($row) => ($row['f'] ?? '') !== $f)));
    if ($ok) { @unlink($dst); }
} else {
    out(400, ['ok' => false, 'error' => 'Aksi tidak dikenal.']);
}
if (!$ok) {
    out(500, ['ok' => false, 'error' => 'Gagal menyimpan pilihan.']);
}
out(200, ['ok' => true, 'count' => count(gallery_picks_read())]);
