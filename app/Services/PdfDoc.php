<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Markdown, Paths, Theme};

/** Builds the self-contained HTML documents (CSS inline, pictures inline) that the PDF maker turns into PDF files. */
final class PdfDoc
{
    public static function css(): string { return (string) file_get_contents(APP_PATH . '/views/pdf/pdf.css'); }

    public static function paper(string $k): string
    {
        return match ($k) { 'letter' => 'Letter', 'a5' => 'A5', default => 'A4' };
    }

    /** data: address of a file kept under the public uploads folder, or null. */
    private static function uploadUri(string $rel): ?string
    {
        $root = realpath(Paths::uploads());
        $file = $root === false ? false : realpath($root . '/' . ltrim($rel, '/'));
        if ($file === false || !str_starts_with($file, $root . '/') || !is_file($file) || filesize($file) > 12 * 1048576) return null;
        $mime = match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif', 'svg' => 'image/svg+xml', default => null,
        };
        return $mime === null ? null : 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($file));
    }

    /** Replace the site's own picture addresses by inline data, and drop pictures that live elsewhere (the PDF maker never goes online). */
    public static function inline(string $html): string
    {
        $html = (string) preg_replace_callback('~\ssrc="(/[^"]*)"~', static function (array $m): string {
            $src = html_entity_decode($m[1], ENT_QUOTES);
            $path = (string) parse_url($src, PHP_URL_PATH);
            if (str_starts_with($path, '/uploads/')) { $u = self::uploadUri(substr($path, 9)); return $u === null ? '' : ' src="' . $u . '"'; }
            if ($path === '/brand-logo.svg') return ' src="data:image/svg+xml;base64,' . base64_encode(Theme::logoSvg()) . '"';
            return '';
        }, $html);
        return (string) preg_replace('~\ssrc="https?://[^"]*"~', '', $html);
    }

    private static function cssString(string $s): string
    {
        return '"' . str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', ' ', ' '], $s) . '"';
    }

    /** A complete HTML document. $o: lang, paper, footer (text for every page), class. */
    public static function wrap(string $title, string $body, array $o = []): string
    {
        $paper = self::paper((string) ($o['paper'] ?? setting('print_page_size', 'a4')));
        $footer = trim((string) ($o['footer'] ?? ''));
        $css = ':root{--primary:' . Theme::primary() . '}'
            . '@page{size:' . $paper . ';margin:18mm 16mm 20mm;'
            . '@bottom-left{content:' . self::cssString($footer !== '' ? $footer : site_name()) . ';font-size:8pt;color:#666}'
            . '@bottom-right{content:counter(page);font-size:8pt;color:#666}}'
            . self::css();
        return '<!doctype html><html lang="' . e($o['lang'] ?? \App\Core\I18n::locale()) . '"><head><meta charset="utf-8"><title>' . e($title) . '</title><style>'
            . $css . '</style></head><body class="' . e((string) ($o['class'] ?? '')) . '">' . self::inline($body) . '</body></html>';
    }

    public static function partial(string $name, array $data): string
    {
        ob_start();
        \App\Core\View::partial($name, $data);
        return (string) ob_get_clean();
    }

    /** The masthead (logo, site, university) used on a printed article. */
    public static function masthead(string $kind = ''): string
    {
        return self::partial('pdf/_masthead', ['kind' => $kind]);
    }

    /** One article (or ad) as a block of the document. $o: layout full|two_col|feature|flow|single, qr (bool), id (anchor). */
    public static function articleSection(array $a, array $o = []): string
    {
        return self::partial('pdf/_article', [
            'a' => $a, 'html' => Markdown::render((string) ($a['body'] ?? '')),
            'tags' => $a['status'] === 'published' ? Tags::forArticle((int) $a['id']) : [],
            'layout' => (string) ($o['layout'] ?? 'single'), 'qr' => !empty($o['qr']), 'anchor' => (string) ($o['id'] ?? ''), 'showRefs' => !empty($o['refs']),
        ]);
    }

    /** A single article as a PDF document. */
    public static function articleDoc(array $a, bool $qr = true): string
    {
        $body = self::masthead(Articles::typeName($a) ?: t('art.article')) . self::articleSection($a, ['layout' => 'single', 'qr' => $qr, 'refs' => true])
            . '<p class="printed">' . e(t('print.printed', ['date' => fmt_date(date('Y-m-d H:i:s'))])) . '</p>';
        return self::wrap((string) $a['title'], $body, ['lang' => (string) $a['lang'], 'footer' => localized_setting('print_footer_note'), 'class' => 'doc-article']);
    }
}
