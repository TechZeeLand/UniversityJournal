<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{DB, Settings};

/** Tags on articles: a few free words per article, shared across the site (spelling merges by slug). */
final class Tags
{
    public static function enabled(): bool { return Settings::get('tags_enabled', '1') === '1'; }

    public static function max(): int { return max(1, min(15, (int) Settings::get('tags_max', '5'))); }

    /** Split what the writer typed (commas, Arabic/Bangla commas, new lines) into clean unique names. @return list<string> */
    public static function parse(string $raw): array
    {
        $out = [];
        foreach (preg_split('/[,،;\n]+/u', mb_substr($raw, 0, 600)) ?: [] as $p) {
            $name = trim((string) preg_replace('/\s+/u', ' ', ltrim(trim($p), '#')));
            $name = mb_substr($name, 0, 40);
            if ($name === '' || mb_strlen($name) < 2) continue;
            $slug = Articles::slugify($name);
            if ($slug === 'article' && mb_strtolower($name) !== 'article') continue;   // nothing usable left after cleaning
            if (!isset($out[$slug])) $out[$slug] = $name;
            if (count($out) >= self::max()) break;
        }
        return array_values($out);
    }

    /** The tags as one editable line ("a, b, c"). */
    public static function csv(array $names): string { return implode(', ', $names); }

    /** Replace the tags of an article. */
    public static function set(int $articleId, string $raw): void
    {
        if (!self::enabled()) return;
        $names = self::parse($raw);
        $ids = [];
        foreach ($names as $name) {
            $slug = mb_substr(Articles::slugify($name), 0, 80);
            DB::exec('INSERT IGNORE INTO tags (slug, name) VALUES (?, ?)', [$slug, $name]);
            $id = DB::val('SELECT id FROM tags WHERE slug = ?', [$slug]);
            if ($id !== null) $ids[(int) $id] = true;
        }
        DB::exec('DELETE FROM article_tags WHERE article_id = ?', [$articleId]);
        foreach (array_keys($ids) as $tid) DB::exec('INSERT IGNORE INTO article_tags (article_id, tag_id) VALUES (?, ?)', [$articleId, $tid]);
    }

    /** @return list<array{slug:string,name:string}> */
    public static function forArticle(int $articleId): array
    {
        if (!self::enabled()) return [];
        return DB::all('SELECT g.slug, g.name FROM article_tags x JOIN tags g ON g.id = x.tag_id WHERE x.article_id = ? ORDER BY g.name', [$articleId]);
    }

    public static function csvFor(int $articleId): string
    {
        return self::csv(array_column(self::forArticle($articleId), 'name'));
    }

    /** Most used tags of published articles. @return list<array{slug:string,name:string,n:int}> */
    public static function popular(int $n = 12): array
    {
        if (!self::enabled()) return [];
        $n = max(1, min(60, $n));
        return DB::all(
            "SELECT g.slug, g.name, COUNT(*) AS n FROM tags g JOIN article_tags x ON x.tag_id = g.id JOIN articles a ON a.id = x.article_id
              WHERE a.status = 'published' AND a.privacy = 'public' GROUP BY g.id, g.slug, g.name ORDER BY n DESC, g.name LIMIT $n"
        );
    }

    public static function nameOf(string $slug): ?string
    {
        $v = DB::val('SELECT name FROM tags WHERE slug = ?', [$slug]);
        return $v === null ? null : (string) $v;
    }
}
