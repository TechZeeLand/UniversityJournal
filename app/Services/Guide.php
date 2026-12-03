<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Markdown;

/**
 * The two written guides (app/docs/author-guide.md and app/docs/moderator-guide.md), shown as "How-to" pages.
 * The first "# Title" line is the page title; every "## Section" becomes a numbered anchor and a line in the contents list.
 */
final class Guide
{
    public const FILES = ['author' => 'author-guide.md', 'moderator' => 'moderator-guide.md'];

    /** @return array{title:string, html:string, toc:list<array{id:string, label:string}>}|null  null when the file is missing */
    public static function load(string $which): ?array
    {
        if (!isset(self::FILES[$which])) return null;
        $file = APP_PATH . '/docs/' . self::FILES[$which];
        $src = is_file($file) ? file_get_contents($file) : false;
        if ($src === false || trim($src) === '') return null;

        $src = str_replace(["\r\n", "\r"], "\n", $src);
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

        return ['title' => $title, 'html' => $html, 'toc' => $toc];
    }
}
