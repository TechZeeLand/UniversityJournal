<?php
namespace App\Controllers;

use App\Core\{Auth, Flash};
use App\Services\Push;

/** Turning browser notifications on and off for this device, choosing which kinds to receive, and a test message. */
final class PushController
{
    private static function json(array $data, int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /** @return array<string,mixed> */
    private static function body(): array
    {
        $raw = file_get_contents('php://input');
        $j = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        return is_array($j) ? $j : [];
    }

    private static function me(bool $asJson): array
    {
        $u = Auth::user();
        if ($u === null) {
            if ($asJson) self::json(['ok' => false], 401);
            $u = Auth::need();
        }
        if (!Push::enabled()) { if ($asJson) self::json(['ok' => false], 404); abort(404); }
        return $u;
    }

    public static function subscribe(): void
    {
        $u = self::me(true);
        $b = self::body();
        $keys = is_array($b['keys'] ?? null) ? $b['keys'] : [];
        $ok = Push::subscribe((int) $u['id'], (string) ($b['endpoint'] ?? ''), (string) ($keys['p256dh'] ?? ''), (string) ($keys['auth'] ?? ''));
        self::json(['ok' => $ok], $ok ? 200 : 422);
    }

    public static function unsubscribe(): void
    {
        $u = self::me(true);
        $b = self::body();
        Push::unsubscribe((int) $u['id'], (string) ($b['endpoint'] ?? ''));
        self::json(['ok' => true]);
    }

    public static function prefs(): void
    {
        $u = self::me(false);
        Push::savePrefs((int) $u['id'], $_POST);
        Flash::add('ok', t('push.prefs_saved'));
        redirect('/notifications#push');
    }

    public static function test(): void
    {
        $u = self::me(false);
        $r = Push::test((int) $u['id']);
        if ($r['sent'] > 0) Flash::add('ok', t('push.test_sent', ['n' => $r['sent']]));
        elseif (Push::deviceCount((int) $u['id']) === 0) Flash::add('error', t('push.test_none'));
        else Flash::add('error', t('push.test_failed'));
        redirect('/notifications#push');
    }
}
