<?php
namespace App\Controllers;

use App\Core\{Audit, Auth, DB, Flash, Markdown, View};
use App\Services\{ArticleImages, Articles, Collab, Notify, Profile, Revisions, Tags};

/** Students and teachers: write, save drafts, submit for review. */
final class WriterController
{
    private static function writer(): array
    {
        $u = Auth::need();
        if (!Articles::canWrite($u)) abort(403);
        return $u;
    }

    private static function mine(array $u, string $id): array
    {
        $a = ctype_digit($id) ? Articles::find((int) $id) : null;
        if ($a === null || (int) $a['author_id'] !== (int) $u['id']) abort(404);
        return $a;
    }

    public static function index(): void
    {
        $u = self::writer();
        View::render('writer/index', ['title' => t('write.my'), 'rows' => Articles::byAuthor((int) $u['id']), 'revs' => Revisions::openByAuthor((int) $u['id']), 'editMode' => Revisions::mode(), 'complete' => (int) ($u['profile_complete'] ?? 0) === 1]);
    }

    public static function newForm(): void
    {
        $u = self::writer();
        $dept = DB::val('SELECT department_id FROM user_profiles WHERE user_id = ?', [(int) $u['id']]);
        $a = ['id' => 0, 'title' => '', 'summary' => '', 'body' => '', 'lang' => (\App\Core\I18n::locale() === 'bn' ? 'bn' : 'en'), 'type_id' => null, 'department_id' => $dept === null ? null : (int) $dept, 'cover_path' => null, 'status' => 'draft', 'review_note' => null, 'tags' => '', 'doi' => '', 'refs' => '',
              'privacy' => self::defaultPrivacy(), 'for_submission' => 0, 'sub_to_user_id' => null, 'sub_to_name' => '', 'sub_to_designation' => '', 'course_code' => '', 'course_title' => '', 'collab_wait' => 0];
        self::form($a, []);
    }

    public static function editForm(string $id): void
    {
        $u = self::writer();
        $a = self::mine($u, $id);
        if (!in_array($a['status'], Articles::EDITABLE, true)) {
            Flash::add('info', t('write.locked'));
            redirect(Articles::url($a));
        }
        $a['tags'] = Tags::csvFor((int) $a['id']);
        self::form($a, []);
    }

    private static function form(array $a, array $errors, int $code = 200): void
    {
        http_response_code($code);
        View::render('writer/edit', [
            'title' => $a['id'] ? t('write.edit') : t('write.new'), 'a' => $a, 'errors' => $errors,
            'types' => Articles::types(), 'departments' => Profile::departments(),
            'teachers' => self::teachers(), 'chips' => $a['id'] ? Collab::chips((int) $a['id']) : (array) ($a['_chips'] ?? []),
        ]);
    }

    private static function defaultPrivacy(): string
    {
        $d = (string) setting('privacy_default', 'public');
        return in_array($d, Articles::PRIVACY, true) ? $d : 'public';
    }

    /** Active teachers for the "Submitted to" list. @return list<array> */
    private static function teachers(): array
    {
        return DB::all(
            "SELECT u.id, u.uid, p.full_name, p.full_name_bn, p.designation, d.name_en AS dept_en
               FROM users u JOIN user_profiles p ON p.user_id = u.id LEFT JOIN departments d ON d.id = p.department_id
              WHERE u.role = 'teacher' AND u.status = 'active' ORDER BY COALESCE(NULLIF(p.full_name, ''), p.full_name_bn), u.id LIMIT 600"
        );
    }

    /**
     * Visibility, "For Submission" and co-author choices from the form.
     * @return array{meta:array, collab_on:bool, ids:list<int>}
     */
    private static function readMeta(array $u, array &$errors, bool $submit): array
    {
        $privacy = in_array(post('privacy'), Articles::PRIVACY, true) ? post('privacy') : self::defaultPrivacy();
        $forSub = setting('submission_enabled', '1') === '1' && post('for_submission') === '1';
        $toId = null; $toName = null; $toDes = null; $code = null; $ctitle = null;
        if ($forSub) {
            if (ctype_digit(post('sub_to_user_id')) && post('sub_to_user_id') !== '0'
                && DB::val("SELECT 1 FROM users WHERE id = ? AND role = 'teacher' AND status = 'active'", [(int) post('sub_to_user_id')]) !== null) {
                $toId = (int) post('sub_to_user_id');
                $des = trim((string) DB::val('SELECT designation FROM user_profiles WHERE user_id = ?', [$toId]));
                $toDes = $des !== '' ? $des : mb_substr(post('sub_to_designation'), 0, 160);   // the teacher's own designation is used when filled in
            } else {
                $toName = mb_substr(post('sub_to_name'), 0, 160);
                $toDes = mb_substr(post('sub_to_designation'), 0, 160);
            }
            $code = mb_substr(post('course_code'), 0, 40);
            $ctitle = mb_substr(post('course_title'), 0, 190);
            if ($submit) {
                if ($toId === null && trim((string) $toName) === '') $errors['sub_to'] = t('write.err_sub_to');
                if (setting('submission_course_required', '1') === '1') {
                    if (trim($code) === '') $errors['course_code'] = t('write.err_course_code');
                    if (trim($ctitle) === '') $errors['course_title'] = t('write.err_course_title');
                }
            }
        }
        $ids = [];
        if (Collab::enabled() && post('collab_on') === '1' && isset($_POST['collab']) && is_array($_POST['collab'])) {
            foreach ($_POST['collab'] as $v) if (is_string($v) && ctype_digit($v)) $ids[] = (int) $v;
            $ids = array_slice(array_values(array_unique($ids)), 0, Collab::max());
            $ids = array_values(array_filter($ids, static fn(int $i) => $i !== (int) $u['id']));
        }
        return [
            'meta' => ['privacy' => $privacy, 'for_submission' => $forSub ? 1 : 0, 'sub_to_user_id' => $toId, 'sub_to_name' => $toName, 'sub_to_designation' => $toDes, 'course_code' => $code, 'course_title' => $ctitle],
            'collab_on' => Collab::enabled() && post('collab_on') === '1',
            'ids' => $ids,
        ];
    }

    /** JSON: people to invite as co-authors (typed name or university ID). */
    public static function people(): void
    {
        $u = self::writer();
        header('Content-Type: application/json; charset=utf-8');
        $out = [];
        foreach (Collab::search((string) ($_GET['q'] ?? ''), (int) $u['id']) as $r) {
            $out[] = ['id' => (int) $r['id'], 'name' => display_name($r), 'sub' => trim($r['uid'] . ' · ' . (($r['role'] === 'teacher') ? (string) ($r['designation'] ?? '') : (string) ($r['dept_en'] ?? '')), ' ·')];
        }
        echo json_encode($out, JSON_UNESCAPED_UNICODE);
    }

    /** Create (id = '') or update an article from the form. */
    public static function save(string $id = ''): void
    {
        $u = self::writer();
        $existing = $id === '' ? null : self::mine($u, $id);
        if ($existing && !in_array($existing['status'], Articles::EDITABLE, true)) abort(403);

        $submit = post('action') === 'submit';
        $d = [
            'title' => mb_substr(post('title'), 0, 220),
            'summary' => mb_substr(post('summary'), 0, 500),
            'body' => str_replace("\r", '', (string) ($_POST['body'] ?? '')),
            'lang' => in_array(post('lang'), Articles::LANGS, true) ? post('lang') : 'en',
            'type_id' => ctype_digit(post('type_id')) && post('type_id') !== '0' ? (int) post('type_id') : null,
            'department_id' => ctype_digit(post('department_id')) && post('department_id') !== '0' ? (int) post('department_id') : null,
            'cover_path' => $existing['cover_path'] ?? null,
            'tags' => mb_substr(post('tags'), 0, 600),
            'doi' => mb_substr(trim(post('doi')), 0, 150),
            'refs' => \App\Services\Citations::cleanRefs((string) ($_POST['refs'] ?? '')),
        ];
        if (mb_strlen($d['body']) > 200000) $d['body'] = mb_substr($d['body'], 0, 200000);

        $errors = [];
        $m = self::readMeta($u, $errors, $submit);
        if ($d['title'] === '') $errors['title'] = t('write.err_title');
        if (!\App\Services\Citations::doiValid($d['doi'])) $errors['doi'] = t('cite.err_doi');
        else $d['doi'] = \App\Services\Citations::normalizeDoi($d['doi']);
        if ($d['type_id'] !== null && DB::val('SELECT 1 FROM article_types WHERE id = ? AND active = 1', [$d['type_id']]) === null) $d['type_id'] = null;
        if ($d['department_id'] !== null && DB::val('SELECT 1 FROM departments WHERE id = ?', [$d['department_id']]) === null) $d['department_id'] = null;
        if ($submit) {
            if (mb_strlen(trim($d['body'])) < 100) $errors['body'] = t('write.err_body');
            if ($existing !== null && $m['collab_on'] && Collab::counts((int) $existing['id'])['declined'] > 0
                && array_intersect($m['ids'], array_map(static fn(array $c) => (int) $c['user_id'], array_filter(Collab::forArticle((int) $existing['id']), static fn(array $c) => $c['status'] === 'declined')))) $errors['collab'] = t('write.err_collab_declined');
            if ($d['type_id'] === null) $errors['type_id'] = t('write.err_type');
            if ((int) ($u['profile_complete'] ?? 0) !== 1) $errors['profile'] = t('write.err_profile');
        }

        // cover picture
        $newCover = null;
        if (isset($_FILES['cover']) && (int) ($_FILES['cover']['error'] ?? 4) !== UPLOAD_ERR_NO_FILE) {
            try { $newCover = ArticleImages::cover($_FILES['cover'], (int) $u['id']); }
            catch (\RuntimeException $e) { $errors['cover'] = t('profile.' . $e->getMessage(), ['mb' => max(1, (int) setting('upload_max_image_mb', '5'))]); }
        }
        if ($errors) {
            if ($newCover) ArticleImages::delete($newCover);
            $a = array_merge($existing ?? ['id' => 0, 'status' => 'draft', 'review_note' => null], $d, $m['meta'], ['collab_wait' => (int) ($existing['collab_wait'] ?? 0), 'collab_on' => $m['collab_on'] ? 1 : 0]);
            $a['_chips'] = array_map(static fn(array $r) => ['id' => (int) $r['id'], 'name' => display_name($r), 'sub' => (string) $r['uid'], 'status' => 'invited'],
                $m['ids'] ? DB::all('SELECT u.id, u.uid, p.full_name, p.full_name_bn FROM users u LEFT JOIN user_profiles p ON p.user_id = u.id WHERE u.id IN (' . implode(',', array_fill(0, count($m['ids']), '?')) . ')', $m['ids']) : []);
            self::form($a, $errors, 422);
            return;
        }
        $old = $d['cover_path'];
        if ($newCover) { $d['cover_path'] = $newCover; }
        elseif (post('remove_cover') === '1') { $d['cover_path'] = null; }
        if ($old && $old !== $d['cover_path']) ArticleImages::delete($old);

        if ($existing === null) $aid = Articles::create((int) $u['id'], $d);
        else { Articles::update((int) $existing['id'], $d); $aid = (int) $existing['id']; }
        Tags::set($aid, $d['tags']);
        Articles::setMeta($aid, $m['meta']);
        $fresh = Articles::find($aid) ?? [];
        $invited = [];
        if ($m['collab_on']) $invited = Collab::sync($fresh, $m['ids']);
        elseif (Collab::counts($aid) !== ['accepted' => 0, 'invited' => 0, 'declined' => 0]) Collab::clear($aid);
        if ($invited) Notify::collabInvited($fresh, $invited);

        if ($submit && $m['collab_on'] && ($cn = Collab::counts($aid))['invited'] > 0) {
            // the co-authors have to confirm first; the article goes to the moderators when the last one accepts
            DB::exec('UPDATE articles SET collab_wait = 1 WHERE id = ?', [$aid]);
            Flash::add('ok', t('write.collab_waiting', ['n' => $cn['invited']]));
            redirect('/write');
        }
        if ($submit) {
            $st = Articles::submit($aid);
            Audit::log('article.submit', (string) $aid, $st, (int) $u['id']);
            if ($st === 'submitted') { $full = Articles::find($aid); if ($full !== null) \App\Services\Notify::articleSubmitted($full); }
            Flash::add('ok', t($st === 'published' ? 'write.published' : 'write.submitted'));
            redirect('/write');
        }
        Flash::add('ok', t('write.saved'));
        redirect('/write/' . $aid);
    }

    /**
     * Automatic draft saving (JSON, called by the editor every few seconds while the person types).
     * Saves only the text fields; the cover picture and the submit button keep using the normal form.
     * A brand-new article becomes a draft on the first call and the editor switches to its address.
     */
    public static function autosave(): void
    {
        $u = self::writer();
        header('Content-Type: application/json; charset=utf-8');
        $id = post('id');
        $existing = ($id !== '' && $id !== '0') ? self::mine($u, $id) : null;
        if ($existing && !in_array($existing['status'], Articles::EDITABLE, true)) {
            http_response_code(409);
            echo json_encode(['ok' => false]);
            return;
        }
        $title = mb_substr(post('title'), 0, 220);
        $body = mb_substr(str_replace("\r", '', (string) ($_POST['body'] ?? '')), 0, 200000);
        if ($existing === null && $title === '' && trim($body) === '') { echo json_encode(['ok' => true, 'id' => 0, 'skipped' => true]); return; }
        if ($title === '') $title = $existing !== null ? (string) $existing['title'] : t('write.untitled');
        $typeId = ctype_digit(post('type_id')) && post('type_id') !== '0' ? (int) post('type_id') : null;
        $deptId = ctype_digit(post('department_id')) && post('department_id') !== '0' ? (int) post('department_id') : null;
        if ($typeId !== null && DB::val('SELECT 1 FROM article_types WHERE id = ? AND active = 1', [$typeId]) === null) $typeId = null;
        if ($deptId !== null && DB::val('SELECT 1 FROM departments WHERE id = ?', [$deptId]) === null) $deptId = null;
        $d = [
            'title' => $title, 'summary' => mb_substr(post('summary'), 0, 500), 'body' => $body,
            'lang' => in_array(post('lang'), Articles::LANGS, true) ? post('lang') : 'en',
            'type_id' => $typeId, 'department_id' => $deptId, 'cover_path' => $existing['cover_path'] ?? null,
            'doi' => \App\Services\Citations::normalizeDoi(post('doi')), 'refs' => \App\Services\Citations::cleanRefs((string) ($_POST['refs'] ?? '')),
        ];
        if ($existing === null) $aid = Articles::create((int) $u['id'], $d);
        else { Articles::update((int) $existing['id'], $d); $aid = (int) $existing['id']; }
        Tags::set($aid, mb_substr(post('tags'), 0, 600));
        echo json_encode(['ok' => true, 'id' => $aid, 'at' => date('H:i')]);
    }

    // ---- editing a published article (a private copy, sent to a moderator) --------------------------

    private static function revisable(array $u, string $id): array
    {
        $a = self::mine($u, $id);
        if ($a['status'] !== 'published' || Revisions::mode() === 'off') {
            Flash::add('info', t('write.locked'));
            redirect(Articles::url($a));
        }
        return $a;
    }

    /** The editor, filled from the revision, posting to the revision routes. */
    private static function reviseRender(array $a, array $rev, array $errors, int $code = 200): void
    {
        $id = (int) $a['id'];
        $form = ['id' => $id, 'title' => $rev['title'], 'summary' => (string) $rev['summary'], 'body' => $rev['body'], 'lang' => $rev['lang'], 'type_id' => $rev['type_id'],
                 'department_id' => $rev['department_id'], 'cover_path' => $rev['cover_path'], 'status' => 'published', 'review_note' => $rev['review_note'], 'tags' => $rev['tags_csv'], 'doi' => (string) ($rev['doi'] ?? ''), 'refs' => (string) ($rev['refs'] ?? '')];
        http_response_code($code);
        View::render('writer/edit', [
            'title' => t('write.edit_published'), 'a' => $form, 'errors' => $errors, 'types' => Articles::types(), 'departments' => Profile::departments(),
            'revision' => $rev, 'formAction' => '/write/' . $id . '/revise', 'autosaveUrl' => '/write/' . $id . '/revise/autosave',
        ]);
    }

    public static function reviseForm(string $id): void
    {
        $u = self::writer();
        $a = self::revisable($u, $id);
        $rev = Revisions::begin($a);
        if (($rev['status'] ?? '') === 'pending') { Flash::add('info', t('write.rev_pending')); redirect('/write'); }
        self::reviseRender($a, $rev, []);
    }

    public static function reviseSave(string $id): void
    {
        $u = self::writer();
        $a = self::revisable($u, $id);
        $rev = Revisions::begin($a);
        if (($rev['status'] ?? '') === 'pending') abort(409);
        $submit = post('action') === 'submit';
        $d = [
            'title' => mb_substr(post('title'), 0, 220), 'summary' => mb_substr(post('summary'), 0, 500),
            'body' => mb_substr(str_replace("\r", '', (string) ($_POST['body'] ?? '')), 0, 200000),
            'lang' => in_array(post('lang'), Articles::LANGS, true) ? post('lang') : 'en',
            'type_id' => ctype_digit(post('type_id')) && post('type_id') !== '0' ? (int) post('type_id') : null,
            'department_id' => ctype_digit(post('department_id')) && post('department_id') !== '0' ? (int) post('department_id') : null,
            'cover_path' => $rev['cover_path'], 'tags_csv' => Tags::csv(Tags::parse(post('tags'))),
            'doi' => mb_substr(trim(post('doi')), 0, 150), 'refs' => \App\Services\Citations::cleanRefs((string) ($_POST['refs'] ?? '')),
        ];
        $errors = [];
        if ($d['title'] === '') $errors['title'] = t('write.err_title');
        if (!\App\Services\Citations::doiValid($d['doi'])) $errors['doi'] = t('cite.err_doi');
        else $d['doi'] = \App\Services\Citations::normalizeDoi($d['doi']);
        if ($d['type_id'] !== null && DB::val('SELECT 1 FROM article_types WHERE id = ? AND active = 1', [$d['type_id']]) === null) $d['type_id'] = null;
        if ($d['department_id'] !== null && DB::val('SELECT 1 FROM departments WHERE id = ?', [$d['department_id']]) === null) $d['department_id'] = null;
        if ($submit) {
            if (mb_strlen(trim($d['body'])) < 100) $errors['body'] = t('write.err_body');
            if ($d['type_id'] === null) $errors['type_id'] = t('write.err_type');
            if ((int) ($u['profile_complete'] ?? 0) !== 1) $errors['profile'] = t('write.err_profile');
        }
        $newCover = null;
        if (isset($_FILES['cover']) && (int) ($_FILES['cover']['error'] ?? 4) !== UPLOAD_ERR_NO_FILE) {
            try { $newCover = ArticleImages::cover($_FILES['cover'], (int) $u['id']); }
            catch (\RuntimeException $e) { $errors['cover'] = t('profile.' . $e->getMessage(), ['mb' => max(1, (int) setting('upload_max_image_mb', '5'))]); }
        }
        if ($errors) {
            if ($newCover) ArticleImages::delete($newCover);
            self::reviseRender($a, array_merge($rev, $d, ['summary' => $d['summary']]), $errors, 422);
            return;
        }
        $old = $d['cover_path'];
        if ($newCover) $d['cover_path'] = $newCover;
        elseif (post('remove_cover') === '1') $d['cover_path'] = null;
        Revisions::save((int) $rev['id'], $d);
        if ($old !== $d['cover_path']) Revisions::cleanCover($old, (int) $a['id']);

        if ($submit) {
            $st = Revisions::submit(Revisions::find((int) $rev['id']) ?? $rev);
            Audit::log($st === 'applied' ? 'article.edit_live' : 'article.edit_submit', (string) $a['id'], mb_substr((string) $d['title'], 0, 80), (int) $u['id']);
            if ($st === 'pending') Notify::revisionSubmitted($a, (int) $rev['id']);
            Flash::add('ok', t($st === 'applied' ? 'write.edit_live' : 'write.edit_sent'));
            redirect($st === 'applied' ? Articles::url(Articles::find((int) $a['id']) ?? $a) : '/write');
        }
        Flash::add('ok', t('write.saved'));
        redirect('/write/' . (int) $a['id'] . '/revise');
    }

    public static function reviseAutosave(string $id): void
    {
        $u = self::writer();
        header('Content-Type: application/json; charset=utf-8');
        $a = self::mine($u, $id);
        $rev = ($a['status'] === 'published' && Revisions::mode() !== 'off') ? Revisions::open((int) $a['id']) : null;
        if ($rev === null || $rev['status'] === 'pending') { http_response_code(409); echo json_encode(['ok' => false]); return; }
        $typeId = ctype_digit(post('type_id')) && post('type_id') !== '0' ? (int) post('type_id') : null;
        $deptId = ctype_digit(post('department_id')) && post('department_id') !== '0' ? (int) post('department_id') : null;
        if ($typeId !== null && DB::val('SELECT 1 FROM article_types WHERE id = ? AND active = 1', [$typeId]) === null) $typeId = null;
        if ($deptId !== null && DB::val('SELECT 1 FROM departments WHERE id = ?', [$deptId]) === null) $deptId = null;
        $title = mb_substr(post('title'), 0, 220);
        Revisions::save((int) $rev['id'], [
            'title' => $title !== '' ? $title : (string) $rev['title'], 'summary' => mb_substr(post('summary'), 0, 500),
            'body' => mb_substr(str_replace("\r", '', (string) ($_POST['body'] ?? '')), 0, 200000),
            'lang' => in_array(post('lang'), Articles::LANGS, true) ? post('lang') : 'en', 'type_id' => $typeId, 'department_id' => $deptId,
            'cover_path' => $rev['cover_path'], 'tags_csv' => Tags::csv(Tags::parse(post('tags'))),
            'doi' => \App\Services\Citations::normalizeDoi(post('doi')), 'refs' => \App\Services\Citations::cleanRefs((string) ($_POST['refs'] ?? '')),
        ]);
        echo json_encode(['ok' => true, 'id' => (int) $a['id'], 'at' => date('H:i')]);
    }

    public static function reviseWithdraw(string $id): void
    {
        $u = self::writer();
        $a = self::mine($u, $id);
        $rev = Revisions::open((int) $a['id']);
        if ($rev !== null && $rev['status'] === 'pending') { Revisions::withdraw((int) $rev['id']); Flash::add('ok', t('write.rev_withdrawn')); }
        redirect('/write');
    }

    public static function reviseDiscard(string $id): void
    {
        $u = self::writer();
        $a = self::mine($u, $id);
        $rev = Revisions::open((int) $a['id']);
        if ($rev !== null && $rev['status'] !== 'pending') { Revisions::discard($rev); Flash::add('ok', t('write.rev_discarded')); }
        redirect('/write');
    }

    /** Change who can see an article at any time (no moderator needed). */
    public static function privacy(string $id): void
    {
        $u = self::writer();
        $a = self::mine($u, $id);
        $p = in_array(post('privacy'), Articles::PRIVACY, true) ? post('privacy') : null;
        if ($p !== null && $p !== $a['privacy']) {
            DB::exec('UPDATE articles SET privacy = ? WHERE id = ?', [$p, (int) $a['id']]);
            Audit::log('article.privacy', (string) $a['id'], $a['privacy'] . ' > ' . $p, (int) $u['id']);
            Flash::add('ok', t('write.privacy_saved'));
        }
        redirect('/write');
    }

    public static function withdraw(string $id): void
    {
        $u = self::writer();
        $a = self::mine($u, $id);
        if ($a['status'] === 'submitted') {
            DB::exec("UPDATE articles SET status = 'draft' WHERE id = ?", [(int) $a['id']]);
            Flash::add('ok', t('write.withdrawn'));
        } elseif ((int) $a['collab_wait'] === 1) {
            DB::exec('UPDATE articles SET collab_wait = 0 WHERE id = ?', [(int) $a['id']]);
            Flash::add('ok', t('write.collab_cancelled'));
        }
        redirect('/write');
    }

    public static function delete(string $id): void
    {
        $u = self::writer();
        $a = self::mine($u, $id);
        if (!in_array($a['status'], ['draft', 'changes_requested', 'rejected'], true)) abort(403);
        ArticleImages::delete($a['cover_path']);
        Articles::delete((int) $a['id']);
        Audit::log('article.delete', (string) $a['id'], null, (int) $u['id']);
        Flash::add('ok', t('write.deleted'));
        redirect('/write');
    }

    /** Live preview of the Markdown text (JSON, called by the editor). */
    public static function preview(): void
    {
        self::writer();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['html' => Markdown::render(mb_substr((string) ($_POST['body'] ?? ''), 0, 200000))], JSON_UNESCAPED_UNICODE);
    }

    /** A picture inserted inside the text. */
    public static function image(): void
    {
        $u = self::writer();
        header('Content-Type: application/json; charset=utf-8');
        try {
            $rel = ArticleImages::inline($_FILES['image'] ?? [], (int) $u['id']);
            echo json_encode(['ok' => true, 'url' => '/uploads/' . $rel]);
        } catch (\RuntimeException $e) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => t('profile.' . $e->getMessage(), ['mb' => max(1, (int) setting('upload_max_image_mb', '5'))])]);
        }
    }
}
