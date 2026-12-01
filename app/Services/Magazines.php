<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{DB, Markdown};

/** Print magazines: an issue is a cover, a contents page, an editorial and ordered pages (articles, ads, text pages, picture pages). Never public: made to be printed. */
final class Magazines
{
    public const PAPERS = ['a4', 'a5', 'letter'];
    public const STATUSES = ['draft', 'ready', 'printed'];
    public const ARTICLE_LAYOUTS = ['full', 'two_col', 'feature', 'flow'];
    public const TEXT_LAYOUTS = ['text', 'two', 'flow'];
    public const IMAGE_LAYOUTS = ['photo', 'fullbleed'];

    public static function layouts(string $kind): array
    {
        return match ($kind) { 'text' => self::TEXT_LAYOUTS, 'image' => self::IMAGE_LAYOUTS, default => self::ARTICLE_LAYOUTS };
    }

    // ---- issues ----------------------------------------------------------------------------------

    public static function issues(): array
    {
        return DB::all('SELECT i.*, (SELECT COUNT(*) FROM magazine_items m WHERE m.issue_id = i.id) AS item_n FROM magazine_issues i ORDER BY i.updated_at DESC, i.id DESC');
    }

    public static function find(int $id): ?array { return DB::one('SELECT * FROM magazine_issues WHERE id = ?', [$id]); }

    /** @return array{0: array<string,mixed>, 1: array<string,string>} clean values and errors (language keys) */
    public static function clean(array $in): array
    {
        $g = static fn(string $k): string => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
        $err = [];
        $title = mb_substr($g('title'), 0, 160);
        if ($title === '') $err['title'] = 'mag.err_title';
        $date = (preg_match('/^\d{4}-\d{2}-\d{2}$/', $g('issue_date')) === 1 && strtotime($g('issue_date')) !== false) ? $g('issue_date') : null;
        return [[
            'title' => $title, 'subtitle' => nn(mb_substr($g('subtitle'), 0, 190)), 'issue_label' => nn(mb_substr($g('issue_label'), 0, 60)), 'issue_date' => $date,
            'lang' => in_array($g('lang'), Articles::LANGS, true) ? $g('lang') : 'en',
            'editorial_title' => nn(mb_substr($g('editorial_title'), 0, 160)), 'editorial_body' => nn(mb_substr(trim((string) ($in['editorial_body'] ?? '')), 0, 100000)),
            'back_cover_text' => nn(mb_substr(trim((string) ($in['back_cover_text'] ?? '')), 0, 2000)),
            'page_size' => in_array($g('page_size'), self::PAPERS, true) ? $g('page_size') : 'a4',
            'show_toc' => ($g('show_toc') === '1') ? 1 : 0,
            'status' => in_array($g('status'), self::STATUSES, true) ? $g('status') : 'draft',
        ], $err];
    }

    public static function create(array $c, int $by): int
    {
        DB::exec(
            'INSERT INTO magazine_issues (title, subtitle, issue_label, issue_date, lang, editorial_title, editorial_body, back_cover_text, page_size, show_toc, status, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
            [$c['title'], $c['subtitle'], $c['issue_label'], $c['issue_date'], $c['lang'], $c['editorial_title'], $c['editorial_body'], $c['back_cover_text'], $c['page_size'], $c['show_toc'], $c['status'], $by]
        );
        return DB::lastId();
    }

    public static function update(int $id, array $c, ?string $cover): void
    {
        DB::exec(
            'UPDATE magazine_issues SET title=?, subtitle=?, issue_label=?, issue_date=?, lang=?, editorial_title=?, editorial_body=?, back_cover_text=?, page_size=?, show_toc=?, status=?, cover_path=? WHERE id=?',
            [$c['title'], $c['subtitle'], $c['issue_label'], $c['issue_date'], $c['lang'], $c['editorial_title'], $c['editorial_body'], $c['back_cover_text'], $c['page_size'], $c['show_toc'], $c['status'], $cover, $id]
        );
    }

    public static function delete(int $id): void
    {
        $issue = self::find($id);
        foreach (self::items($id) as $it) ArticleImages::delete($it['image_path']);
        ArticleImages::delete($issue['cover_path'] ?? null);
        DB::exec('DELETE FROM magazine_issues WHERE id = ?', [$id]);
    }

    // ---- pages ---------------------------------------------------------------------------------------

    public static function items(int $issueId): array
    {
        return DB::all(
            "SELECT m.*, a.title AS a_title, a.status AS a_status, adv.id AS ad_id
               FROM magazine_items m LEFT JOIN articles a ON a.id = m.article_id LEFT JOIN ads adv ON adv.article_id = a.id
              WHERE m.issue_id = ? ORDER BY m.sort_order, m.id",
            [$issueId]
        );
    }

    public static function item(int $issueId, int $itemId): ?array
    {
        return DB::one('SELECT * FROM magazine_items WHERE id = ? AND issue_id = ?', [$itemId, $issueId]);
    }

    public static function addItem(int $issueId, string $kind, array $f): int
    {
        $next = (int) DB::val('SELECT COALESCE(MAX(sort_order), 0) FROM magazine_items WHERE issue_id = ?', [$issueId]) + 10;
        $layout = in_array($f['layout'] ?? '', self::layouts($kind), true) ? $f['layout'] : self::layouts($kind)[0];
        DB::exec(
            'INSERT INTO magazine_items (issue_id, sort_order, kind, layout, article_id, title, body, image_path, caption, show_qr) VALUES (?,?,?,?,?,?,?,?,?,?)',
            [$issueId, $next, $kind, $layout, $f['article_id'] ?? null, $f['title'] ?? null, $f['body'] ?? null, $f['image_path'] ?? null, $f['caption'] ?? null, !empty($f['show_qr']) ? 1 : 0]
        );
        DB::exec('UPDATE magazine_issues SET updated_at = NOW() WHERE id = ?', [$issueId]);
        return DB::lastId();
    }

    public static function updateItem(array $item, array $f): void
    {
        $layout = in_array($f['layout'] ?? '', self::layouts($item['kind']), true) ? $f['layout'] : $item['layout'];
        DB::exec(
            'UPDATE magazine_items SET layout = ?, title = ?, body = ?, caption = ?, show_qr = ? WHERE id = ?',
            [$layout, $item['kind'] === 'article' ? $item['title'] : ($f['title'] ?? $item['title']), $item['kind'] === 'text' ? ($f['body'] ?? $item['body']) : $item['body'],
             $item['kind'] === 'image' ? ($f['caption'] ?? $item['caption']) : $item['caption'], !empty($f['show_qr']) ? 1 : 0, (int) $item['id']]
        );
        DB::exec('UPDATE magazine_issues SET updated_at = NOW() WHERE id = ?', [(int) $item['issue_id']]);
    }

    public static function deleteItem(array $item): void
    {
        ArticleImages::delete($item['image_path']);
        DB::exec('DELETE FROM magazine_items WHERE id = ?', [(int) $item['id']]);
        DB::exec('UPDATE magazine_issues SET updated_at = NOW() WHERE id = ?', [(int) $item['issue_id']]);
    }

    /** Swap with the neighbour and renumber 10, 20, 30... $dir -1 up, 1 down. */
    public static function moveItem(array $item, int $dir): void
    {
        $ids = array_map(static fn($r) => (int) $r['id'], DB::all('SELECT id FROM magazine_items WHERE issue_id = ? ORDER BY sort_order, id', [(int) $item['issue_id']]));
        $i = array_search((int) $item['id'], $ids, true);
        if ($i === false) return;
        $j = $i + ($dir < 0 ? -1 : 1);
        if ($j < 0 || $j >= count($ids)) return;
        [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        foreach ($ids as $n => $id) DB::exec('UPDATE magazine_items SET sort_order = ? WHERE id = ?', [($n + 1) * 10, $id]);
    }

    /** Published articles (and ads) to pick from. */
    public static function candidates(string $q, bool $adsOnly): array
    {
        $where = "a.status = 'published' AND u.status = 'active' AND a.privacy <> 'private'";
        $params = [];
        $q = trim($q);
        if ($q !== '') {
            $where .= ' AND (a.title LIKE ? OR a.id = ? OR adv.sponsor_name LIKE ?)';
            $like = '%' . addcslashes(mb_substr($q, 0, 80), '%_\\') . '%';
            array_push($params, $like, ctype_digit($q) ? (int) $q : 0, $like);
        }
        if ($adsOnly) $where .= ' AND adv.id IS NOT NULL';
        return Articles::rows($where, $params, 'a.published_at DESC, a.id DESC', 30);
    }

    // ---- the PDF document ----------------------------------------------------------------------------

    private static function pageHeightMm(string $paper): string { return match ($paper) { 'letter' => '279.4', 'a5' => '210', default => '297' }; }

    /** The whole issue as one self-contained HTML document for the PDF maker. */
    public static function html(array $issue): string
    {
        $items = self::items((int) $issue['id']);
        $paper = (string) $issue['page_size'];
        $h = self::pageHeightMm($paper);
        $toc = [];
        $parts = [];

        // cover
        $cover = !empty($issue['cover_path']) ? '<img class="cv" src="/uploads/' . e($issue['cover_path']) . '" alt="">' : '';
        $date = $issue['issue_date'] ? fmt_date($issue['issue_date']) : '';
        $parts[] = '<section class="mag-cover">' . $cover . '<div class="shade"></div><div class="txt"><div class="brand">' . e(site_name())
            . (university_name() !== '' ? ' · ' . e(university_name()) : '') . '</div><div><h1>' . e($issue['title']) . '</h1>'
            . ($issue['subtitle'] ? '<p class="sub">' . e($issue['subtitle']) . '</p>' : '')
            . '<div class="issue">' . e(trim(($issue['issue_label'] ?? '') . ($issue['issue_label'] && $date ? ' · ' : '') . $date)) . '</div></div></div></section>';

        // editorial
        $editorial = '';
        if (trim((string) $issue['editorial_body']) !== '') {
            $editorial = '<section class="mag-text" id="editorial"><h1>' . e($issue['editorial_title'] ?: t('mag.editorial')) . '</h1><div class="pa-body">'
                . Markdown::render((string) $issue['editorial_body']) . '</div></section>';
            $toc[] = ['editorial', (string) ($issue['editorial_title'] ?: t('mag.editorial')), t('mag.k_text')];
        }

        $body = [];
        foreach ($items as $it) {
            $anchor = 'it-' . (int) $it['id'];
            if ($it['kind'] === 'article') {
                $a = Articles::find((int) $it['article_id']);
                if ($a === null || $a['status'] !== 'published' || $a['author_status'] !== 'active') continue;
                $body[] = PdfDoc::articleSection($a, ['layout' => $it['layout'], 'qr' => (int) $it['show_qr'] === 1, 'id' => $anchor, 'refs' => setting('cite_refs_in_magazine', '0') === '1']);
                $toc[] = [$anchor, (string) $a['title'], is_ad($a) ? t('ads.badge') : (Articles::typeName($a) ?: t('art.article'))];
            } elseif ($it['kind'] === 'text') {
                $cls = $it['layout'] === 'two' ? ' two' : ($it['layout'] === 'flow' ? ' flow' : '');
                $body[] = '<section class="mag-text' . $cls . '" id="' . $anchor . '">' . ($it['title'] ? '<h1>' . e($it['title']) . '</h1>' : '')
                    . '<div class="pa-body">' . Markdown::render((string) $it['body']) . '</div></section>';
                if ($it['title']) $toc[] = [$anchor, (string) $it['title'], t('mag.k_text')];
            } else {
                if (empty($it['image_path'])) continue;
                $body[] = '<figure class="mag-photo' . ($it['layout'] === 'fullbleed' ? ' fullbleed' : '') . '" id="' . $anchor . '"><img src="/uploads/' . e($it['image_path']) . '" alt="">'
                    . ($it['caption'] ? '<figcaption>' . e($it['caption']) . '</figcaption>' : '') . '</figure>';
                if ($it['caption']) $toc[] = [$anchor, (string) $it['caption'], t('mag.k_image')];
            }
        }

        $tocHtml = '';
        if ((int) $issue['show_toc'] === 1 && $toc) {
            $tocHtml = '<section class="toc"><h1>' . e(t('mag.contents')) . '</h1><ol>';
            foreach ($toc as [$id, $title, $kind]) $tocHtml .= '<li><a href="#' . e($id) . '">' . e($title) . '<span class="kind">' . e($kind) . '</span></a></li>';
            $tocHtml .= '</ol></section>';
        }

        $back = '<section class="mag-back"><p>' . nl2br(e((string) ($issue['back_cover_text'] ?? ''))) . '</p><div class="brand">' . e(site_name()) . '</div></section>';
        $css = '.mag-cover,.mag-back{height:' . $h . 'mm}';
        $doc = PdfDoc::wrap(
            (string) $issue['title'],
            implode('', $parts) . $tocHtml . $editorial . implode('', $body) . $back,
            ['lang' => (string) $issue['lang'], 'paper' => $paper, 'footer' => trim($issue['title'] . ' ' . ($issue['issue_label'] ?? '')), 'class' => 'doc-magazine']
        );
        return str_replace('</style>', $css . '</style>', $doc);
    }
}
