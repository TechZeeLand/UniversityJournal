<?php
namespace App\Controllers;

use App\Core\{Auth, DB, Flash, View};
use App\Services\{Articles, Collab};

/** Co-author invitations (students and teachers) and the list of work submitted to a teacher. */
final class CollabController
{
    private static function member(): array
    {
        $u = Auth::need();
        if (!Articles::canWrite($u)) abort(403);
        return $u;
    }

    public static function index(): void
    {
        $u = self::member();
        View::render('writer/collab', ['title' => t('collab.title'), 'invites' => Collab::invitationsFor((int) $u['id']), 'accepted' => Collab::acceptedFor((int) $u['id'])]);
    }

    public static function respond(string $id, bool $accept): void
    {
        $u = self::member();
        $res = ctype_digit($id) ? Collab::respond((int) $id, (int) $u['id'], $accept) : null;
        Flash::add($res === null ? 'info' : 'ok', t($res === null ? 'collab.gone' : ($accept ? 'collab.accepted' : 'collab.declined')));
        redirect('/collab');
    }

    public static function accept(string $id): void { self::respond($id, true); }
    public static function decline(string $id): void { self::respond($id, false); }

    /** Work that students submitted to this teacher (only articles that are no longer private drafts: submitted, published or archived). */
    public static function submissions(): void
    {
        $u = Auth::need();
        if ($u['role'] !== 'teacher') abort(403);
        $rows = DB::all(
            "SELECT a.id, a.title, a.slug, a.status, a.privacy, a.course_code, a.course_title, a.submitted_at, a.author_id, u.uid, p.full_name, p.full_name_bn
               FROM articles a JOIN users u ON u.id = a.author_id LEFT JOIN user_profiles p ON p.user_id = u.id
              WHERE a.sub_to_user_id = ? AND a.for_submission = 1 AND a.status IN ('submitted','published','archived')
              ORDER BY COALESCE(a.submitted_at, a.created_at) DESC LIMIT 300",
            [(int) $u['id']]
        );
        View::render('writer/submissions', ['title' => t('collab.subs_title'), 'rows' => $rows]);
    }
}
