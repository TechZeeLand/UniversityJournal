<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\DB;

/** Ads are paid, sponsored articles: an ordinary article plus a sponsor, a run (dates), a weight and the places it is featured. */
final class Ads
{
    public const PLACEMENTS = ['home', 'explore', 'article'];
    public const STATUSES = ['active', 'paused'];

    public static function enabled(): bool { return setting('ads_enabled', '1') === '1'; }

    public static function count(string $placement): int
    {
        return max(0, min(4, (int) setting('ads_' . $placement . '_count', $placement === 'home' ? '2' : '1')));
    }

    /** Ads to feature in one place: running now, in that place, a random pick weighted by the ad's weight. @return list<array> article rows */
    public static function pick(string $placement, int $excludeArticleId = 0, ?int $n = null): array
    {
        $n ??= self::count($placement);
        if (!self::enabled() || $n < 1 || !in_array($placement, self::PLACEMENTS, true)) return [];
        return Articles::rows(
            "a.status = 'published' AND u.status = 'active' AND adv.status = 'active'
             AND (adv.starts_on IS NULL OR adv.starts_on <= CURDATE()) AND (adv.ends_on IS NULL OR adv.ends_on >= CURDATE())
             AND FIND_IN_SET(?, adv.placements) > 0 AND a.id <> ?",
            [$placement, $excludeArticleId], 'adv.weight * RAND() DESC', $n
        );
    }

    /** Every ad running now (any place), for the Advertise page. @return list<array> article rows */
    public static function showcase(int $n = 12): array
    {
        if (!self::enabled()) return [];
        return Articles::rows(
            "a.status = 'published' AND u.status = 'active' AND adv.status = 'active'
             AND (adv.starts_on IS NULL OR adv.starts_on <= CURDATE()) AND (adv.ends_on IS NULL OR adv.ends_on >= CURDATE())",
            [], 'adv.weight * RAND() DESC', $n
        );
    }

    /** @return list<array> every ad with its article, newest first */
    public static function all(): array
    {
        return DB::all(
            'SELECT adv.*, a.title, a.slug, a.status AS article_status, a.view_count, a.author_id, u.role AS author_role
               FROM ads adv JOIN articles a ON a.id = adv.article_id JOIN users u ON u.id = a.author_id ORDER BY adv.id DESC'
        );
    }

    public static function find(int $id): ?array
    {
        return DB::one('SELECT adv.*, a.title, a.slug, a.summary, a.body, a.lang, a.type_id, a.cover_path, a.status AS article_status, a.view_count, a.author_id, u.role AS author_role
                          FROM ads adv JOIN articles a ON a.id = adv.article_id JOIN users u ON u.id = a.author_id WHERE adv.id = ?', [$id]);
    }

    /** Is this ad featured right now (active, inside its dates, article published)? */
    public static function running(array $ad): bool
    {
        $today = date('Y-m-d');
        return $ad['status'] === 'active' && ($ad['article_status'] ?? '') === 'published'
            && ($ad['starts_on'] === null || $ad['starts_on'] <= $today) && ($ad['ends_on'] === null || $ad['ends_on'] >= $today);
    }

    /** The article was written by staff for this ad, so staff may edit its text. */
    public static function staffWritten(array $ad): bool { return in_array($ad['author_role'], ['moderator', 'tech_admin'], true); }

    /**
     * Check the ad fields of a form.
     * @return array{0: array<string,mixed>, 1: array<string,string>} clean values, errors by field (language keys)
     */
    public static function clean(array $in): array
    {
        $g = static fn(string $k): string => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
        $err = [];
        $name = mb_substr($g('sponsor_name'), 0, 120);
        if ($name === '') $err['sponsor_name'] = 'ads.err_sponsor';
        $url = mb_substr($g('sponsor_url'), 0, 255);
        if ($url !== '' && (preg_match('#^https?://#i', $url) !== 1 || filter_var($url, FILTER_VALIDATE_URL) === false)) $err['sponsor_url'] = 'ads.err_url';
        $date = static function (string $v): ?string {
            return (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) === 1 && strtotime($v) !== false) ? $v : null;
        };
        $from = $date($g('starts_on'));
        $to = $date($g('ends_on'));
        if ($from !== null && $to !== null && $to < $from) $err['ends_on'] = 'ads.err_dates';
        $pl = array_values(array_intersect(self::PLACEMENTS, is_array($in['placements'] ?? null) ? array_filter($in['placements'], 'is_string') : []));
        $st = in_array($g('status'), self::STATUSES, true) ? $g('status') : 'active';
        return [[
            'sponsor_name' => $name, 'sponsor_url' => $url === '' ? null : $url, 'paid_note' => ($p = mb_substr($g('paid_note'), 0, 190)) === '' ? null : $p,
            'starts_on' => $from, 'ends_on' => $to, 'weight' => max(1, min(5, (int) $g('weight') ?: 3)),
            'placements' => implode(',', $pl), 'status' => $st,
        ], $err];
    }

    public static function create(int $articleId, array $c, int $by): int
    {
        DB::exec(
            'INSERT INTO ads (article_id, sponsor_name, sponsor_url, paid_note, starts_on, ends_on, weight, placements, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$articleId, $c['sponsor_name'], $c['sponsor_url'], $c['paid_note'], $c['starts_on'], $c['ends_on'], $c['weight'], $c['placements'], $c['status'], $by]
        );
        return DB::lastId();
    }

    public static function update(int $id, array $c): void
    {
        DB::exec(
            'UPDATE ads SET sponsor_name = ?, sponsor_url = ?, paid_note = ?, starts_on = ?, ends_on = ?, weight = ?, placements = ?, status = ? WHERE id = ?',
            [$c['sponsor_name'], $c['sponsor_url'], $c['paid_note'], $c['starts_on'], $c['ends_on'], $c['weight'], $c['placements'], $c['status'], $id]
        );
    }

    public static function setStatus(int $id, string $status): void
    {
        if (in_array($status, self::STATUSES, true)) DB::exec('UPDATE ads SET status = ? WHERE id = ?', [$status, $id]);
    }

    /** Remove the ad status. The article stays (as an ordinary article) unless $withArticle. */
    public static function remove(int $id, bool $withArticle): void
    {
        $articleId = (int) DB::val('SELECT article_id FROM ads WHERE id = ?', [$id]);
        DB::exec('DELETE FROM ads WHERE id = ?', [$id]);
        if ($withArticle && $articleId > 0) Articles::delete($articleId);
    }
}
