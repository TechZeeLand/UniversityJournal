<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\DB;

/** The university structure that the Tech portal edits: faculties, their departments, and article types. */
final class University
{
    // ---- faculties and departments --------------------------------------------------------------

    /** @return list<array{id:int,slug:string,name_en:string,name_bn:?string,sort_order:int,departments:list<array>}> every faculty with its departments, in order */
    public static function tree(): array
    {
        $facs = DB::all('SELECT id, slug, name_en, name_bn, sort_order FROM faculties ORDER BY sort_order, id');
        $deps = DB::all(
            'SELECT d.id, d.faculty_id, d.slug, d.name_en, d.name_bn, d.sort_order,
                    (SELECT COUNT(*) FROM articles a WHERE a.department_id = d.id) AS article_n,
                    (SELECT COUNT(*) FROM user_profiles p WHERE p.department_id = d.id) AS people_n
               FROM departments d ORDER BY d.sort_order, d.id'
        );
        $by = [];
        foreach ($deps as $d) $by[(int) $d['faculty_id']][] = $d;
        foreach ($facs as &$f) { $f['departments'] = $by[(int) $f['id']] ?? []; }
        unset($f);
        return $facs;
    }

    /** A clean address-like short code from what the admin typed (or from the English name). */
    public static function makeSlug(string $typed, string $nameEn): string
    {
        $base = trim($typed) !== '' ? $typed : $nameEn;
        $s = mb_strtolower(trim($base));
        $s = (string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '-', $s);
        $s = trim(mb_substr(trim($s, '-'), 0, 90), '-');
        return $s;
    }

    private static function uniqueSlug(string $table, string $slug, int $exceptId): string
    {
        $try = $slug;
        for ($i = 2; $i < 200; $i++) {
            if (DB::val("SELECT 1 FROM $table WHERE slug = ? AND id <> ?", [$try, $exceptId]) === null) return $try;
            $try = $slug . '-' . $i;
        }
        return $slug . '-' . bin2hex(random_bytes(2));
    }

    /**
     * Validate the text fields shared by faculties, departments and article types.
     * @return array{0: array{name_en:string,name_bn:?string,slug:string}, 1: array<string,string>} cleaned values and errors by field
     */
    public static function clean(array $in, string $table, int $exceptId, int $maxLen = 90): array
    {
        $g = static fn(string $k): string => is_string($in[$k] ?? null) ? $in[$k] : '';
        $in = ['name_en' => $g('name_en'), 'name_bn' => $g('name_bn'), 'slug' => $g('slug')];
        $en = mb_substr(trim($in['name_en']), 0, 190);
        $bn = mb_substr(trim($in['name_bn']), 0, 190);
        $err = [];
        if ($en === '') $err['name_en'] = t('uni.err_name');
        $slug = self::makeSlug($in['slug'], $en);
        if ($slug === '' && $en !== '') $slug = 'item';
        $slug = $slug === '' ? '' : self::uniqueSlug($table, mb_substr($slug, 0, $maxLen - 6), $exceptId);
        return [['name_en' => $en, 'name_bn' => $bn === '' ? null : $bn, 'slug' => $slug], $err];
    }

    private static function nextOrder(string $table, ?string $scopeCol = null, ?int $scope = null): int
    {
        $w = $scopeCol !== null ? " WHERE $scopeCol = " . (int) $scope : '';
        return (int) DB::val("SELECT COALESCE(MAX(sort_order), 0) FROM $table$w") + 1;
    }

    public static function addFaculty(array $c): int
    {
        DB::exec('INSERT INTO faculties (slug, name_en, name_bn, sort_order) VALUES (?, ?, ?, ?)', [$c['slug'], $c['name_en'], $c['name_bn'], self::nextOrder('faculties')]);
        return DB::lastId();
    }

    public static function updateFaculty(int $id, array $c): void
    {
        DB::exec('UPDATE faculties SET slug = ?, name_en = ?, name_bn = ? WHERE id = ?', [$c['slug'], $c['name_en'], $c['name_bn'], $id]);
    }

    /** A faculty can only be removed when it has no departments (nothing is lost by accident). */
    public static function deleteFaculty(int $id): bool
    {
        if ((int) DB::val('SELECT COUNT(*) FROM departments WHERE faculty_id = ?', [$id]) > 0) return false;
        DB::exec('DELETE FROM faculties WHERE id = ?', [$id]);
        return true;
    }

    public static function addDepartment(int $facultyId, array $c): int
    {
        DB::exec(
            'INSERT INTO departments (faculty_id, slug, name_en, name_bn, sort_order) VALUES (?, ?, ?, ?, ?)',
            [$facultyId, $c['slug'], $c['name_en'], $c['name_bn'], self::nextOrder('departments', 'faculty_id', $facultyId)]
        );
        return DB::lastId();
    }

    /** Update a department; moving it to another faculty puts it last there. */
    public static function updateDepartment(int $id, int $facultyId, array $c): void
    {
        $old = (int) DB::val('SELECT faculty_id FROM departments WHERE id = ?', [$id]);
        $order = $old === $facultyId ? null : self::nextOrder('departments', 'faculty_id', $facultyId);
        if ($order === null) {
            DB::exec('UPDATE departments SET slug = ?, name_en = ?, name_bn = ? WHERE id = ?', [$c['slug'], $c['name_en'], $c['name_bn'], $id]);
        } else {
            DB::exec('UPDATE departments SET faculty_id = ?, slug = ?, name_en = ?, name_bn = ?, sort_order = ? WHERE id = ?', [$facultyId, $c['slug'], $c['name_en'], $c['name_bn'], $order, $id]);
        }
    }

    /** Remove a department. Articles and profiles that used it simply lose the department (the database sets it empty). */
    public static function deleteDepartment(int $id): void
    {
        DB::exec('DELETE FROM departments WHERE id = ?', [$id]);
        Profile::recalcAll();     // a required department may now be missing on some profiles
    }

    /** Swap a row with its neighbour and renumber the group 1..n so the order stays clean. $dir is -1 (up) or 1 (down). */
    public static function move(string $table, int $id, int $dir, ?string $scopeCol = null): void
    {
        $scopeVal = $scopeCol !== null ? DB::val("SELECT $scopeCol FROM $table WHERE id = ?", [$id]) : null;
        $rows = $scopeCol !== null
            ? DB::all("SELECT id FROM $table WHERE $scopeCol = ? ORDER BY sort_order, id", [$scopeVal])
            : DB::all("SELECT id FROM $table ORDER BY sort_order, id");
        $ids = array_map(static fn($r) => (int) $r['id'], $rows);
        $i = array_search($id, $ids, true);
        if ($i === false) return;
        $j = $i + ($dir < 0 ? -1 : 1);
        if ($j < 0 || $j >= count($ids)) return;
        [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        foreach ($ids as $n => $rid) DB::exec("UPDATE $table SET sort_order = ? WHERE id = ?", [($n + 1) * 10, $rid]);
    }

    // ---- article types -------------------------------------------------------------------------

    /** @return list<array> all types (also switched-off ones) with how many articles use each */
    public static function types(): array
    {
        return DB::all('SELECT t.id, t.slug, t.name_en, t.name_bn, t.sort_order, t.active, (SELECT COUNT(*) FROM articles a WHERE a.type_id = t.id) AS article_n FROM article_types t ORDER BY t.sort_order, t.id');
    }

    public static function addType(array $c): int
    {
        DB::exec('INSERT INTO article_types (slug, name_en, name_bn, sort_order, active) VALUES (?, ?, ?, ?, 1)', [mb_substr($c['slug'], 0, 60), mb_substr($c['name_en'], 0, 100), $c['name_bn'] === null ? null : mb_substr($c['name_bn'], 0, 100), self::nextOrder('article_types')]);
        return DB::lastId();
    }

    public static function updateType(int $id, array $c, bool $active): void
    {
        DB::exec('UPDATE article_types SET slug = ?, name_en = ?, name_bn = ?, active = ? WHERE id = ?', [mb_substr($c['slug'], 0, 60), mb_substr($c['name_en'], 0, 100), $c['name_bn'] === null ? null : mb_substr($c['name_bn'], 0, 100), $active ? 1 : 0, $id]);
    }

    /** A type that articles use is only switched off, never deleted. */
    public static function deleteType(int $id): bool
    {
        if ((int) DB::val('SELECT COUNT(*) FROM articles WHERE type_id = ?', [$id]) > 0) return false;
        DB::exec('DELETE FROM article_types WHERE id = ?', [$id]);
        return true;
    }
}
