<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{I18n, Paths, Theme, View};
use App\Services\Branding;

/** The installable app: manifest, service worker, icons and the offline page. */
final class PwaController
{
    public static function on(): bool { return setting('pwa_enabled', '1') === '1'; }

    /** Mark a page as safe to keep for offline reading (the service worker only stores pages that carry this header). */
    public static function markCacheable(): void
    {
        if (self::on() && setting('pwa_offline', '1') === '1' && !headers_sent()) header('X-UJ-Offline: 1');
    }

    public static function manifest(): void
    {
        if (!self::on()) abort(404);
        $name = site_name();
        $short = trim((string) setting('pwa_short_name', ''));
        if ($short === '') $short = mb_substr($name, 0, 12);
        $display = (string) setting('pwa_display', 'standalone');
        if (!in_array($display, ['standalone', 'minimal-ui', 'browser'], true)) $display = 'standalone';
        $v = Theme::version();
        $light = Theme::resolve(Theme::values(), false);
        $m = [
            'id' => '/', 'name' => $name, 'short_name' => mb_substr($short, 0, 30),
            'description' => site_tagline() !== '' ? site_tagline() : $name,
            'start_url' => '/?source=pwa', 'scope' => '/', 'display' => $display,
            'lang' => I18n::locale(), 'dir' => 'ltr',
            'background_color' => (string) ($light['bg'] ?? '#ffffff'), 'theme_color' => Theme::primary(),
            'icons' => [
                ['src' => '/pwa-icon/192.png?v=' . $v, 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/pwa-icon/512.png?v=' . $v, 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/pwa-icon/maskable-512.png?v=' . $v, 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
            'shortcuts' => [
                ['name' => t('nav.explore'), 'url' => '/explore?source=pwa', 'icons' => [['src' => '/pwa-icon/192.png?v=' . $v, 'sizes' => '192x192', 'type' => 'image/png']]],
                ['name' => t('pal.write'), 'url' => '/write/new?source=pwa', 'icons' => [['src' => '/pwa-icon/192.png?v=' . $v, 'sizes' => '192x192', 'type' => 'image/png']]],
            ],
        ];
        header('Content-Type: application/manifest+json; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        echo json_encode($m, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function sw(): void
    {
        header('Content-Type: application/javascript; charset=utf-8');
        header('Cache-Control: no-cache');
        header('Service-Worker-Allowed: /');
        if (!self::on()) {
            // Switched off: this worker removes itself and its caches from every browser that installed it earlier.
            echo "self.addEventListener('install',function(){self.skipWaiting()});self.addEventListener('activate',function(e){e.waitUntil(caches.keys().then(function(k){return Promise.all(k.map(function(n){return caches.delete(n)}))}).then(function(){return self.registration.unregister()}))});";
            return;
        }
        $file = BASE_PATH . '/public/assets/js/sw.js';
        $src = is_file($file) ? (string) file_get_contents($file) : '';
        if ($src === '') abort(404);
        $offline = setting('pwa_offline', '1') === '1';
        $cfg = [
            'offline' => $offline, 'max' => max(5, min(100, (int) setting('pwa_offline_pages', '30'))),
            'private' => ['/tech', '/moderator', '/write', '/account', '/security', '/login', '/logout', '/notifications', '/palette', '/dashboard', '/profile',
                          '/collab', '/push', '/submissions', '/bookmarks', '/auth', '/reset', '/verify', '/advertise/contact', '/health', '/sw.js'],
        ];
        $ver = substr(md5((string) filemtime($file) . '|' . Theme::version() . '|' . ($offline ? '1' : '0') . '|' . ($cfg['max'])), 0, 10);
        echo str_replace(['__VERSION__', '__CONFIG__'], [$ver, json_encode($cfg, JSON_UNESCAPED_SLASHES)], $src);
    }

    public static function offline(): void
    {
        if (!self::on()) abort(404);
        View::render('pages/offline', ['title' => t('pwa.offline_title'), 'meta' => ['noindex' => true]]);
    }

    // ---- icons, drawn with GD so no image tools are needed ----------------------------------------------

    /** @return array{0:int,1:int,2:int} */
    private static function rgb(string $hex): array
    {
        $h = ltrim($hex, '#');
        if (strlen($h) === 3) $h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
        if (preg_match('/^[0-9a-fA-F]{6}$/', $h) !== 1) $h = '0f6b5c';
        return [(int) hexdec(substr($h, 0, 2)), (int) hexdec(substr($h, 2, 2)), (int) hexdec(substr($h, 4, 2))];
    }

    private static function roundRect(\GdImage $img, int $x1, int $y1, int $x2, int $y2, int $r, int $col): void
    {
        imagefilledrectangle($img, $x1 + $r, $y1, $x2 - $r, $y2, $col);
        imagefilledrectangle($img, $x1, $y1 + $r, $x2, $y2 - $r, $col);
        foreach ([[$x1 + $r, $y1 + $r], [$x2 - $r, $y1 + $r], [$x1 + $r, $y2 - $r], [$x2 - $r, $y2 - $r]] as [$cx, $cy]) {
            imagefilledellipse($img, $cx, $cy, $r * 2, $r * 2, $col);
        }
    }

    public static function icon(string $name): void
    {
        if (!self::on() || preg_match('/^(maskable-)?(192|512)\.png$/', $name, $m) !== 1) abort(404);
        if (!function_exists('imagecreatetruecolor')) abort(404);
        $size = (int) $m[2];
        $mask = $m[1] !== '';
        $img = imagecreatetruecolor($size, $size);
        imagealphablending($img, false);
        imagesavealpha($img, true);

        $drawn = false;
        $path = Branding::path('icon');
        if ($path !== null && Branding::mime('icon') !== 'image/svg+xml') {
            $file = Paths::uploads($path);
            $raw = is_file($file) ? @file_get_contents($file) : false;
            $src = $raw !== false ? @imagecreatefromstring($raw) : false;
            if ($src instanceof \GdImage) {
                imagefill($img, 0, 0, (int) imagecolorallocate($img, 255, 255, 255));
                $w = imagesx($src);
                $h = imagesy($src);
                $pad = (int) round($size * ($mask ? 0.18 : 0.10));
                $box = $size - 2 * $pad;
                $scale = min($box / max(1, $w), $box / max(1, $h));
                $nw = max(1, (int) round($w * $scale));
                $nh = max(1, (int) round($h * $scale));
                imagealphablending($img, true);
                imagecopyresampled($img, $src, intdiv($size - $nw, 2), intdiv($size - $nh, 2), 0, 0, $nw, $nh, $w, $h);
                $drawn = true;
            }
        }
        if (!$drawn) {
            // the built-in logo: a page with two lines, in the main colour
            $p = Theme::primary();
            [$r, $g, $b] = self::rgb($p);
            [$ir, $ig, $ib] = self::rgb(Theme::ink($p));
            $brand = (int) imagecolorallocate($img, $r, $g, $b);
            $ink = (int) imagecolorallocate($img, $ir, $ig, $ib);
            imagefill($img, 0, 0, (int) imagecolorallocatealpha($img, 0, 0, 0, 127));
            if ($mask) imagefilledrectangle($img, 0, 0, $size - 1, $size - 1, $brand);
            else self::roundRect($img, 0, 0, $size - 1, $size - 1, (int) round($size * 0.25), $brand);
            $f = $size / 32;
            $box = static fn(float $x1, float $y1, float $x2, float $y2): array => [(int) round($x1 * $f), (int) round($y1 * $f), (int) round($x2 * $f) - 1, (int) round($y2 * $f) - 1];
            [$a, $b2, $c, $d] = $box(9, 8, 23, 24);
            self::roundRect($img, $a, $b2, $c, $d, (int) round(3 * $f), $ink);
            [$a, $b2, $c, $d] = $box(11, 10, 21, 22);
            self::roundRect($img, $a, $b2, $c, $d, (int) round(1.5 * $f), $brand);
            foreach ([[13, 12, 19, 14], [13, 16, 19, 18]] as $ln) {
                [$a, $b2, $c, $d] = $box(...$ln);
                imagefilledrectangle($img, $a, $b2, $c, $d, $ink);
            }
        }
        header('Content-Type: image/png');
        header('Cache-Control: public, max-age=' . (isset($_GET['v']) ? '31536000, immutable' : '3600'));
        imagepng($img);
        imagedestroy($img);
    }
}
