<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{DB, I18n, Markdown};

/** Pop-up announcements set in the moderator portal: important notices shown for a short period. One is shown at a time (the newest that applies). */
final class Announcements
{
    public const TONES = ['info', 'success', 'warning', 'urgent'];
    public const AUDIENCES = ['all', 'guests', 'members'];
    public const SHOW_ON = ['all', 'home'];
    public const REPEATS = ['once', 'session', 'always'];
    /** "Show it for ..." shortcuts: key => hours. */
    public const DURATIONS = ['1h' => 1, '6h' => 6, '1d' => 24, '3d' => 72, '7d' => 168];
    /** Pages where a pop-up would be in the way (portals, sign-in, print, offline). */
    private const SKIP = ['/login', '/forgot', '/offline', '/logout'];
    private const SKIP_PREFIX = ['/moderator', '/tech', '/pdf', '/print', '/notifications/feed', '/palette', '/search', '/sw.js', '/manifest'];

    public static function enabled(): bool { return setting('announcements_enabled', '1') === '1'; }

    public static function find(int $id): ?array
    {
        return DB::one('SELECT * FROM announcements WHERE id = ?', [$id]);
    }

    /** @return list<array> newest first, with a computed `state`: live, scheduled, ended or paused */
    public static function all(): array
    {
        $rows = DB::all('SELECT * FROM announcements ORDER BY id DESC');
        foreach ($rows as &$r) $r['state'] = self::state($r);
        return $rows;
    }

    public static function state(array $r): string
    {
        if (($r['status'] ?? 'active') === 'paused') return 'paused';
        $now = time();
        if (!empty($r['starts_at']) && strtotime((string) $r['starts_at']) > $now) return 'scheduled';
        if (!empty($r['ends_at']) && strtotime((string) $r['ends_at']) < $now) return 'ended';
        return 'live';
    }

    public static function title(array $r): string
    {
        $bn = trim((string) ($r['title_bn'] ?? ''));
        return (I18n::locale() === 'bn' && $bn !== '') ? $bn : (string) $r['title_en'];
    }

    public static function bodyHtml(array $r): string
    {
        $bn = trim((string) ($r['body_bn'] ?? ''));
        $md = (I18n::locale() === 'bn' && $bn !== '') ? $bn : (string) ($r['body_en'] ?? '');
        return $md === '' ? '' : Markdown::render($md);
    }

    public static function buttonLabel(array $r): string
    {
        $bn = trim((string) ($r['button_label_bn'] ?? ''));
        return (I18n::locale() === 'bn' && $bn !== '') ? $bn : trim((string) ($r['button_label_en'] ?? ''));
    }

    /** May a pop-up appear on this address at all? */
    public static function pathAllowed(string $path): bool
    {
        if (in_array($path, self::SKIP, true)) return false;
        foreach (self::SKIP_PREFIX as $p) if (str_starts_with($path, $p)) return false;
        return true;
    }

    /**
     * The announcement to show on this page, or null. A staff member can preview any announcement with ?ann_preview=ID (dates, status and
     * earlier dismissals are ignored, and the pop-up says it is a preview).
     * @return ?array the row plus `preview` (bool)
     */
    public static function current(?array $cu, string $path): ?array
    {
        if (!self::enabled() || !self::pathAllowed($path)) return null;
        try { return self::pick($cu, $path); } catch (\Throwable) { return null; }   // a pop-up must never break a page
    }

    private static function pick(?array $cu, string $path): ?array
    {
        $staff = $cu !== null && in_array((string) $cu['role'], ['moderator', 'tech_admin'], true);
        $pv = isset($_GET['ann_preview']) && ctype_digit((string) $_GET['ann_preview']) ? (int) $_GET['ann_preview'] : 0;
        if ($pv > 0 && $staff) {
            $r = self::find($pv);
            if ($r !== null) { $r['preview'] = true; return $r; }
        }
        $rows = DB::all(
            "SELECT * FROM announcements WHERE status = 'active' AND (starts_at IS NULL OR starts_at <= NOW()) AND (ends_at IS NULL OR ends_at >= NOW())
              ORDER BY id DESC LIMIT 5"
        );
        foreach ($rows as $r) {
            if ($r['audience'] === 'guests' && $cu !== null) continue;
            if ($r['audience'] === 'members' && $cu === null) continue;
            if ($r['show_on'] === 'home' && $path !== '/') continue;
            $r['preview'] = false;
            return $r;
        }
        return null;
    }

    private static function when(string $v): ?string
    {
        $v = trim($v);
        if ($v === '') return null;
        $t = strtotime(str_replace('T', ' ', $v));
        return $t === false ? null : date('Y-m-d H:i:00', $t);
    }

    /** Link of the button: a path on this site or an http(s) address. */
    public static function safeUrl(string $u): string
    {
        $u = trim($u);
        if ($u === '') return '';
        if ($u[0] === '/' && !str_starts_with($u, '//')) return $u;
        return preg_match('#^https?://[^\s]+$#i', $u) === 1 ? $u : '';
    }

    /** @return array{0:array,1:array<string,string>} cleaned values and error keys */
    public static function clean(array $in): array
    {
        $s = static fn(string $k, int $n): string => mb_substr(is_string($in[$k] ?? null) ? trim($in[$k]) : '', 0, $n);
        $errors = [];
        $d = [
            'title_en' => $s('title_en', 160), 'title_bn' => $s('title_bn', 160),
            'body_en' => $s('body_en', 4000), 'body_bn' => $s('body_bn', 4000),
            'button_label_en' => $s('button_label_en', 60), 'button_label_bn' => $s('button_label_bn', 60),
            'button_url' => self::safeUrl($s('button_url', 255)),
            'tone' => in_array($in['tone'] ?? '', self::TONES, true) ? (string) $in['tone'] : 'info',
            'audience' => in_array($in['audience'] ?? '', self::AUDIENCES, true) ? (string) $in['audience'] : 'all',
            'show_on' => in_array($in['show_on'] ?? '', self::SHOW_ON, true) ? (string) $in['show_on'] : 'all',
            'repeat_mode' => in_array($in['repeat_mode'] ?? '', self::REPEATS, true) ? (string) $in['repeat_mode'] : 'once',
            'starts_at' => self::when($s('starts_at', 30)), 'ends_at' => self::when($s('ends_at', 30)),
        ];
        if ($d['title_en'] === '') $errors['title_en'] = 'ann.err_title';
        if ($s('button_url', 255) !== '' && $d['button_url'] === '') $errors['button_url'] = 'ann.err_url';
        if ($d['button_url'] !== '' && $d['button_label_en'] === '') $errors['button_label_en'] = 'ann.err_label';
        if ($d['starts_at'] !== null && $d['ends_at'] !== null && $d['ends_at'] <= $d['starts_at']) $errors['ends_at'] = 'ann.err_dates';
        // "Show it for ..." shortcut: starts now, ends after the chosen time (replaces the two dates)
        $dur = (string) ($in['duration'] ?? '');
        if (isset(self::DURATIONS[$dur])) {
            $d['starts_at'] = date('Y-m-d H:i:00');
            $d['ends_at'] = date('Y-m-d H:i:00', time() + self::DURATIONS[$dur] * 3600);
            unset($errors['ends_at']);
        }
        return [$d, $errors];
    }

    public static function create(array $d, int $by): int
    {
        DB::exec(
            'INSERT INTO announcements (title_en, title_bn, body_en, body_bn, button_label_en, button_label_bn, button_url, tone, audience, show_on, repeat_mode, starts_at, ends_at, status, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['title_en'], nn($d['title_bn']), nn($d['body_en']), nn($d['body_bn']), nn($d['button_label_en']), nn($d['button_label_bn']), nn($d['button_url']),
             $d['tone'], $d['audience'], $d['show_on'], $d['repeat_mode'], $d['starts_at'], $d['ends_at'], 'active', $by]
        );
        return (int) DB::lastId();
    }

    public static function update(int $id, array $d): void
    {
        DB::exec(
            'UPDATE announcements SET title_en = ?, title_bn = ?, body_en = ?, body_bn = ?, button_label_en = ?, button_label_bn = ?, button_url = ?, tone = ?, audience = ?, show_on = ?, repeat_mode = ?, starts_at = ?, ends_at = ? WHERE id = ?',
            [$d['title_en'], nn($d['title_bn']), nn($d['body_en']), nn($d['body_bn']), nn($d['button_label_en']), nn($d['button_label_bn']), nn($d['button_url']),
             $d['tone'], $d['audience'], $d['show_on'], $d['repeat_mode'], $d['starts_at'], $d['ends_at'], $id]
        );
    }

    public static function setStatus(int $id, string $status): void
    {
        DB::exec('UPDATE announcements SET status = ? WHERE id = ?', [$status === 'paused' ? 'paused' : 'active', $id]);
    }

    public static function remove(int $id): void { DB::exec('DELETE FROM announcements WHERE id = ?', [$id]); }

    /** A number of live announcements, for the portal menu. */
    public static function liveCount(): int
    {
        return (int) DB::val("SELECT COUNT(*) FROM announcements WHERE status = 'active' AND (starts_at IS NULL OR starts_at <= NOW()) AND (ends_at IS NULL OR ends_at >= NOW())");
    }
}
