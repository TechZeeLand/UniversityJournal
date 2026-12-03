<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Audit, Auth, Flash, View};
use App\Services\{Articles, Guide};

/**
 * The "How-to" pages: the author's guide inside the author dashboard, the moderator's guide inside the moderator portal,
 * and (for tech admins) the screens that edit the four texts (two guides, English and Bangla).
 */
final class GuideController
{
    /** /dashboard/how-to: for everybody who can write articles (students, teachers, moderators who write), and tech admins. */
    public static function author(): void
    {
        $u = Auth::need();
        if (!Articles::canWrite($u) && $u['role'] !== 'tech_admin') abort(403);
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

    // ---- Tech portal: edit the guides --------------------------------------------------------

    private static function admin(): array { return Auth::needRole('tech_admin'); }

    private static function slug(string $slug): string
    {
        if (!in_array($slug, Guide::SLUGS, true)) abort(404);
        return $slug;
    }

    public static function adminIndex(): void
    {
        $actor = self::admin();
        $rows = [];
        foreach (Guide::SLUGS as $s) {
            $row = ['slug' => $s, 'title' => Guide::titleOf(Guide::text($s, 'en')), 'langs' => []];
            foreach (Guide::LANGS as $l) {
                $row['langs'][$l] = ['edited' => Guide::isEdited($s, $l), 'at' => Guide::editedAt($s, $l), 'has' => trim(Guide::text($s, $l)) !== ''];
            }
            $rows[] = $row;
        }
        View::render('tech/guides', ['title' => t('guides.title'), 'actor' => $actor, 'rows' => $rows]);
    }

    public static function adminEdit(string $slug): void
    {
        $actor = self::admin();
        $s = self::slug($slug);
        $text = [];
        $edited = [];
        foreach (Guide::LANGS as $l) { $text[$l] = Guide::text($s, $l); $edited[$l] = Guide::isEdited($s, $l); }
        View::render('tech/guide_edit', ['title' => t('guides.title'), 'actor' => $actor, 'slug' => $s, 'text' => $text, 'edited' => $edited]);
    }

    public static function adminSave(string $slug): void
    {
        $actor = self::admin();
        $s = self::slug($slug);
        $changed = [];
        foreach (Guide::LANGS as $l) {
            $new = $_POST['body_' . $l] ?? null;
            if (!is_string($new)) continue;
            $new = str_replace(["\r\n", "\r"], "\n", $new);
            if ($new === str_replace(["\r\n", "\r"], "\n", Guide::text($s, $l))) continue;           // untouched
            // Pasting back exactly the original text keeps it an original (no edited copy is stored).
            if ($new === (string) Guide::original($s, $l)) { Guide::reset($s, $l); } else { Guide::save($s, $l, $new, (int) $actor['id']); }
            $changed[] = $l;
        }
        if ($changed) {
            Audit::log('guide.updated', $s, implode(',', $changed));
            Flash::add('ok', t('guides.saved'));
        } else {
            Flash::add('info', t('set.nochange'));
        }
        redirect('/tech/guides/' . $s);
    }

    public static function adminReset(string $slug): void
    {
        self::admin();
        $s = self::slug($slug);
        $l = (string) ($_POST['lang'] ?? '');
        if (!in_array($l, Guide::LANGS, true)) abort(400);
        Guide::reset($s, $l);
        Audit::log('guide.reset', $s, $l);
        Flash::add('ok', t('guides.reset_done'));
        redirect('/tech/guides/' . $s);
    }
}
