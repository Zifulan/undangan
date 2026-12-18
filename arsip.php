<?php
declare(strict_types=1);

/**
 * Arsip foto hari-H (khusus admin): semua foto urut jam, dikelompokkan per 10 menit.
 * Berkas ada di data/arsip/ (tidak bisa dibuka langsung) dan disajikan lewat arsip-foto.php.
 */
require __DIR__ . '/includes/bootstrap.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

if (empty($_SESSION['admin'])) {
    header('Location: admin.php');
    exit;
}

$idxFile = APP_ROOT . '/data/arsip/index.json';
$photos  = is_file($idxFile) ? (json_decode((string) file_get_contents($idxFile), true) ?: []) : [];

// Kelompokkan per 10 menit: "08:40"
$groups = [];
foreach ($photos as $i => $p) {
    $h = (int) substr($p['t'], 0, 2);
    $m = (int) substr($p['t'], 3, 2);
    $key = sprintf('%02d:%02d', $h, intdiv($m, 10) * 10);
    $p['i'] = $i;
    $groups[$key][] = $p;
}
$hours = [];
foreach (array_keys($groups) as $k) {
    $hours[substr($k, 0, 2)] = true;
}
$fmt = static fn (string $t): string => str_replace(':', '.', $t);
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Arsip Foto · 12 Desember 2026</title>
<style>
:root { --wine:#4A1C24; --wine-soft:#6B3646; --paper:#F4EFE4; --ivory:#FAF6EE; --ink:#2E1B1F; --ink-soft:#6C5A5C; --line:#DDD2C0; }
* { box-sizing:border-box; }
body { margin:0; background:var(--ivory); color:var(--ink); font-family:Georgia,'Times New Roman',serif; line-height:1.5; }
.wrap { max-width:1100px; margin:0 auto; padding:18px 14px 60px; }
header.top { display:flex; flex-wrap:wrap; align-items:baseline; justify-content:space-between; gap:8px 16px; }
h1 { margin:0; font-size:1.5rem; color:var(--wine); font-weight:600; letter-spacing:.02em; }
.sub { margin:.2rem 0 0; color:var(--ink-soft); font-size:.92rem; }
.btn { display:inline-block; padding:.45rem .9rem; border:1px solid var(--wine); border-radius:999px; color:var(--wine); text-decoration:none; font-size:.9rem; background:transparent; }
.jump { position:sticky; top:0; z-index:5; margin:14px -14px 0; padding:10px 14px; background:rgba(250,246,238,.94); backdrop-filter:blur(6px); border-bottom:1px solid var(--line); display:flex; flex-wrap:wrap; gap:8px; }
.jump a { padding:.3rem .8rem; border-radius:999px; background:var(--paper); border:1px solid var(--line); color:var(--wine); text-decoration:none; font-size:.88rem; }
.block { margin-top:26px; scroll-margin-top:60px; }
.block h2 { margin:0 0 10px; font-size:1rem; font-weight:600; color:var(--wine-soft); letter-spacing:.14em; text-transform:uppercase; }
.block h2 small { font-weight:400; letter-spacing:.04em; text-transform:none; color:var(--ink-soft); margin-left:.4rem; }
.row { display:flex; flex-wrap:wrap; gap:8px; }
.row::after { content:""; flex-grow:1000000; }
.ph { margin:0; flex-grow:var(--g); flex-basis:var(--b); max-width:100%; }
.ph a { display:block; background:var(--paper); line-height:0; border-radius:3px; overflow:hidden; }
.ph img { width:100%; height:auto; display:block; aspect-ratio:var(--r); background:var(--paper); }
.ph a:focus-visible { outline:3px solid var(--wine); outline-offset:2px; }
.ph figcaption { margin-top:3px; font-size:.74rem; color:var(--ink-soft); font-family:ui-monospace,Menlo,Consolas,monospace; display:flex; justify-content:space-between; gap:6px; }
@media (max-width:600px) { .ph { flex-basis:calc(var(--b) * .6); } }
.empty { margin:40px 0; color:var(--ink-soft); }
/* lightbox */
.lb { position:fixed; inset:0; z-index:50; background:rgba(40,14,20,.96); display:flex; flex-direction:column; align-items:center; justify-content:center; }
.lb[hidden] { display:none; }
.lb img { max-width:100vw; max-height:calc(100vh - 84px); object-fit:contain; }
.lb-bar { position:absolute; left:0; right:0; bottom:0; padding:12px 14px; display:flex; flex-wrap:wrap; justify-content:center; gap:6px 16px; align-items:center; color:#fff; background:linear-gradient(0deg,rgba(0,0,0,.6),transparent); font-size:.9rem; }
.lb-bar a { color:#fff; border:1px solid rgba(255,255,255,.6); padding:.2rem .7rem; border-radius:999px; text-decoration:none; font-size:.82rem; }
.lb button { position:absolute; background:rgba(0,0,0,.35); color:#fff; border:0; width:44px; height:44px; border-radius:50%; font-size:1.8rem; cursor:pointer; line-height:1; }
.lb button:focus-visible { outline:3px solid #fff; }
.lb-close { top:12px; right:12px; } .lb-prev { left:10px; top:50%; } .lb-next { right:10px; top:50%; }
</style>
</head>
<body>
<div class="wrap">
    <header class="top">
        <div>
            <h1>Arsip Foto · 12 Desember 2026</h1>
            <p class="sub"><?= count($photos) ?> foto, urut sesuai jam pengambilan (WIB). Halaman ini hanya terbuka setelah login admin.</p>
        </div>
        <a class="btn" href="admin.php">&larr; Admin</a>
    </header>

<?php if (!$photos): ?>
    <p class="empty">Belum ada foto di arsip. Taruh berkas di <code>data/arsip/</code> bersama <code>index.json</code>.</p>
<?php else: ?>
    <nav class="jump" aria-label="Loncat ke jam">
        <?php foreach (array_keys($hours) as $h): ?>
        <a href="#j<?= e($h) ?>">Jam <?= e($h) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php $seenHour = []; foreach ($groups as $key => $list): $h = substr($key, 0, 2); ?>
    <section class="block"<?php if (empty($seenHour[$h])): $seenHour[$h] = true; ?> id="j<?= e($h) ?>"<?php endif; ?>>
        <h2><?= e($fmt($key)) ?> &ndash; <?= e($fmt(substr($key, 0, 4) . '9')) ?><small><?= count($list) ?> foto</small></h2>
        <div class="row">
            <?php foreach ($list as $p):
                $w = (int) ($p['w'] ?? 4); $hh = (int) ($p['h'] ?? 3); $r = $hh > 0 ? $w / $hh : 1.33; ?>
            <figure class="ph" style="--r:<?= $w ?>/<?= $hh ?>;--g:<?= (int) round($r * 100) ?>;--b:<?= (int) round($r * 170) ?>px">
                <a href="arsip-foto.php?f=<?= e(rawurlencode($p['f'])) ?>" data-lb data-i="<?= (int) $p['i'] ?>" data-t="<?= e($fmt($p['t'])) ?>" data-n="<?= e($p['n']) ?>" data-f="<?= e($p['f']) ?>">
                    <img src="arsip-foto.php?f=<?= e(rawurlencode($p['f'])) ?>" width="<?= $w ?>" height="<?= $hh ?>" alt="Foto pukul <?= e($fmt($p['t'])) ?>" loading="lazy" decoding="async">
                </a>
                <figcaption><span><?= e($fmt($p['t'])) ?></span><span><?= e($p['n']) ?></span></figcaption>
            </figure>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endforeach; ?>
<?php endif; ?>
</div>

<div class="lb" id="lb" role="dialog" aria-modal="true" aria-label="Penampil foto" hidden>
    <button type="button" class="lb-close" aria-label="Tutup">&times;</button>
    <button type="button" class="lb-prev" aria-label="Sebelumnya">&#8249;</button>
    <img alt="">
    <button type="button" class="lb-next" aria-label="Berikutnya">&#8250;</button>
    <div class="lb-bar"><span class="lb-cap"></span><a class="lb-dl" href="#" download>Unduh</a></div>
</div>

<script>
(function () {
    var links = Array.prototype.slice.call(document.querySelectorAll('[data-lb]'));
    var lb = document.getElementById('lb');
    if (!lb || !links.length) return;
    var img = lb.querySelector('img'), cap = lb.querySelector('.lb-cap'), dl = lb.querySelector('.lb-dl');
    var idx = 0, opener = null, tx = null;
    function show(i) {
        idx = (i + links.length) % links.length;
        var a = links[idx];
        img.src = a.href; img.alt = 'Foto pukul ' + a.dataset.t;
        cap.textContent = a.dataset.t + ' WIB \u00b7 ' + a.dataset.n + ' \u00b7 ' + (idx + 1) + ' / ' + links.length;
        dl.href = a.href + '&dl=1';
        [idx + 1, idx - 1].forEach(function (n) { new Image().src = links[(n + links.length) % links.length].href; });
    }
    function open(i, from) { opener = from; show(i); lb.hidden = false; document.body.style.overflow = 'hidden'; lb.querySelector('.lb-close').focus(); }
    function close() { lb.hidden = true; document.body.style.overflow = ''; img.removeAttribute('src'); if (opener) opener.focus(); }
    links.forEach(function (a, i) { a.addEventListener('click', function (e) { e.preventDefault(); open(i, a); }); });
    lb.querySelector('.lb-close').addEventListener('click', close);
    lb.querySelector('.lb-prev').addEventListener('click', function () { show(idx - 1); });
    lb.querySelector('.lb-next').addEventListener('click', function () { show(idx + 1); });
    lb.addEventListener('click', function (e) { if (e.target === lb) close(); });
    document.addEventListener('keydown', function (e) {
        if (lb.hidden) return;
        if (e.key === 'Escape') close();
        else if (e.key === 'ArrowRight') show(idx + 1);
        else if (e.key === 'ArrowLeft') show(idx - 1);
        else if (e.key === 'Tab') {
            var f = Array.prototype.slice.call(lb.querySelectorAll('button, a.lb-dl')), n = f.indexOf(document.activeElement);
            e.preventDefault(); f[(n + (e.shiftKey ? -1 : 1) + f.length) % f.length].focus();
        }
    });
    lb.addEventListener('touchstart', function (e) { tx = e.changedTouches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', function (e) {
        if (tx === null) return;
        var dx = e.changedTouches[0].clientX - tx; tx = null;
        if (Math.abs(dx) > 50) show(idx + (dx < 0 ? 1 : -1));
    }, { passive: true });
})();
</script>
</body>
</html>
