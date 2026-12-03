<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, View};
use App\Services\{Articles, Guide};

/** The "How-to" pages: the author's guide inside the author dashboard, and the moderator's guide inside the moderator portal. */
final class GuideController
{
    /** /dashboard/how-to: for everybody who can write articles (students, teachers, and moderators who write). */
    public static function author(): void
    {
        $u = Auth::need();
        if (!Articles::canWrite($u)) abort(403);
        $g = Guide::load('author');
        if ($g === null) abort(404);
        View::render('pages/howto', ['title' => t('howto.title'), 'g' => $g, 'u' => $u]);
    }

    /** /moderator/how-to: moderators and tech admins. */
    public static function moderator(): void
    {
        $actor = Auth::needRole('moderator', 'tech_admin');
        $g = Guide::load('moderator');
        if ($g === null) abort(404);
        View::render('portal/howto', ['title' => t('howto.title'), 'g' => $g, 'actor' => $actor]);
    }
}
