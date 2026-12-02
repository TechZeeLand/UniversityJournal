<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{DB, Settings};

/**
 * In-app notifications (the bell). Rows store a kind and its values; the sentence is made when it is shown,
 * in the viewer's language (lang key notif.<kind>). Adding a notification never breaks the action that caused it.
 */
final class Inbox
{
    /** kind => icon */
    public const KINDS = [
        'art_publish' => 'circle-check', 'art_changes' => 'pencil', 'art_reject' => 'circle-alert',
        'art_submitted' => 'inbox', 'rev_submitted' => 'file-edit',
        'rev_approve' => 'circle-check', 'rev_changes' => 'pencil', 'rev_reject' => 'circle-alert',
        'collab_inv' => 'users', 'collab_yes' => 'user-check', 'collab_no' => 'user-x', 'collab_sent' => 'send',
        'comment' => 'message-square', 'reply' => 'message-square',
        'ad_inquiry' => 'megaphone', 'contact_msg' => 'mail', 'comment_report' => 'triangle-alert',
        'forum_reply' => 'message-square', 'forum_answer' => 'message-square', 'forum_report' => 'triangle-alert',
    ];

    public static function enabled(): bool { return Settings::get('notif_enabled', '1') === '1'; }

    public static function add(int $userId, string $kind, array $params, string $url): void
    {
        if ($userId <= 0 || !self::enabled() || !isset(self::KINDS[$kind])) return;
        try {
            $clean = [];
            foreach ($params as $k => $v) $clean[(string) $k] = mb_substr((string) $v, 0, 160);
            DB::exec('INSERT INTO notifications (user_id, kind, params, url) VALUES (?, ?, ?, ?)',
                [$userId, $kind, json_encode($clean, JSON_UNESCAPED_UNICODE), mb_substr($url, 0, 255)]);
            $nid = (int) DB::lastId();
            if (random_int(1, 40) === 1) self::prune();
            Push::forNotification($userId, $kind, $clean, $nid);   // also a browser notification, if the person turned them on
        } catch (\Throwable) {
            // a notification is a convenience; never fail the real action
        }
    }

    public static function unread(int $userId): int
    {
        try { return (int) DB::val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$userId]); }
        catch (\Throwable) { return 0; }
    }

    /** @return list<array> newest first */
    public static function recent(int $userId, int $limit): array
    {
        $limit = max(1, min(50, $limit));
        return DB::all("SELECT id, kind, params, url, read_at, created_at FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT $limit", [$userId]);
    }

    /** @return array{rows:list<array>, total:int} */
    public static function page(int $userId, int $page, int $per, bool $onlyUnread): array
    {
        $per = max(1, min(100, $per));
        $off = (max(1, $page) - 1) * $per;
        $w = 'user_id = ?' . ($onlyUnread ? ' AND read_at IS NULL' : '');
        $total = (int) DB::val("SELECT COUNT(*) FROM notifications WHERE $w", [$userId]);
        $rows = DB::all("SELECT id, kind, params, url, read_at, created_at FROM notifications WHERE $w ORDER BY id DESC LIMIT $per OFFSET $off", [$userId]);
        return ['rows' => $rows, 'total' => $total];
    }

    public static function find(int $userId, int $id): ?array
    {
        return DB::one('SELECT id, kind, params, url, read_at, created_at FROM notifications WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public static function markRead(int $userId, int $id): void
    {
        DB::exec('UPDATE notifications SET read_at = NOW() WHERE id = ? AND user_id = ? AND read_at IS NULL', [$id, $userId]);
    }

    public static function markAll(int $userId): void
    {
        DB::exec('UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }

    public static function remove(int $userId, int $id): void
    {
        DB::exec('DELETE FROM notifications WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public static function clearRead(int $userId): void
    {
        DB::exec('DELETE FROM notifications WHERE user_id = ? AND read_at IS NOT NULL', [$userId]);
    }

    /** Old notifications go after the number of days set in the Tech portal (read ones first). */
    public static function prune(): void
    {
        $days = max(7, min(730, (int) Settings::get('notif_keep_days', '90')));
        DB::exec('DELETE FROM notifications WHERE created_at < (NOW() - INTERVAL ' . $days . ' DAY)');
    }

    /** The sentence, in the current language. */
    public static function text(array $row): string
    {
        $p = json_decode((string) ($row['params'] ?? ''), true);
        $p = is_array($p) ? $p : [];
        $kind = (string) $row['kind'];
        $key = 'notif.' . $kind;
        $out = t($key, $p);
        return $out === $key ? t('notif.generic') : $out;
    }

    public static function icon(string $kind): string { return self::KINDS[$kind] ?? 'bell'; }

    /** The row as the bell and the page show it. */
    public static function view(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'text' => self::text($row),
            'icon' => self::icon((string) $row['kind']),
            'time' => time_ago((string) $row['created_at']),
            'read' => $row['read_at'] !== null,
            'go' => '/notifications/' . (int) $row['id'] . '/go',
        ];
    }

    /** Active moderators and tech admins, except one person (the writer, who does not need to be told about their own work). @return list<int> */
    public static function staffIds(int $exceptUserId = 0): array
    {
        $ids = [];
        foreach (DB::all("SELECT id FROM users WHERE role IN ('moderator', 'tech_admin') AND status = 'active'") as $r) {
            if ((int) $r['id'] !== $exceptUserId) $ids[] = (int) $r['id'];
        }
        return $ids;
    }
}
