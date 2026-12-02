<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{DB, I18n, Settings};

/**
 * Browser (push) notifications. Every bell notification can also be sent to the devices a person turned notifications on for.
 * Standard Web Push, written without outside libraries: VAPID (RFC 8292) signs who we are, the message is encrypted for the device
 * with aes128gcm (RFC 8188 / 8291) so the browser maker's push service cannot read it. Sending happens after the page has been
 * delivered to the visitor, so a slow push service never slows down the action that caused it.
 */
final class Push
{
    public const GROUPS = ['work', 'social', 'staff', 'news'];

    /** bell kind => group the person can switch off. Kinds not listed (e.g. collab_sent) are never pushed. */
    private const KIND_GROUP = [
        'art_publish' => 'work', 'art_changes' => 'work', 'art_reject' => 'work', 'rev_approve' => 'work', 'rev_changes' => 'work', 'rev_reject' => 'work',
        'collab_inv' => 'work', 'collab_yes' => 'work', 'collab_no' => 'work',
        'comment' => 'social', 'reply' => 'social', 'forum_reply' => 'social', 'forum_answer' => 'social',
        'art_submitted' => 'staff', 'rev_submitted' => 'staff', 'ad_inquiry' => 'staff', 'contact_msg' => 'staff', 'comment_report' => 'staff', 'forum_report' => 'staff',
    ];

    /** Push services we are willing to contact (a person's browser tells us the address, so it must not be able to point us elsewhere). */
    private const HOSTS = ['fcm.googleapis.com', 'android.googleapis.com', '.push.services.mozilla.com', '.notify.windows.com', '.push.apple.com'];

    private const MAX_DEVICES = 10;

    /** @var list<array<string,mixed>> */
    private static array $pending = [];
    private static bool $hooked = false;

    public static function enabled(): bool
    {
        return setting('push_enabled', '1') === '1' && setting('pwa_enabled', '1') === '1'
            && function_exists('openssl_pkey_derive') && function_exists('curl_init') && function_exists('hash_hkdf');
    }

    // ---- small encodings -------------------------------------------------------------------------------

    private static function b64u(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }

    private static function unb64u(string $s): string
    {
        $r = base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
        return $r === false ? '' : $r;
    }

    private static function newEcKey(): ?\OpenSSLAsymmetricKey
    {
        $k = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        return $k === false ? null : $k;
    }

    /** The 65-byte uncompressed public point of an EC key. */
    private static function rawPublic(\OpenSSLAsymmetricKey $key): ?string
    {
        $d = openssl_pkey_get_details($key);
        if (!is_array($d) || !isset($d['ec']['x'], $d['ec']['y'])) return null;
        return "\x04" . str_pad((string) $d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad((string) $d['ec']['y'], 32, "\0", STR_PAD_LEFT);
    }

    // ---- our own (VAPID) key pair ------------------------------------------------------------------------

    /** @return array{pub:string,pem:string}|null created the first time it is needed and kept in the settings */
    private static function vapid(): ?array
    {
        $read = static fn(): array => [(string) setting('push_vapid_public', ''), (string) setting('push_vapid_private', '')];
        [$pub, $pem] = $read();
        if ($pub !== '' && $pem !== '') return ['pub' => $pub, 'pem' => $pem];
        $locked = (int) DB::val("SELECT GET_LOCK('uj_vapid', 5)") === 1;
        try {
            Settings::reload();
            [$pub, $pem] = $read();
            if ($pub !== '' && $pem !== '') return ['pub' => $pub, 'pem' => $pem];
            $key = self::newEcKey();
            if ($key === null || !openssl_pkey_export($key, $pem)) {
                error_log('push: could not create the server key: ' . (string) openssl_error_string());
                return null;
            }
            $raw = self::rawPublic($key);
            if ($raw === null) return null;
            $pub = self::b64u($raw);
            Settings::set('push_vapid_public', $pub, 'push');
            Settings::set('push_vapid_private', (string) $pem, 'push');
            return ['pub' => $pub, 'pem' => (string) $pem];
        } finally {
            if ($locked) DB::val("SELECT RELEASE_LOCK('uj_vapid')");
        }
    }

    /** The public key the browser needs to subscribe (base64url), or '' when keys cannot be made here. */
    public static function publicKey(): string
    {
        return self::vapid()['pub'] ?? '';
    }

    private static function derToRaw(string $der): ?string
    {
        $o = 0;
        if (strlen($der) < 8 || ord($der[$o++]) !== 0x30) return null;
        $len = ord($der[$o++]);
        if ($len & 0x80) $o += ($len & 0x7f);
        if (ord($der[$o++]) !== 0x02) return null;
        $rl = ord($der[$o++]);
        $r = substr($der, $o, $rl);
        $o += $rl;
        if (ord($der[$o++]) !== 0x02) return null;
        $sl = ord($der[$o++]);
        $s = substr($der, $o, $sl);
        $r = ltrim($r, "\0");
        $s = ltrim($s, "\0");
        if (strlen($r) > 32 || strlen($s) > 32) return null;
        return str_pad($r, 32, "\0", STR_PAD_LEFT) . str_pad($s, 32, "\0", STR_PAD_LEFT);
    }

    /** Authorization header for one push service (cached per service for this request). */
    private static function authHeader(string $endpoint): ?string
    {
        static $cache = [];
        $p = parse_url($endpoint);
        if (!is_array($p) || empty($p['host'])) return null;
        $aud = 'https://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
        if (isset($cache[$aud])) return $cache[$aud];
        $v = self::vapid();
        if ($v === null) return null;
        $mail = ContactEmails::address('general');
        $sub = filter_var($mail, FILTER_VALIDATE_EMAIL) ? 'mailto:' . $mail : rtrim(abs_url('/'), '/');
        $head = self::b64u('{"typ":"JWT","alg":"ES256"}');
        $claims = self::b64u((string) json_encode(['aud' => $aud, 'exp' => time() + 43200, 'sub' => $sub], JSON_UNESCAPED_SLASHES));
        $key = openssl_pkey_get_private($v['pem']);
        if ($key === false || !openssl_sign($head . '.' . $claims, $der, $key, OPENSSL_ALGO_SHA256)) return null;
        $raw = self::derToRaw($der);
        if ($raw === null) return null;
        return $cache[$aud] = 'vapid t=' . $head . '.' . $claims . '.' . self::b64u($raw) . ', k=' . $v['pub'];
    }

    // ---- encryption (RFC 8291, aes128gcm) --------------------------------------------------------------------

    private static function encrypt(string $payload, string $p256dh, string $auth): ?string
    {
        $uaPub = self::unb64u($p256dh);
        $authSecret = self::unb64u($auth);
        if (strlen($uaPub) !== 65 || $uaPub[0] !== "\x04" || strlen($authSecret) < 12) return null;
        $spki = (string) hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $uaPub;
        $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
        $peer = openssl_pkey_get_public($pem);
        $eph = self::newEcKey();
        if ($peer === false || $eph === null) return null;
        $asPub = self::rawPublic($eph);
        $secret = openssl_pkey_derive($peer, $eph, 32);
        if ($asPub === null || $secret === false) return null;
        $salt = random_bytes(16);
        $ikm = hash_hkdf('sha256', $secret, 32, "WebPush: info\0" . $uaPub . $asPub, $authSecret);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
        $tag = '';
        $ct = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
        if ($ct === false) return null;
        return $salt . pack('N', 4096) . chr(65) . $asPub . $ct . $tag;
    }

    // ---- devices ------------------------------------------------------------------------------------------

    public static function endpointOk(string $endpoint): bool
    {
        if (strlen($endpoint) > 700) return false;
        $p = parse_url($endpoint);
        if (!is_array($p) || ($p['scheme'] ?? '') !== 'https' || empty($p['host']) || isset($p['user']) || isset($p['port'])) return false;
        $h = strtolower((string) $p['host']);
        foreach (self::HOSTS as $allowed) {
            if ($allowed[0] === '.' ? str_ends_with($h, $allowed) : $h === $allowed) return true;
        }
        return false;
    }

    private static function https(): bool
    {
        return (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }

    private static function cookie(string $value, int $expires): void
    {
        if (!headers_sent()) setcookie('uj_push', $value, ['expires' => $expires, 'path' => '/', 'secure' => self::https(), 'httponly' => true, 'samesite' => 'Lax']);
    }

    public static function subscribe(int $userId, string $endpoint, string $p256dh, string $auth): bool
    {
        if (!self::endpointOk($endpoint) || strlen(self::unb64u($p256dh)) !== 65 || strlen(self::unb64u($auth)) < 12) return false;
        $hash = hash('sha256', $endpoint);
        $lang = (string) (DB::val('SELECT pref_lang FROM users WHERE id = ?', [$userId]) ?? '');
        if (!isset(I18n::LOCALES[$lang])) $lang = I18n::locale();
        DB::exec(
            'INSERT INTO push_subscriptions (user_id, endpoint_hash, endpoint, p256dh, auth, lang, agent) VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), p256dh = VALUES(p256dh), auth = VALUES(auth), lang = VALUES(lang), agent = VALUES(agent), fail_count = 0',
            [$userId, $hash, $endpoint, $p256dh, $auth, $lang, mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 190)]
        );
        // keep the newest few devices of a person
        $old = DB::all('SELECT id FROM push_subscriptions WHERE user_id = ? ORDER BY id DESC LIMIT 100 OFFSET ' . self::MAX_DEVICES, [$userId]);
        foreach ($old as $o) DB::exec('DELETE FROM push_subscriptions WHERE id = ?', [(int) $o['id']]);
        self::cookie($hash, time() + 31536000);
        return true;
    }

    public static function unsubscribe(int $userId, string $endpoint): void
    {
        if ($endpoint !== '') DB::exec('DELETE FROM push_subscriptions WHERE user_id = ? AND endpoint_hash = ?', [$userId, hash('sha256', $endpoint)]);
        else self::forgetThisDevice($userId);
        self::cookie('', time() - 3600);
    }

    /** Sign-out: stop sending to the browser that is signing out. */
    public static function forgetThisDevice(int $userId): void
    {
        $h = (string) ($_COOKIE['uj_push'] ?? '');
        if (preg_match('/^[a-f0-9]{64}$/', $h) === 1) {
            try { DB::exec('DELETE FROM push_subscriptions WHERE user_id = ? AND endpoint_hash = ?', [$userId, $h]); } catch (\Throwable) { /* never block sign-out */ }
        }
        self::cookie('', time() - 3600);
    }

    public static function deviceCount(int $userId): int
    {
        try { return (int) DB::val('SELECT COUNT(*) FROM push_subscriptions WHERE user_id = ?', [$userId]); } catch (\Throwable) { return 0; }
    }

    /** Is the browser asking (via its cookie) one of this person's devices? */
    public static function thisDevice(int $userId): bool
    {
        $h = (string) ($_COOKIE['uj_push'] ?? '');
        return preg_match('/^[a-f0-9]{64}$/', $h) === 1
            && DB::val('SELECT 1 FROM push_subscriptions WHERE user_id = ? AND endpoint_hash = ?', [$userId, $h]) !== null;
    }

    // ---- what a person wants -----------------------------------------------------------------------------------

    /** @return array<string,bool> group => on */
    public static function prefs(int $userId): array
    {
        $r = DB::one('SELECT g_work, g_social, g_staff, g_news FROM push_prefs WHERE user_id = ?', [$userId]);
        $out = [];
        foreach (self::GROUPS as $g) $out[$g] = $r === null ? true : (int) $r['g_' . $g] === 1;
        return $out;
    }

    /** @param array<string,mixed> $post */
    public static function savePrefs(int $userId, array $post): void
    {
        $v = static fn(string $g): int => ($post[$g] ?? '') === '1' ? 1 : 0;
        DB::exec('INSERT INTO push_prefs (user_id, g_work, g_social, g_staff, g_news) VALUES (?, ?, ?, ?, ?)
                  ON DUPLICATE KEY UPDATE g_work = VALUES(g_work), g_social = VALUES(g_social), g_staff = VALUES(g_staff), g_news = VALUES(g_news)',
            [$userId, $v('work'), $v('social'), $v('staff'), $v('news')]);
    }

    // ---- queueing (called when a bell notification is created) ---------------------------------------------------------

    public static function forNotification(int $userId, string $kind, array $params, int $notificationId): void
    {
        if (!self::enabled() || !isset(self::KIND_GROUP[$kind])) return;
        if (self::KIND_GROUP[$kind] === 'staff' && setting('push_staff', '1') !== '1') return;
        try {
            if (DB::val('SELECT 1 FROM push_subscriptions WHERE user_id = ? LIMIT 1', [$userId]) === null) return;
        } catch (\Throwable) { return; }
        self::hook();
        self::$pending[] = ['type' => 'notif', 'user' => $userId, 'kind' => $kind, 'params' => $params, 'nid' => $notificationId];
    }

    /** An announcement as a push to everyone who allows announcements. Sent after the page is delivered. */
    public static function announce(array $row): void
    {
        if (!self::enabled()) return;
        self::hook();
        self::$pending[] = ['type' => 'announce', 'row' => $row];
    }

    private static function hook(): void
    {
        if (self::$hooked) return;
        self::$hooked = true;
        register_shutdown_function([self::class, 'flush']);
    }

    public static function flush(): void
    {
        $items = self::$pending;
        self::$pending = [];
        if (!$items) return;
        ignore_user_abort(true);
        @set_time_limit(120);
        if (function_exists('fastcgi_finish_request')) {
            if (session_status() === PHP_SESSION_ACTIVE) @session_write_close();
            while (ob_get_level() > 0) @ob_end_flush();
            @fastcgi_finish_request();
        }
        try {
            $jobs = [];
            foreach ($items as $it) array_push($jobs, ...($it['type'] === 'announce' ? self::announceJobs($it['row']) : self::notifJobs($it)));
            self::send($jobs);
        } catch (\Throwable $e) {
            error_log('push: ' . $e->getMessage());
        }
    }

    // ---- building messages ---------------------------------------------------------------------------------------------

    /** @return list<array<string,mixed>> */
    private static function subsFor(array $userIds): array
    {
        if (!$userIds) return [];
        return DB::all('SELECT s.id, s.user_id, s.endpoint, s.p256dh, s.auth, s.lang FROM push_subscriptions s JOIN users u ON u.id = s.user_id
                         WHERE u.status = \'active\' AND s.user_id IN (' . implode(',', array_fill(0, count($userIds), '?')) . ')', array_values($userIds));
    }

    private static function payload(string $title, string $body, string $url, string $lang, int $nid): string
    {
        if ($url === '' || $url[0] !== '/' || str_starts_with($url, '//')) $url = '/';
        return (string) json_encode(['t' => mb_substr($title, 0, 80), 'b' => mb_substr($body, 0, 220), 'u' => $url, 'i' => $nid, 'l' => $lang], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** @return list<array<string,mixed>> */
    private static function notifJobs(array $it): array
    {
        $uid = (int) $it['user'];
        $group = self::KIND_GROUP[(string) $it['kind']] ?? '';
        if ($group === '' || !(self::prefs($uid)[$group] ?? true)) return [];
        $showText = setting('push_show_text', '1') === '1';
        $jobs = [];
        foreach (self::subsFor([$uid]) as $s) {
            $lang = isset(I18n::LOCALES[(string) $s['lang']]) ? (string) $s['lang'] : 'en';
            $payload = I18n::using($lang, function () use ($it, $showText, $lang): string {
                $body = $showText ? Inbox::text(['kind' => $it['kind'], 'params' => json_encode($it['params'], JSON_UNESCAPED_UNICODE)]) : t('push.generic');
                return self::payload(site_name(), $body, '/notifications/' . (int) $it['nid'] . '/go', $lang, (int) $it['nid']);
            });
            $jobs[] = ['sub' => $s, 'payload' => $payload];
        }
        return $jobs;
    }

    private static function plain(string $md): string
    {
        $s = (string) preg_replace('/!?\[([^\]]*)\]\([^)]*\)/u', '$1', $md);
        $s = (string) preg_replace('/[*_`#>~]+/u', '', $s);
        return trim((string) preg_replace('/\s+/u', ' ', $s));
    }

    /** @return list<array<string,mixed>> */
    private static function announceJobs(array $a): array
    {
        $ids = [];
        $q = DB::all("SELECT u.id FROM users u LEFT JOIN push_prefs p ON p.user_id = u.id WHERE u.status = 'active' AND COALESCE(p.g_news, 1) = 1
                       AND EXISTS (SELECT 1 FROM push_subscriptions s WHERE s.user_id = u.id)");
        foreach ($q as $r) $ids[] = (int) $r['id'];
        $jobs = [];
        $url = trim((string) ($a['button_url'] ?? ''));
        foreach (array_chunk($ids, 500) as $chunk) {
            foreach (self::subsFor($chunk) as $s) {
                $bn = (string) $s['lang'] === 'bn';
                $title = ($bn && trim((string) ($a['title_bn'] ?? '')) !== '') ? (string) $a['title_bn'] : (string) $a['title_en'];
                $body = ($bn && trim((string) ($a['body_bn'] ?? '')) !== '') ? (string) $a['body_bn'] : (string) ($a['body_en'] ?? '');
                $jobs[] = ['sub' => $s, 'payload' => self::payload($title, self::plain($body), $url !== '' ? $url : '/', (string) $s['lang'], 0)];
            }
        }
        return $jobs;
    }

    // ---- sending -----------------------------------------------------------------------------------------------------------

    /**
     * @param list<array{sub:array<string,mixed>,payload:string}> $jobs
     * @return array{sent:int,failed:int,removed:int}
     */
    private static function send(array $jobs): array
    {
        $out = ['sent' => 0, 'failed' => 0, 'removed' => 0];
        $ttl = max(1, min(168, (int) setting('push_ttl_hours', '24'))) * 3600;
        foreach (array_chunk($jobs, 20) as $chunk) {
            $mh = curl_multi_init();
            $handles = [];
            foreach ($chunk as $i => $j) {
                $s = $j['sub'];
                $body = self::encrypt($j['payload'], (string) $s['p256dh'], (string) $s['auth']);
                $auth = self::authHeader((string) $s['endpoint']);
                if ($body === null || $auth === null) { $out['failed']++; continue; }
                $ch = curl_init((string) $s['endpoint']);
                curl_setopt_array($ch, [
                    CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 8,
                    CURLOPT_HTTPHEADER => ['Content-Type: application/octet-stream', 'Content-Encoding: aes128gcm', 'TTL: ' . $ttl, 'Urgency: normal', 'Authorization: ' . $auth],
                ]);
                curl_multi_add_handle($mh, $ch);
                $handles[$i] = $ch;
            }
            do {
                $status = curl_multi_exec($mh, $running);
                if ($running > 0) curl_multi_select($mh, 1.0);
            } while ($running > 0 && $status === CURLM_OK);
            foreach ($handles as $i => $ch) {
                $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                $id = (int) $chunk[$i]['sub']['id'];
                if ($code >= 200 && $code < 300) {
                    $out['sent']++;
                    DB::exec('UPDATE push_subscriptions SET last_ok_at = NOW(), fail_count = 0 WHERE id = ?', [$id]);
                } elseif ($code === 404 || $code === 410) {
                    $out['removed']++;
                    DB::exec('DELETE FROM push_subscriptions WHERE id = ?', [$id]);
                } else {
                    $out['failed']++;
                    if ($code !== 429 && $code < 500) {
                        DB::exec('UPDATE push_subscriptions SET fail_count = fail_count + 1 WHERE id = ?', [$id]);
                        DB::exec('DELETE FROM push_subscriptions WHERE id = ? AND fail_count >= 5', [$id]);
                    }
                    error_log('push: HTTP ' . $code . ' from ' . (string) (parse_url((string) $chunk[$i]['sub']['endpoint'], PHP_URL_HOST) ?? '?'));
                }
                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);
            }
            curl_multi_close($mh);
        }
        return $out;
    }

    /** A test message to every device of one person, sent now. @return array{sent:int,failed:int,removed:int} */
    public static function test(int $userId): array
    {
        $jobs = [];
        foreach (self::subsFor([$userId]) as $s) {
            $lang = isset(I18n::LOCALES[(string) $s['lang']]) ? (string) $s['lang'] : 'en';
            $payload = I18n::using($lang, fn(): string => self::payload(site_name(), t('push.test_body'), '/notifications', $lang, 0));
            $jobs[] = ['sub' => $s, 'payload' => $payload];
        }
        return self::send($jobs);
    }
}
