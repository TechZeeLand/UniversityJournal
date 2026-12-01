<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Auth, DB, I18n, Settings};

/** Community discussions: topic threads in categories, with replies. Moderators can pin, lock, hide and move threads. */
final class Forum
{
    public const REASONS = ['spam', 'abuse', 'offtopic', 'other'];
    private const AUTHOR_COLS = 'u.uid, u.role, u.status AS author_status, u.public_id, u.public_no, u.public_slug, u.public_kind, p.full_name, p.full_name_bn, p.photo_path, p.profile_complete, p.is_public';

    public static function enabled(): bool { return Settings::get('forum_enabled', '1') === '1'; }
    public static function guestsMayRead(): bool { return Settings::get('forum_guests_read', '1') === '1'; }
    public static function reportsOn(): bool { return Settings::get('forum_reports_enabled', '1') === '1'; }
    public static function perPage(): int { return max(5, min(100, (int) Settings::get('forum_per_page', '20'))); }
    public static function bodyMax(): int { return max(200, min(20000, (int) Settings::get('forum_body_max', '6000'))); }
    public static function editMinutes(): int { return max(0, min(10080, (int) Settings::get('forum_edit_minutes', '30'))); }

    public static function isStaff(?array $u): bool { return $u !== null && in_array((string) ($u['role'] ?? ''), ['moderator', 'tech_admin'], true); }

    // ---- reading ---------------------------------------------------------------------------------

    public static function name(array $r, string $col = 'name'): string
    {
        $bn = trim((string) ($r[$col . '_bn'] ?? ''));
        return (I18n::locale() === 'bn' && $bn !== '') ? $bn : (string) ($r[$col . '_en'] ?? '');
    }

    public static function desc(array $r): string { return self::name($r, 'desc'); }

    /** @return list<array> categories with thread counts and last activity */
    public static function categories(bool $includeHidden = false): array
    {
        return DB::all(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM forum_threads t WHERE t.category_id = c.id AND t.status <> 'hidden') AS threads,
                    (SELECT COALESCE(SUM(t.reply_count), 0) FROM forum_threads t WHERE t.category_id = c.id AND t.status <> 'hidden') AS replies,
                    (SELECT MAX(t.last_post_at) FROM forum_threads t WHERE t.category_id = c.id AND t.status <> 'hidden') AS last_at
               FROM forum_categories c" . ($includeHidden ? '' : ' WHERE c.visible = 1') . ' ORDER BY c.sort_order, c.id'
        );
    }

    public static function category(string $slug): ?array
    {
        return DB::one('SELECT * FROM forum_categories WHERE slug = ?', [$slug]);
    }

    public static function categoryById(int $id): ?array
    {
        return DB::one('SELECT * FROM forum_categories WHERE id = ?', [$id]);
    }

    /** @return array{rows:list<array>,total:int} pinned first inside a category, otherwise by latest activity */
    public static function threads(?int $categoryId, int $page, int $per, string $q, bool $staff): array
    {
        $w = ['c.visible = 1'];
        $params = [];
        if ($categoryId !== null) { $w[] = 't.category_id = ?'; $params[] = $categoryId; }
        if (!$staff) $w[] = "t.status <> 'hidden'";
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $w[] = '(t.title LIKE ? OR t.body LIKE ?)';
            array_push($params, $like, $like);
        }
        $where = implode(' AND ', $w);
        $total = (int) DB::val("SELECT COUNT(*) FROM forum_threads t JOIN forum_categories c ON c.id = t.category_id WHERE $where", $params);
        $off = max(0, ($page - 1) * $per);
        $order = $categoryId !== null ? 't.is_pinned DESC, t.last_post_at DESC' : 't.last_post_at DESC';
        $rows = DB::all(
            'SELECT t.*, c.slug AS cat_slug, c.name_en, c.name_bn, ' . self::AUTHOR_COLS . "
               FROM forum_threads t JOIN forum_categories c ON c.id = t.category_id JOIN users u ON u.id = t.user_id LEFT JOIN user_profiles p ON p.user_id = u.id
              WHERE $where ORDER BY $order, t.id DESC LIMIT $per OFFSET $off",
            $params
        );
        return ['rows' => $rows, 'total' => $total];
    }

    public static function thread(int $id): ?array
    {
        return DB::one(
            'SELECT t.*, c.slug AS cat_slug, c.name_en, c.name_bn, c.staff_only, c.visible, ' . self::AUTHOR_COLS . '
               FROM forum_threads t JOIN forum_categories c ON c.id = t.category_id JOIN users u ON u.id = t.user_id LEFT JOIN user_profiles p ON p.user_id = u.id
              WHERE t.id = ?',
            [$id]
        );
    }

    public static function post(int $id): ?array
    {
        return DB::one('SELECT * FROM forum_posts WHERE id = ?', [$id]);
    }

    /** Deepest level shown (a reply to a reply to a reply ...). Deeper answers attach to the level above, so threads stay readable. */
    public const MAX_DEPTH = 4;

    /**
     * Direct replies to the discussion, oldest first and paged, together with everything under them.
     * @return array{rows:list<array>,total:int} rows is a flat list (each row has parent_id and reply_to); total counts the direct replies only
     */
    public static function posts(int $threadId, int $page, int $per, bool $includeHidden): array
    {
        $vis = $includeHidden ? '' : " AND x.status = 'visible'";
        $total = (int) DB::val("SELECT COUNT(*) FROM forum_posts x WHERE x.thread_id = ? AND x.parent_id IS NULL$vis", [$threadId]);
        $off = max(0, ($page - 1) * $per);
        $sel = 'SELECT x.*, ' . self::AUTHOR_COLS . ' FROM forum_posts x JOIN users u ON u.id = x.user_id LEFT JOIN user_profiles p ON p.user_id = u.id';
        $rows = DB::all("$sel WHERE x.thread_id = ? AND x.parent_id IS NULL$vis ORDER BY x.id ASC LIMIT $per OFFSET $off", [$threadId]);
        $all = $rows;
        $level = $rows;
        for ($d = 1; $d < self::MAX_DEPTH && $level; $d++) {
            $ids = array_map(static fn($r) => (int) $r['id'], $level);
            $in = implode(',', array_fill(0, count($ids), '?'));
            $level = DB::all("$sel WHERE x.parent_id IN ($in)$vis ORDER BY x.id ASC", $ids);
            array_push($all, ...$level);
        }
        $names = [];
        foreach ($all as $r) $names[(int) $r['id']] = display_name($r);
        foreach ($all as &$r) $r['reply_to'] = $r['parent_id'] !== null ? ($names[(int) $r['parent_id']] ?? '') : '';
        unset($r);
        return ['rows' => $all, 'total' => $total];
    }

    /** How many levels deep a post sits (1 = direct reply to the discussion). */
    private static function depth(int $postId): int
    {
        $d = 0;
        while ($postId > 0 && $d < 20) {
            $d++;
            $pid = DB::val('SELECT parent_id FROM forum_posts WHERE id = ?', [$postId]);
            $postId = $pid === null ? 0 : (int) $pid;
        }
        return $d;
    }

    /** The page of the thread (direct replies, oldest first) on which this post is shown. */
    public static function pageOf(int $postId, int $threadId, int $per): int
    {
        $top = $postId;
        for ($i = 0; $i < 20; $i++) {
            $pid = DB::val('SELECT parent_id FROM forum_posts WHERE id = ?', [$top]);
            if ($pid === null) break;
            $top = (int) $pid;
        }
        $n = (int) DB::val("SELECT COUNT(*) FROM forum_posts WHERE thread_id = ? AND parent_id IS NULL AND status = 'visible' AND id <= ?", [$threadId, $top]);
        return max(1, (int) ceil($n / max(1, $per)));
    }

    public static function countView(int $threadId): void
    {
        $seen = $_SESSION['forum_seen'] ?? [];
        if (!is_array($seen) || isset($seen[$threadId])) return;
        $seen[$threadId] = 1;
        $_SESSION['forum_seen'] = array_slice($seen, -100, null, true);
        DB::exec('UPDATE forum_threads SET view_count = view_count + 1 WHERE id = ?', [$threadId]);
    }

    /** Latest threads for the community front page. */
    public static function latest(int $n, bool $staff): array
    {
        return self::threads(null, 1, max(1, min(20, $n)), '', $staff)['rows'];
    }

    // ---- who may do what -------------------------------------------------------------------------

    public static function canStart(?array $u, array $cat): bool
    {
        if ($u === null || !self::enabled() || (int) $cat['visible'] !== 1) return false;
        if (!Readers::mayInteract($u)) return false;
        return (int) $cat['staff_only'] !== 1 || self::isStaff($u);
    }

    public static function canReply(?array $u, array $thread): bool
    {
        if ($u === null || !self::enabled() || ($thread['status'] ?? '') !== 'open') return false;
        return Readers::mayInteract($u);
    }

    /** Authors may edit their own text for a limited time (staff can always hide or delete instead). */
    public static function canEdit(?array $u, array $row): bool
    {
        if ($u === null || (int) $u['id'] !== (int) $row['user_id']) return false;
        $m = self::editMinutes();
        return $m > 0 && (time() - (int) strtotime((string) $row['created_at'])) <= $m * 60;
    }

    // ---- writing ---------------------------------------------------------------------------------

    private static function cooldown(int $userId): ?int
    {
        $cool = max(0, (int) Settings::get('forum_cooldown_sec', '30'));
        if ($cool <= 0) return null;
        $age = DB::val(
            'SELECT MIN(a) FROM (SELECT TIMESTAMPDIFF(SECOND, MAX(created_at), NOW()) AS a FROM forum_posts WHERE user_id = ?
                                 UNION ALL SELECT TIMESTAMPDIFF(SECOND, MAX(created_at), NOW()) FROM forum_threads WHERE user_id = ?) z',
            [$userId, $userId]
        );
        return ($age !== null && (int) $age < $cool) ? $cool - (int) $age : null;
    }

    private static function cleanBody(string $b): string
    {
        $b = trim(str_replace("\r", '', $b));
        return (string) preg_replace("/\n{4,}/", "\n\n\n", $b);
    }

    /** @return array{ok:bool,error?:string,wait?:int,id?:int} error is a key under "forum." */
    public static function createThread(array $cat, int $userId, string $title, string $body): array
    {
        $title = trim((string) preg_replace('/\s+/u', ' ', $title));
        $body = self::cleanBody($body);
        if ($title === '' || mb_strlen($title) < 4) return ['ok' => false, 'error' => 'err_title'];
        if (mb_strlen($title) > 160) return ['ok' => false, 'error' => 'err_title_long'];
        if ($body === '') return ['ok' => false, 'error' => 'err_empty'];
        if (mb_strlen($body) > self::bodyMax()) return ['ok' => false, 'error' => 'err_long'];
        if (($w = self::cooldown($userId)) !== null) return ['ok' => false, 'error' => 'err_fast', 'wait' => $w];
        $dup = DB::val('SELECT 1 FROM forum_threads WHERE user_id = ? AND title = ? AND created_at > (NOW() - INTERVAL 1 DAY)', [$userId, $title]);
        if ($dup !== null) return ['ok' => false, 'error' => 'err_dup'];
        DB::exec('INSERT INTO forum_threads (category_id, user_id, title, body) VALUES (?, ?, ?, ?)', [(int) $cat['id'], $userId, $title, $body]);
        return ['ok' => true, 'id' => (int) DB::lastId()];
    }

    /**
     * @param ?int $parentId the reply being answered; null answers the discussion itself
     * @return array{ok:bool,error?:string,wait?:int,id?:int,parent?:?int,parent_user?:?int}
     */
    public static function addPost(array $thread, int $userId, string $body, ?int $parentId = null): array
    {
        $body = self::cleanBody($body);
        if ($body === '') return ['ok' => false, 'error' => 'err_empty'];
        if (mb_strlen($body) > self::bodyMax()) return ['ok' => false, 'error' => 'err_long'];
        $parentUser = null;
        if ($parentId !== null) {
            $p = DB::one("SELECT id, user_id, parent_id FROM forum_posts WHERE id = ? AND thread_id = ? AND status = 'visible'", [$parentId, (int) $thread['id']]);
            if ($p === null) return ['ok' => false, 'error' => 'err_parent'];
            $parentUser = (int) $p['user_id'];
            // keep the tree shallow: answers below the deepest level attach one level up
            if (self::depth((int) $p['id']) >= self::MAX_DEPTH && $p['parent_id'] !== null) $parentId = (int) $p['parent_id'];
        }
        if (($w = self::cooldown($userId)) !== null) return ['ok' => false, 'error' => 'err_fast', 'wait' => $w];
        DB::exec('INSERT INTO forum_posts (thread_id, user_id, parent_id, body) VALUES (?, ?, ?, ?)', [(int) $thread['id'], $userId, $parentId, $body]);
        $id = (int) DB::lastId();
        self::recount((int) $thread['id']);
        return ['ok' => true, 'id' => $id, 'parent' => $parentId, 'parent_user' => $parentUser];
    }

    public static function recount(int $threadId): void
    {
        DB::exec(
            "UPDATE forum_threads t SET
                t.reply_count = (SELECT COUNT(*) FROM forum_posts x WHERE x.thread_id = t.id AND x.status = 'visible'),
                t.last_post_at = COALESCE((SELECT MAX(x.created_at) FROM forum_posts x WHERE x.thread_id = t.id AND x.status = 'visible'), t.created_at)
              WHERE t.id = ?",
            [$threadId]
        );
    }

    /** @return ?string error key (under "forum."), null when saved */
    public static function editThread(int $id, string $title, string $body): ?string
    {
        $title = trim((string) preg_replace('/\s+/u', ' ', $title));
        $body = self::cleanBody($body);
        if ($title === '' || mb_strlen($title) < 4) return 'err_title';
        if (mb_strlen($title) > 160) return 'err_title_long';
        if ($body === '') return 'err_empty';
        if (mb_strlen($body) > self::bodyMax()) return 'err_long';
        DB::exec('UPDATE forum_threads SET title = ?, body = ?, edited_at = NOW() WHERE id = ?', [$title, $body, $id]);
        return null;
    }

    public static function editPost(int $id, string $body): ?string
    {
        $body = self::cleanBody($body);
        if ($body === '') return 'err_empty';
        if (mb_strlen($body) > self::bodyMax()) return 'err_long';
        DB::exec('UPDATE forum_posts SET body = ?, edited_at = NOW() WHERE id = ?', [$body, $id]);
        return null;
    }

    public static function setPinned(int $id, bool $on): void { DB::exec('UPDATE forum_threads SET is_pinned = ? WHERE id = ?', [$on ? 1 : 0, $id]); }

    public static function setStatus(int $id, string $status): void
    {
        if (!in_array($status, ['open', 'locked', 'hidden'], true)) return;
        DB::exec('UPDATE forum_threads SET status = ? WHERE id = ?', [$status, $id]);
    }

    public static function move(int $id, int $categoryId): bool
    {
        if (self::categoryById($categoryId) === null) return false;
        DB::exec('UPDATE forum_threads SET category_id = ? WHERE id = ?', [$categoryId, $id]);
        return true;
    }

    public static function setPostHidden(int $postId, bool $hidden): void
    {
        $p = self::post($postId);
        if ($p === null) return;
        $ids = [$postId];
        if ($hidden) {                                   // hiding a reply also hides the answers under it; showing it again restores only that reply
            $level = [$postId];
            for ($d = 0; $d < self::MAX_DEPTH && $level; $d++) {
                $in = implode(',', array_fill(0, count($level), '?'));
                $level = array_map('intval', array_column(DB::all("SELECT id FROM forum_posts WHERE parent_id IN ($in)", $level), 'id'));
                array_push($ids, ...$level);
            }
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        DB::exec("UPDATE forum_posts SET status = ? WHERE id IN ($in)", array_merge([$hidden ? 'hidden' : 'visible'], $ids));
        self::recount((int) $p['thread_id']);
    }

    public static function deletePost(int $postId): void
    {
        $p = self::post($postId);
        if ($p === null) return;
        $ids = [$postId];                                // the answers under it go too (foreign key), so clear their reports as well
        $level = [$postId];
        for ($d = 0; $d < self::MAX_DEPTH && $level; $d++) {
            $in = implode(',', array_fill(0, count($level), '?'));
            $level = array_map('intval', array_column(DB::all("SELECT id FROM forum_posts WHERE parent_id IN ($in)", $level), 'id'));
            array_push($ids, ...$level);
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        DB::exec("DELETE FROM forum_reports WHERE post_id IN ($in)", $ids);
        DB::exec('DELETE FROM forum_posts WHERE id = ?', [$postId]);
        self::recount((int) $p['thread_id']);
    }

    public static function deleteThread(int $id): void { DB::exec('DELETE FROM forum_threads WHERE id = ?', [$id]); }

    // ---- reports ---------------------------------------------------------------------------------

    /** @return bool false when the target is the person's own, does not exist, or was already reported by them */
    public static function report(array $thread, int $postId, int $userId, string $reason): bool
    {
        if ($postId > 0) {
            $p = self::post($postId);
            if ($p === null || (int) $p['thread_id'] !== (int) $thread['id'] || (int) $p['user_id'] === $userId) return false;
        } elseif ((int) $thread['user_id'] === $userId) {
            return false;
        }
        if (!in_array($reason, self::REASONS, true)) $reason = 'other';
        if (DB::val('SELECT 1 FROM forum_reports WHERE user_id = ? AND thread_id = ? AND post_id = ?', [$userId, (int) $thread['id'], $postId]) !== null) return false;
        DB::exec('INSERT INTO forum_reports (thread_id, post_id, user_id, reason) VALUES (?, ?, ?, ?)', [(int) $thread['id'], $postId, $userId, $reason]);
        if ((int) DB::val('SELECT COUNT(*) FROM forum_reports WHERE thread_id = ? AND post_id = ?', [(int) $thread['id'], $postId]) === 1) {
            foreach (Inbox::staffIds() as $sid) {
                Inbox::add($sid, 'forum_report', ['title' => (string) $thread['title'], 'reason' => t('bm.r_' . $reason)], '/moderator/community');
            }
        }
        return true;
    }

    /** @return array<string,bool> "threadId:postId" keys the person has already reported */
    public static function reportedByMe(int $userId, int $threadId): array
    {
        $out = [];
        foreach (DB::all('SELECT post_id FROM forum_reports WHERE user_id = ? AND thread_id = ?', [$userId, $threadId]) as $r) $out[$threadId . ':' . (int) $r['post_id']] = true;
        return $out;
    }

    public static function reportTotal(): int { return (int) DB::val('SELECT COUNT(*) FROM (SELECT 1 FROM forum_reports GROUP BY thread_id, post_id) z'); }

    /** @return list<array> reported items for the moderator page, most reported first */
    public static function reported(): array
    {
        return DB::all(
            "SELECT r.thread_id, r.post_id, COUNT(*) AS n, GROUP_CONCAT(DISTINCT r.reason ORDER BY r.reason SEPARATOR ',') AS reasons, MAX(r.created_at) AS last_at,
                    t.title, t.status AS thread_status, IF(r.post_id = 0, t.body, x.body) AS body, IF(r.post_id = 0, 'visible', x.status) AS item_status,
                    IF(r.post_id = 0, t.user_id, x.user_id) AS item_user
               FROM forum_reports r JOIN forum_threads t ON t.id = r.thread_id LEFT JOIN forum_posts x ON x.id = r.post_id
              GROUP BY r.thread_id, r.post_id, t.title, t.status, t.body, x.body, x.status, t.user_id, x.user_id
              ORDER BY last_at DESC LIMIT 100"
        );
    }

    public static function dismissReports(int $threadId, int $postId): void
    {
        DB::exec('DELETE FROM forum_reports WHERE thread_id = ? AND post_id = ?', [$threadId, $postId]);
    }

    // ---- categories (moderator portal) -----------------------------------------------------------

    public static function slugify(string $s): string
    {
        $s = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $s)));
        return trim(substr($s, 0, 50), '-');
    }

    public static function url(array $t): string { return '/community/t/' . (int) $t['id']; }
}
