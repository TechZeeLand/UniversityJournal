<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Audit, Auth, Flash, View};
use App\Services\Announcements;

/** Announcement pop-ups (moderators and tech admins): notices shown to visitors for a short period. */
final class AnnouncementController
{
    private static function actor(): array { return Auth::needRole('moderator', 'tech_admin'); }

    private static function rowOr404(string $id): array
    {
        $r = ctype_digit($id) ? Announcements::find((int) $id) : null;
        if ($r === null) abort(404);
        return $r;
    }

    public static function index(): void
    {
        $actor = self::actor();
        View::render('portal/announcements', ['title' => t('ann.title'), 'actor' => $actor, 'rows' => Announcements::all()]);
    }

    public static function create(): void
    {
        $actor = self::actor();
        View::render('portal/announcement_form', ['title' => t('ann.new'), 'actor' => $actor, 'row' => null, 'old' => ['tone' => 'info', 'audience' => 'all', 'show_on' => 'all', 'repeat_mode' => 'once', 'duration' => '1d'], 'errors' => []]);
    }

    public static function edit(string $id): void
    {
        $actor = self::actor();
        $row = self::rowOr404($id);
        $old = $row;
        foreach (['starts_at', 'ends_at'] as $k) $old[$k] = !empty($row[$k]) ? date('Y-m-d\TH:i', (int) strtotime((string) $row[$k])) : '';
        View::render('portal/announcement_form', ['title' => t('ann.edit'), 'actor' => $actor, 'row' => $row, 'old' => $old, 'errors' => []]);
    }

    private static function again(array $actor, ?array $row, array $errors): never
    {
        View::render('portal/announcement_form', ['title' => t($row ? 'ann.edit' : 'ann.new'), 'actor' => $actor, 'row' => $row, 'old' => $_POST, 'errors' => $errors]);
        exit;
    }

    public static function store(): void
    {
        $actor = self::actor();
        [$d, $errors] = Announcements::clean($_POST);
        if ($errors) self::again($actor, null, $errors);
        $id = Announcements::create($d, (int) $actor['id']);
        if (($_POST['push_now'] ?? '') === '1' && $d['audience'] !== 'guests' && Announcements::state(['status' => 'active', 'starts_at' => $d['starts_at'], 'ends_at' => $d['ends_at']]) === 'live') {
            $row = Announcements::find($id);
            if ($row !== null) \App\Services\Push::announce($row);
        }
        Audit::log('announcement.created', 'announcement #' . $id . ': ' . $d['title_en']);
        Flash::add('ok', t('ann.saved'));
        redirect('/moderator/announcements');
    }

    public static function update(string $id): void
    {
        $actor = self::actor();
        $row = self::rowOr404($id);
        [$d, $errors] = Announcements::clean($_POST);
        if ($errors) self::again($actor, $row, $errors);
        Announcements::update((int) $row['id'], $d);
        Audit::log('announcement.updated', 'announcement #' . (int) $row['id']);
        Flash::add('ok', t('ann.saved'));
        redirect('/moderator/announcements');
    }

    public static function status(string $id): void
    {
        self::actor();
        $row = self::rowOr404($id);
        Announcements::setStatus((int) $row['id'], $row['status'] === 'active' ? 'paused' : 'active');
        Audit::log('announcement.status', 'announcement #' . (int) $row['id']);
        redirect('/moderator/announcements');
    }

    public static function remove(string $id): void
    {
        self::actor();
        $row = self::rowOr404($id);
        Announcements::remove((int) $row['id']);
        Audit::log('announcement.removed', 'announcement #' . (int) $row['id']);
        Flash::add('ok', t('ann.removed'));
        redirect('/moderator/announcements');
    }
}
