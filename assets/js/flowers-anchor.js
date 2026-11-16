/*
 * Bunga "menempel" pada elemen di bawahnya (kartu Konfirmasi, kartu ayat, foto, judul, dst.).
 *
 * Setiap bunga di luar amplop bisa menyimpan:
 *   data-k  : elemen jangkar, mis. "note:0" (elemen ke-0 yang cocok dengan .note di bagian itu) atau "self"
 *   data-kx : titik tengah horizontal, % lebar jangkar dari sisi kiri jangkar
 *   data-ke : tepi acuan vertikal: "t" (atas) atau "b" (bawah) — tepi terdekat saat disimpan
 *   data-kd : jarak titik tengah dari tepi itu, dalam % LEBAR jangkar
 * Jarak diukur dalam % lebar (bukan tinggi), sehingga bunga tetap di sudut yang sama walau
 * tinggi kartu berubah karena teks terlipat, daftar ucapan bertambah, atau isi formulir berubah.
 * Bunga lama tanpa data-k tetap memakai posisi % (left/top) seperti sebelumnya.
 */
(function () {
    'use strict';

    var ANCHORS = {
        note: '.note', ayat: '.ayat', wishes: '.wishes', portrait: '.portrait', person: '.person',
        calendar: '.calendar-wrap', event: '.event-meta', countdown: '.countdown', map: '.map',
        actions: '.actions', title: '.section-script', text: '.opening-text', arabic: '.arabic',
        venue: '.venue-name', names: '.closing-names', doa: '.closing-trans', spray: '.closing-spray'
    };

    /** Posisi & ukuran elemen relatif terhadap root (mengabaikan transform/animasi). */
    var box = function (el, root) {
        var x = 0, y = 0, e = el;
        while (e && e !== root) {
            x += e.offsetLeft; y += e.offsetTop;
            e = e.offsetParent;
        }
        if (e !== root) { // rantai tidak sampai ke root: pakai posisi layar
            var a = el.getBoundingClientRect(), r = root.getBoundingClientRect();
            return { x: a.left - r.left, y: a.top - r.top, w: el.offsetWidth || a.width, h: el.offsetHeight || a.height };
        }
        return { x: x, y: y, w: el.offsetWidth, h: el.offsetHeight };
    };

    var rootOf = function (set) { return set.offsetParent || set.parentElement; };

    /** Daftar calon jangkar di sekitar satu set bunga (tidak termasuk bunga itu sendiri). */
    var candidates = function (set) {
        var root = rootOf(set), out = [];
        Object.keys(ANCHORS).forEach(function (name) {
            var i = 0;
            root.querySelectorAll(ANCHORS[name]).forEach(function (el) {
                if (el.closest('.fx-set') || !el.offsetWidth) return;
                out.push({ k: name + ':' + i, el: el });
                i++;
            });
        });
        return out;
    };

    var resolve = function (set, k) {
        var root = rootOf(set);
        if (!k || k === 'self') return root;
        var p = k.split(':'), sel = ANCHORS[p[0]];
        if (!sel) return null;
        var list = Array.prototype.filter.call(root.querySelectorAll(sel), function (el) { return !el.closest('.fx-set') && el.offsetWidth; });
        return list[+p[1] || 0] || null;
    };

    /** Tempatkan semua bunga berjangkar dalam satu set. */
    var place = function (set) {
        if (!set.offsetWidth || set.closest('.envelope')) return;
        var root = rootOf(set), W = set.offsetWidth, H = set.offsetHeight;
        if (!W || !H) return;
        set.querySelectorAll('.fx[data-k]').forEach(function (fx) {
            var a = resolve(set, fx.dataset.k);
            if (!a) return;
            var b = a === root ? { x: 0, y: 0, w: W, h: H } : box(a, root);
            var kx = parseFloat(fx.dataset.kx), kd = parseFloat(fx.dataset.kd);
            if (isNaN(kx) || isNaN(kd)) return;
            var cx = b.x + kx / 100 * b.w;
            var cy = fx.dataset.ke === 'b' ? b.y + b.h - kd / 100 * b.w : b.y + kd / 100 * b.w;
            fx.style.left = (cx / W * 100).toFixed(3) + '%';
            fx.style.top = (cy / H * 100).toFixed(3) + '%';
        });
    };

    var placeAll = function () { document.querySelectorAll('.fx-set').forEach(place); };

    /** Hitung jangkar untuk satu bunga dari posisinya sekarang (dipakai editor saat menyimpan). */
    var anchorize = function (fx) {
        var set = fx.closest('.fx-set');
        if (!set || set.closest('.envelope')) return;
        var root = rootOf(set), W = set.offsetWidth, H = set.offsetHeight;
        var cx = parseFloat(fx.style.left) / 100 * W, cy = parseFloat(fx.style.top) / 100 * H;
        var best = null, bestScore = Infinity;
        candidates(set).forEach(function (c) {
            var b = box(c.el, root);
            // jarak titik tengah bunga ke kotak elemen (0 bila di dalam), sedikit mengutamakan elemen kecil
            var dx = Math.max(b.x - cx, 0, cx - (b.x + b.w)), dy = Math.max(b.y - cy, 0, cy - (b.y + b.h));
            var dist = Math.sqrt(dx * dx + dy * dy);
            var score = dist + Math.sqrt(b.w * b.h) * 0.05;
            if (dist <= W * 0.22 && score < bestScore) { best = { k: c.k, b: b }; bestScore = score; }
        });
        if (!best) best = { k: 'self', b: { x: 0, y: 0, w: W, h: H } };
        var b = best.b, top = cy - b.y <= (b.y + b.h) - cy;
        fx.dataset.k = best.k;
        fx.dataset.kx = ((cx - b.x) / b.w * 100).toFixed(2);
        fx.dataset.ke = top ? 't' : 'b';
        fx.dataset.kd = ((top ? cy - b.y : b.y + b.h - cy) / b.w * 100).toFixed(2);
    };

    window.FX_ANCHOR = { place: place, placeAll: placeAll, anchorize: anchorize };

    // Tempatkan sekarang, setelah gambar & huruf dimuat, saat ukuran layar berubah,
    // dan saat tinggi bagian berubah (ucapan baru, formulir berubah, dsb.).
    placeAll();
    window.addEventListener('load', placeAll);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(placeAll);
    var t;
    window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(placeAll, 80); });
    if ('ResizeObserver' in window) {
        var queued = false;
        var ro = new ResizeObserver(function () {
            if (queued) return;
            queued = true;
            requestAnimationFrame(function () { queued = false; placeAll(); });
        });
        document.querySelectorAll('.fx-set').forEach(function (s) {
            if (!s.closest('.envelope')) ro.observe(rootOf(s));
        });
        document.querySelectorAll('.note, .ayat, .wishes, .calendar-wrap, .event-meta').forEach(function (el) { ro.observe(el); });
    }
})();
