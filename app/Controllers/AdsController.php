<?php
namespace App\Controllers;

use App\Core\{Audit, Auth, DB, Flash, View};
use App\Services\{Ads, ArticleImages, Articles, Tags};

/** Ads page (moderators and tech admins): paid, sponsored articles with an Ad badge, featured around the site and printable in magazines. */
final class AdsController
{
    private static function actor(): array { return Auth::needRole('moderator', 'tech_admin'); }

    private static function adOr404(string $id): array
    {
        $ad = ctype_digit($id) ? Ads::find((int) $id) : null;
        if ($ad === null) abort(404);
        return $ad;
    }

    public static function index(): void
    {
        $actor = self::actor();
        View::render('portal/ads', ['title' => t('ads.title'), 'actor' => $actor, 'ads' => Ads::all()]);
    }

    public static function create(): void
    {
        $actor = self::actor();
        View::render('portal/ad_form', ['title' => t('ads.new'), 'actor' => $actor, 'ad' => null, 'old' => ['mode' => 'new'], 'errors' => [], 'types' => Articles::types()]);
    }

    public static function edit(string $id): void
    {
        $actor = self::actor();
        $ad = self::adOr404($id);
        $ad['mode'] = 'edit';
        View::render('portal/ad_form', ['title' => t('ads.edit'), 'actor' => $actor, 'ad' => $ad, 'old' => $ad + ['tags' => Tags::csvFor((int) $ad['article_id'])], 'errors' => [], 'types' => Articles::types()]);
    }

    private static function again(array $actor, ?array $ad, array $errors): never
    {
        View::render('portal/ad_form', ['title' => t($ad ? 'ads.edit' : 'ads.new'), 'actor' => $actor, 'ad' => $ad, 'old' => $_POST, 'errors' => $errors, 'types' => Articles::types()]);
        exit;
    }

    /** The article fields of the form (a new sponsored article, or the text of a staff-written one). */
    private static function articleFields(array &$errors): array
    {
        $lang = in_array(post('lang'), Articles::LANGS, true) ? post('lang') : 'en';
        $title = mb_substr(post('title'), 0, 190);
        $body = mb_substr(trim((string) ($_POST['body'] ?? '')), 0, 200000);
        if ($title === '') $errors['title'] = 'ads.err_title';
        if ($body === '') $errors['body'] = 'ads.err_body';
        $type = ctype_digit(post('type_id')) && post('type_id') !== '' ? (int) post('type_id') : null;
        if ($type !== null && DB::val('SELECT 1 FROM article_types WHERE id = ?', [$type]) === null) $type = null;
        return ['title' => $title, 'summary' => mb_substr(post('summary'), 0, 400), 'body' => $body, 'lang' => $lang, 'type_id' => $type, 'department_id' => null];
    }

    private static function cover(array $actor, ?string $old, array &$errors): ?string
    {
        if (post('remove_cover') === '1') { ArticleImages::delete($old); $old = null; }
        $f = $_FILES['cover'] ?? null;
        if (is_array($f) && (int) ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try { $new = ArticleImages::cover($f, (int) $actor['id']); ArticleImages::delete($old); return $new; }
            catch (\RuntimeException $e) { $errors['cover'] = 'profile.' . $e->getMessage(); }
        }
        return $old;
    }

    public static function store(): void
    {
        $actor = self::actor();
        [$c, $errors] = Ads::clean($_POST);
        $mode = post('mode') === 'existing' ? 'existing' : 'new';
        $articleId = 0;
        $fields = [];
        if ($mode === 'existing') {
            $articleId = (int) (preg_match('/(\d+)\D*$/', post('article_ref'), $m) === 1 ? $m[1] : 0);
            $a = $articleId > 0 ? Articles::published($articleId) : null;
            if ($a === null) $errors['article_ref'] = 'ads.err_article';
            elseif (is_ad($a)) $errors['article_ref'] = 'ads.err_already';
        } else {
            $fields = self::articleFields($errors);
        }
        $cover = $mode === 'new' ? self::cover($actor, null, $errors) : null;
        if ($errors) { ArticleImages::delete($cover); self::again($actor, null, $errors); }

        if ($mode === 'new') {
            $articleId = Articles::create((int) $actor['id'], $fields + ['cover_path' => $cover]);
            DB::exec("UPDATE articles SET status = 'published', published_at = NOW(), submitted_at = NOW(), review_label = 'none', reviewed_by = ? WHERE id = ?", [(int) $actor['id'], $articleId]);
            Tags::set($articleId, post('tags'));
        }
        $adId = Ads::create($articleId, $c, (int) $actor['id']);
        Audit::log('ad.created', $c['sponsor_name'] . ' ad #' . $adId . ' article #' . $articleId);
        Flash::add('ok', t('ads.created'));
        redirect('/moderator/ads');
    }

    public static function update(string $id): void
    {
        $actor = self::actor();
        $ad = self::adOr404($id);
        [$c, $errors] = Ads::clean($_POST);
        $fields = [];
        $cover = $ad['cover_path'];
        if (Ads::staffWritten($ad)) {
            $fields = self::articleFields($errors);
            $cover = self::cover($actor, $ad['cover_path'], $errors);
        }
        if ($errors) self::again($actor, $ad, $errors);
        Ads::update((int) $ad['id'], $c);
        if ($fields) {
            Articles::update((int) $ad['article_id'], $fields + ['cover_path' => $cover]);
            Tags::set((int) $ad['article_id'], post('tags'));
        }
        Audit::log('ad.updated', 'ad #' . (int) $ad['id']);
        Flash::add('ok', t('ads.saved'));
        redirect('/moderator/ads');
    }

    public static function status(string $id): void
    {
        self::actor();
        $ad = self::adOr404($id);
        Ads::setStatus((int) $ad['id'], $ad['status'] === 'active' ? 'paused' : 'active');
        Audit::log('ad.status', 'ad #' . (int) $ad['id']);
        redirect('/moderator/ads');
    }

    public static function remove(string $id): void
    {
        self::actor();
        $ad = self::adOr404($id);
        $withArticle = post('with_article') === '1' && Ads::staffWritten($ad);
        Ads::remove((int) $ad['id'], $withArticle);
        Audit::log('ad.removed', 'ad #' . (int) $ad['id'] . ($withArticle ? ' with article' : ''));
        Flash::add('ok', t('ads.removed'));
        redirect('/moderator/ads');
    }
}
