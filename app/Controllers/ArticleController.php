<?php
namespace App\Controllers;

use App\Core\{Audit, Auth, Flash, Markdown, Request, View};
use App\Services\{Articles, Engagement, Notify, Profile, Readers};

/** What visitors and signed-in readers do with published articles: read, explore, react, comment, share. */
final class ArticleController
{
    private static function wantsJson(): bool
    {
        return str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    }

    private static function json(array $data, int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ---- home and explore -----------------------------------------------------------------------

    public static function home(): void
    {
        $n = max(4, min(40, (int) setting('home_latest_count', '20')));
        $latest = setting('home_show_latest', '1') === '1' ? Articles::latest($n) : [];
        $popular = $latest ? Articles::search(['sort' => 'most_read', 'period' => '30d'], 1, 5)['rows'] : [];
        \App\Controllers\PwaController::markCacheable();
        View::render('pages/home', ['title' => null, 'latest' => $latest, 'popular' => $popular, 'stats' => Articles::stats(), 'ads' => \App\Services\Ads::pick('home')]);
    }

    public static function explore(): void
    {
        $sorts = Articles::SORTS;
        $f = [
            'q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80),
            'type' => preg_match('/^[a-z0-9-]{1,60}$/', (string) ($_GET['type'] ?? '')) === 1 ? (string) $_GET['type'] : '',
            'dept' => ctype_digit((string) ($_GET['dept'] ?? '')) ? (int) $_GET['dept'] : 0,
            'author' => ctype_digit((string) ($_GET['author'] ?? '')) ? (int) $_GET['author'] : 0,
            'tag' => preg_match('/^[\p{L}\p{M}\p{N}-]{1,80}$/u', (string) ($_GET['tag'] ?? '')) === 1 ? (string) $_GET['tag'] : '',
            'lang' => in_array($_GET['lang'] ?? '', Articles::LANGS, true) ? (string) $_GET['lang'] : '',
            'sort' => in_array($_GET['sort'] ?? '', $sorts, true) ? (string) $_GET['sort'] : 'newest',
            'period' => isset(Articles::PERIODS[$_GET['period'] ?? '']) ? (string) $_GET['period'] : '',
            'from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['from'] ?? '')) === 1 ? (string) $_GET['from'] : '',
            'to' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['to'] ?? '')) === 1 ? (string) $_GET['to'] : '',
        ];
        $page = max(1, (int) ($_GET['p'] ?? 1));
        $per = max(6, min(48, (int) setting('explore_per_page', '12')));
        $res = Articles::search($f, $page, $per);
        View::render('pages/explore', [
            'title' => t('nav.explore'), 'f' => $f, 'rows' => $res['rows'], 'total' => $res['total'], 'page' => $page, 'per' => $per,
            'types' => Articles::types(), 'departments' => Profile::departments(),
            'ads' => $page === 1 ? \App\Services\Ads::pick('explore') : [],
        ]);
    }

    // ---- one article ------------------------------------------------------------------------------

    public static function show(string $id, string $slug = ''): void
    {
        $a = ctype_digit($id) ? Articles::find((int) $id) : null;
        if ($a === null) abort(404);
        $u = Auth::user();
        $published = $a['status'] === 'published' && $a['author_status'] === 'active';
        $preview = false;
        // drafts and queued articles: the writer, invited co-authors and moderators; private articles: also the teacher it was submitted to
        if (!Articles::canView($a, $u)) abort(404);
        if (!$published) {
            $preview = true;
        } elseif ($slug !== (string) $a['slug']) {
            redirect(Articles::url($a), 301);
        }
        if ($a['privacy'] !== 'public') header('X-Robots-Tag: noindex, nofollow');
        elseif ($published) \App\Controllers\PwaController::markCacheable();   // public and live: may be kept for offline reading
        if ($published) Articles::countView((int) $a['id']);

        $isAdmin = Auth::isAdmin($u);
        View::render('pages/article', [
            'title' => (string) $a['title'],
            'a' => $a,
            'html' => Markdown::render((string) $a['body']),
            'preview' => $preview,
            'authorPath' => Articles::authorPath($a),
            'mine' => Engagement::mine((int) $a['id'], $u ? (int) $u['id'] : null),
            'saved' => Engagement::bookmarked((int) $a['id'], $u ? (int) $u['id'] : null),
            'comments' => ($published && Engagement::commentsOn()) ? Engagement::comments((int) $a['id'], $isAdmin) : [],
            'related' => ($published && $a['privacy'] === 'public') ? Articles::related($a) : [],
            'ads' => $published ? \App\Services\Ads::pick('article', (int) $a['id']) : [],
            'canModerate' => $isAdmin,
            'coauthors' => \App\Services\Collab::names((int) $a['id']),
            'submittedTo' => (int) $a['for_submission'] === 1 ? Articles::submittedTo($a) : null,
            'refs' => (!is_ad($a) && \App\Services\Citations::refsEnabled()) ? \App\Services\Citations::parseRefs((string) $a['refs']) : [],
            'cite' => \App\Services\Citations::citable($a) ? \App\Services\Citations::all($a) : [],
            'meta' => ['description' => Articles::excerpt($a, 200), 'image' => $a['cover_path'] ? '/uploads/' . $a['cover_path'] : null, 'type' => 'article', 'noindex' => $a['privacy'] !== 'public',
                       'head' => \App\Services\Citations::metaTags($a)],
        ]);
    }

    /** A clean, paper-style version of one article, to print or to save as a PDF from the browser's print window. */
    public static function printView(string $id): void
    {
        if (setting('print_enabled', '1') !== '1') abort(404);
        $a = ctype_digit($id) ? Articles::find((int) $id) : null;
        if ($a === null) abort(404);
        $u = Auth::user();
        $published = $a['status'] === 'published' && $a['author_status'] === 'active';
        if (!Articles::canView($a, $u)) abort(404);
        header('X-Robots-Tag: noindex, nofollow');
        View::render('pages/article_print', [
            'title' => (string) $a['title'] . ' - ' . t('print.title_suffix'),
            'a' => $a,
            'html' => Markdown::render((string) $a['body']),
            'authorPath' => Articles::authorPath($a),
            'tags' => $published ? \App\Services\Tags::forArticle((int) $a['id']) : [],
            'refs' => (!is_ad($a) && \App\Services\Citations::refsEnabled()) ? \App\Services\Citations::parseRefs((string) $a['refs']) : [],
            'draft' => !$published,
        ], false);
    }

    /** Download of the citation as a BibTeX (.bib) or RIS (.ris) file, for reference managers. */
    public static function cite(string $id, string $ext): void
    {
        $a = ctype_digit($id) ? Articles::find((int) $id) : null;
        if ($a === null || !\App\Services\Citations::citable($a) || !Articles::canView($a, Auth::user())) abort(404);
        $fmt = $ext === 'bib' ? 'bibtex' : 'ris';
        if (!in_array($fmt, \App\Services\Citations::formats(), true)) abort(404);
        header('Content-Type: ' . ($fmt === 'bibtex' ? 'application/x-bibtex' : 'application/x-research-info-systems') . '; charset=utf-8');
        header('Content-Disposition: attachment; filename="article-' . (int) $a['id'] . '.' . $ext . '"');
        header('X-Content-Type-Options: nosniff');
        echo $fmt === 'bibtex' ? \App\Services\Citations::bibtex($a) . "\n" : \App\Services\Citations::ris($a, "\r\n");
    }

    /** The article as a PDF file made by the separate PDF maker. Falls back to the browser print page when the maker is not available. */
    public static function pdf(string $id): void
    {
        if (setting('print_enabled', '1') !== '1') abort(404);
        $a = ctype_digit($id) ? Articles::find((int) $id) : null;
        if ($a === null) abort(404);
        $u = Auth::user();
        $published = $a['status'] === 'published' && $a['author_status'] === 'active';
        if (!Articles::canView($a, $u)) abort(404);
        if (!\App\Services\PdfClient::enabled()) redirect('/article/' . (int) $a['id'] . '/print');
        $pdf = \App\Services\PdfClient::render(\App\Services\PdfDoc::articleDoc($a, setting('print_show_qr', '1') === '1'), (string) $a['title'], $err);
        if ($pdf === null) {
            error_log('PDF maker failed: ' . $err);
            redirect('/article/' . (int) $a['id'] . '/print?pdf=down');
        }
        \App\Services\PdfClient::send($pdf, 'article-' . (int) $a['id'] . '-' . $a['slug'] . '.pdf');
    }

    // ---- reactions, comments, share ---------------------------------------------------------------

    private static function publishedOr404(string $id): array
    {
        $a = ctype_digit($id) ? Articles::published((int) $id) : null;
        if ($a === null) abort(404);
        return $a;
    }

    public static function react(string $id): void
    {
        $a = self::publishedOr404($id);
        $u = Auth::user();
        $back = Articles::url($a) . '#reactions';
        if ($u === null) {
            if (self::wantsJson()) self::json(['ok' => false, 'login' => '/login?next=' . rawurlencode(Articles::url($a))], 401);
            Flash::add('info', t('auth.need_login'));
            redirect('/login?next=' . rawurlencode(Articles::url($a)));
        }
        if (!Engagement::reactionsOn()) abort(403);
        if (!Readers::mayInteract($u)) {
            Flash::add('error', t('email.need_verified'));
            if (self::wantsJson()) self::json(['ok' => false, 'redirect' => '/account'], 403);
            redirect('/account');
        }
        $v = post('value') === 'dislike' ? -1 : 1;
        $r = Engagement::react((int) $a['id'], (int) $u['id'], $v);
        if (self::wantsJson()) self::json(['ok' => true] + $r);
        redirect($back);
    }

    public static function commentAdd(string $id): void
    {
        $a = self::publishedOr404($id);
        $u = Auth::user();
        $back = Articles::url($a);
        if ($u === null) {
            Flash::add('info', t('auth.need_login'));
            redirect('/login?next=' . rawurlencode($back));
        }
        if (!Engagement::commentsOn()) abort(403);
        if (!Readers::mayInteract($u)) {
            Flash::add('error', t('email.need_verified'));
            redirect('/account');
        }
        $parent = ctype_digit(post('parent')) && post('parent') !== '0' ? (int) post('parent') : null;
        $res = Engagement::addComment((int) $a['id'], (int) $u['id'], (string) ($_POST['body'] ?? ''), $parent);
        if ($res['ok']) {
            Notify::commentPosted($a, (int) $u['id'], $parent);
            Flash::add('ok', t('eng.posted'));
        } else {
            Flash::add('error', t('eng.' . $res['error'], ['n' => $res['wait'] ?? 0]));
        }
        redirect($back . '#comments');
    }

    /** Hide, show or delete a comment: moderators any comment, people their own (delete only). */
    public static function commentAction(string $id, string $action): void
    {
        $u = Auth::need();
        $c = ctype_digit($id) ? Engagement::comment((int) $id) : null;
        if ($c === null) abort(404);
        $art = Articles::find((int) $c['article_id']);
        if ($art === null) abort(404);
        $own = (int) $c['user_id'] === (int) $u['id'];
        if ($action === 'delete') {
            if (!$own && !Auth::isAdmin($u)) abort(403);
            Engagement::deleteComment((int) $c['id']);
            if (!$own) Audit::log('comment.delete', (string) $c['id'], 'article ' . $c['article_id'], (int) $u['id']);
        } elseif ($action === 'dismiss') {
            if (!Auth::isAdmin($u)) abort(403);
            Engagement::dismissReports((int) $c['id']);
            Audit::log('comment.dismiss_reports', (string) $c['id'], 'article ' . $c['article_id'], (int) $u['id']);
            if (post('back') === 'portal') redirect('/moderator/comments?reported=1');
        } else {
            if (!Auth::isAdmin($u)) abort(403);
            Engagement::setHidden((int) $c['id'], $action === 'hide');
            Audit::log('comment.' . $action, (string) $c['id'], 'article ' . $c['article_id'], (int) $u['id']);
        }
        redirect(Articles::url($art) . '#comments');
    }

    /** Add or remove the article on the signed-in person's reading list. */
    public static function bookmark(string $id): void
    {
        $a = self::publishedOr404($id);
        $u = Auth::user();
        if ($u === null) {
            if (self::wantsJson()) self::json(['ok' => false, 'login' => '/login?next=' . rawurlencode(Articles::url($a))], 401);
            Flash::add('info', t('auth.need_login'));
            redirect('/login?next=' . rawurlencode(Articles::url($a)));
        }
        if (!Engagement::bookmarksOn()) abort(403);
        $saved = Engagement::toggleBookmark((int) $a['id'], (int) $u['id']);
        if (self::wantsJson()) self::json(['ok' => true, 'saved' => $saved]);
        Flash::add('ok', t($saved ? 'bm.added' : 'bm.removed'));
        redirect(post('back') === 'list' ? '/bookmarks' : Articles::url($a));
    }

    /** /bookmarks: the reading list. */
    public static function bookmarks(): void
    {
        $u = Auth::need();
        if (!Engagement::bookmarksOn()) abort(404);
        $page = max(1, (int) ($_GET['p'] ?? 1));
        $per = 12;
        $found = Articles::bookmarked((int) $u['id'], $page, $per);
        View::render('pages/bookmarks', ['title' => t('bm.title'), 'rows' => $found['rows'], 'total' => $found['total'], 'per' => $per, 'page' => $page]);
    }

    /** Report a comment to the moderators. */
    public static function commentReport(string $id): void
    {
        $u = Auth::need();
        $c = ctype_digit($id) ? Engagement::comment((int) $id) : null;
        if ($c === null) abort(404);
        $art = Articles::find((int) $c['article_id']);
        if ($art === null) abort(404);
        if (!Engagement::reportsOn()) abort(403);
        $ok = Engagement::report((int) $c['id'], (int) $u['id'], post('reason', 'other'));
        Flash::add($ok ? 'ok' : 'info', t($ok ? 'bm.reported' : 'bm.report_no'));
        redirect(Articles::url($art) . '#c' . (int) $c['id']);
    }

    /** Called by the page when someone uses a share button (counted once per visit). */
    public static function shared(string $id): void
    {
        $a = self::publishedOr404($id);
        if (Engagement::shareOn()) Engagement::countShare((int) $a['id']);
        self::json(['ok' => true]);
    }
}
