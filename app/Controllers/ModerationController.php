<?php
namespace App\Controllers;

use App\Core\{Audit, Auth, DB, Flash, Markdown, View};
use App\Services\{Articles, Engagement, Notify, Revisions, Tags};

/** Moderator portal: review queue, comments, reader accounts. */
final class ModerationController
{
    private static function actor(): array { return Auth::needRole('moderator', 'tech_admin'); }

    public static function articles(): void
    {
        $actor = self::actor();
        $status = in_array($_GET['status'] ?? '', ['all', 'submitted', 'changes_requested', 'published', 'rejected', 'archived'], true) ? (string) $_GET['status'] : 'submitted';
        $data = ['title' => t('review.title'), 'actor' => $actor, 'status' => $status, 'counts' => Articles::counts(), 'q' => '', 'total' => 0, 'page' => 1, 'per' => 25];
        if ($status === 'all') {
            $data['q'] = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
            $data['page'] = max(1, (int) ($_GET['p'] ?? 1));
            [$data['rows'], $data['total']] = Articles::allForReview($data['q'], $data['page'], $data['per']);
        } else {
            $data['rows'] = Articles::queue($status);
        }
        View::render('portal/articles', $data);
    }

    public static function articleShow(string $id): void
    {
        $actor = self::actor();
        $a = ctype_digit($id) ? Articles::find((int) $id) : null;
        if ($a === null || $a['status'] === 'draft') abort(404);
        View::render('portal/article_review', ['title' => (string) $a['title'], 'actor' => $actor, 'a' => $a, 'html' => Markdown::render((string) $a['body'])]);
    }

    public static function articleReview(string $id): void
    {
        $actor = self::actor();
        $a = ctype_digit($id) ? Articles::find((int) $id) : null;
        if ($a === null) abort(404);
        $action = post('action');
        $note = post('note');
        if (in_array($action, ['changes', 'reject'], true) && $note === '') {
            Flash::add('error', t('review.err_note'));
            redirect('/moderator/articles/' . (int) $a['id']);
        }
        if (Articles::review((int) $a['id'], $action, (int) $actor['id'], $note, post('label'))) {
            Audit::log('article.' . $action, (string) $a['id'], mb_substr((string) $a['title'], 0, 80), (int) $actor['id']);
            Notify::articleDecision($a, $action, $note);
            Flash::add('ok', t('review.done_' . $action));
        } else {
            Flash::add('error', t('review.err_state'));
        }
        redirect($action === 'archive' ? '/moderator/articles?status=published' : '/moderator/articles');
    }

    public static function articleFeature(string $id): void
    {
        $actor = self::actor();
        $a = ctype_digit($id) ? Articles::find((int) $id) : null;
        if ($a === null) abort(404);
        Articles::feature((int) $a['id'], post('on') === '1');
        Audit::log('article.feature', (string) $a['id'], post('on') === '1' ? 'on' : 'off', (int) $actor['id']);
        redirect('/moderator/articles/' . (int) $a['id']);
    }

    // ---- edits of published articles and their versions ---------------------------------------------

    private static function typeLabelOf(?int $id): string
    {
        if ($id === null) return '—';
        foreach (Articles::types() as $t) if ((int) $t['id'] === $id) return Articles::typeLabel($t);
        return '—';
    }

    private static function deptLabelOf(?int $id): string
    {
        if ($id === null) return '—';
        return (string) (DB::val('SELECT name_en FROM departments WHERE id = ?', [$id]) ?? '—');
    }

    /** What differs between the live article and a text proposal: rows of [label key, old, new]. */
    private static function changes(array $live, array $rev): array
    {
        $liveTags = Tags::csvFor((int) $live['id']);
        $pairs = [
            ['title', (string) $live['title'], (string) $rev['title']],
            ['summary', (string) $live['summary'], (string) $rev['summary']],
            ['type', self::typeLabelOf($live['type_id'] === null ? null : (int) $live['type_id']), self::typeLabelOf($rev['type_id'] === null ? null : (int) $rev['type_id'])],
            ['dept', self::deptLabelOf($live['department_id'] === null ? null : (int) $live['department_id']), self::deptLabelOf($rev['department_id'] === null ? null : (int) $rev['department_id'])],
            ['lang', t('explore.lang_' . $live['lang']), t('explore.lang_' . $rev['lang'])],
            ['tags', $liveTags, (string) $rev['tags_csv']],
            ['doi', (string) ($live['doi'] ?? ''), (string) ($rev['doi'] ?? '')],
            ['refs', (string) ($live['refs'] ?? ''), (string) ($rev['refs'] ?? '')],
        ];
        $out = [];
        foreach ($pairs as [$k, $o, $n]) if ($o !== $n) $out[] = ['rev.f_' . $k, $o, $n];
        if ((string) $live['cover_path'] !== (string) $rev['cover_path']) $out[] = ['rev.f_cover', $live['cover_path'] ? t('rev.cover_has') : t('rev.cover_none'), $rev['cover_path'] ? t('rev.cover_has') : t('rev.cover_none')];
        return $out;
    }

    public static function revisions(): void
    {
        $actor = self::actor();
        View::render('portal/revisions', ['title' => t('rev.title'), 'actor' => $actor, 'rows' => Revisions::queue(), 'counts' => Articles::counts()]);
    }

    public static function revisionShow(string $id): void
    {
        $actor = self::actor();
        $rev = ctype_digit($id) ? Revisions::find((int) $id) : null;
        if ($rev === null || !in_array($rev['status'], ['pending', 'changes_requested', 'rejected', 'applied'], true)) abort(404);
        $a = Articles::find((int) $rev['article_id']);
        if ($a === null) abort(404);
        View::render('portal/revision_review', [
            'title' => (string) $rev['title'], 'actor' => $actor, 'a' => $a, 'rev' => $rev,
            'changes' => self::changes($a, $rev), 'diff' => Revisions::diff((string) $a['body'], (string) $rev['body']),
        ]);
    }

    public static function revisionReview(string $id): void
    {
        $actor = self::actor();
        $rev = ctype_digit($id) ? Revisions::find((int) $id) : null;
        if ($rev === null) abort(404);
        $a = Articles::find((int) $rev['article_id']);
        if ($a === null) abort(404);
        $action = post('action');
        $note = post('note');
        if (!in_array($action, ['approve', 'changes', 'reject'], true)) abort(400);
        if ($action !== 'approve' && $note === '') {
            Flash::add('error', t('rev.err_note'));
            redirect('/moderator/revisions/' . (int) $rev['id']);
        }
        if (Revisions::decide($rev, $action, (int) $actor['id'], $note)) {
            Audit::log('article.edit_' . $action, (string) $a['id'], mb_substr((string) $rev['title'], 0, 80), (int) $actor['id']);
            Notify::revisionDecision($a, $rev, $action, $note);
            Flash::add('ok', t('rev.done_' . $action));
        } else {
            Flash::add('error', t('rev.err_state'));
        }
        redirect('/moderator/revisions');
    }

    public static function versions(string $id): void
    {
        $actor = self::actor();
        $a = ctype_digit($id) ? Articles::find((int) $id) : null;
        if ($a === null || $a['status'] === 'draft') abort(404);
        View::render('portal/versions', ['title' => t('rev.versions'), 'actor' => $actor, 'a' => $a, 'rows' => Revisions::history((int) $a['id'])]);
    }

    public static function versionShow(string $id): void
    {
        $actor = self::actor();
        $v = ctype_digit($id) ? Revisions::find((int) $id) : null;
        if ($v === null || $v['status'] !== 'history') abort(404);
        $a = Articles::find((int) $v['article_id']);
        if ($a === null) abort(404);
        View::render('portal/version_show', [
            'title' => t('rev.version_n', ['n' => (int) $v['version_no']]), 'actor' => $actor, 'a' => $a, 'v' => $v,
            'changes' => self::changes($a, $v), 'diff' => Revisions::diff((string) $a['body'], (string) $v['body']),
        ]);
    }

    public static function versionRestore(string $id): void
    {
        $actor = self::actor();
        $v = ctype_digit($id) ? Revisions::find((int) $id) : null;
        if ($v === null || $v['status'] !== 'history') abort(404);
        Revisions::apply($v, (int) $actor['id']);
        Audit::log('article.restore', (string) $v['article_id'], 'v' . (int) $v['version_no'], (int) $actor['id']);
        Flash::add('ok', t('rev.restored', ['n' => (int) $v['version_no']]));
        redirect('/moderator/articles/' . (int) $v['article_id'] . '/versions');
    }

    public static function comments(): void
    {
        $actor = self::actor();
        View::render('portal/comments', ['title' => t('review.comments'), 'actor' => $actor, 'rows' => Engagement::recent(60, ($_GET['reported'] ?? '') === '1'), 'reportedOnly' => ($_GET['reported'] ?? '') === '1']);
    }

    public static function readers(): void
    {
        $actor = self::actor();
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
        $page = max(1, (int) ($_GET['p'] ?? 1));
        $per = 25;
        $where = "u.role = 'reader'";
        $params = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where .= ' AND (u.email LIKE ? OR p.full_name LIKE ?)';
            array_push($params, $like, $like);
        }
        $total = (int) DB::val("SELECT COUNT(*) FROM users u LEFT JOIN user_profiles p ON p.user_id = u.id WHERE $where", $params);
        $rows = DB::all(
            "SELECT u.id, u.uid, u.email, u.role, u.status, u.google_sub, u.last_login_at, u.created_at, p.full_name, p.full_name_bn, p.photo_path
               FROM users u LEFT JOIN user_profiles p ON p.user_id = u.id WHERE $where ORDER BY u.id DESC LIMIT $per OFFSET " . (($page - 1) * $per),
            $params
        );
        View::render('portal/readers', ['title' => t('review.readers'), 'actor' => $actor, 'rows' => $rows, 'total' => $total, 'per' => $per, 'page' => $page, 'q' => $q]);
    }
}
