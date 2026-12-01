<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Audit, Auth, DB, Flash, View};
use App\Services\{Forum, Inbox, Readers};

/** Community discussions: categories, threads and replies for everyone; moderation and category setup for staff. */
final class CommunityController
{
    private static function page(): int { return max(1, (int) ($_GET['p'] ?? 1)); }

    /** Switch and guest rules shared by every public page. */
    private static function gate(): ?array
    {
        if (!Forum::enabled()) abort(404);
        $u = Auth::user();
        if ($u === null && !Forum::guestsMayRead()) {
            Flash::add('info', t('auth.need_login'));
            redirect('/login?next=' . rawurlencode((string) ($_SERVER['REQUEST_URI'] ?? '/community')));
        }
        return $u;
    }

    private static function member(): array
    {
        if (!Forum::enabled()) abort(404);
        $u = Auth::need();
        if (!Readers::mayInteract($u)) {
            Flash::add('error', t('email.need_verified'));
            redirect('/account');
        }
        return $u;
    }

    private static function staff(): array { return Auth::needRole('moderator', 'tech_admin'); }

    private static function threadOr404(string $id, ?array $u): array
    {
        $t = ctype_digit($id) ? Forum::thread((int) $id) : null;
        if ($t === null) abort(404);
        $staff = Forum::isStaff($u);
        if (!$staff) {
            if ((int) $t['visible'] !== 1) abort(404);
            if ($t['status'] === 'hidden' && ($u === null || (int) $u['id'] !== (int) $t['user_id'])) abort(404);
        }
        return $t;
    }

    private static function back(string $default): never
    {
        redirect(post('back') === 'portal' ? '/moderator/community' : $default);
    }

    // ---- reading ---------------------------------------------------------------------------------

    public static function index(): void
    {
        $u = self::gate();
        $staff = Forum::isStaff($u);
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
        $per = Forum::perPage();
        $found = $q !== '' ? Forum::threads(null, self::page(), $per, $q, $staff) : null;
        View::render('pages/community', [
            'title' => t('nav.community'), 'cu' => $u, 'q' => $q, 'found' => $found, 'per' => $per, 'page' => self::page(),
            'cats' => Forum::categories(), 'latest' => $q === '' ? Forum::latest(8, $staff) : [],
        ]);
    }

    public static function category(string $slug): void
    {
        $u = self::gate();
        $staff = Forum::isStaff($u);
        $cat = Forum::category($slug);
        if ($cat === null || ((int) $cat['visible'] !== 1 && !$staff)) abort(404);
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
        $per = Forum::perPage();
        $res = Forum::threads((int) $cat['id'], self::page(), $per, $q, $staff);
        View::render('pages/community_category', [
            'title' => Forum::name($cat), 'cu' => $u, 'cat' => $cat, 'q' => $q, 'rows' => $res['rows'], 'total' => $res['total'], 'per' => $per, 'page' => self::page(),
            'canStart' => Forum::canStart($u, $cat),
        ]);
    }

    public static function thread(string $id): void
    {
        $u = self::gate();
        $t = self::threadOr404($id, $u);
        $staff = Forum::isStaff($u);
        $per = Forum::perPage();
        $res = Forum::posts((int) $t['id'], self::page(), $per, $staff);
        if ($t['status'] !== 'hidden') Forum::countView((int) $t['id']);
        View::render('pages/community_thread', [
            'title' => (string) $t['title'], 'cu' => $u, 't' => $t, 'posts' => $res['rows'], 'total' => $res['total'], 'per' => $per, 'page' => self::page(),
            'staff' => $staff, 'cats' => $staff ? Forum::categories(true) : [],
            'reported' => ($u !== null && Forum::reportsOn()) ? Forum::reportedByMe((int) $u['id'], (int) $t['id']) : [],
            'meta' => ['description' => mb_substr((string) preg_replace('/\s+/u', ' ', (string) $t['body']), 0, 160)],
        ]);
    }

    // ---- starting a thread -----------------------------------------------------------------------

    /** Categories this person may start a thread in. */
    private static function postable(array $u): array
    {
        return array_values(array_filter(Forum::categories(), fn($c) => Forum::canStart($u, $c)));
    }

    public static function newForm(): void
    {
        $u = self::member();
        $cats = self::postable($u);
        $sel = Forum::category((string) ($_GET['cat'] ?? ''));
        View::render('pages/community_new', ['title' => t('forum.new'), 'cu' => $u, 'cats' => $cats, 'old' => ['cat' => $sel['slug'] ?? ''], 'error' => null]);
    }

    public static function create(): void
    {
        $u = self::member();
        $cats = self::postable($u);
        $cat = Forum::category(post('cat'));
        $err = null;
        if ($cat === null || !Forum::canStart($u, $cat)) $err = 'err_cat';
        $res = $err === null ? Forum::createThread($cat, (int) $u['id'], post('title'), (string) ($_POST['body'] ?? '')) : ['ok' => false, 'error' => $err];
        if (!$res['ok']) {
            View::render('pages/community_new', ['title' => t('forum.new'), 'cu' => $u, 'cats' => $cats, 'old' => $_POST, 'error' => t('forum.' . $res['error'], ['n' => $res['wait'] ?? 0])]);
            return;
        }
        Flash::add('ok', t('forum.thread_posted'));
        redirect('/community/t/' . (int) $res['id']);
    }

    // ---- replying, editing, deleting ----------------------------------------------------------------

    public static function reply(string $id): void
    {
        $u = self::member();
        $t = self::threadOr404($id, $u);
        $url = Forum::url($t);
        if (!Forum::canReply($u, $t)) {
            Flash::add('error', t('forum.locked_note'));
            redirect($url);
        }
        $parent = ctype_digit(post('parent')) && post('parent') !== '0' ? (int) post('parent') : null;
        $res = Forum::addPost($t, (int) $u['id'], (string) ($_POST['body'] ?? ''), $parent);
        if (!$res['ok']) {
            Flash::add('error', t('forum.' . $res['error'], ['n' => $res['wait'] ?? 0]));
            redirect($url . ($parent !== null ? '#p' . $parent : '#reply'));
        }
        $name = display_name($u);
        $name = $name !== '' ? $name : '?';
        $told = [(int) $u['id'] => true];
        $pid = (int) $res['id'];
        if (($res['parent_user'] ?? null) !== null && !isset($told[(int) $res['parent_user']])) {        // the person whose reply was answered
            $told[(int) $res['parent_user']] = true;
            Inbox::add((int) $res['parent_user'], 'forum_answer', ['name' => $name, 'title' => (string) $t['title']], $url . '#p' . $pid);
        }
        if (!isset($told[(int) $t['user_id']])) {                                                          // the person who started the discussion
            Inbox::add((int) $t['user_id'], 'forum_reply', ['name' => $name, 'title' => (string) $t['title']], $url . '#p' . $pid);
        }
        $pg = Forum::pageOf($pid, (int) $t['id'], Forum::perPage());
        Flash::add('ok', t('forum.posted'));
        redirect($url . ($pg > 1 ? '?p=' . $pg : '') . '#p' . $pid);
    }

    public static function editThreadForm(string $id): void
    {
        $u = self::member();
        $t = self::threadOr404($id, $u);
        if (!Forum::canEdit($u, $t) || $t['status'] === 'hidden') { Flash::add('error', t('forum.edit_closed')); redirect(Forum::url($t)); }
        View::render('pages/community_edit', ['title' => t('forum.edit'), 'cu' => $u, 't' => $t, 'post' => null, 'error' => null, 'action' => '/community/t/' . (int) $t['id'] . '/edit']);
    }

    public static function editThread(string $id): void
    {
        $u = self::member();
        $t = self::threadOr404($id, $u);
        if (!Forum::canEdit($u, $t) || $t['status'] === 'hidden') { Flash::add('error', t('forum.edit_closed')); redirect(Forum::url($t)); }
        $err = Forum::editThread((int) $t['id'], post('title'), (string) ($_POST['body'] ?? ''));
        if ($err !== null) {
            $t['title'] = post('title'); $t['body'] = (string) ($_POST['body'] ?? '');
            View::render('pages/community_edit', ['title' => t('forum.edit'), 'cu' => $u, 't' => $t, 'post' => null, 'error' => t('forum.' . $err), 'action' => '/community/t/' . (int) $t['id'] . '/edit']);
            return;
        }
        Flash::add('ok', t('forum.saved'));
        redirect(Forum::url($t));
    }

    private static function postOr404(string $id, ?array $u): array
    {
        $p = ctype_digit($id) ? Forum::post((int) $id) : null;
        if ($p === null) abort(404);
        $t = self::threadOr404((string) $p['thread_id'], $u);
        return [$p, $t];
    }

    public static function editPostForm(string $id): void
    {
        $u = self::member();
        [$p, $t] = self::postOr404($id, $u);
        if (!Forum::canEdit($u, $p) || $p['status'] === 'hidden') { Flash::add('error', t('forum.edit_closed')); redirect(Forum::url($t) . '#p' . (int) $p['id']); }
        View::render('pages/community_edit', ['title' => t('forum.edit'), 'cu' => $u, 't' => $t, 'post' => $p, 'error' => null, 'action' => '/community/p/' . (int) $p['id'] . '/edit']);
    }

    public static function editPost(string $id): void
    {
        $u = self::member();
        [$p, $t] = self::postOr404($id, $u);
        if (!Forum::canEdit($u, $p) || $p['status'] === 'hidden') { Flash::add('error', t('forum.edit_closed')); redirect(Forum::url($t) . '#p' . (int) $p['id']); }
        $err = Forum::editPost((int) $p['id'], (string) ($_POST['body'] ?? ''));
        if ($err !== null) {
            $p['body'] = (string) ($_POST['body'] ?? '');
            View::render('pages/community_edit', ['title' => t('forum.edit'), 'cu' => $u, 't' => $t, 'post' => $p, 'error' => t('forum.' . $err), 'action' => '/community/p/' . (int) $p['id'] . '/edit']);
            return;
        }
        Flash::add('ok', t('forum.saved'));
        redirect(Forum::url($t) . '#p' . (int) $p['id']);
    }

    public static function deletePost(string $id): void
    {
        $u = Auth::need();
        [$p, $t] = self::postOr404($id, $u);
        $own = (int) $p['user_id'] === (int) $u['id'];
        if (!$own && !Forum::isStaff($u)) abort(403);
        Forum::deletePost((int) $p['id']);
        if (!$own) Audit::log('forum.post_deleted', 'post #' . (int) $p['id'] . ' in thread #' . (int) $t['id']);
        Flash::add('ok', t('forum.deleted'));
        self::back(Forum::url($t));
    }

    public static function deleteThread(string $id): void
    {
        $u = Auth::need();
        $t = self::threadOr404($id, $u);
        $own = (int) $t['user_id'] === (int) $u['id'];
        $replies = (int) DB::val('SELECT COUNT(*) FROM forum_posts WHERE thread_id = ?', [(int) $t['id']]);
        if (!Forum::isStaff($u) && !($own && $replies === 0)) abort(403);
        Forum::deleteThread((int) $t['id']);
        if (!$own) Audit::log('forum.thread_deleted', 'thread #' . (int) $t['id'] . ': ' . $t['title']);
        Flash::add('ok', t('forum.deleted'));
        self::back('/community/c/' . $t['cat_slug']);
    }

    // ---- reports -----------------------------------------------------------------------------------

    public static function report(string $id): void
    {
        $u = self::member();
        $t = self::threadOr404($id, $u);
        if (!Forum::reportsOn()) abort(404);
        $postId = ctype_digit(post('post')) ? (int) post('post') : 0;
        $ok = Forum::report($t, $postId, (int) $u['id'], post('reason', 'other'));
        Flash::add($ok ? 'ok' : 'info', t($ok ? 'forum.reported' : 'forum.report_none'));
        redirect(Forum::url($t) . ($postId > 0 ? '#p' . $postId : ''));
    }

    // ---- moderation of one thread or reply ----------------------------------------------------------

    public static function pin(string $id): void
    {
        $u = self::staff();
        $t = self::threadOr404($id, $u);
        Forum::setPinned((int) $t['id'], (int) $t['is_pinned'] !== 1);
        Audit::log('forum.pin', 'thread #' . (int) $t['id']);
        self::back(Forum::url($t));
    }

    public static function lock(string $id): void
    {
        $u = self::staff();
        $t = self::threadOr404($id, $u);
        Forum::setStatus((int) $t['id'], $t['status'] === 'locked' ? 'open' : 'locked');
        Audit::log('forum.lock', 'thread #' . (int) $t['id']);
        self::back(Forum::url($t));
    }

    public static function hide(string $id): void
    {
        $u = self::staff();
        $t = self::threadOr404($id, $u);
        Forum::setStatus((int) $t['id'], $t['status'] === 'hidden' ? 'open' : 'hidden');
        Audit::log('forum.hide', 'thread #' . (int) $t['id']);
        self::back(Forum::url($t));
    }

    public static function move(string $id): void
    {
        $u = self::staff();
        $t = self::threadOr404($id, $u);
        if (ctype_digit(post('category')) && Forum::move((int) $t['id'], (int) post('category'))) {
            Audit::log('forum.move', 'thread #' . (int) $t['id']);
            Flash::add('ok', t('forum.moved'));
        }
        self::back(Forum::url($t));
    }

    public static function postHide(string $id): void
    {
        $u = self::staff();
        [$p, $t] = self::postOr404($id, $u);
        Forum::setPostHidden((int) $p['id'], $p['status'] !== 'hidden');
        Audit::log('forum.post_hide', 'post #' . (int) $p['id']);
        self::back(Forum::url($t) . '#p' . (int) $p['id']);
    }

    // ---- moderator portal --------------------------------------------------------------------------

    public static function portal(): void
    {
        $actor = self::staff();
        View::render('portal/community', ['title' => t('forum.portal'), 'actor' => $actor, 'items' => Forum::reported(), 'cats' => Forum::categories(true)]);
    }

    public static function dismiss(): void
    {
        self::staff();
        $tid = ctype_digit(post('thread')) ? (int) post('thread') : 0;
        $pid = ctype_digit(post('post')) ? (int) post('post') : 0;
        if ($tid > 0) {
            Forum::dismissReports($tid, $pid);
            Audit::log('forum.dismiss_reports', 'thread #' . $tid . ($pid > 0 ? ' post #' . $pid : ''));
        }
        redirect('/moderator/community');
    }

    public static function categoriesForm(): void
    {
        $actor = self::staff();
        View::render('portal/community_cats', ['title' => t('forum.cats_title'), 'actor' => $actor, 'cats' => Forum::categories(true), 'errors' => []]);
    }

    public static function categoriesSave(): void
    {
        $actor = self::staff();
        $rows = is_array($_POST['c'] ?? null) ? $_POST['c'] : [];
        $errors = [];
        $s = static fn(array $r, string $k, int $n): string => mb_substr(is_string($r[$k] ?? null) ? trim($r[$k]) : '', 0, $n);
        $order = 10;
        $plan = [];
        foreach ($rows as $i => $r) {
            if (!is_array($r)) continue;
            $id = ctype_digit((string) ($r['id'] ?? '')) ? (int) $r['id'] : 0;
            $name = $s($r, 'name_en', 80);
            if ($id === 0 && $name === '') continue;                         // an empty "new" row
            if (!empty($r['delete']) && $id > 0) { $plan[] = ['del', $id]; continue; }
            if ($name === '') { $errors[] = t('forum.err_cat_name'); continue; }
            $slug = $id > 0 ? '' : Forum::slugify($s($r, 'slug', 50) !== '' ? $s($r, 'slug', 50) : $name);
            if ($id === 0 && $slug === '') $slug = 'cat-' . substr(bin2hex(random_bytes(3)), 0, 6);
            $plan[] = ['save', $id, $slug, $name, $s($r, 'name_bn', 80), $s($r, 'desc_en', 240), $s($r, 'desc_bn', 240), !empty($r['staff_only']) ? 1 : 0, !empty($r['visible']) ? 1 : 0, $order];
            $order += 10;
        }
        if ($errors) {
            View::render('portal/community_cats', ['title' => t('forum.cats_title'), 'actor' => $actor, 'cats' => Forum::categories(true), 'errors' => $errors]);
            return;
        }
        foreach ($plan as $p) {
            if ($p[0] === 'del') { DB::exec('DELETE FROM forum_categories WHERE id = ?', [$p[1]]); continue; }
            [, $id, $slug, $name, $nbn, $den, $dbn, $staffOnly, $visible, $ord] = $p;
            if ($id > 0) {
                DB::exec('UPDATE forum_categories SET name_en = ?, name_bn = ?, desc_en = ?, desc_bn = ?, staff_only = ?, visible = ?, sort_order = ? WHERE id = ?',
                    [$name, nn($nbn), nn($den), nn($dbn), $staffOnly, $visible, $ord, $id]);
            } else {
                $n = 1; $base = $slug;
                while (DB::val('SELECT 1 FROM forum_categories WHERE slug = ?', [$slug]) !== null) $slug = $base . '-' . (++$n);
                DB::exec('INSERT INTO forum_categories (slug, name_en, name_bn, desc_en, desc_bn, staff_only, visible, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$slug, $name, nn($nbn), nn($den), nn($dbn), $staffOnly, $visible, $ord]);
            }
        }
        Audit::log('forum.categories', 'categories saved');
        Flash::add('ok', t('forum.cats_saved'));
        redirect('/moderator/community/categories');
    }
}
