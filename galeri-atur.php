<?php
declare(strict_types=1);

/**
 * Atur Galeri (khusus admin): semua foto galeri "Momen Akad" urut jam.
 * Bisa menyembunyikan/menampilkan foto dan mengubah keterangan (alt text); foto pilihan dari Arsip bisa dilepas.
 */
require __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/gallery.php';
require_once __DIR__ . '/includes/ui.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

if (empty($_SESSION['admin'])) {
    header('Location: admin.php');
    exit;
}

$items = gallery_collect(false)['items'];
$hidden = count(array_filter($items, fn ($i) => $i['hide']));
$fmt = static fn (string $t): string => str_replace(':', '.', $t);
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Atur Galeri</title>
<style>
:root { --wine:#4A1C24; --wine-soft:#6B3646; --paper:#F4EFE4; --ivory:#FAF6EE; --ink:#2E1B1F; --ink-soft:#6C5A5C; --line:#DDD2C0; }
* { box-sizing:border-box; }
body { margin:0; background:var(--ivory); color:var(--ink); font-family:Georgia,'Times New Roman',serif; line-height:1.5; }
.wrap { max-width:1100px; margin:0 auto; padding:18px 14px 60px; }
header.top { display:flex; flex-wrap:wrap; align-items:baseline; justify-content:space-between; gap:8px 16px; }
h1 { margin:0; font-size:1.5rem; color:var(--wine); font-weight:600; }
.sub { margin:.2rem 0 0; color:var(--ink-soft); font-size:.92rem; }
.btn { display:inline-block; padding:.45rem .9rem; border:1px solid var(--wine); border-radius:999px; color:var(--wine); text-decoration:none; font-size:.9rem; background:transparent; font-family:inherit; cursor:pointer; }
.nav { display:flex; gap:8px; flex-wrap:wrap; }
.grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(230px,1fr)); gap:14px; margin-top:18px; }
.card { background:#fff; border:1px solid var(--line); border-radius:8px; overflow:hidden; display:flex; flex-direction:column; }
.card.is-hidden img { opacity:.35; filter:grayscale(1); }
.card .imgbox { background:var(--paper); aspect-ratio:4/3; display:flex; align-items:center; justify-content:center; position:relative; }
.card img { max-width:100%; max-height:100%; object-fit:contain; display:block; }
.badge { position:absolute; top:8px; left:8px; background:var(--wine); color:#fff; font-size:.72rem; padding:.1rem .55rem; border-radius:999px; letter-spacing:.05em; }
.badge.pick { left:auto; right:8px; background:#fff; color:var(--wine); border:1px solid var(--wine); }
.meta { padding:8px 10px 10px; display:flex; flex-direction:column; gap:6px; flex:1; }
.time { font-size:.8rem; color:var(--ink-soft); font-family:ui-monospace,Menlo,Consolas,monospace; }
.cap { width:100%; min-height:3.6em; resize:vertical; padding:.35rem .5rem; border:1px solid var(--line); border-radius:6px; font:inherit; font-size:.85rem; color:var(--ink); }
.cap:focus-visible, .btn:focus-visible { outline:3px solid var(--wine); outline-offset:1px; }
.row { display:flex; align-items:center; justify-content:space-between; gap:8px; }
.msg { font-size:.76rem; color:var(--ink-soft); }
.hint { font-size:.74rem; color:var(--ink-soft); margin:0; }
</style>
</head>
<body>
<div class="wrap">
    <header class="top">
        <div>
            <h1>Atur Galeri · Momen Akad</h1>
            <p class="sub"><span id="total"><?= count($items) ?></span> foto, <strong id="hid"><?= $hidden ?></strong> disembunyikan. Foto yang disembunyikan hilang dari halaman publik tapi tidak dihapus.</p>
        </div>
        <div class="nav">
            <a class="btn" href="arsip.php">Arsip Foto</a>
            <a class="btn" href="index.php?pasca=1#momen" target="_blank" rel="noopener">Lihat galeri</a>
            <a class="btn" href="admin.php">&larr; Admin</a>
        </div>
    </header>

<?php if (!$items): ?>
    <p class="sub" style="margin-top:30px">Belum ada foto di galeri.</p>
<?php else: ?>
    <div class="grid">
        <?php foreach ($items as $it):
            $shown = $it['cap'] !== '' ? $it['cap'] : $it['alt']; ?>
        <div class="card<?= $it['hide'] ? ' is-hidden' : '' ?>" data-id="<?= e($it['id']) ?>" data-pick="<?= e($it['pick']) ?>">
            <div class="imgbox">
                <img src="<?= e(img_url($it['src'])) ?>" alt="<?= e($it['alt']) ?>" loading="lazy" decoding="async">
                <span class="badge" <?= $it['hide'] ? '' : 'hidden' ?>>Disembunyikan</span>
                <?php if ($it['pick'] !== ''): ?><span class="badge pick">Dari arsip</span><?php endif; ?>
            </div>
            <div class="meta">
                <span class="time"><?= e($it['time'] !== '' ? $fmt($it['time']) . ' WIB' : '') ?></span>
                <textarea class="cap" maxlength="160" aria-label="Keterangan foto" placeholder="Keterangan foto (alt text)"><?= e($shown) ?></textarea>
                <div class="row">
                    <button type="button" class="btn tg"><?= $it['hide'] ? 'Tampilkan' : 'Sembunyikan' ?></button>
                    <?php if ($it['pick'] !== ''): ?><button type="button" class="btn rm" title="Lepas dari galeri dan hapus pilihan">Lepas</button><?php endif; ?>
                    <span class="msg" role="status" aria-live="polite"></span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
</div>

<script>
(function () {
    var CSRF = <?= json_encode(csrf_token()) ?>;
    var hidEl = document.getElementById('hid'), totEl = document.getElementById('total');
    function post(url, data) {
        var fd = new FormData(); fd.append('csrf', CSRF);
        Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
        return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); })
            .then(function (j) { if (!j.ok) throw new Error(j.error || 'Gagal.'); return j; });
    }
    document.querySelectorAll('.card').forEach(function (card) {
        var id = card.dataset.id, msg = card.querySelector('.msg'), cap = card.querySelector('.cap');
        var tg = card.querySelector('.tg'), rm = card.querySelector('.rm'), badge = card.querySelector('.badge');
        var saved = cap.value;
        function say(t) { msg.textContent = t; }
        tg.addEventListener('click', function () {
            var hide = !card.classList.contains('is-hidden');
            say('Menyimpan\u2026');
            post('api/galeri-edit.php', { action: hide ? 'hide' : 'show', id: id }).then(function (j) {
                card.classList.toggle('is-hidden', hide); badge.hidden = !hide;
                tg.textContent = hide ? 'Tampilkan' : 'Sembunyikan'; hidEl.textContent = j.hidden; say('Tersimpan.');
            }).catch(function (e) { say(e.message); });
        });
        cap.addEventListener('change', function () {
            if (cap.value === saved) return;
            say('Menyimpan\u2026');
            post('api/galeri-edit.php', { action: 'cap', id: id, cap: cap.value }).then(function () { saved = cap.value; say('Tersimpan.'); })
                .catch(function (e) { say(e.message); });
        });
        if (rm) rm.addEventListener('click', function () {
            if (!confirm('Lepas foto ini dari galeri? (Foto tetap ada di Arsip Foto.)')) return;
            say('Menyimpan\u2026');
            post('api/arsip-pilih.php', { action: 'remove', f: card.dataset.pick }).then(function () {
                card.remove(); totEl.textContent = document.querySelectorAll('.card').length;
            }).catch(function (e) { say(e.message); });
        });
    });
})();
</script>
</body>
</html>
