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

function gallery_json_write(string $file, callable $fn): bool
{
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
    $data = $fn(is_array($data) ? $data : []);
    ftruncate($fh, 0);
    rewind($fh);
    $ok = fwrite($fh, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) !== false;
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
    return $ok;
}

function gallery_picks_write(callable $fn): bool
{
    return gallery_json_write(gallery_picks_file(), fn (array $d) => array_values($fn(array_values($d))));
}

function gallery_edits_file(): string
{
    return APP_ROOT . '/data/gallery-edits.json';
}

/** Perubahan admin atas foto galeri: [id => ['hide' => bool, 'cap' => string]] (tidak masuk git). */
function gallery_edits_read(): array
{
    $file = gallery_edits_file();
    $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : [];
    return is_array($data) ? $data : [];
}

function gallery_pick_public_path(string $f): string
{
    return APP_ROOT . '/assets/img/up/g-' . $f . '.jpg';
}

/**
 * Kumpulkan semua foto galeri (folder assets/img/akad + pilihan admin), urut jam.
 * $public = true: sembunyikan yang disembunyikan admin dan pakai keterangan buatan admin.
 * Tiap foto punya 'id' yang stabil (dari jam + keterangan asli), jadi tetap sama walau berkas diberi nomor ulang.
 *
 * @return array{items:list<array<string,mixed>>,chapters:array,times:array}
 */
function gallery_collect(bool $public): array
{
    $readJson = static function (string $name): array {
        $f = APP_ROOT . '/assets/img/akad/' . $name;
        return is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
    };
    $caps = $readJson('captions.json');
    $times = $readJson('times.json');
    $chapters = $readJson('chapters.json');
    $edits = gallery_edits_read();

    $files = [];
    foreach (glob(APP_ROOT . '/assets/img/akad/*.{jpg,jpeg,JPG,JPEG,webp,png}', GLOB_BRACE) ?: [] as $f) {
        $files[] = basename($f);
    }
    sort($files, SORT_NATURAL);
    $items = [];
    foreach ($files as $b) {
        $t = (string) ($times[$b] ?? '');
        $c = (string) ($caps[$b] ?? '');
        $items[] = ['id' => substr(sha1($t . '|' . ($c !== '' ? $c : $b)), 0, 10), 'src' => 'akad/' . $b, 'time' => $t, 'alt' => $c, 'pick' => ''];
    }
    foreach (gallery_picks_read() as $pk) {
        $f = (string) ($pk['f'] ?? '');
        if (!preg_match('/^(sony|iph|pov)_[A-Za-z0-9_]{1,40}$/', $f) || !is_file(gallery_pick_public_path($f))) {
            continue;
        }
        $t = substr((string) ($pk['t'] ?? ''), 0, 5);
        $c = trim((string) ($pk['cap'] ?? ''));
        $items[] = [
            'id'   => 'p' . substr(sha1($f), 0, 9),
            'src'  => 'up/g-' . $f . '.jpg',
            'time' => $t,
            'alt'  => $c !== '' ? $c : ($t !== '' ? 'Foto pukul ' . str_replace(':', '.', $t) : ''),
            'pick' => $f,
        ];
    }
    // Urut jam; foto tanpa jam ikut jam foto sebelumnya. usort stabil di PHP 8.
    $last = '';
    foreach ($items as $k => $it) {
        if ($it['time'] !== '') { $last = $it['time']; }
        $items[$k]['key'] = $last;
    }
    usort($items, static fn (array $a, array $b): int => strcmp($a['key'], $b['key']));

    $out = [];
    foreach ($items as $it) {
        $ed = is_array($edits[$it['id']] ?? null) ? $edits[$it['id']] : [];
        $it['hide'] = !empty($ed['hide']);
        $it['cap'] = trim((string) ($ed['cap'] ?? ''));
        if ($public) {
            if ($it['hide']) { continue; }
            if ($it['cap'] !== '') { $it['alt'] = $it['cap']; }
        }
        $out[] = $it;
    }
    return ['items' => $out, 'chapters' => $chapters, 'times' => $times];
}
