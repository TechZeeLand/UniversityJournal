<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Audit, Auth, DB, Flash, Request, View};
use App\Services\{ContactEmails, Inbox, Mailer, Pages};

/** The form on the Contact page (mailed to the address chosen by purpose, also kept in a list for moderators). */
final class ContactController
{
    public static function enabled(): bool { return setting('contact_form_enabled', '1') === '1'; }

    private static function ipHash(): string { return hash('sha256', 'contact|' . Request::ip()); }

    /** The Contact page again, with the form's errors and what the visitor typed. */
    private static function showPage(array $old, array $errors): void
    {
        $p = Pages::bySlug('contact', true);
        if ($p === null) abort(404);
        if ($errors) http_response_code(422);
        View::render('pages/page', [
            'title' => Pages::title($p), 'page' => $p,
            'html' => \App\Core\Markdown::render(Pages::expand(Pages::body($p))),
            'contactOld' => $old, 'contactErrors' => $errors,
        ]);
    }

    public static function send(): void
    {
        if (!self::enabled()) abort(404);
        $choices = ContactEmails::formChoices();
        $purpose = post('purpose');
        $in = [
            'name' => mb_substr(post('name'), 0, 120),
            'email' => mb_substr(post('email'), 0, 190),
            'purpose' => isset($choices[$purpose]) ? $purpose : (string) array_key_first($choices),
            'subject' => mb_substr(str_replace(["\r", "\n"], ' ', post('subject')), 0, 150),
            'message' => mb_substr(str_replace("\r", '', post('message')), 0, 3000),
        ];
        if (post('website') !== '') { Flash::add('ok', t('contact.sent')); redirect('/contact'); }   // a hidden field only robots fill in

        $errors = [];
        if ($in['name'] === '') $errors['name'] = t('adv.err_name');
        if (filter_var($in['email'], FILTER_VALIDATE_EMAIL) === false) $errors['email'] = t('adv.err_email');
        if (mb_strlen($in['message']) < 10) $errors['message'] = t('adv.err_message');
        $per = max(1, min(20, (int) setting('contact_form_per_hour', '3')));
        if (!$errors && (int) DB::val('SELECT COUNT(*) FROM contact_messages WHERE ip_hash = ? AND created_at > (NOW() - INTERVAL 1 HOUR)', [self::ipHash()]) >= $per) {
            $errors['message'] = t('adv.err_rate');
        }
        if ($errors) { self::showPage($in, $errors); return; }

        $to = ContactEmails::address($in['purpose']);
        DB::exec('INSERT INTO contact_messages (name, email, purpose, subject, message, ip_hash, mail_status) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$in['name'], $in['email'], $in['purpose'], nn($in['subject']), $in['message'], self::ipHash(), 'saved']);
        $id = DB::lastId();
        $label = $choices[$in['purpose']] ?? $in['purpose'];
        foreach (Inbox::staffIds() as $sid) {
            Inbox::add($sid, 'contact_msg', ['name' => $in['name'], 'topic' => $label], '/moderator/messages');
        }
        if ($to !== '' && Mailer::configured()) {
            $subject = t('contact.mail_subject', ['site' => site_name()]);
            $lines = [t('contact.mail_from') . ': ' . $in['name'] . ' <' . $in['email'] . '>', t('contact.f_purpose') . ': ' . $label];
            if ($in['subject'] !== '') $lines[] = t('contact.f_subject') . ': ' . $in['subject'];
            $lines[] = $in['message'];
            [$text, $html] = Mailer::compose($subject, $lines, t('contact.open_list'), abs_url('/moderator/messages'));
            Mailer::later($to, $subject . ' - ' . $in['name'], $text, $html, 'contact', $in['email']);
            DB::exec("UPDATE contact_messages SET mail_status = 'queued' WHERE id = ?", [$id]);
        }
        Flash::add('ok', t('contact.sent'));
        redirect('/contact');
    }

    // ---- moderators and tech admins -------------------------------------------------------------

    public static function messages(): void
    {
        $actor = Auth::needRole('moderator', 'tech_admin');
        $filter = ($_GET['s'] ?? '') === 'handled' ? 'handled' : (($_GET['s'] ?? '') === 'all' ? 'all' : 'new');
        $where = $filter === 'all' ? '1' : "status = '" . $filter . "'";
        $rows = DB::all("SELECT * FROM contact_messages WHERE $where ORDER BY id DESC LIMIT 200");
        $labels = [];
        foreach (ContactEmails::all() as $r) $labels[(string) $r['purpose']] = ContactEmails::label($r);
        View::render('portal/messages', ['title' => t('contact.msg_title'), 'actor' => $actor, 'rows' => $rows, 'filter' => $filter, 'labels' => $labels]);
    }

    public static function status(string $id): void
    {
        $actor = Auth::needRole('moderator', 'tech_admin');
        if (!ctype_digit($id)) abort(404);
        $to = post('to') === 'new' ? 'new' : 'handled';
        DB::exec('UPDATE contact_messages SET status = ?, handled_by = ?, handled_at = ? WHERE id = ?',
            [$to, $to === 'handled' ? (int) $actor['id'] : null, $to === 'handled' ? date('Y-m-d H:i:s') : null, (int) $id]);
        redirect('/moderator/messages' . (post('back') === 'all' ? '?s=all' : ''));
    }

    public static function delete(string $id): void
    {
        $actor = Auth::needRole('moderator', 'tech_admin');
        if (!ctype_digit($id)) abort(404);
        DB::exec('DELETE FROM contact_messages WHERE id = ?', [(int) $id]);
        Audit::log('contactmsg.deleted', \App\Core\Identity::loginId($actor), null, (int) $id);
        Flash::add('ok', t('contact.msg_deleted'));
        redirect('/moderator/messages');
    }
}
