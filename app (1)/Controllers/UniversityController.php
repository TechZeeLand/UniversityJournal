<?php
namespace App\Controllers;

use App\Core\{Audit, Auth, DB, Flash, View};
use App\Services\University;

/** Tech portal > University: faculties, departments and article types (everything about the university's structure). */
final class UniversityController
{
    private static function actor(): array { return Auth::needRole('tech_admin'); }

    private static function id(string $v): int
    {
        if (!ctype_digit($v) || (int) $v < 1) abort(404);
        return (int) $v;
    }

    private static function back(string $to = '/tech/university'): never { redirect($to); }

    // ---- faculties and departments ----------------------------------------------------------------

    public static function index(): void
    {
        $actor = self::actor();
        View::render('tech/university', ['title' => t('uni.title'), 'actor' => $actor, 'tree' => University::tree()]);
    }

    public static function facultyCreate(): void
    {
        self::actor();
        [$c, $err] = University::clean($_POST, 'faculties', 0);
        if ($err) { Flash::add('error', implode(' ', $err)); self::back(); }
        $id = University::addFaculty($c);
        Audit::log('faculty.created', $c['name_en'] . ' #' . $id);
        Flash::add('ok', t('uni.faculty_added'));
        self::back();
    }

    public static function facultyUpdate(string $id): void
    {
        self::actor();
        $id = self::id($id);
        if (DB::val('SELECT 1 FROM faculties WHERE id = ?', [$id]) === null) abort(404);
        [$c, $err] = University::clean($_POST, 'faculties', $id);
        if ($err) { Flash::add('error', implode(' ', $err)); self::back(); }
        University::updateFaculty($id, $c);
        Audit::log('faculty.updated', $c['name_en'] . ' #' . $id);
        Flash::add('ok', t('uni.saved'));
        self::back();
    }

    public static function facultyDelete(string $id): void
    {
        self::actor();
        $id = self::id($id);
        $name = (string) DB::val('SELECT name_en FROM faculties WHERE id = ?', [$id]);
        if ($name === '') abort(404);
        if (!University::deleteFaculty($id)) { Flash::add('error', t('uni.faculty_not_empty')); self::back(); }
        Audit::log('faculty.deleted', $name . ' #' . $id);
        Flash::add('ok', t('uni.deleted'));
        self::back();
    }

    public static function facultyMove(string $id): void
    {
        self::actor();
        University::move('faculties', self::id($id), post('dir') === 'up' ? -1 : 1);
        self::back();
    }

    public static function departmentCreate(): void
    {
        self::actor();
        $fid = ctype_digit(post('faculty_id')) ? (int) post('faculty_id') : 0;
        if (DB::val('SELECT 1 FROM faculties WHERE id = ?', [$fid]) === null) { Flash::add('error', t('uni.err_faculty')); self::back(); }
        [$c, $err] = University::clean($_POST, 'departments', 0);
        if ($err) { Flash::add('error', implode(' ', $err)); self::back(); }
        $id = University::addDepartment($fid, $c);
        Audit::log('department.created', $c['name_en'] . ' #' . $id);
        Flash::add('ok', t('uni.dept_added'));
        self::back();
    }

    public static function departmentUpdate(string $id): void
    {
        self::actor();
        $id = self::id($id);
        if (DB::val('SELECT 1 FROM departments WHERE id = ?', [$id]) === null) abort(404);
        $fid = ctype_digit(post('faculty_id')) ? (int) post('faculty_id') : 0;
        if (DB::val('SELECT 1 FROM faculties WHERE id = ?', [$fid]) === null) { Flash::add('error', t('uni.err_faculty')); self::back(); }
        [$c, $err] = University::clean($_POST, 'departments', $id);
        if ($err) { Flash::add('error', implode(' ', $err)); self::back(); }
        University::updateDepartment($id, $fid, $c);
        Audit::log('department.updated', $c['name_en'] . ' #' . $id);
        Flash::add('ok', t('uni.saved'));
        self::back();
    }

    public static function departmentDelete(string $id): void
    {
        self::actor();
        $id = self::id($id);
        $name = (string) DB::val('SELECT name_en FROM departments WHERE id = ?', [$id]);
        if ($name === '') abort(404);
        University::deleteDepartment($id);
        Audit::log('department.deleted', $name . ' #' . $id);
        Flash::add('ok', t('uni.deleted'));
        self::back();
    }

    public static function departmentMove(string $id): void
    {
        self::actor();
        University::move('departments', self::id($id), post('dir') === 'up' ? -1 : 1, 'faculty_id');
        self::back();
    }

    // ---- article types ------------------------------------------------------------------------------

    public static function types(): void
    {
        $actor = self::actor();
        View::render('tech/university_types', ['title' => t('uni.types_title'), 'actor' => $actor, 'types' => University::types()]);
    }

    public static function typeCreate(): void
    {
        self::actor();
        [$c, $err] = University::clean($_POST, 'article_types', 0, 60);
        if ($err) { Flash::add('error', implode(' ', $err)); self::back('/tech/university/types'); }
        $id = University::addType($c);
        Audit::log('article_type.created', $c['name_en'] . ' #' . $id);
        Flash::add('ok', t('uni.type_added'));
        self::back('/tech/university/types');
    }

    public static function typeUpdate(string $id): void
    {
        self::actor();
        $id = self::id($id);
        if (DB::val('SELECT 1 FROM article_types WHERE id = ?', [$id]) === null) abort(404);
        [$c, $err] = University::clean($_POST, 'article_types', $id, 60);
        if ($err) { Flash::add('error', implode(' ', $err)); self::back('/tech/university/types'); }
        University::updateType($id, $c, post('active') === '1');
        Audit::log('article_type.updated', $c['name_en'] . ' #' . $id);
        Flash::add('ok', t('uni.saved'));
        self::back('/tech/university/types');
    }

    public static function typeDelete(string $id): void
    {
        self::actor();
        $id = self::id($id);
        if (DB::val('SELECT 1 FROM article_types WHERE id = ?', [$id]) === null) abort(404);
        if (!University::deleteType($id)) { Flash::add('error', t('uni.type_in_use')); self::back('/tech/university/types'); }
        Audit::log('article_type.deleted', '#' . $id);
        Flash::add('ok', t('uni.deleted'));
        self::back('/tech/university/types');
    }

    public static function typeMove(string $id): void
    {
        self::actor();
        University::move('article_types', self::id($id), post('dir') === 'up' ? -1 : 1);
        self::back('/tech/university/types');
    }
}
