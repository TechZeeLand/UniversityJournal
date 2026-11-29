<?php
namespace App\Controllers;

use App\Core\{Audit, Auth, Flash, View};
use App\Services\{ArticleImages, Articles, Magazines, PdfClient};

/** Magazine builder (moderators and tech admins): issues made of articles, ads, text and picture pages, made into a print-ready PDF. */
final class MagazineController
{
    private static function actor(): array { return Auth::needRole('moderator', 'tech_admin'); }

    private static function issueOr404(string $id): array
    {
        $i = ctype_digit($id) ? Magazines::find((int) $id) : null;
        if ($i === null) abort(404);
        return $i;
    }

    private static function itemOr404(array $issue, string $iid): array
    {
        $it = ctype_digit($iid) ? Magazines::item((int) $issue['id'], (int) $iid) : null;
        if ($it === null) abort(404);
        return $it;
    }

    private static function back(array $issue, string $anchor = ''): never { redirect('/moderator/magazines/' . (int) $issue['id'] . $anchor); }

    public static function index(): void
    {
        $actor = self::actor();
        View::render('portal/magazines', ['title' => t('mag.title'), 'actor' => $actor, 'issues' => Magazines::issues()]);
    }

    public static function create(): void
    {
        $actor = self::actor();
        [$c, $err] = Magazines::clean(['title' => post('title'), 'lang' => post('lang'), 'page_size' => post('page_size') ?: setting('print_page_size', 'a4'), 'show_toc' => '1']);
        if ($err) { Flash::add('error', t($err['title'])); redirect('/moderator/magazines'); }
        $id = Magazines::create($c, (int) $actor['id']);
        Audit::log('magazine.created', $c['title'] . ' #' . $id);
        redirect('/moderator/magazines/' . $id);
    }

    public static function edit(string $id): void
    {
        $actor = self::actor();
        $issue = self::issueOr404($id);
        $q = mb_substr(trim((string) ($_GET['aq'] ?? '')), 0, 80);
        $adsOnly = ($_GET['ads'] ?? '') === '1';
        View::render('portal/magazine', [
            'title' => (string) $issue['title'], 'actor' => $actor, 'issue' => $issue, 'items' => Magazines::items((int) $issue['id']),
            'cands' => Magazines::candidates($q, $adsOnly), 'aq' => $q, 'adsOnly' => $adsOnly, 'errors' => [], 'pdfOn' => PdfClient::enabled(),
        ]);
    }

    public static function update(string $id): void
    {
        $actor = self::actor();
        $issue = self::issueOr404($id);
        [$c, $err] = Magazines::clean($_POST);
        $cover = $issue['cover_path'];
        if (post('remove_cover') === '1') { ArticleImages::delete($cover); $cover = null; }
        $f = $_FILES['cover'] ?? null;
        if (is_array($f) && (int) ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try { $new = ArticleImages::portrait($f, (int) $actor['id']); ArticleImages::delete($cover); $cover = $new; }
            catch (\RuntimeException $e) { $err['cover'] = 'profile.' . $e->getMessage(); }
        }
        if ($err) {
            Flash::add('error', implode(' ', array_map(static fn($k) => t($k), $err)));
            self::back($issue);
        }
        Magazines::update((int) $issue['id'], $c, $cover);
        Audit::log('magazine.updated', '#' . (int) $issue['id']);
        Flash::add('ok', t('mag.saved'));
        self::back($issue);
    }

    public static function delete(string $id): void
    {
        self::actor();
        $issue = self::issueOr404($id);
        Magazines::delete((int) $issue['id']);
        Audit::log('magazine.deleted', $issue['title'] . ' #' . (int) $issue['id']);
        Flash::add('ok', t('mag.deleted'));
        redirect('/moderator/magazines');
    }

    public static function itemAdd(string $id): void
    {
        $actor = self::actor();
        $issue = self::issueOr404($id);
        $kind = in_array(post('kind'), ['article', 'text', 'image'], true) ? post('kind') : 'article';
        $f = ['layout' => post('layout'), 'show_qr' => post('show_qr') === '1' || $kind === 'article' && post('show_qr') !== '0'];
        if ($kind === 'article') {
            $aid = ctype_digit(post('article_id')) ? (int) post('article_id') : 0;
            if (Articles::published($aid) === null) { Flash::add('error', t('mag.err_article')); self::back($issue, '#add'); }
            $f['article_id'] = $aid;
            $f['show_qr'] = true;
        } elseif ($kind === 'text') {
            $f['title'] = nn(mb_substr(post('title'), 0, 190));
            $f['body'] = mb_substr(trim((string) ($_POST['body'] ?? '')), 0, 100000);
            $f['show_qr'] = false;
            if ($f['body'] === '') { Flash::add('error', t('mag.err_text')); self::back($issue, '#add'); }
        } else {
            $up = $_FILES['image'] ?? null;
            if (!is_array($up) || (int) ($up['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { Flash::add('error', t('mag.err_image')); self::back($issue, '#add'); }
            try { $f['image_path'] = ArticleImages::inline($up, (int) $actor['id']); }
            catch (\RuntimeException $e) { Flash::add('error', t('profile.' . $e->getMessage())); self::back($issue, '#add'); }
            $f['caption'] = nn(mb_substr(post('caption'), 0, 255));
            $f['show_qr'] = false;
        }
        Magazines::addItem((int) $issue['id'], $kind, $f);
        Flash::add('ok', t('mag.page_added'));
        self::back($issue, '#pages');
    }

    public static function itemUpdate(string $id, string $iid): void
    {
        self::actor();
        $issue = self::issueOr404($id);
        $it = self::itemOr404($issue, $iid);
        Magazines::updateItem($it, [
            'layout' => post('layout'), 'title' => nn(mb_substr(post('title'), 0, 190)), 'body' => mb_substr(trim((string) ($_POST['body'] ?? '')), 0, 100000),
            'caption' => nn(mb_substr(post('caption'), 0, 255)), 'show_qr' => post('show_qr') === '1',
        ]);
        Flash::add('ok', t('mag.saved'));
        self::back($issue, '#item-' . (int) $it['id']);
    }

    public static function itemDelete(string $id, string $iid): void
    {
        self::actor();
        $issue = self::issueOr404($id);
        Magazines::deleteItem(self::itemOr404($issue, $iid));
        Flash::add('ok', t('mag.page_removed'));
        self::back($issue, '#pages');
    }

    public static function itemMove(string $id, string $iid): void
    {
        self::actor();
        $issue = self::issueOr404($id);
        $it = self::itemOr404($issue, $iid);
        Magazines::moveItem($it, post('dir') === 'up' ? -1 : 1);
        self::back($issue, '#item-' . (int) $it['id']);
    }

    /** Make the PDF of the whole issue and send it (download, or open in the browser with ?inline=1). */
    public static function pdf(string $id): void
    {
        self::actor();
        $issue = self::issueOr404($id);
        if (!PdfClient::enabled()) { Flash::add('error', t('mag.pdf_off')); self::back($issue); }
        $pdf = PdfClient::render(Magazines::html($issue), (string) $issue['title'], $err);
        if ($pdf === null) {
            error_log('PDF maker failed for magazine #' . (int) $issue['id'] . ': ' . $err);
            Flash::add('error', t('mag.pdf_fail', ['why' => (string) $err]));
            self::back($issue);
        }
        Audit::log('magazine.pdf', '#' . (int) $issue['id']);
        PdfClient::send($pdf, 'magazine-' . (int) $issue['id'] . '-' . preg_replace('/[^a-z0-9]+/i', '-', (string) $issue['title']) . '.pdf', ($_GET['inline'] ?? '') === '1');
    }
}
