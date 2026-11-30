<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{DB, I18n, Settings};

/** Emails the site sends on its own: verify address, reset link, article decisions, comments. All go out after the page is delivered. */
final class Notify
{
    /** The address and language of a person, only when they may be written to. */
    private static function target(int $userId, bool $needVerified, bool $respectOptOut): ?array
    {
        $u = DB::one('SELECT id, email, email_verified_at, email_notify, pref_lang, status FROM users WHERE id = ?', [$userId]);
        if (!$u || $u['status'] !== 'active' || trim((string) $u['email']) === '' || filter_var($u['email'], FILTER_VALIDATE_EMAIL) === false) return null;
        if ($needVerified && $u['email_verified_at'] === null) return null;
        if ($respectOptOut && (int) $u['email_notify'] !== 1) return null;
        $lang = (string) ($u['pref_lang'] ?? '');
        if (!isset(I18n::LOCALES[$lang])) $lang = (string) Settings::get('default_lang', 'en');
        return ['email' => (string) $u['email'], 'lang' => $lang];
    }

    private static function accountPath(int $userId): string
    {
        $role = (string) DB::val('SELECT role FROM users WHERE id = ?', [$userId]);
        return $role === 'reader' ? '/account' : '/profile';
    }

    private static function footer(int $userId): string
    {
        return t('email.footer_opt', ['url' => abs_url(self::accountPath($userId))]);
    }

    // ---- address verification --------------------------------------------------------------------

    /** Send a verification link. @return bool false when nothing could be sent (mail off, no address, already verified) */
    public static function verification(int $userId): bool
    {
        if (!Mailer::configured()) return false;
        $u = DB::one('SELECT email, email_verified_at, pref_lang FROM users WHERE id = ?', [$userId]);
        if (!$u || trim((string) $u['email']) === '' || $u['email_verified_at'] !== null) return false;
        $token = EmailTokens::issue($userId, EmailTokens::VERIFY, (string) $u['email']);
        $lang = isset(I18n::LOCALES[(string) $u['pref_lang']]) ? (string) $u['pref_lang'] : I18n::locale();
        I18n::using($lang, static function () use ($u, $token): void {
            [$text, $html] = Mailer::compose(
                t('email.verify_h'),
                [t('email.verify_p1', ['site' => site_name()]), t('email.verify_p2', ['days' => (int) (EmailTokens::ttlMinutes(EmailTokens::VERIFY) / 1440)])],
                t('email.verify_btn'),
                EmailTokens::link(EmailTokens::VERIFY, $token),
                t('email.footer_ignore')
            );
            Mailer::later((string) $u['email'], t('email.verify_s', ['site' => site_name()]), $text, $html, 'verify');
        });
        return true;
    }

    // ---- password reset ----------------------------------------------------------------------------

    public static function passwordReset(int $userId): bool
    {
        if (!Mailer::configured()) return false;
        $u = self::target($userId, false, false);
        if ($u === null) return false;
        $token = EmailTokens::issue($userId, EmailTokens::RESET, $u['email']);
        I18n::using($u['lang'], static function () use ($u, $token): void {
            [$text, $html] = Mailer::compose(
                t('email.reset_h'),
                [t('email.reset_p1', ['site' => site_name()]), t('email.reset_p2', ['min' => EmailTokens::ttlMinutes(EmailTokens::RESET)])],
                t('email.reset_btn'),
                EmailTokens::link(EmailTokens::RESET, $token),
                t('email.footer_ignore')
            );
            Mailer::later($u['email'], t('email.reset_s', ['site' => site_name()]), $text, $html, 'reset');
        });
        return true;
    }

    // ---- article decisions --------------------------------------------------------------------------

    /** @param string $action publish | changes | reject */
    public static function articleDecision(array $a, string $action, string $note): void
    {
        if (!in_array($action, ['publish', 'changes', 'reject'], true)) return;
        Inbox::add((int) $a['author_id'], 'art_' . $action, ['title' => (string) $a['title']], $action === 'publish' ? Articles::url($a) : '/write/' . (int) $a['id']);
        if (!Mailer::configured() || Settings::get('notify_author_status', '1') !== '1') return;
        $uid = (int) $a['author_id'];
        $u = self::target($uid, true, true);
        if ($u === null) return;
        $url = $action === 'publish' ? abs_url(Articles::url($a)) : abs_url('/write/' . (int) $a['id']);
        I18n::using($u['lang'], function () use ($u, $a, $action, $note, $url, $uid): void {
            $lines = [t('email.art_' . $action, ['title' => (string) $a['title']])];
            if ($note !== '' && $action !== 'publish') $lines[] = t('email.art_note') . "\n" . $note;
            [$text, $html] = Mailer::compose(t('email.art_h_' . $action), $lines, t('email.art_btn_' . $action), $url, self::footer($uid));
            Mailer::later($u['email'], t('email.art_s_' . $action, ['title' => mb_substr((string) $a['title'], 0, 80)]), $text, $html, 'article');
        });
    }

    // ---- new submission, to the moderators ---------------------------------------------------------

    /** Tell every active moderator and tech admin (with a confirmed address who has not opted out) that an article waits for review. */
    public static function articleSubmitted(array $a): void
    {
        $name = display_name($a);
        foreach (Inbox::staffIds((int) $a['author_id']) as $sid) {
            Inbox::add($sid, 'art_submitted', ['name' => $name !== '' ? $name : '?', 'title' => (string) $a['title']], '/moderator/articles/' . (int) $a['id']);
        }
        if (!Mailer::configured() || Settings::get('notify_moderators_submit', '1') !== '1') return;
        $url = abs_url('/moderator/articles/' . (int) $a['id']);
        foreach (DB::all("SELECT id FROM users WHERE role IN ('moderator', 'tech_admin') AND status = 'active'") as $m) {
            $uid = (int) $m['id'];
            if ($uid === (int) $a['author_id']) continue;
            $u = self::target($uid, true, true);
            if ($u === null) continue;
            I18n::using($u['lang'], function () use ($u, $a, $name, $url, $uid): void {
                [$text, $html] = Mailer::compose(
                    t('email.sub_h'),
                    [t('email.sub_p', ['name' => $name !== '' ? $name : '?', 'title' => (string) $a['title']])],
                    t('email.sub_btn'), $url, self::footer($uid)
                );
                Mailer::later($u['email'], t('email.sub_s', ['title' => mb_substr((string) $a['title'], 0, 80)]), $text, $html, 'article');
            });
        }
    }

    // ---- co-authors -----------------------------------------------------------------------------------

    private static function collabMail(int $toUserId, string $key, array $vars, string $path): void
    {
        Inbox::add($toUserId, $key, $vars, $path);
        if (!Mailer::configured()) return;
        $u = self::target($toUserId, true, true);
        if ($u === null) return;
        I18n::using($u['lang'], function () use ($u, $toUserId, $key, $vars, $path): void {
            [$text, $html] = Mailer::compose(t('email.' . $key . '_h'), [t('email.' . $key . '_p', $vars)], t('email.' . $key . '_btn'), abs_url($path), self::footer($toUserId));
            Mailer::later($u['email'], t('email.' . $key . '_s', $vars), $text, $html, 'article');
        });
    }

    /** Tell people they were invited to co-author an article. @param list<int> $userIds */
    public static function collabInvited(array $article, array $userIds): void
    {
        $by = DB::one('SELECT u.uid, p.full_name, p.full_name_bn FROM users u LEFT JOIN user_profiles p ON p.user_id = u.id WHERE u.id = ?', [(int) $article['author_id']]) ?? [];
        foreach ($userIds as $uid) {
            self::collabMail((int) $uid, 'collab_inv', ['name' => display_name($by) ?: '?', 'title' => mb_substr((string) $article['title'], 0, 100)], '/collab');
        }
    }

    /** Tell the writer that a co-author accepted or declined. */
    public static function collabAnswered(array $article, int $byUserId, bool $accepted): void
    {
        $by = DB::one('SELECT u.uid, p.full_name, p.full_name_bn FROM users u LEFT JOIN user_profiles p ON p.user_id = u.id WHERE u.id = ?', [$byUserId]) ?? [];
        self::collabMail((int) $article['author_id'], $accepted ? 'collab_yes' : 'collab_no',
            ['name' => display_name($by) ?: '?', 'title' => mb_substr((string) $article['title'], 0, 100)], '/write/' . (int) $article['id']);
    }

    /** Tell the writer that the last co-author accepted and the article went on. */
    public static function collabSent(array $article, string $status): void
    {
        self::collabMail((int) $article['author_id'], 'collab_sent', ['title' => mb_substr((string) $article['title'], 0, 100)], '/write');
    }

    // ---- edits of published articles ----------------------------------------------------------------

    /** Tell the moderators that a published article has a proposed edit waiting. */
    public static function revisionSubmitted(array $a, int $revId): void
    {
        $name = display_name($a);
        foreach (Inbox::staffIds((int) $a['author_id']) as $sid) {
            Inbox::add($sid, 'rev_submitted', ['name' => $name !== '' ? $name : '?', 'title' => (string) $a['title']], '/moderator/revisions/' . $revId);
        }
        if (!Mailer::configured() || Settings::get('notify_moderators_submit', '1') !== '1') return;
        $url = abs_url('/moderator/revisions/' . $revId);
        foreach (DB::all("SELECT id FROM users WHERE role IN ('moderator', 'tech_admin') AND status = 'active'") as $m) {
            $uid = (int) $m['id'];
            if ($uid === (int) $a['author_id']) continue;
            $u = self::target($uid, true, true);
            if ($u === null) continue;
            I18n::using($u['lang'], function () use ($u, $a, $name, $url, $uid): void {
                [$text, $html] = Mailer::compose(
                    t('email.rev_h'),
                    [t('email.rev_p', ['name' => $name !== '' ? $name : '?', 'title' => (string) $a['title']])],
                    t('email.rev_btn'), $url, self::footer($uid)
                );
                Mailer::later($u['email'], t('email.rev_s', ['title' => mb_substr((string) $a['title'], 0, 80)]), $text, $html, 'article');
            });
        }
    }

    /** @param string $action approve | changes | reject */
    public static function revisionDecision(array $a, array $rev, string $action, string $note): void
    {
        if (!in_array($action, ['approve', 'changes', 'reject'], true)) return;
        Inbox::add((int) $a['author_id'], 'rev_' . $action, ['title' => (string) $a['title']],
            $action === 'approve' ? Articles::url($a) : ($action === 'changes' ? '/write/' . (int) $a['id'] . '/revise' : '/write'));
        if (!Mailer::configured() || Settings::get('notify_author_status', '1') !== '1') return;
        $uid = (int) $a['author_id'];
        $u = self::target($uid, true, true);
        if ($u === null) return;
        $url = $action === 'approve' ? abs_url(Articles::url($a)) : abs_url($action === 'changes' ? '/write/' . (int) $a['id'] . '/revise' : '/write');
        I18n::using($u['lang'], function () use ($u, $a, $action, $note, $url, $uid): void {
            $lines = [t('email.rev_dec_' . $action, ['title' => (string) $a['title']])];
            if ($note !== '' && $action !== 'approve') $lines[] = t('email.art_note') . "\n" . $note;
            [$text, $html] = Mailer::compose(t('email.rev_dec_h_' . $action), $lines, t('email.rev_dec_btn_' . $action), $url, self::footer($uid));
            Mailer::later($u['email'], t('email.rev_dec_s_' . $action, ['title' => mb_substr((string) $a['title'], 0, 80)]), $text, $html, 'article');
        });
    }

    // ---- comments -----------------------------------------------------------------------------------

    /** Tell the article's author, and the author of the comment being answered, about a new comment. */
    public static function commentPosted(array $a, int $commenterId, ?int $parentId): void
    {
        $mailOn = Mailer::configured() && Settings::get('notify_comments', '1') === '1';
        $who = [];                                        // user id => 'reply' | 'comment'
        if ($parentId !== null) {
            $pu = (int) DB::val('SELECT user_id FROM article_comments WHERE id = ?', [$parentId]);
            if ($pu > 0) $who[$pu] = 'reply';
        }
        $au = (int) $a['author_id'];
        if (!isset($who[$au])) $who[$au] = 'comment';
        $name = (string) (DB::val('SELECT COALESCE(NULLIF(full_name, \'\'), full_name_bn) FROM user_profiles WHERE user_id = ?', [$commenterId]) ?? '');
        if ($name === '') $name = '?';
        $url = abs_url(Articles::url($a)) . '#comments';
        foreach ($who as $uid => $kind) {
            if ($uid === $commenterId) continue;
            Inbox::add($uid, $kind, ['name' => $name, 'title' => (string) $a['title']], Articles::url($a) . '#comments');
            if (!$mailOn) continue;
            $u = self::target($uid, true, true);
            if ($u === null) continue;
            I18n::using($u['lang'], function () use ($u, $a, $kind, $name, $url, $uid): void {
                [$text, $html] = Mailer::compose(
                    t('email.cm_h_' . $kind),
                    [t('email.cm_p_' . $kind, ['name' => $name, 'title' => (string) $a['title']])],
                    t('email.cm_btn'), $url, self::footer($uid)
                );
                Mailer::later($u['email'], t('email.cm_s_' . $kind, ['title' => mb_substr((string) $a['title'], 0, 80)]), $text, $html, 'comment');
            });
        }
    }
    // ---- two-step sign-in ----------------------------------------------------------------------------

    /** The 6-digit sign-in / set-up code. Needs a confirmed address. @return bool false when nothing could be sent */
    public static function twofaCode(int $userId, string $code, int $minutes): bool
    {
        if (!Mailer::configured()) return false;
        $u = self::target($userId, true, false);
        if ($u === null) return false;
        I18n::using($u['lang'], static function () use ($u, $code, $minutes): void {
            [$text, $html] = Mailer::compose(
                t('email.tf_h'),
                [t('email.tf_p1', ['site' => site_name()]), t('email.tf_code', ['code' => $code]), t('email.tf_p2', ['min' => $minutes])],
                null, null,
                t('email.tf_footer')
            );
            Mailer::later($u['email'], t('email.tf_s', ['code' => $code, 'site' => site_name()]), $text, $html, 'twofa');
        });
        return true;
    }

    /**
     * A security change on the account (second step switched on or off, new backup codes, reset by an admin).
     * @param string $event totp_on | totp_off | email_on | email_off | backup_new | reset | devices_out
     */
    public static function security(int $userId, string $event): void
    {
        if (!Mailer::configured() || Settings::get('security_alert_email', '1') !== '1') return;
        if (!in_array($event, ['totp_on', 'totp_off', 'email_on', 'email_off', 'backup_new', 'reset', 'devices_out'], true)) return;
        $u = self::target($userId, true, false);
        if ($u === null) return;
        $where = [\App\Core\Request::ip(), \App\Core\Sessions::label(), date('Y-m-d H:i')];
        I18n::using($u['lang'], static function () use ($u, $event, $where): void {
            $lines = [t('email.sec_' . $event)];
            if ($event !== 'reset') $lines[] = t('email.sec_where', ['ip' => $where[0], 'device' => $where[1], 'time' => $where[2]]);
            $lines[] = t('email.sec_not_you');
            [$text, $html] = Mailer::compose(t('email.sec_h'), $lines, t('email.sec_btn'), abs_url('/security'), '');
            Mailer::later($u['email'], t('email.sec_s', ['site' => site_name()]), $text, $html, 'security');
        });
    }
}
