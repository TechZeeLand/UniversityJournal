<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{DB, I18n, Settings};

/**
 * Co-authors. The writer picks other authors; each must confirm before the article goes to the moderators.
 * Table article_collaborators: status invited | accepted | declined.
 * The article's flag collab_wait means "the writer pressed Submit and is waiting for the last confirmation".
 */
final class Collab
{
    public static function enabled(): bool { return Settings::get('collab_enabled', '1') === '1'; }
    public static function max(): int { return max(1, min(20, (int) Settings::get('collab_max', '5'))); }

    /** Is this person invited to, or co-author of, the article? */
    public static function isMember(int $articleId, int $userId): bool
    {
        return DB::val("SELECT 1 FROM article_collaborators WHERE article_id = ? AND user_id = ? AND status IN ('invited','accepted')", [$articleId, $userId]) !== null;
    }

    /** All co-author rows with the data needed to show a name and a link. @return list<array> */
    public static function forArticle(int $articleId, bool $onlyAccepted = false): array
    {
        return DB::all(
            'SELECT c.user_id, c.status, c.invited_at, c.responded_at, u.uid, u.role, u.status AS user_status, u.public_id, u.public_no, u.public_slug, u.public_kind,
                    p.full_name, p.full_name_bn, p.photo_path, p.designation, p.profile_complete, p.is_public
               FROM article_collaborators c JOIN users u ON u.id = c.user_id LEFT JOIN user_profiles p ON p.user_id = u.id
              WHERE c.article_id = ?' . ($onlyAccepted ? " AND c.status = 'accepted'" : '') . ' ORDER BY c.invited_at, c.user_id',
            [$articleId]
        );
    }

    /** Public address of a co-author, or null when their page is hidden. */
    public static function path(array $c): ?string
    {
        $u = $c;
        $u['status'] = $c['user_status'] ?? 'active';
        return PublicUrl::visible($u) ? PublicUrl::path($u) : null;
    }

    /** @return array{accepted:int, invited:int, declined:int} */
    public static function counts(int $articleId): array
    {
        $out = ['accepted' => 0, 'invited' => 0, 'declined' => 0];
        foreach (DB::all('SELECT status, COUNT(*) AS n FROM article_collaborators WHERE article_id = ? GROUP BY status', [$articleId]) as $r) $out[(string) $r['status']] = (int) $r['n'];
        return $out;
    }

    /** People who may be invited: active students, teachers and moderators (not the writer), by name or university ID. @return list<array> */
    public static function search(string $q, int $exceptUserId, int $limit = 12): array
    {
        $q = trim($q);
        if (mb_strlen($q) < 2) return [];
        $like = '%' . addcslashes(mb_substr($q, 0, 60), '%_\\') . '%';
        return DB::all(
            "SELECT u.id, u.uid, u.role, p.full_name, p.full_name_bn, p.photo_path, p.designation, p.academic_session, d.name_en AS dept_en
               FROM users u LEFT JOIN user_profiles p ON p.user_id = u.id LEFT JOIN departments d ON d.id = p.department_id
              WHERE u.status = 'active' AND u.role IN ('student','teacher','moderator') AND u.id <> ?
                AND (p.full_name LIKE ? OR p.full_name_bn LIKE ? OR u.uid LIKE ?)
              ORDER BY COALESCE(NULLIF(p.full_name, ''), p.full_name_bn), u.id LIMIT " . max(1, min(30, $limit)),
            [$exceptUserId, $like, $like, $like]
        );
    }

    /** People currently invited to an article, for the editor's chips. @return list<array{id:int,name:string,sub:string}> */
    public static function chips(int $articleId): array
    {
        $out = [];
        foreach (self::forArticle($articleId) as $c) {
            $out[] = ['id' => (int) $c['user_id'], 'name' => display_name($c), 'sub' => (string) $c['uid'], 'status' => (string) $c['status']];
        }
        return $out;
    }

    /**
     * Set the list of invited co-authors to exactly $ids. New people are invited (and told); people taken off are removed;
     * people who already answered keep their answer. Returns the ids newly invited.
     * @param list<int> $ids
     * @return list<int>
     */
    public static function sync(array $article, array $ids): array
    {
        $aid = (int) $article['id'];
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $i) => $i > 0 && $i !== (int) $article['author_id'])));
        $ids = array_slice($ids, 0, self::max());
        if ($ids) {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $ok = DB::all("SELECT id FROM users WHERE status = 'active' AND role IN ('student','teacher','moderator') AND id IN ($in)", $ids);
            $ids = array_map(static fn(array $r) => (int) $r['id'], $ok);
        }
        $have = [];
        foreach (DB::all('SELECT user_id, status FROM article_collaborators WHERE article_id = ?', [$aid]) as $r) $have[(int) $r['user_id']] = (string) $r['status'];
        foreach ($have as $uid => $st) {
            if (!in_array($uid, $ids, true)) DB::exec('DELETE FROM article_collaborators WHERE article_id = ? AND user_id = ?', [$aid, $uid]);
        }
        $new = [];
        foreach ($ids as $uid) {
            if (!isset($have[$uid])) {
                DB::exec("INSERT INTO article_collaborators (article_id, user_id, status) VALUES (?, ?, 'invited')", [$aid, $uid]);
                $new[] = $uid;
            }
        }
        return $new;
    }

    /** Remove every co-author (the writer switched the option off). */
    public static function clear(int $articleId): void
    {
        DB::exec('DELETE FROM article_collaborators WHERE article_id = ?', [$articleId]);
        DB::exec('UPDATE articles SET collab_wait = 0 WHERE id = ?', [$articleId]);
    }

    /** Invitations for one person that still wait for an answer (article not deleted; writer's article still in the making). @return list<array> */
    public static function invitationsFor(int $userId): array
    {
        return DB::all(
            "SELECT c.article_id, c.invited_at, a.title, a.status, a.course_code, a.for_submission, a.author_id,
                    u.uid, p.full_name, p.full_name_bn, p.photo_path
               FROM article_collaborators c JOIN articles a ON a.id = c.article_id JOIN users u ON u.id = a.author_id LEFT JOIN user_profiles p ON p.user_id = u.id
              WHERE c.user_id = ? AND c.status = 'invited' AND a.status IN ('draft','changes_requested','rejected','archived') ORDER BY c.invited_at DESC",
            [$userId]
        );
    }

    public static function pendingCount(int $userId): int
    {
        return (int) DB::val(
            "SELECT COUNT(*) FROM article_collaborators c JOIN articles a ON a.id = c.article_id
              WHERE c.user_id = ? AND c.status = 'invited' AND a.status IN ('draft','changes_requested','rejected','archived')",
            [$userId]
        );
    }

    /** Articles the person answered yes to. @return list<array> */
    public static function acceptedFor(int $userId): array
    {
        return DB::all(
            "SELECT c.article_id, c.responded_at, a.id, a.title, a.slug, a.status, a.privacy, a.author_id, u.uid, p.full_name, p.full_name_bn
               FROM article_collaborators c JOIN articles a ON a.id = c.article_id JOIN users u ON u.id = a.author_id LEFT JOIN user_profiles p ON p.user_id = u.id
              WHERE c.user_id = ? AND c.status = 'accepted' ORDER BY c.responded_at DESC LIMIT 100",
            [$userId]
        );
    }

    /**
     * A co-author answers. Returns 'accepted' | 'declined' | 'sent' (this was the last confirmation and the writer was waiting:
     * the article went on to the moderators) | null (no such open invitation).
     */
    public static function respond(int $articleId, int $userId, bool $accept): ?string
    {
        $changed = DB::exec(
            "UPDATE article_collaborators SET status = ?, responded_at = NOW() WHERE article_id = ? AND user_id = ? AND status = 'invited'",
            [$accept ? 'accepted' : 'declined', $articleId, $userId]
        );
        if ($changed < 1) return null;
        $a = Articles::find($articleId);
        if ($a === null) return null;
        if (!$accept) {
            if ((int) $a['collab_wait'] === 1) DB::exec('UPDATE articles SET collab_wait = 0 WHERE id = ?', [$articleId]);   // the writer decides what to do
            Notify::collabAnswered($a, $userId, false);
            return 'declined';
        }
        Notify::collabAnswered($a, $userId, true);
        if ((int) $a['collab_wait'] === 1 && in_array($a['status'], Articles::EDITABLE, true) && self::counts($articleId)['invited'] === 0 && self::counts($articleId)['declined'] === 0) {
            $st = Articles::submit($articleId);
            \App\Core\Audit::log('article.submit', (string) $articleId, $st . ' (after co-author confirmation)', (int) $a['author_id']);
            if ($st === 'submitted') { $full = Articles::find($articleId); if ($full !== null) Notify::articleSubmitted($full); }
            Notify::collabSent($a, $st);
            return 'sent';
        }
        return 'accepted';
    }

    /** "Name, Name and Name" for a byline (accepted co-authors only; the writer is not included). */
    public static function names(int $articleId): array
    {
        return array_map(static fn(array $c) => ['name' => display_name($c), 'path' => self::path($c), 'row' => $c], self::forArticle($articleId, true));
    }
}
