<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Auth, DB, Settings};

/**
 * Phase 2D: analytics for writers (their own articles) and moderators (the whole site).
 * Views per day are stored in article_daily; likes, comments and bookmarks are read from their own tables by date.
 * Every count shown here follows the same rules as the public numbers (public, published articles only for the site-wide view).
 */
final class Analytics
{
    public const RANGES = ['7d' => 7, '30d' => 30, '90d' => 90, '1y' => 365];

    public static function enabled(): bool { return setting('analytics_enabled', '1') === '1'; }
    public static function authorsMay(): bool { return self::enabled() && setting('analytics_authors', '1') === '1'; }
    public static function topN(): int { return max(3, min(50, (int) setting('analytics_top_n', '10'))); }

    /** @return array{0:string,1:int} [key, days] from ?range=, else the Tech default */
    public static function range(string $asked): array
    {
        $def = (string) setting('analytics_default_range', '30d');
        $k = isset(self::RANGES[$asked]) ? $asked : (isset(self::RANGES[$def]) ? $def : '30d');
        return [$k, self::RANGES[$k]];
    }

    // ---- recording ----------------------------------------------------------------------------------

    /** Search engines, link checkers and scripts (a simple check on the browser name). */
    public static function isBot(): bool
    {
        $ua = strtolower((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        if ($ua === '') return true;
        return preg_match('/bot|crawl|spider|slurp|facebookexternalhit|preview|monitor|uptime|curl|wget|python-requests|httpclient|headless|lighthouse|pingdom|feedfetcher|go-http/', $ua) === 1;
    }

    /** Should this visit count as a view at all? (Used for the running total and the daily numbers alike.) */
    public static function shouldCount(int $articleId): bool
    {
        if (setting('analytics_skip_bots', '1') === '1' && self::isBot()) return false;
        if (setting('analytics_skip_own', '1') === '1') {
            $u = Auth::user();
            if ($u !== null) {
                if ((int) DB::val('SELECT author_id FROM articles WHERE id = ?', [$articleId]) === (int) $u['id']) return false;
            }
        }
        return true;
    }

    public static function record(int $articleId): void
    {
        if (!self::enabled()) return;
        try {
            DB::exec('INSERT INTO article_daily (article_id, day, views) VALUES (?, CURDATE(), 1) ON DUPLICATE KEY UPDATE views = views + 1', [$articleId]);
            if (random_int(1, 200) === 1) self::prune();
        } catch (\Throwable $e) {
            error_log('analytics record: ' . $e->getMessage());   // never break reading an article
        }
    }

    public static function prune(): void
    {
        $days = max(30, min(3650, (int) setting('analytics_keep_days', '730')));
        DB::exec('DELETE FROM article_daily WHERE day < (CURDATE() - INTERVAL ' . $days . ' DAY)');
    }

    /** The first day views were counted (the daily table starts with Phase 2D), or null. */
    public static function trackingSince(): ?string
    {
        $d = DB::val('SELECT MIN(day) FROM article_daily');
        return $d === null ? null : (string) $d;
    }

    /**
     * Earlier reads were only kept as a running total, so the first time statistics are opened each article's earlier reads
     * (its total minus the days counted so far) are spread evenly from the day it was published up to the day before counting began.
     * They are stored apart (column est) and shown as estimates. Runs once.
     */
    public static function backfill(): void
    {
        if (!self::enabled() || setting('analytics_backfill_done', '0') === '1') return;
        try {
            $since = self::trackingSince() ?? date('Y-m-d');
            $endTs = strtotime($since . ' -1 day');
            $keep = max(30, min(3650, (int) setting('analytics_keep_days', '730')));
            $floor = strtotime('-' . $keep . ' days');
            $rows = DB::all("SELECT a.id, a.view_count, DATE(a.published_at) AS pd,
                                    COALESCE((SELECT SUM(d.views) FROM article_daily d WHERE d.article_id = a.id), 0) AS rv
                               FROM articles a WHERE a.status = 'published' AND a.published_at IS NOT NULL AND a.view_count > 0");
            $batch = [];
            foreach ($rows as $r) {
                $legacy = (int) $r['view_count'] - (int) $r['rv'];
                $startTs = strtotime((string) $r['pd']);
                if ($legacy <= 0 || $startTs === false || $endTs === false || $startTs > $endTs) continue;
                $n = (int) round(($endTs - $startTs) / 86400) + 1;
                $prev = 0;
                for ($k = 0; $k < $n; $k++) {
                    $cum = intdiv(($k + 1) * $legacy, $n);
                    $v = $cum - $prev;
                    $prev = $cum;
                    if ($v <= 0) continue;
                    $ts = strtotime(date('Y-m-d', $startTs) . ' +' . $k . ' days');
                    if ($ts === false || $ts < $floor) continue;
                    $batch[] = [(int) $r['id'], date('Y-m-d', $ts), $v];
                    if (count($batch) >= 400) { self::flushEst($batch); $batch = []; }
                }
            }
            if ($batch) self::flushEst($batch);
            Settings::set('analytics_backfill_done', '1', 'analytics');
        } catch (\Throwable $e) {
            error_log('analytics backfill: ' . $e->getMessage());
        }
    }

    /** @param list<array{0:int,1:string,2:int}> $batch */
    private static function flushEst(array $batch): void
    {
        $par = [];
        foreach ($batch as [$id, $d, $v]) { $par[] = $id; $par[] = $d; $par[] = $v; }
        DB::exec('INSERT INTO article_daily (article_id, day, views, est) VALUES ' . implode(',', array_fill(0, count($batch), '(?, ?, 0, ?)'))
            . ' ON DUPLICATE KEY UPDATE est = VALUES(est)', $par);
    }

    /** Do the last $days days include estimated numbers? */
    public static function hasEstimates(int $days): bool
    {
        return DB::val('SELECT 1 FROM article_daily WHERE est > 0 AND day >= (CURDATE() - INTERVAL ' . max(1, $days - 1) . ' DAY) LIMIT 1') !== null;
    }

    // ---- who can see what -----------------------------------------------------------------------------

    /** Articles written by the person or co-written (accepted). @return list<int> */
    public static function authorArticleIds(int $userId): array
    {
        $rows = DB::all(
            "SELECT id FROM articles WHERE author_id = ?
             UNION SELECT article_id FROM article_collaborators WHERE user_id = ? AND status = 'accepted'",
            [$userId, $userId]
        );
        return array_map(static fn(array $r) => (int) $r['id'], $rows);
    }

    /** SQL piece "a.id IN (...)" with its parameters, or the whole-site rule when $ids is null. @return array{0:string,1:array} */
    private static function scope(?array $ids): array
    {
        if ($ids === null) return [Articles::LISTED, []];
        if (!$ids) return ['1 = 0', []];
        return ["a.status = 'published' AND a.id IN (" . implode(',', array_fill(0, count($ids), '?')) . ')', array_values($ids)];
    }

    private static function inScope(string $col, ?array $ids): array
    {
        // restricts a table's article column to published articles in scope (public ones for the whole site)
        [$w, $p] = self::scope($ids);
        return ["$col IN (SELECT a.id FROM articles a JOIN users u ON u.id = a.author_id WHERE $w)", $p];
    }

    // ---- numbers ---------------------------------------------------------------------------------------

    /**
     * Per-day series for the last $days days, oldest first. Keys: days (Y-m-d list), views, likes, comments, bookmarks.
     * @return array{days:list<string>,views:list<int>,likes:list<int>,comments:list<int>,bookmarks:list<int>}
     */
    public static function series(?array $ids, int $days): array
    {
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        $out = ['days' => [], 'views' => [], 'likes' => [], 'comments' => [], 'bookmarks' => []];
        $map = ['views' => [], 'likes' => [], 'comments' => [], 'bookmarks' => []];
        [$cond, $par] = self::inScope('article_id', $ids);
        foreach (DB::all("SELECT day AS d, SUM(views + est) AS n FROM article_daily WHERE day >= ? AND $cond GROUP BY day", array_merge([$from], $par)) as $r) $map['views'][$r['d']] = (int) $r['n'];
        foreach (DB::all("SELECT DATE(created_at) AS d, COUNT(*) AS n FROM article_reactions WHERE value = 1 AND created_at >= ? AND $cond GROUP BY d", array_merge([$from], $par)) as $r) $map['likes'][$r['d']] = (int) $r['n'];
        foreach (DB::all("SELECT DATE(created_at) AS d, COUNT(*) AS n FROM article_comments WHERE status = 'visible' AND created_at >= ? AND $cond GROUP BY d", array_merge([$from], $par)) as $r) $map['comments'][$r['d']] = (int) $r['n'];
        foreach (DB::all("SELECT DATE(created_at) AS d, COUNT(*) AS n FROM article_bookmarks WHERE created_at >= ? AND $cond GROUP BY d", array_merge([$from], $par)) as $r) $map['bookmarks'][$r['d']] = (int) $r['n'];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i days"));
            $out['days'][] = $d;
            foreach ($map as $k => $m) $out[$k][] = $m[$d] ?? 0;
        }
        return $out;
    }

    /** All-time counters of the articles in scope. @return array{articles:int,views:int,likes:int,dislikes:int,comments:int,shares:int,bookmarks:int} */
    public static function totals(?array $ids): array
    {
        [$w, $p] = self::scope($ids);
        $r = DB::one("SELECT COUNT(*) AS n, COALESCE(SUM(a.view_count),0) AS v, COALESCE(SUM(a.like_count),0) AS l, COALESCE(SUM(a.dislike_count),0) AS dl,
                             COALESCE(SUM(a.comment_count),0) AS c, COALESCE(SUM(a.share_count),0) AS s
                        FROM articles a JOIN users u ON u.id = a.author_id WHERE $w", $p) ?? [];
        [$cond, $par] = self::inScope('article_id', $ids);
        $bm = (int) DB::val("SELECT COUNT(*) FROM article_bookmarks WHERE $cond", $par);
        return ['articles' => (int) ($r['n'] ?? 0), 'views' => (int) ($r['v'] ?? 0), 'likes' => (int) ($r['l'] ?? 0), 'dislikes' => (int) ($r['dl'] ?? 0),
                'comments' => (int) ($r['c'] ?? 0), 'shares' => (int) ($r['s'] ?? 0), 'bookmarks' => $bm];
    }

    /** Views counted in the last $days days (daily table). */
    public static function viewsIn(?array $ids, int $days): int
    {
        [$cond, $par] = self::inScope('article_id', $ids);
        return (int) DB::val("SELECT COALESCE(SUM(views + est),0) FROM article_daily WHERE day >= (CURDATE() - INTERVAL " . ($days - 1) . " DAY) AND $cond", $par);
    }

    /**
     * One row per article in scope with the numbers for the range. $sort: views | total | likes | comments | bookmarks | newest.
     * @return list<array<string,mixed>>
     */
    public static function articles(?array $ids, int $days, string $sort = 'views', int $limit = 200): array
    {
        [$w, $p] = self::scope($ids);
        $order = match ($sort) {
            'total' => 'a.view_count DESC', 'likes' => 'a.like_count DESC', 'comments' => 'a.comment_count DESC',
            'bookmarks' => 'bm DESC', 'newest' => 'a.published_at DESC', default => 'rv DESC, a.view_count DESC',
        };
        $limit = max(1, min(1000, $limit));
        return DB::all(
            "SELECT a.id, a.title, a.slug, a.lang, a.published_at, a.view_count, a.like_count, a.dislike_count, a.comment_count, a.share_count,
                    a.reading_minutes, a.privacy, a.author_id, u.uid, p.full_name, p.full_name_bn,
                    COALESCE((SELECT SUM(d.views + d.est) FROM article_daily d WHERE d.article_id = a.id AND d.day >= (CURDATE() - INTERVAL " . ($days - 1) . " DAY)), 0) AS rv,
                    (SELECT COUNT(*) FROM article_bookmarks b WHERE b.article_id = a.id) AS bm
               FROM articles a JOIN users u ON u.id = a.author_id LEFT JOIN user_profiles p ON p.user_id = u.id
              WHERE $w ORDER BY $order, a.id DESC LIMIT $limit",
            $p
        );
    }

    // ---- moderator extras -------------------------------------------------------------------------------

    /** Published public articles per month, last 12 months, oldest first. @return list<array{label:string,n:int}> */
    public static function publishedPerMonth(): array
    {
        $map = [];
        foreach (DB::all("SELECT DATE_FORMAT(a.published_at, '%Y-%m') AS m, COUNT(*) AS n FROM articles a JOIN users u ON u.id = a.author_id
                           WHERE " . Articles::LISTED . " AND a.published_at >= (CURDATE() - INTERVAL 11 MONTH - INTERVAL (DAY(CURDATE()) - 1) DAY) GROUP BY m") as $r) $map[$r['m']] = (int) $r['n'];
        $out = [];
        for ($i = 11; $i >= 0; $i--) {
            $ts = strtotime(date('Y-m-01') . " -$i months");
            $k = date('Y-m', $ts);
            $out[] = ['label' => t('month.' . (int) date('n', $ts)) . ' ' . date('y', $ts), 'n' => $map[$k] ?? 0];
        }
        return $out;
    }

    /** @return list<array{name:string,n:int,v:int}> articles and total reads by article type */
    public static function byType(): array
    {
        $rows = DB::all("SELECT t.name_en, t.name_bn, COUNT(*) AS n, COALESCE(SUM(a.view_count),0) AS v
                           FROM articles a JOIN users u ON u.id = a.author_id JOIN article_types t ON t.id = a.type_id
                          WHERE " . Articles::LISTED . " GROUP BY t.id, t.name_en, t.name_bn ORDER BY n DESC");
        return array_map(static fn(array $r) => ['name' => Articles::typeLabel($r), 'n' => (int) $r['n'], 'v' => (int) $r['v']], $rows);
    }

    /** @return list<array{name:string,n:int,v:int}> by department (top 12) */
    public static function byDept(): array
    {
        $rows = DB::all("SELECT d.name_en, d.name_bn, COUNT(*) AS n, COALESCE(SUM(a.view_count),0) AS v
                           FROM articles a JOIN users u ON u.id = a.author_id JOIN departments d ON d.id = a.department_id
                          WHERE " . Articles::LISTED . " GROUP BY d.id, d.name_en, d.name_bn ORDER BY n DESC, v DESC LIMIT 12");
        return array_map(static function (array $r): array {
            $bn = trim((string) $r['name_bn']);
            return ['name' => (\App\Core\I18n::locale() === 'bn' && $bn !== '') ? $bn : (string) $r['name_en'], 'n' => (int) $r['n'], 'v' => (int) $r['v']];
        }, $rows);
    }

    /** @return list<array<string,mixed>> most-read writers (public, published articles) */
    public static function topAuthors(int $days, int $limit): array
    {
        return DB::all(
            "SELECT u.id, u.uid, u.role, p.full_name, p.full_name_bn, COUNT(DISTINCT a.id) AS n, COALESCE(SUM(a.view_count),0) AS v, COALESCE(SUM(a.like_count),0) AS l,
                    COALESCE((SELECT SUM(d.views + d.est) FROM article_daily d JOIN articles a2 ON a2.id = d.article_id WHERE a2.author_id = u.id AND d.day >= (CURDATE() - INTERVAL " . ($days - 1) . " DAY)), 0) AS rv
               FROM users u JOIN articles a ON a.author_id = u.id LEFT JOIN user_profiles p ON p.user_id = u.id
              WHERE " . Articles::LISTED . " GROUP BY u.id, u.uid, u.role, p.full_name, p.full_name_bn ORDER BY rv DESC, v DESC LIMIT " . max(1, min(50, $limit))
        );
    }

    /** @return array<string,int> the workflow and the people, now */
    public static function site(int $days): array
    {
        $since = '(NOW() - INTERVAL ' . $days . ' DAY)';
        $out = [];
        foreach (DB::all('SELECT status, COUNT(*) AS n FROM articles GROUP BY status') as $r) $out['st_' . $r['status']] = (int) $r['n'];
        $out['new_users'] = (int) DB::val("SELECT COUNT(*) FROM users WHERE created_at >= $since AND role IN ('student','teacher')");
        $out['new_readers'] = (int) DB::val("SELECT COUNT(*) FROM users WHERE created_at >= $since AND role = 'reader'");
        $out['published_in'] = (int) DB::val("SELECT COUNT(*) FROM articles WHERE status = 'published' AND published_at >= $since");
        $out['submitted_in'] = (int) DB::val("SELECT COUNT(*) FROM articles WHERE submitted_at >= $since");
        $out['threads_in'] = (int) DB::val("SELECT COUNT(*) FROM forum_threads WHERE created_at >= $since");
        $out['posts_in'] = (int) DB::val("SELECT COUNT(*) FROM forum_posts WHERE created_at >= $since");
        $out['comments_in'] = (int) DB::val("SELECT COUNT(*) FROM article_comments WHERE created_at >= $since AND status = 'visible'");
        return $out;
    }

    /** Average days between "submitted" and "published" for articles published in the range (null when none). */
    public static function avgReviewDays(int $days): ?float
    {
        $v = DB::val("SELECT AVG(TIMESTAMPDIFF(HOUR, submitted_at, published_at)) / 24 FROM articles WHERE status = 'published' AND submitted_at IS NOT NULL AND published_at >= (NOW() - INTERVAL $days DAY) AND published_at >= submitted_at");
        return $v === null ? null : round((float) $v, 1);
    }

    // ---- CSV -------------------------------------------------------------------------------------------

    /** Stream rows as a UTF-8 CSV (with a byte-order mark so spreadsheets read Bangla correctly). Cells are made formula-safe. */
    public static function csv(string $filename, array $header, array $rows): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '', $filename) . '"');
        header('X-Content-Type-Options: nosniff');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $header, ',', '"', '');
        foreach ($rows as $r) fputcsv($out, array_map([self::class, 'cell'], $r), ',', '"', '');
        fclose($out);
        exit;
    }

    /** Spreadsheet-formula-safe cell text (a leading = + - @ tab or CR would be run as a formula; plain numbers are left alone). */
    public static function cell(mixed $v): string
    {
        $s = (string) $v;
        return ($s !== '' && strpbrk($s[0], "=+-@\t\r") !== false && !is_numeric($s)) ? "'" . $s : $s;
    }
}
