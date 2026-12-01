<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\I18n;

/**
 * Phase 2C: references and "Cite this article".
 * - DOI and reference list helpers for the editor, article page, print and PDF.
 * - Citation texts in APA 7, MLA 9 and Chicago (bibliography) styles, plus BibTeX and RIS files.
 * - Google Scholar style <meta> tags for public articles.
 * Citation styles are written in English whatever the interface language is (that is how the styles are defined).
 */
final class Citations
{
    public const FORMATS = ['apa', 'mla', 'chicago', 'bibtex', 'ris'];
    private const IT_ON = "\x01";
    private const IT_OFF = "\x02";
    private const MONTHS = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    private const MLA_MONTHS = ['', 'Jan.', 'Feb.', 'Mar.', 'Apr.', 'May', 'June', 'July', 'Aug.', 'Sept.', 'Oct.', 'Nov.', 'Dec.'];
    private const BIB_MONTHS = ['', 'jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'];

    // ---- settings ---------------------------------------------------------------------------------

    public static function enabled(): bool { return setting('cite_enabled', '1') === '1'; }
    public static function refsEnabled(): bool { return setting('refs_enabled', '1') === '1'; }
    public static function doiEnabled(): bool { return setting('doi_enabled', '1') === '1'; }
    public static function refsMax(): int { return max(1, min(300, (int) setting('refs_max', '60'))); }

    /** @return list<string> the citation formats the Tech portal has switched on */
    public static function formats(): array
    {
        return array_values(array_filter(self::FORMATS, static fn(string $f) => setting('cite_' . $f, '1') === '1'));
    }

    /** Name used as the "journal / website" in a citation: the Tech setting, else the site name. */
    public static function container(): string
    {
        $c = localized_setting('cite_container');
        return $c !== '' ? $c : site_name();
    }

    /** May the box be shown for this article? Published, public or unlisted, not a paid ad. */
    public static function citable(array $a): bool
    {
        return self::enabled() && ($a['status'] ?? '') === 'published' && ($a['author_status'] ?? 'active') === 'active'
            && ($a['privacy'] ?? 'public') !== 'private' && !is_ad($a);
    }

    // ---- DOI and references -----------------------------------------------------------------------

    /** The bare DOI (10.xxxx/...) from what a person typed (also accepts https://doi.org/... and "doi:..."), or '' when it is not one. */
    public static function normalizeDoi(string $raw): string
    {
        $s = trim($raw);
        $s = preg_replace('~^(?:https?://(?:dx\.)?doi\.org/|doi:\s*)~i', '', $s) ?? $s;
        $s = trim($s);
        return preg_match('~^10\.\d{4,9}/\S{1,120}$~u', $s) === 1 ? $s : '';
    }

    /** Empty is fine; anything else must be a DOI. */
    public static function doiValid(string $raw): bool
    {
        return trim($raw) === '' || self::normalizeDoi($raw) !== '';
    }

    public static function doiUrl(string $doi): string { return 'https://doi.org/' . $doi; }

    /** One reference per line; list marks like "1." "[2]" "-" at the start are dropped. @return list<string> */
    public static function parseRefs(string $text): array
    {
        $out = [];
        foreach (preg_split('/\n+/', str_replace("\r", '', $text)) ?: [] as $line) {
            $line = trim((string) preg_replace('/^\s*(?:[-*•–]|\[?\d{1,3}[.)\]])\s+/u', '', $line));
            if ($line === '') continue;
            $out[] = mb_substr($line, 0, 600);
            if (count($out) >= self::refsMax()) break;
        }
        return $out;
    }

    /** The text as it is stored: cleaned lines joined by a line break. */
    public static function cleanRefs(string $text): string
    {
        return implode("\n", self::parseRefs($text));
    }

    /** One reference as safe HTML: web addresses and DOIs become links. */
    public static function refHtml(string $ref): string
    {
        $parts = preg_split('~(https?://[^\s<>"\']+|\b10\.\d{4,9}/[^\s<>"\']+)~iu', $ref, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$ref];
        $out = '';
        foreach ($parts as $i => $p) {
            if ($i % 2 === 0) { $out .= e($p); continue; }
            $tail = '';
            while ($p !== '' && strpos('.,;:)]}', substr($p, -1)) !== false) { $tail = substr($p, -1) . $tail; $p = substr($p, 0, -1); }
            $href = preg_match('~^10\.~', $p) === 1 ? self::doiUrl($p) : $p;
            $out .= '<a href="' . e($href) . '" target="_blank" rel="noopener nofollow">' . e($p) . '</a>' . e($tail);
        }
        return $out;
    }

    // ---- who wrote it, when -----------------------------------------------------------------------

    /** @return list<array{family:string,given:string}> the writer first, then co-authors who accepted */
    public static function authors(array $a): array
    {
        $rows = [$a];
        foreach (Collab::forArticle((int) $a['id'], true) as $c) $rows[] = $c;
        $lang = (string) ($a['lang'] ?? 'en');
        $out = [];
        foreach ($rows as $r) {
            $bn = trim((string) ($r['full_name_bn'] ?? ''));
            $en = trim((string) ($r['full_name'] ?? ''));
            $name = $lang === 'bn' ? ($bn !== '' ? $bn : $en) : ($en !== '' ? $en : $bn);
            if ($name === '') $name = trim((string) ($r['uid'] ?? ''));
            if ($name === '') continue;
            [$f, $g] = self::splitName($name);
            $out[] = ['family' => $f, 'given' => $g];
        }
        return $out;
    }

    /** @return array{0:string,1:string} [family, given] */
    private static function splitName(string $name): array
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));
        if (str_contains($name, ',')) {
            [$f, $g] = array_map('trim', explode(',', $name, 2));
            return [$f, $g];
        }
        $w = explode(' ', $name);
        if (count($w) === 1) return [$name, ''];
        $f = array_pop($w);
        return [$f, implode(' ', $w)];
    }

    private static function initials(string $given): string
    {
        $out = [];
        foreach (preg_split('/[\s]+/u', trim($given)) ?: [] as $word) {
            foreach (explode('-', $word) as $i => $part) {
                $part = trim($part, '.');
                if ($part === '') continue;
                $out[] = mb_strtoupper(mb_substr($part, 0, 1)) . '.';
            }
        }
        return implode(' ', $out);
    }

    /** @return array{y:int,m:int,d:int} */
    private static function date(array $a): array
    {
        $ts = strtotime((string) (($a['published_at'] ?? '') !== '' && $a['published_at'] !== null ? $a['published_at'] : ($a['created_at'] ?? 'now'))) ?: time();
        return ['y' => (int) date('Y', $ts), 'm' => (int) date('n', $ts), 'd' => (int) date('j', $ts)];
    }

    private static function link(array $a): string { return abs_url(Articles::url($a)); }

    private static function endDot(string $s): string
    {
        return preg_match('/[.?!]$/u', $s) === 1 ? $s : $s . '.';
    }

    // ---- the texts --------------------------------------------------------------------------------

    private static function apa(array $a): string
    {
        $au = self::authors($a); $d = self::date($a);
        $names = [];
        foreach ($au as $p) { $i = self::initials($p['given']); $names[] = $p['family'] . ($i !== '' ? ', ' . $i : ''); }
        $n = count($names);
        if ($n > 20) $list = implode(', ', array_slice($names, 0, 19)) . ', . . . ' . $names[$n - 1];
        elseif ($n >= 3) $list = implode(', ', array_slice($names, 0, $n - 1)) . ', & ' . $names[$n - 1];
        elseif ($n === 2) $list = $names[0] . ' & ' . $names[1];
        else $list = $names[0] ?? '';
        $date = '(' . $d['y'] . ', ' . self::MONTHS[$d['m']] . ' ' . $d['d'] . ')';
        $title = self::endDot((string) $a['title']);
        $doi = self::normalizeDoi((string) ($a['doi'] ?? ''));
        $where = $doi !== '' ? self::doiUrl($doi) : self::link($a);
        $head = $list !== '' ? self::endDot($list) . ' ' . $date . '. ' . $title : $title . ' ' . $date . '.';
        return $head . ' ' . self::IT_ON . self::container() . self::IT_OFF . '. ' . $where;
    }

    /** "Family, Given, and Given Family" (MLA and Chicago share this shape; $etal switches MLA's "et al."). */
    private static function fullNames(array $au, bool $etal): string
    {
        $n = count($au);
        if ($n === 0) return '';
        $first = $au[0]['family'] . ($au[0]['given'] !== '' ? ', ' . $au[0]['given'] : '');
        if ($n === 1) return $first;
        $rest = array_map(static fn(array $p) => trim($p['given'] . ' ' . $p['family']), array_slice($au, 1));
        if ($etal && $n >= 3) return $first . ', et al.';
        if ($n === 2) return $first . ', and ' . $rest[0];
        return $first . ', ' . implode(', ', array_slice($rest, 0, -1)) . ', and ' . $rest[count($rest) - 1];
    }

    private static function mla(array $a): string
    {
        $au = self::authors($a); $d = self::date($a);
        $names = self::fullNames($au, true);
        $title = '“' . self::endDot((string) $a['title']) . '”';
        $doi = self::normalizeDoi((string) ($a['doi'] ?? ''));
        $where = $doi !== '' ? 'doi.org/' . $doi : (string) preg_replace('~^https?://~', '', self::link($a));
        $head = $names !== '' ? self::endDot($names) . ' ' : '';
        return $head . $title . ' ' . self::IT_ON . self::container() . self::IT_OFF . ', ' . $d['d'] . ' ' . self::MLA_MONTHS[$d['m']] . ' ' . $d['y'] . ', ' . $where . '.';
    }

    private static function chicago(array $a): string
    {
        $au = self::authors($a); $d = self::date($a);
        $names = self::fullNames(array_slice($au, 0, 10), false);
        $title = '“' . self::endDot((string) $a['title']) . '”';
        $doi = self::normalizeDoi((string) ($a['doi'] ?? ''));
        $where = $doi !== '' ? self::doiUrl($doi) : self::link($a);
        $head = $names !== '' ? self::endDot($names) . ' ' : '';
        return $head . $title . ' ' . self::IT_ON . self::container() . self::IT_OFF . ', ' . self::MONTHS[$d['m']] . ' ' . $d['d'] . ', ' . $d['y'] . '. ' . $where . '.';
    }

    private static function bibEsc(string $s): string
    {
        $s = str_replace('\\', "\x03", $s);
        $s = preg_replace('/([{}&%$#_])/', '\\\\$1', $s) ?? $s;
        $s = str_replace(['~', '^'], ['\\textasciitilde{}', '\\textasciicircum{}'], $s);
        return str_replace("\x03", '\\textbackslash{}', $s);
    }

    private static function bibKey(array $a, ?array $first, int $year): string
    {
        $fam = strtolower((string) preg_replace('/[^A-Za-z0-9]/', '', (string) ($first['family'] ?? '')));
        $word = '';
        foreach (preg_split('/\s+/u', (string) $a['title']) ?: [] as $w) {
            $w = strtolower((string) preg_replace('/[^A-Za-z0-9]/', '', $w));
            if (strlen($w) > 3) { $word = $w; break; }
        }
        $key = $fam . $year . $word;
        return $fam === '' ? 'uj' . (int) $a['id'] : $key;
    }

    public static function bibtex(array $a): string
    {
        $au = self::authors($a); $d = self::date($a);
        $doi = self::normalizeDoi((string) ($a['doi'] ?? ''));
        $lines = [];
        if ($au) $lines[] = 'author = {' . implode(' and ', array_map(fn(array $p) => self::bibEsc($p['family'] . ($p['given'] !== '' ? ', ' . $p['given'] : '')), $au)) . '}';
        $lines[] = 'title = {{' . self::bibEsc((string) $a['title']) . '}}';
        $lines[] = 'journal = {' . self::bibEsc(self::container()) . '}';
        $lines[] = 'year = {' . $d['y'] . '}';
        $lines[] = 'month = ' . self::BIB_MONTHS[$d['m']];
        $lines[] = 'day = {' . $d['d'] . '}';
        $lines[] = 'url = {' . str_replace(['{', '}'], '', self::link($a)) . '}';
        if ($doi !== '') $lines[] = 'doi = {' . str_replace(['{', '}'], '', $doi) . '}';
        $tags = array_column(Tags::forArticle((int) $a['id']), 'name');
        if ($tags) $lines[] = 'keywords = {' . self::bibEsc(implode(', ', $tags)) . '}';
        if (university_name() !== '') $lines[] = 'institution = {' . self::bibEsc(university_name()) . '}';
        return '@article{' . self::bibKey($a, $au[0] ?? null, $d['y']) . ",\n  " . implode(",\n  ", $lines) . "\n}";
    }

    public static function ris(array $a, string $eol = "\n"): string
    {
        $au = self::authors($a); $d = self::date($a);
        $doi = self::normalizeDoi((string) ($a['doi'] ?? ''));
        $one = static fn(string $s): string => trim((string) preg_replace('/\s+/u', ' ', $s));
        $rows = ['TY  - JOUR'];
        foreach ($au as $p) $rows[] = 'AU  - ' . $one($p['family'] . ($p['given'] !== '' ? ', ' . $p['given'] : ''));
        $rows[] = 'TI  - ' . $one((string) $a['title']);
        $rows[] = 'T2  - ' . $one(self::container());
        $rows[] = 'PY  - ' . $d['y'];
        $rows[] = sprintf('DA  - %04d/%02d/%02d', $d['y'], $d['m'], $d['d']);
        $rows[] = 'UR  - ' . self::link($a);
        if ($doi !== '') $rows[] = 'DO  - ' . $doi;
        if (university_name() !== '') $rows[] = 'PB  - ' . $one(university_name());
        $rows[] = 'LA  - ' . (string) ($a['lang'] ?? 'en');
        foreach (array_column(Tags::forArticle((int) $a['id']), 'name') as $k) $rows[] = 'KW  - ' . $one((string) $k);
        if (trim((string) ($a['summary'] ?? '')) !== '') $rows[] = 'AB  - ' . $one((string) $a['summary']);
        $rows[] = 'ER  - ';
        return implode($eol, $rows) . $eol;
    }

    /**
     * All switched-on formats for the box under an article.
     * @return list<array{key:string,text:string,html:string,file:?string}> file = extension of a download, or null
     */
    public static function all(array $a): array
    {
        $out = [];
        foreach (self::formats() as $f) {
            if ($f === 'bibtex') { $t = self::bibtex($a); $out[] = ['key' => $f, 'text' => $t, 'html' => e($t), 'file' => 'bib']; continue; }
            if ($f === 'ris') { $t = self::ris($a); $out[] = ['key' => $f, 'text' => $t, 'html' => e($t), 'file' => 'ris']; continue; }
            $raw = $f === 'apa' ? self::apa($a) : ($f === 'mla' ? self::mla($a) : self::chicago($a));
            $out[] = ['key' => $f, 'text' => str_replace([self::IT_ON, self::IT_OFF], '', $raw),
                      'html' => str_replace([self::IT_ON, self::IT_OFF], ['<em>', '</em>'], e($raw)), 'file' => null];
        }
        return $out;
    }

    // ---- Google Scholar style tags ------------------------------------------------------------------

    /** <meta> tags (already escaped) for a public, published article; '' otherwise. */
    public static function metaTags(array $a): string
    {
        if (setting('cite_scholar_meta', '1') !== '1' || !self::citable($a) || ($a['privacy'] ?? 'public') !== 'public') return '';
        $d = self::date($a);
        $m = static fn(string $n, string $v): string => '  <meta name="' . $n . '" content="' . e($v) . '">' . "\n";
        $h = $m('citation_title', (string) $a['title']);
        foreach (self::authors($a) as $p) $h .= $m('citation_author', $p['family'] . ($p['given'] !== '' ? ', ' . $p['given'] : ''));
        $h .= $m('citation_publication_date', sprintf('%04d/%02d/%02d', $d['y'], $d['m'], $d['d']));
        $h .= $m('citation_journal_title', self::container());
        $h .= $m('citation_abstract_html_url', self::link($a));
        $h .= $m('citation_language', (string) ($a['lang'] ?? 'en'));
        $doi = self::normalizeDoi((string) ($a['doi'] ?? ''));
        if ($doi !== '') $h .= $m('citation_doi', $doi);
        return $h;
    }
}
