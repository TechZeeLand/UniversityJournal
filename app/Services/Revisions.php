<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{DB, Settings};

/**
 * Edits of published articles. The author works on a private copy (a "revision"); what happens on Submit depends on the
 * setting published_edit_mode: off (no edits), review (a moderator approves first, the live text stays until then) or live.
 * Every replaced live text is kept as a numbered version, which a moderator can open and restore.
 */
final class Revisions
{
    public const OPEN = ['draft', 'pending', 'changes_requested', 'rejected'];
    public const MODES = ['off', 'review', 'live'];

    public static function mode(): string
    {
        $m = Settings::get('published_edit_mode', 'review');
        return in_array($m, self::MODES, true) ? $m : 'review';
    }

    public static function find(int $id): ?array
    {
        return DB::one('SELECT * FROM article_revisions WHERE id = ?', [$id]);
    }

    /** The author's unfinished edit of this article, if any. */
    public static function open(int $articleId): ?array
    {
        return DB::one("SELECT * FROM article_revisions WHERE article_id = ? AND status IN ('draft','pending','changes_requested','rejected') ORDER BY id DESC LIMIT 1", [$articleId]);
    }

    /** article id => revision status, for the writer's list. @return array<int,string> */
    public static function openByAuthor(int $authorId): array
    {
        $out = [];
        foreach (DB::all("SELECT article_id, status FROM article_revisions WHERE author_id = ? AND status IN ('draft','pending','changes_requested','rejected')", [$authorId]) as $r) {
            $out[(int) $r['article_id']] = (string) $r['status'];
        }
        return $out;
    }

    /** Start (or continue) an edit: a draft copy of the live article. */
    public static function begin(array $article): array
    {
        $open = self::open((int) $article['id']);
        if ($open !== null) return $open;
        DB::exec(
            "INSERT INTO article_revisions (article_id, author_id, status, type_id, department_id, lang, title, summary, doi, refs, body, cover_path, tags_csv)
             VALUES (?, ?, 'draft', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [(int) $article['id'], (int) $article['author_id'], $article['type_id'], $article['department_id'], $article['lang'], $article['title'],
             nn($article['summary']), nn($article['doi'] ?? null), nn($article['refs'] ?? null), $article['body'], $article['cover_path'], Tags::csvFor((int) $article['id'])]
        );
        return self::find(DB::lastId()) ?? [];
    }

    /** @param array{title:string,summary:string,body:string,lang:string,type_id:?int,department_id:?int,cover_path:?string,tags_csv:string} $d */
    public static function save(int $id, array $d): void
    {
        DB::exec(
            "UPDATE article_revisions SET type_id = ?, department_id = ?, lang = ?, title = ?, summary = ?, doi = ?, refs = ?, body = ?, cover_path = ?, tags_csv = ? WHERE id = ?",
            [$d['type_id'], $d['department_id'], $d['lang'], $d['title'], nn($d['summary']), nn($d['doi'] ?? null), nn($d['refs'] ?? null), $d['body'], $d['cover_path'], $d['tags_csv'], $id]
        );
    }

    /** Send to the moderators (review) or publish straight away (live). Returns 'pending' or 'applied'. */
    public static function submit(array $rev): string
    {
        $authorId = (int) DB::val('SELECT author_id FROM articles WHERE id = ?', [(int) $rev['article_id']]);
        if (self::mode() === 'live' || Articles::selfPublishes($authorId)) {
            self::apply($rev, null);
            return 'applied';
        }
        DB::exec("UPDATE article_revisions SET status = 'pending', submitted_at = NOW(), review_note = NULL WHERE id = ?", [(int) $rev['id']]);
        return 'pending';
    }

    /** Delete a cover picture that no edit, no saved version and no live article uses any more. */
    public static function cleanCover(?string $path, int $articleId): void
    {
        $c = (string) $path;
        if ($c === '') return;
        $live = (string) DB::val('SELECT cover_path FROM articles WHERE id = ?', [$articleId]);
        if ($c !== $live && (int) DB::val('SELECT COUNT(*) FROM article_revisions WHERE cover_path = ?', [$c]) === 0) ArticleImages::delete($c);
    }

    public static function withdraw(int $id): void
    {
        DB::exec("UPDATE article_revisions SET status = 'draft' WHERE id = ? AND status = 'pending'", [$id]);
    }

    /** Throw the edit away (the live article is untouched); a cover picture only this edit uses is deleted. */
    public static function discard(array $rev): void
    {
        $live = (string) DB::val('SELECT cover_path FROM articles WHERE id = ?', [(int) $rev['article_id']]);
        $c = (string) ($rev['cover_path'] ?? '');
        DB::exec('DELETE FROM article_revisions WHERE id = ?', [(int) $rev['id']]);
        if ($c !== '' && $c !== $live && (int) DB::val('SELECT COUNT(*) FROM article_revisions WHERE cover_path = ?', [$c]) === 0) ArticleImages::delete($c);
    }

    /** A moderator decides on a pending edit. $action: approve | changes | reject. */
    public static function decide(array $rev, string $action, int $by, string $note = ''): bool
    {
        if (($rev['status'] ?? '') !== 'pending') return false;
        $note = mb_substr(trim($note), 0, 1500);
        if ($action === 'approve') { self::apply($rev, $by); return true; }
        $st = $action === 'changes' ? 'changes_requested' : ($action === 'reject' ? 'rejected' : null);
        if ($st === null) return false;
        return DB::exec("UPDATE article_revisions SET status = ?, review_note = ?, reviewed_by = ?, decided_at = NOW() WHERE id = ? AND status = 'pending'", [$st, nn($note), $by, (int) $rev['id']]) > 0;
    }

    /**
     * Make a revision the live text. The text it replaces is first saved as the next numbered version.
     * Used for approvals, for "live" mode, and for restoring an older version (then $rev is a history row).
     */
    public static function apply(array $rev, ?int $by): void
    {
        $pdo = DB::pdo();
        $pdo->beginTransaction();
        try {
            $aid = (int) $rev['article_id'];
            $cur = DB::one('SELECT * FROM articles WHERE id = ? FOR UPDATE', [$aid]);
            if ($cur === null) { $pdo->rollBack(); return; }
            $next = 1 + (int) DB::val("SELECT COALESCE(MAX(version_no), 0) FROM article_revisions WHERE article_id = ? AND status = 'history'", [$aid]);
            DB::exec(
                "INSERT INTO article_revisions (article_id, author_id, status, version_no, type_id, department_id, lang, title, summary, doi, refs, body, cover_path, tags_csv, reviewed_by, decided_at)
                 VALUES (?, ?, 'history', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
                [$aid, (int) $cur['author_id'], $next, $cur['type_id'], $cur['department_id'], $cur['lang'], $cur['title'], $cur['summary'], $cur['doi'], $cur['refs'], $cur['body'], $cur['cover_path'], Tags::csvFor($aid), $by]
            );
            DB::exec(
                'UPDATE articles SET type_id = ?, department_id = ?, lang = ?, title = ?, slug = ?, summary = ?, doi = ?, refs = ?, body = ?, cover_path = ?, reading_minutes = ?, edited_at = NOW() WHERE id = ?',
                [$rev['type_id'], $rev['department_id'], $rev['lang'], $rev['title'], Articles::slugify((string) $rev['title']), nn($rev['summary']), nn($rev['doi'] ?? null), nn($rev['refs'] ?? null), $rev['body'],
                 $rev['cover_path'], Articles::readingMinutes((string) $rev['body']), $aid]
            );
            Tags::set($aid, (string) $rev['tags_csv']);
            if (($rev['status'] ?? '') !== 'history') {
                DB::exec("UPDATE article_revisions SET status = 'applied', reviewed_by = ?, decided_at = NOW() WHERE id = ?", [$by, (int) $rev['id']]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    // ---- lists for the moderators ----------------------------------------------------------------

    public static function pendingCount(): int
    {
        return (int) DB::val("SELECT COUNT(*) FROM article_revisions WHERE status = 'pending'");
    }

    public static function queue(): array
    {
        return DB::all(
            "SELECT r.id, r.article_id, r.title, r.submitted_at, a.title AS live_title, a.lang, u.role, u.uid, p.full_name, p.full_name_bn
               FROM article_revisions r JOIN articles a ON a.id = r.article_id JOIN users u ON u.id = r.author_id LEFT JOIN user_profiles p ON p.user_id = u.id
              WHERE r.status = 'pending' ORDER BY r.submitted_at ASC, r.id ASC LIMIT 200"
        );
    }

    public static function history(int $articleId): array
    {
        return DB::all("SELECT id, version_no, title, decided_at, reviewed_by FROM article_revisions WHERE article_id = ? AND status = 'history' ORDER BY version_no DESC", [$articleId]);
    }

    // ---- comparing two texts ----------------------------------------------------------------------

    /**
     * Line-by-line comparison. Returns rows [type, text] with type '=' (same), '-' (removed), '+' (added).
     * Very long texts are not compared (returns null) because the comparison needs memory in proportion to both lengths.
     * @return list<array{0:string,1:string}>|null
     */
    public static function diff(string $old, string $new): ?array
    {
        $a = explode("\n", rtrim($old)); $b = explode("\n", rtrim($new));
        $n = count($a); $m = count($b);
        if ($n * $m > 1500000) return null;
        // trim equal start and end so the table stays small
        $pre = 0; while ($pre < $n && $pre < $m && $a[$pre] === $b[$pre]) $pre++;
        $suf = 0; while ($suf < $n - $pre && $suf < $m - $pre && $a[$n - 1 - $suf] === $b[$m - 1 - $suf]) $suf++;
        $x = array_slice($a, $pre, $n - $pre - $suf); $y = array_slice($b, $pre, $m - $pre - $suf);
        $n2 = count($x); $m2 = count($y);
        $L = array_fill(0, $n2 + 1, array_fill(0, $m2 + 1, 0));
        for ($i = $n2 - 1; $i >= 0; $i--) for ($j = $m2 - 1; $j >= 0; $j--) {
            $L[$i][$j] = $x[$i] === $y[$j] ? $L[$i + 1][$j + 1] + 1 : max($L[$i + 1][$j], $L[$i][$j + 1]);
        }
        $out = [];
        for ($i = 0; $i < $pre; $i++) $out[] = ['=', $a[$i]];
        $i = $j = 0;
        while ($i < $n2 && $j < $m2) {
            if ($x[$i] === $y[$j]) { $out[] = ['=', $x[$i]]; $i++; $j++; }
            elseif ($L[$i + 1][$j] >= $L[$i][$j + 1]) { $out[] = ['-', $x[$i]]; $i++; }
            else { $out[] = ['+', $y[$j]]; $j++; }
        }
        while ($i < $n2) { $out[] = ['-', $x[$i++]]; }
        while ($j < $m2) { $out[] = ['+', $y[$j++]]; }
        for ($k = $n - $suf; $k < $n; $k++) $out[] = ['=', $a[$k]];
        return $out;
    }
}
