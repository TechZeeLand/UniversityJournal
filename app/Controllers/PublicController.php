<?php
namespace App\Controllers;

use App\Core\{DB, View};
use App\Services\{Articles, Pages, Profile, PublicUrl};

/** Pages visitors see: editable pages, the authors directory and public profiles. */
final class PublicController
{
    /** An editable page (/about, /privacy, your own pages). */
    public static function page(string $slug): void
    {
        $p = Pages::bySlug(mb_strtolower($slug), true);
        if ($p === null) abort(404);
        View::render('pages/page', [
            'title' => Pages::title($p),
            'page' => $p,
            'html' => \App\Core\Markdown::render(Pages::expand(Pages::body($p))),
        ]);
    }

    /** /authors: everyone whose public page is switched on and complete. */
    /** Faculties and their departments, each with the number of published articles and of authors. */
    public static function departments(): void
    {
        $art = [];
        foreach (DB::all("SELECT a.department_id AS d, COUNT(*) AS n FROM articles a JOIN users u ON u.id = a.author_id
                           WHERE a.status = 'published' AND u.status = 'active' AND a.privacy = 'public' AND a.department_id IS NOT NULL GROUP BY a.department_id") as $r) $art[(int) $r['d']] = (int) $r['n'];
        $ppl = [];
        foreach (DB::all("SELECT p.department_id AS d, COUNT(*) AS n FROM user_profiles p JOIN users u ON u.id = p.user_id
                           WHERE u.status = 'active' AND p.is_public = 1 AND p.profile_complete = 1 AND p.department_id IS NOT NULL GROUP BY p.department_id") as $r) $ppl[(int) $r['d']] = (int) $r['n'];
        $bn = \App\Core\I18n::locale() === 'bn';
        $tree = [];
        foreach (\App\Services\University::tree() as $f) {
            $deps = [];
            foreach ($f['departments'] as $d) {
                $id = (int) $d['id'];
                $deps[] = ['id' => $id, 'name' => ($bn && $d['name_bn']) ? $d['name_bn'] : $d['name_en'], 'articles' => $art[$id] ?? 0, 'people' => $ppl[$id] ?? 0];
            }
            if ($deps) $tree[] = ['name' => ($bn && $f['name_bn']) ? $f['name_bn'] : $f['name_en'], 'departments' => $deps];
        }
        View::render('pages/departments', ['title' => t('nav.departments'), 'tree' => $tree]);
    }

    public static function authors(): void
    {
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
        $role = in_array($_GET['role'] ?? '', ['student', 'teacher'], true) ? (string) $_GET['role'] : '';
        $dept = ctype_digit((string) ($_GET['dept'] ?? '')) ? (int) $_GET['dept'] : 0;
        $page = max(1, (int) ($_GET['p'] ?? 1));
        $per = 24;

        $roles = [];
        foreach (['student' => 'students', 'teacher' => 'teachers'] as $r => $kind) {
            if (PublicUrl::enabled($kind) && ($role === '' || $role === $r)) $roles[] = $r;
        }
        $rows = [];
        $total = 0;
        if ($roles) {
            $in = implode(',', array_fill(0, count($roles), '?'));
            $where = "u.status = 'active' AND p.profile_complete = 1 AND p.is_public = 1 AND u.role IN ($in)";
            $params = $roles;
            if ($q !== '') {
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $where .= ' AND (p.full_name LIKE ? OR p.full_name_bn LIKE ?)';
                array_push($params, $like, $like);
            }
            if ($dept > 0) { $where .= ' AND p.department_id = ?'; $params[] = $dept; }
            $total = (int) DB::val("SELECT COUNT(*) FROM users u JOIN user_profiles p ON p.user_id = u.id WHERE $where", $params);
            $off = ($page - 1) * $per;
            $rows = DB::all(
                "SELECT u.id, u.uid, u.public_id, u.public_no, u.public_slug, u.role, p.full_name, p.full_name_bn, p.department_id,
                        p.academic_session, p.designation, p.photo_path,
                        (SELECT COUNT(*) FROM articles a WHERE a.author_id = u.id AND a.status = 'published' AND a.privacy = 'public') AS article_count
                   FROM users u JOIN user_profiles p ON p.user_id = u.id
                  WHERE $where ORDER BY COALESCE(NULLIF(p.full_name, ''), p.full_name_bn), u.id LIMIT $per OFFSET $off",
                $params
            );
        }
        View::render('pages/authors', [
            'title' => t('nav.authors'), 'rows' => $rows, 'total' => $total, 'per' => $per, 'page' => $page,
            'q' => $q, 'role' => $role, 'dept' => $dept, 'departments' => Profile::departments(),
        ]);
    }

    /** /students/<key> and /teachers/<key>. */
    public static function profile(string $kind, string $key): void
    {
        $row = PublicUrl::find($kind, $key);
        if ($row === null) abort(404);
        $canon = PublicUrl::path($row);
        if ($canon !== null && strcasecmp(rawurldecode((string) basename($canon)), $key) !== 0) redirect($canon, 301);   // e.g. a custom address is set
        $links = json_decode((string) ($row['links'] ?? ''), true);
        // The person's published articles (the profile page used to show a fixed "no published articles" text)
        $page = max(1, (int) ($_GET['p'] ?? 1));
        $per = 12;
        $found = Articles::search(['author' => (int) $row['id'], 'sort' => 'newest'], $page, $per);
        $stats = ['articles' => $found['total'], 'reads' => 0, 'likes' => 0, 'comments' => 0];
        if (setting('profile_show_stats', '1') === '1') {
            $sum = DB::one("SELECT COALESCE(SUM(a.view_count),0) AS v, COALESCE(SUM(a.like_count),0) AS l FROM articles a
                              WHERE a.status = 'published' AND a.privacy = 'public' AND NOT EXISTS (SELECT 1 FROM ads d WHERE d.article_id = a.id)
                                AND (a.author_id = ? OR EXISTS (SELECT 1 FROM article_collaborators x WHERE x.article_id = a.id AND x.user_id = ? AND x.status = 'accepted'))", [(int) $row['id'], (int) $row['id']]);
            $stats['reads'] = (int) ($sum['v'] ?? 0);
            $stats['likes'] = (int) ($sum['l'] ?? 0);
        }
        View::render('pages/profile', [
            'stats' => $stats,
            'details' => \App\Services\ProfileFields::details($row),
            'showName' => \App\Services\ProfileFields::shown('full_name', $row),
            'showNameBn' => \App\Services\ProfileFields::shown('full_name_bn', $row),
            'showBio' => \App\Services\ProfileFields::shown('bio', $row),
            'showInterests' => \App\Services\ProfileFields::shown('interests', $row),
            'showLinks' => \App\Services\ProfileFields::shown('links', $row),
            'showDesignation' => \App\Services\ProfileFields::shown('designation', $row),
            'showSession' => \App\Services\ProfileFields::shown('academic_session', $row),
            'showBatch' => \App\Services\ProfileFields::shown('batch', $row),
            'showDept' => \App\Services\ProfileFields::shown('department_id', $row),
            'absolute' => \App\Services\PublicUrl::absolute($row),
            'articles' => $found['rows'], 'total' => $found['total'], 'per' => $per, 'page' => $page,
            'title' => display_name([
                'full_name' => \App\Services\ProfileFields::shown('full_name', $row) ? $row['full_name'] : '',
                'full_name_bn' => \App\Services\ProfileFields::shown('full_name_bn', $row) ? $row['full_name_bn'] : '',
                'uid' => $row['uid'] ?? '']),
            'p' => $row,
            'links' => is_array($links) ? array_values(array_filter($links, 'is_string')) : [],
            'dept' => Profile::departmentName($row['department_id'] === null ? null : (int) $row['department_id']),
            'address' => $canon,
        ]);
    }
}
