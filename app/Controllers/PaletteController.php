<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\DB;
use App\Services\{Articles, Palette, PublicUrl, Tags};

/** Search-as-you-type for the command palette: public articles, authors with a public page, and tags. */
final class PaletteController
{
    private static function json(array $data): never
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function search(): void
    {
        $empty = ['ok' => true, 'articles' => [], 'authors' => [], 'tags' => []];
        if (!Palette::enabled()) self::json($empty);
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
        $min = max(1, min(5, (int) setting('palette_min_chars', '2')));
        if (mb_strlen(ltrim($q, '# ')) < $min) self::json($empty);
        $n = max(3, min(10, (int) setting('palette_results', '5')));
        self::json(self::collect($q, $n));
    }

    /** Live results under the search boxes of the home and Explore pages (own switch, same public-only rules). */
    public static function live(): void
    {
        $empty = ['ok' => true, 'articles' => [], 'authors' => [], 'tags' => []];
        if (!Palette::liveEnabled()) self::json($empty);
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
        $min = max(1, min(5, (int) setting('live_min_chars', '2')));
        if (mb_strlen(ltrim($q, '# ')) < $min) self::json($empty);
        $n = max(3, min(10, (int) setting('live_results', '6')));
        self::json(self::collect($q, $n));
    }

    /** @return array{ok:bool,articles:list<array>,authors:list<array>,tags:list<array>} */
    private static function collect(string $q, int $n): array
    {
        $out = ['ok' => true, 'articles' => [], 'authors' => [], 'tags' => []];

        // articles (public ones only, the same rules as Explore)
        $found = Articles::search(['q' => $q, 'sort' => 'newest'], 1, $n);
        foreach ($found['rows'] as $a) {
            $out['articles'][] = ['title' => (string) $a['title'], 'url' => Articles::url($a), 'meta' => byline_name($a)];
        }

        // authors with a public page (not for a #tag search)
        if ($q !== '' && $q[0] !== '#') {
            $scopes = [];
            foreach (['student' => 'students', 'teacher' => 'teachers'] as $kind) {
                if (PublicUrl::enabled($kind)) $scopes[] = PublicUrl::scope($kind);
            }
            if ($scopes) {
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $rows = DB::all(
                    "SELECT u.id, u.uid, u.public_id, u.public_no, u.public_slug, u.public_kind, u.role, u.status, p.full_name, p.full_name_bn, p.academic_session, p.designation
                       FROM users u JOIN user_profiles p ON p.user_id = u.id
                      WHERE u.status = 'active' AND p.profile_complete = 1 AND p.is_public = 1 AND (" . implode(' OR ', $scopes) . ')
                        AND (p.full_name LIKE ? OR p.full_name_bn LIKE ?)
                      ORDER BY COALESCE(NULLIF(p.full_name, \'\'), p.full_name_bn), u.id LIMIT ' . $n,
                    [$like, $like]
                );
                foreach ($rows as $r) {
                    $path = PublicUrl::path($r);
                    if ($path === null) continue;
                    $out['authors'][] = ['title' => display_name($r), 'url' => $path, 'meta' => (string) ($r['designation'] ?: $r['academic_session'] ?? '')];
                }
            }
        }

        // tags
        $tq = ltrim($q, '# ');
        if ($tq !== '' && Tags::enabled()) {
            $like = '%' . addcslashes($tq, '%_\\') . '%';
            $rows = DB::all(
                "SELECT g.slug, g.name, COUNT(*) AS n FROM tags g JOIN article_tags x ON x.tag_id = g.id JOIN articles a ON a.id = x.article_id
                  WHERE a.status = 'published' AND a.privacy = 'public' AND (g.name LIKE ? OR g.slug LIKE ?)
                  GROUP BY g.id, g.slug, g.name ORDER BY n DESC, g.name LIMIT " . min($n, 6),
                [$like, $like]
            );
            foreach ($rows as $r) {
                $out['tags'][] = ['title' => '#' . $r['name'], 'url' => '/explore?tag=' . rawurlencode((string) $r['slug']), 'meta' => (string) $r['n']];
            }
        }
        return $out;
    }
}
