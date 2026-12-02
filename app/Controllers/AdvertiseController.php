<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Audit, Auth, DB, Flash, Request, View};
use App\Services\{Ads, Articles, Mailer, Pages};

/** The public Advertise page and its enquiry form (mailed to the separate advertising address), and the moderators' enquiry list. */
final class AdvertiseController
{
    public const TOPICS = ['site', 'article', 'magazine', 'other'];

    private static function ipHash(): string { return hash('sha256', 'adv|' . Request::ip()); }

    private static function formOpen(): bool { return setting('ads_inquiry_enabled', '1') === '1'; }

    /** Package name and price in the visitor's language. */
    public static function packageLabel(array $p): string
    {
        $bn = \App\Core\I18n::locale() === 'bn';
        $name = ($bn && trim((string) $p['name_bn']) !== '') ? (string) $p['name_bn'] : (string) $p['name_en'];
        $price = ($bn && trim((string) $p['price_bn']) !== '') ? (string) $p['price_bn'] : (string) ($p['price_en'] ?? '');
        return $price !== '' ? $name . ' (' . $price . ')' : $name;
    }

    /** @return list<array> the packages shown on the Advertise page */
    public static function packages(): array
    {
        return DB::all('SELECT * FROM ad_packages WHERE active = 1 ORDER BY sort_order, id');
    }

    // ---- public --------------------------------------------------------------------------------

    public static function show(): void
    {
        $page = Pages::bySlug('advertise', true);
        $html = $page !== null ? \App\Core\Markdown::render(Pages::expand(Pages::body($page))) : '';
        View::render('pages/advertise', [
            'title' => $page !== null ? Pages::title($page) : t('nav.advertise'),
            'html' => $html,
            'ads' => setting('advertise_show_ads', '1') === '1' ? Ads::showcase(12) : [],
            'stats' => setting('advertise_show_stats', '1') === '1' ? Articles::stats() : null,
            'packages' => setting('advertise_show_packages', '1') === '1' ? self::packages() : [],
            'priceNote' => localized_setting('advertise_price_note'),
            'formOpen' => self::formOpen(),
            'phone' => trim((string) setting('ads_contact_phone', '')),
        ]);
    }

    public static function form(): void
    {
        if (!self::formOpen()) abort(404);
        $u = Auth::user();
        $old = ['name' => '', 'email' => '', 'phone' => '', 'organization' => '', 'topic' => 'site', 'message' => ''];
        if ($u !== null) {
            $old['email'] = (string) ($u['email'] ?? '');
            $old['name'] = (string) DB::val("SELECT COALESCE(NULLIF(full_name, ''), full_name_bn) FROM user_profiles WHERE user_id = ?", [(int) $u['id']]);
        }
        $adId = ctype_digit((string) ($_GET['ad'] ?? '')) ? (int) $_GET['ad'] : 0;
        $pkg = ctype_digit((string) ($_GET['pkg'] ?? '')) ? DB::one('SELECT * FROM ad_packages WHERE id = ? AND active = 1', [(int) $_GET['pkg']]) : null;
        self::renderForm($old, [], $adId, $pkg);
    }

    private static function renderForm(array $old, array $errors, int $adId, ?array $pkg = null): void
    {
        $ad = $adId > 0 ? DB::one('SELECT adv.id, adv.sponsor_name, a.title FROM ads adv JOIN articles a ON a.id = adv.article_id WHERE adv.id = ?', [$adId]) : null;
        if ($errors) http_response_code(422);
        View::render('pages/advertise_contact', ['title' => t('adv.contact_title'), 'old' => $old, 'errors' => $errors, 'ad' => $ad, 'pkg' => $pkg, 'topics' => self::TOPICS]);
    }

    public static function send(): void
    {
        if (!self::formOpen()) abort(404);
        $in = [
            'name' => mb_substr(post('name'), 0, 120),
            'email' => mb_substr(post('email'), 0, 190),
            'phone' => mb_substr(post('phone'), 0, 30),
            'organization' => mb_substr(post('organization'), 0, 150),
            'topic' => in_array(post('topic'), self::TOPICS, true) ? post('topic') : 'other',
            'message' => mb_substr(str_replace("\r", '', post('message')), 0, 3000),
        ];
        $adId = ctype_digit(post('ad_id')) ? (int) post('ad_id') : 0;
        if ($adId > 0 && DB::val('SELECT id FROM ads WHERE id = ?', [$adId]) === null) $adId = 0;
        $pkg = ctype_digit(post('pkg_id')) ? DB::one('SELECT * FROM ad_packages WHERE id = ? AND active = 1', [(int) post('pkg_id')]) : null;
        $pkgLabel = $pkg !== null ? mb_substr(self::packageLabel($pkg), 0, 190) : null;

        // a hidden field that people leave empty and robots fill in
        if (post('website') !== '') { Flash::add('ok', t('adv.sent')); redirect('/advertise'); }

        $errors = [];
        if ($in['name'] === '') $errors['name'] = t('adv.err_name');
        if (filter_var($in['email'], FILTER_VALIDATE_EMAIL) === false) $errors['email'] = t('adv.err_email');
        if ($in['phone'] !== '' && preg_match('/^\+?[0-9][0-9 \-]{6,28}$/', $in['phone']) !== 1) $errors['phone'] = t('users.err_phone');
        if (mb_strlen($in['message']) < 10) $errors['message'] = t('adv.err_message');
        $per = max(1, min(20, (int) setting('ads_inquiry_per_hour', '3')));
        if (!$errors && (int) DB::val('SELECT COUNT(*) FROM ad_inquiries WHERE ip_hash = ? AND created_at > (NOW() - INTERVAL 1 HOUR)', [self::ipHash()]) >= $per) {
            $errors['message'] = t('adv.err_rate');
        }
        if ($errors) { self::renderForm($in, $errors, $adId, $pkg); return; }

        $to = \App\Services\ContactEmails::address('advertising');
        $mail = 'saved';
        DB::exec(
            'INSERT INTO ad_inquiries (name, email, phone, organization, topic, ad_id, package_label, message, ip_hash, mail_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$in['name'], $in['email'], nn($in['phone']), nn($in['organization']), $in['topic'], $adId > 0 ? $adId : null, $pkgLabel, $in['message'], self::ipHash(), $mail]
        );
        $id = DB::lastId();
        foreach (\App\Services\Inbox::staffIds() as $sid) {
            \App\Services\Inbox::add($sid, 'ad_inquiry', ['name' => $in['name'], 'topic' => t('adv.topic_' . $in['topic'])], '/moderator/inquiries');
        }

        if ($to !== '' && Mailer::configured()) {
            $lines = [t('adv.mail_from') . ': ' . $in['name'] . ($in['organization'] !== '' ? ' (' . $in['organization'] . ')' : ''),
                      t('adv.f_email') . ': ' . $in['email'] . ($in['phone'] !== '' ? "\n" . t('adv.f_phone') . ': ' . $in['phone'] : ''),
                      t('adv.f_topic') . ': ' . t('adv.topic_' . $in['topic'])];
            if ($pkgLabel !== null) $lines[] = t('adv.f_package') . ': ' . $pkgLabel;
            if ($adId > 0) $lines[] = t('adv.f_ad') . ': ' . abs_url('/moderator/ads/' . $adId);
            $lines[] = $in['message'];
            [$text, $html] = Mailer::compose(t('adv.mail_subject', ['site' => site_name()]), $lines, t('adv.open_list'), abs_url('/moderator/inquiries'));
            Mailer::later($to, t('adv.mail_subject', ['site' => site_name()]) . ' - ' . $in['name'], $text, $html, 'advertising', $in['email']);
            DB::exec("UPDATE ad_inquiries SET mail_status = 'queued' WHERE id = ?", [$id]);
        }
        Flash::add('ok', t('adv.sent'));
        redirect('/advertise');
    }

    // ---- moderators and tech admins -------------------------------------------------------------

    public static function inquiries(): void
    {
        $actor = Auth::needRole('moderator', 'tech_admin');
        $filter = ($_GET['s'] ?? '') === 'handled' ? 'handled' : (($_GET['s'] ?? '') === 'all' ? 'all' : 'new');
        $where = $filter === 'all' ? '1' : "q.status = '" . $filter . "'";
        $rows = DB::all("SELECT q.*, a.title AS ad_title, adv.sponsor_name FROM ad_inquiries q LEFT JOIN ads adv ON adv.id = q.ad_id LEFT JOIN articles a ON a.id = adv.article_id
                          WHERE $where ORDER BY q.id DESC LIMIT 200");
        View::render('portal/inquiries', [
            'title' => t('adv.inq_title'), 'actor' => $actor, 'rows' => $rows, 'filter' => $filter,
            'mailOn' => Mailer::configured() && \App\Services\ContactEmails::address('advertising') !== '',
        ]);
    }

    public static function inquiryStatus(string $id): void
    {
        $actor = Auth::needRole('moderator', 'tech_admin');
        if (!ctype_digit($id)) abort(404);
        $to = post('to') === 'new' ? 'new' : 'handled';
        DB::exec('UPDATE ad_inquiries SET status = ?, handled_by = ?, handled_at = ? WHERE id = ?', [$to, $to === 'handled' ? (int) $actor['id'] : null, $to === 'handled' ? date('Y-m-d H:i:s') : null, (int) $id]);
        redirect('/moderator/inquiries' . (post('back') === 'all' ? '?s=all' : ''));
    }

    public static function inquiryDelete(string $id): void
    {
        $actor = Auth::needRole('moderator', 'tech_admin');
        if (!ctype_digit($id)) abort(404);
        DB::exec('DELETE FROM ad_inquiries WHERE id = ?', [(int) $id]);
        Audit::log('adinquiry.deleted', \App\Core\Identity::loginId($actor), null, (int) $id);
        Flash::add('ok', t('adv.inq_deleted'));
        redirect('/moderator/inquiries');
    }

    // ---- packages and prices (moderators and tech admins) ---------------------------------------

    public static function packagesForm(): void
    {
        $actor = Auth::needRole('moderator', 'tech_admin');
        View::render('portal/ad_packages', ['title' => t('adv.pk_title'), 'actor' => $actor, 'rows' => DB::all('SELECT * FROM ad_packages ORDER BY sort_order, id')]);
    }

    public static function packagesSave(): void
    {
        $actor = Auth::needRole('moderator', 'tech_admin');
        $rows = is_array($_POST['pk'] ?? null) ? $_POST['pk'] : [];
        $n = 0;
        foreach ($rows as $r) {
            if (!is_array($r)) continue;
            $g = fn(string $k, int $max) => mb_substr(trim((string) ($r[$k] ?? '')), 0, $max);
            $id = ctype_digit((string) ($r['id'] ?? '')) ? (int) $r['id'] : 0;
            if (($r['del'] ?? '') === '1') {
                if ($id > 0) DB::exec('DELETE FROM ad_packages WHERE id = ?', [$id]);
                continue;
            }
            $name = $g('name_en', 120);
            if ($name === '') continue;
            $vals = [$name, nn($g('name_bn', 120)), nn($g('details_en', 400)), nn($g('details_bn', 400)), nn($g('price_en', 80)), nn($g('price_bn', 80)), ($r['active'] ?? '') === '1' ? 1 : 0, ++$n * 10];
            if ($id > 0) DB::exec('UPDATE ad_packages SET name_en = ?, name_bn = ?, details_en = ?, details_bn = ?, price_en = ?, price_bn = ?, active = ?, sort_order = ? WHERE id = ?', [...$vals, $id]);
            else DB::exec('INSERT INTO ad_packages (name_en, name_bn, details_en, details_bn, price_en, price_bn, active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', $vals);
        }
        Audit::log('adpackages.saved', \App\Core\Identity::loginId($actor));
        Flash::add('ok', t('adv.pk_saved'));
        redirect('/moderator/ads/packages');
    }
}
