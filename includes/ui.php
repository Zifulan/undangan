<?php
declare(strict_types=1);

/**
 * Elemen visual yang dipakai berulang: segel lilin, bingkai kartu, slot gambar.
 *
 * SLOT GAMBAR (opsional) — cukup unggah file dengan nama berikut ke assets/img/
 * dan gambar akan tampil otomatis. Bila file tidak ada, slot disembunyikan.
 *
 *   floral-hero.png     bunga di pojok kartu nama (PNG transparan, ±600px)
 *   floral-date.png     bunga di pojok kartu tanggal (PNG transparan, ±600px)
 *   floral-rsvp.png     bunga di pojok kartu RSVP (PNG transparan, ±600px)
 *   floral-envelope.png bunga di pojok amplop sampul (PNG transparan, ±600px)
 *   bg-cover.jpg        lukisan latar sampul (potret, ±1080×1920)
 */

function has_img(string $file): bool
{
    return is_file(APP_ROOT . '/assets/img/' . $file);
}

/** URL gambar dengan penanda versi agar cache browser diperbarui saat file diganti. */
function img_url(string $file): string
{
    $path = APP_ROOT . '/assets/img/' . $file;
    return 'assets/img/' . implode('/', array_map('rawurlencode', explode('/', $file))) . (is_file($path) ? '?v=' . filemtime($path) : '');
}

/** <img> dekoratif bila file ada; string kosong bila tidak. */
function slot_img(string $file, string $class): string
{
    if (!has_img($file)) {
        return '';
    }
    return '<img class="slot ' . e($class) . '" src="' . e(img_url($file)) . '" alt="" aria-hidden="true" loading="lazy" decoding="async">';
}

/** Gaya background-image inline bila file ada. */
function slot_bg(string $file): string
{
    return has_img($file) ? ' style="--slot-bg:url(\'' . e(img_url($file)) . '\')" data-has-bg' : '';
}


/**
 * Bingkai kartu berpinggiran klasik (sudut cekung, puncak melengkung, pinggang samping).
 * Dipakai sebagai latar absolut di dalam .cartouche.
 */
function cartouche_frame(): string
{
    $outer = 'M40 14 L118 14 Q134 14 141 7 Q150 0 159 7 Q166 14 182 14 L260 14 '
        . 'A26 26 0 0 0 286 40 L286 140 Q276 200 286 260 L286 360 A26 26 0 0 0 260 386 '
        . 'L182 386 Q166 386 159 393 Q150 400 141 393 Q134 386 118 386 L40 386 '
        . 'A26 26 0 0 0 14 360 L14 260 Q24 200 14 140 L14 40 A26 26 0 0 0 40 14Z';

    return '<svg class="cartouche-frame" viewBox="0 0 300 400" preserveAspectRatio="none" aria-hidden="true">'
        . '<path class="cf-fill" d="' . $outer . '"/>'
        . '<path class="cf-line" filter="url(#doodle-rough)" d="' . $outer . '" vector-effect="non-scaling-stroke"/>'
        . '<path class="cf-line cf-inner" filter="url(#doodle-rough)" d="' . $outer . '" transform="translate(150 200) scale(.94 .955) translate(-150 -200)" vector-effect="non-scaling-stroke"/>'
        . '</svg>';
}




/**
 * Segel lilin dari foto lilin asli (assets/img/seal-{tone}.png) dengan monogram
 * yang "tertekan" ke dalam lilin. $tone: 'wine' | 'olive'.
 */
function wax_seal_img(string $monogram, string $tone = 'wine', string $class = '', bool $lazy = false): string
{
    $tone = $tone === 'olive' ? 'olive' : 'wine';
    return '<span class="seal-img seal-' . $tone . ' ' . e($class) . '" aria-hidden="true">'
        . '<picture><source srcset="' . e(img_url('seal-' . $tone . '.webp')) . '" type="image/webp">'
        . '<img src="' . e(img_url('seal-' . $tone . '.png')) . '" alt="" width="320" height="320"' . ($lazy ? ' loading="lazy"' : '') . ' decoding="async"></picture>'
        . '<span class="seal-txt">' . e($monogram) . '</span>'
        . '</span>';
}
