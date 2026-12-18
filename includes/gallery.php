<?php
declare(strict_types=1);

/**
 * Foto yang dipilih admin dari Arsip Foto untuk ditampilkan di galeri "Momen Akad".
 * Disimpan di data/gallery-picks.json (tidak masuk git) dan salinan publiknya di assets/img/up/g-{kode}.jpg,
 * jadi menambah/menghapus pilihan dari server tidak pernah bentrok dengan `git pull` di cPanel.
 */

function gallery_picks_file(): string
{
    return APP_ROOT . '/data/gallery-picks.json';
}

/** @return list<array{f:string,t:string,n:string,cap:string}> */
function gallery_picks_read(): array
{
    $file = gallery_picks_file();
    $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : [];
    return is_array($data) ? array_values(array_filter($data, 'is_array')) : [];
}

function gallery_picks_write(callable $fn): bool
{
    $file = gallery_picks_file();
    $dir = dirname($file);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        return false;
    }
    $fh = @fopen($file, 'c+');
    if (!$fh) {
        return false;
    }
    flock($fh, LOCK_EX);
    $data = json_decode((string) stream_get_contents($fh), true);
    $data = $fn(is_array($data) ? array_values($data) : []);
    ftruncate($fh, 0);
    rewind($fh);
    $ok = fwrite($fh, json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) !== false;
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
    return $ok;
}

function gallery_pick_public_path(string $f): string
{
    return APP_ROOT . '/assets/img/up/g-' . $f . '.jpg';
}
