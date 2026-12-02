<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Flash, Settings, View};
use App\Services\Inbox;

/** The bell: a short list for the dropdown, a full page, mark as read, delete. */
final class NotificationController
{
    private static function wantsJson(): bool
    {
        return str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    }

    private static function json(array $data, int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private static function me(): array
    {
        if (!Inbox::enabled()) abort(404);
        return Auth::need();
    }

    private static function back(): never
    {
        redirect('/notifications' . (($_POST['f'] ?? '') === 'unread' ? '?f=unread' : ''));
    }

    /** JSON for the bell: the unread count and (unless ?count=1) the latest items. */
    public static function feed(): void
    {
        $u = Auth::user();
        if ($u === null || !Inbox::enabled()) self::json(['ok' => false], 401);
        $uid = (int) $u['id'];
        $out = ['ok' => true, 'count' => Inbox::unread($uid)];
        if (($_GET['count'] ?? '') !== '1') {
            $n = max(3, min(20, (int) Settings::get('notif_bell_items', '8')));
            $out['items'] = array_map([Inbox::class, 'view'], Inbox::recent($uid, $n));
        }
        self::json($out);
    }

    public static function index(): void
    {
        $u = self::me();
        $only = ($_GET['f'] ?? '') === 'unread';
        $page = max(1, (int) ($_GET['p'] ?? 1));
        $per = 20;
        $found = Inbox::page((int) $u['id'], $page, $per, $only);
        View::render('pages/notifications', [
            'title' => t('notif.title'), 'meta' => ['noindex' => true],
            'rows' => array_map([Inbox::class, 'view'], $found['rows']), 'total' => $found['total'], 'per' => $per, 'page' => $page,
            'only' => $only, 'unread' => Inbox::unread((int) $u['id']), 'push' => \App\Services\Push::enabled() ? [
                'key' => \App\Services\Push::publicKey(), 'devices' => \App\Services\Push::deviceCount((int) $u['id']),
                'here' => \App\Services\Push::thisDevice((int) $u['id']), 'prefs' => \App\Services\Push::prefs((int) $u['id']),
                'staff' => in_array($u['role'], ['moderator', 'tech_admin'], true),
            ] : null,
        ]);
    }

    /** Open the thing a notification is about, marking it read first. */
    public static function go(string $id): void
    {
        $u = self::me();
        $row = ctype_digit($id) ? Inbox::find((int) $u['id'], (int) $id) : null;
        if ($row === null) redirect('/notifications');
        Inbox::markRead((int) $u['id'], (int) $row['id']);
        $url = (string) $row['url'];
        redirect(preg_match('#^/(?!/)#', $url) === 1 ? $url : '/');
    }

    public static function read(string $id): void
    {
        $u = self::me();
        if (ctype_digit($id)) Inbox::markRead((int) $u['id'], (int) $id);
        if (self::wantsJson()) self::json(['ok' => true, 'count' => Inbox::unread((int) $u['id'])]);
        self::back();
    }

    public static function readAll(): void
    {
        $u = self::me();
        Inbox::markAll((int) $u['id']);
        if (self::wantsJson()) self::json(['ok' => true, 'count' => 0]);
        Flash::add('ok', t('notif.all_read'));
        self::back();
    }

    public static function delete(string $id): void
    {
        $u = self::me();
        if (ctype_digit($id)) Inbox::remove((int) $u['id'], (int) $id);
        self::back();
    }

    public static function clearRead(): void
    {
        $u = self::me();
        Inbox::clearRead((int) $u['id']);
        Flash::add('ok', t('notif.cleared'));
        self::back();
    }
}
