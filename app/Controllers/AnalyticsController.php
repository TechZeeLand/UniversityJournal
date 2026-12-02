<?php
namespace App\Controllers;

use App\Core\{Auth, View};
use App\Services\{Analytics, Articles};

/** Phase 2D: statistics for writers (their own articles) and for moderators (the whole site), with CSV downloads. */
final class AnalyticsController
{
    private const SORTS = ['views', 'total', 'likes', 'comments', 'bookmarks', 'newest'];

    private static function writer(): array
    {
        $u = Auth::need();
        if (!Articles::canWrite($u) || !Analytics::authorsMay()) abort(404);
        return $u;
    }

    private static function moderator(): array
    {
        $u = Auth::needRole('moderator', 'tech_admin');
        if (!Analytics::enabled()) abort(404);
        return $u;
    }

    private static function sort(): string
    {
        $s = (string) ($_GET['sort'] ?? 'views');
        return in_array($s, self::SORTS, true) ? $s : 'views';
    }

    private static function name(array $r): string { return display_name($r); }

    // ---- writer ----------------------------------------------------------------------------------

    public static function mine(): void
    {
        $u = self::writer();
        [$rk, $days] = Analytics::range((string) ($_GET['range'] ?? ''));
        Analytics::backfill();
        $ids = Analytics::authorArticleIds((int) $u['id']);
        $sort = self::sort();
        View::render('writer/stats', [
            'title' => t('analytics.mine'), 'rk' => $rk, 'days' => $days, 'sort' => $sort,
            'totals' => Analytics::totals($ids), 'inRange' => Analytics::viewsIn($ids, $days),
            'series' => Analytics::series($ids, $days), 'rows' => Analytics::articles($ids, $days, $sort),
            'since' => Analytics::trackingSince(), 'estimated' => Analytics::hasEstimates($days), 'base' => '/write/stats',
        ]);
    }

    public static function mineCsv(): void
    {
        $u = self::writer();
        [, $days] = Analytics::range((string) ($_GET['range'] ?? ''));
        Analytics::backfill();
        $ids = Analytics::authorArticleIds((int) $u['id']);
        self::export($ids, $days, 'my-statistics');
    }

    // ---- moderators -------------------------------------------------------------------------------

    public static function site(): void
    {
        $actor = self::moderator();
        [$rk, $days] = Analytics::range((string) ($_GET['range'] ?? ''));
        Analytics::backfill();
        $sort = self::sort();
        View::render('portal/analytics', [
            'title' => t('analytics.title'), 'actor' => $actor, 'rk' => $rk, 'days' => $days, 'sort' => $sort,
            'totals' => Analytics::totals(null), 'inRange' => Analytics::viewsIn(null, $days),
            'series' => Analytics::series(null, $days), 'rows' => Analytics::articles(null, $days, $sort, Analytics::topN()),
            'authors' => Analytics::topAuthors($days, Analytics::topN()), 'site' => Analytics::site($days), 'review' => Analytics::avgReviewDays($days),
            'months' => Analytics::publishedPerMonth(), 'types' => Analytics::byType(), 'depts' => Analytics::byDept(),
            'since' => Analytics::trackingSince(), 'estimated' => Analytics::hasEstimates($days), 'base' => '/moderator/analytics',
        ]);
    }

    public static function siteCsv(): void
    {
        self::moderator();
        [, $days] = Analytics::range((string) ($_GET['range'] ?? ''));
        Analytics::backfill();
        self::export(null, $days, 'site-statistics');
    }

    /** ?what=articles (one row per article) or ?what=daily (one row per day). */
    private static function export(?array $ids, int $days, string $file): never
    {
        if (($_GET['what'] ?? '') === 'daily') {
            $s = Analytics::series($ids, $days);
            $rows = [];
            foreach ($s['days'] as $i => $d) $rows[] = [$d, $s['views'][$i], $s['likes'][$i], $s['comments'][$i], $s['bookmarks'][$i]];
            Analytics::csv($file . '-daily-' . $days . 'd.csv', ['date', 'views', 'likes', 'comments', 'bookmarks'], $rows);
        }
        $rows = [];
        foreach (Analytics::articles($ids, $days, 'views', 1000) as $r) {
            $rows[] = [(int) $r['id'], (string) $r['title'], self::name($r), (string) $r['published_at'], (int) $r['rv'], (int) $r['view_count'],
                       (int) $r['like_count'], (int) $r['dislike_count'], (int) $r['comment_count'], (int) $r['bm'], (int) $r['share_count'], (string) $r['privacy'], abs_url(Articles::url($r))];
        }
        Analytics::csv($file . '-articles-' . $days . 'd.csv',
            ['id', 'title', 'author', 'published', 'views_in_range', 'views_total', 'likes', 'dislikes', 'comments', 'bookmarks', 'shares', 'privacy', 'link'], $rows);
    }
}
