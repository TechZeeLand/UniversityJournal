<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{DB, I18n, Markdown};

/**
 * The two written guides, shown as "How-to" pages: the author's guide (inside the author dashboard) and the moderator's guide
 * (inside the moderator portal). Each exists in English and Bangla.
 *
 * The original text ships as Markdown files in app/docs/ (author-guide.md, author-guide.bn.md, moderator-guide.md, moderator-guide.bn.md).
 * The Tech portal can edit any of the four: the edited copy is kept in the `guides` table and wins over the file;
 * deleting it ("restore the original") brings the file back. The first "# Title" line is the guide's title;
 * every "## Section" becomes a numbered anchor and a line in the contents list.
 */
final class Guide
{
    public const SLUGS = ['author', 'moderator'];
    public const LANGS = ['en', 'bn'];
    public const MAX_CHARS = 200000;

    private static function validWhich(string $which): bool { return in_array($which, self::SLUGS, true); }
    private static function validLang(string $lang): bool { return in_array($lang, self::LANGS, true); }

    /** The original text from the file; null when the file does not exist. */
    public static function original(string $which, string $lang): ?string
    {
        if (!self::validWhich($which) || !self::validLang($lang)) return null;
        $file = APP_PATH . '/docs/' . $which . '-guide' . ($lang === 'en' ? '' : '.' . $lang) . '.md';
        $src = is_file($file) ? file_get_contents($file) : false;
        if ($src === false) return null;
        return str_replace(["\xEF\xBB\xBF", "\r\n", "\r"], ['', "\n", "\n"], $src);
    }

    /** The edited copy from the database; null when nobody edited it (or the table is not there yet). */
    public static function edited(string $which, string $lang): ?string
    {
        if (!self::validWhich($which) || !self::validLang($lang)) return null;
        try {
            $v = DB::val('SELECT body FROM guides WHERE slug = ? AND lang = ?', [$which, $lang]);
        } catch (\Throwable) {
            return null;
        }
        return is_string($v) ? $v : null;
    }

    public static function isEdited(string $which, string $lang): bool { return self::edited($which, $lang) !== null; }

    /** When the edited copy was last saved (for the Tech portal list); null for an original. */
    public static function editedAt(string $which, string $lang): ?string
    {
        try {
            $v = DB::val('SELECT updated_at FROM guides WHERE slug = ? AND lang = ?', [$which, $lang]);
        } catch (\Throwable) {
            return null;
        }
        return is_string($v) ? $v : null;
    }

    /** The text in use: the edited copy if there is one, otherwise the original ('' when neither exists). */
    public static function text(string $which, string $lang): string
    {
        return self::edited($which, $lang) ?? self::original($which, $lang) ?? '';
    }

    /** Save an edited copy. An empty text restores the original instead. */
    public static function save(string $which, string $lang, string $body, int $userId): void
    {
        if (!self::validWhich($which) || !self::validLang($lang)) return;
        $body = str_replace(["\r\n", "\r"], "\n", mb_substr($body, 0, self::MAX_CHARS));
        if (trim($body) === '') { self::reset($which, $lang); return; }
        DB::exec(
            'INSERT INTO guides (slug, lang, body, updated_by) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE body = VALUES(body), updated_by = VALUES(updated_by)',
            [$which, $lang, $body, $userId > 0 ? $userId : null]
        );
    }

    /** Throw away the edited copy: the original file text is shown again. */
    public static function reset(string $which, string $lang): void
    {
        if (!self::validWhich($which) || !self::validLang($lang)) return;
        DB::exec('DELETE FROM guides WHERE slug = ? AND lang = ?', [$which, $lang]);
    }

    /** The first "# Title" line of a text (for the Tech portal list). */
    public static function titleOf(string $src): string
    {
        return preg_match('/^#\s+(.+?)\s*$/mu', $src, $m) === 1 ? trim($m[1]) : '';
    }

    /**
     * A guide ready to show, in the visitor's language (the English text when the Bangla one is empty).
     * @return array{title:string, html:string, toc:list<array{id:string, label:string}>, fallback:bool}|null  null when there is no text at all
     */
    public static function load(string $which): ?array
    {
        if (!self::validWhich($which)) return null;
        $loc = I18n::locale();
        if (!self::validLang($loc)) $loc = 'en';
        $src = self::text($which, $loc);
        $fallback = false;
        if (trim($src) === '' && $loc !== 'en') { $src = self::text($which, 'en'); $fallback = true; }
        if (trim($src) === '') return null;

        $title = '';
        if (preg_match('/^#\s+(.+?)\s*\n/u', $src, $m) === 1) {
            $title = trim($m[1]);
            $src = substr($src, strlen($m[0]));
        }
        $html = Markdown::render($src);

        // "##" renders as <h3>: give each one an id and collect the contents list.
        $toc = [];
        $html = preg_replace_callback('#<h3>(.*?)</h3>#su', function (array $h) use (&$toc): string {
            $id = 'sec-' . (count($toc) + 1);
            $toc[] = ['id' => $id, 'label' => trim(html_entity_decode(strip_tags($h[1]), ENT_QUOTES, 'UTF-8'))];
            return '<h3 id="' . $id . '">' . $h[1] . '</h3>';
        }, $html) ?? $html;

        return ['title' => $title, 'html' => $html, 'toc' => $toc, 'fallback' => $fallback];
    }
}
