<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Auth, Settings};

/**
 * Google Ads (AdSense) slots, set up in Tech portal > Settings > Google Ads.
 * Nothing is loaded from Google until the publisher ID is valid and the switch is on; a slot is shown only where its slot ID is filled in.
 * The Google script is loaded by assets/js/ads.js (after the visitor agrees, when the consent banner is switched on).
 */
final class Gads
{
    public const PLACES = ['home', 'explore', 'article_mid', 'article_end', 'advertise'];
    private static bool $used = false;

    public static function client(): string
    {
        $c = trim((string) Settings::get('gads_client', ''));
        return preg_match('/^ca-pub-\d{10,20}$/', $c) === 1 ? $c : '';
    }

    public static function enabled(): bool
    {
        return Settings::get('gads_enabled', '0') === '1' && self::client() !== '';
    }

    /** Staff (and optionally everybody who is signed in) never see Google ads, so nobody clicks them by accident. */
    private static function allowed(): bool
    {
        $u = Auth::user();
        if ($u === null) return true;
        if (Settings::get('gads_hide_signed_in', '0') === '1') return false;
        return !(Settings::get('gads_hide_staff', '1') === '1' && in_array($u['role'], ['moderator', 'tech_admin'], true));
    }

    public static function slot(string $place): string
    {
        if (!in_array($place, self::PLACES, true)) return '';
        $s = trim((string) Settings::get('gads_slot_' . $place, ''));
        return preg_match('/^\d{6,20}$/', $s) === 1 ? $s : '';
    }

    /** The ad unit for one place, or '' when Google ads are off, not allowed for this visitor, or the place has no slot ID. */
    public static function html(string $place): string
    {
        if (!self::enabled() || !self::allowed() || ($slot = self::slot($place)) === '') return '';
        self::$used = true;
        $label = e(t('gads.label'));
        return '<aside class="gad gad-' . e($place) . '" hidden aria-label="' . $label . '"><span class="gad-label">' . $label . '</span>'
            . '<ins class="adsbygoogle" style="display:block" data-ad-client="' . e(self::client()) . '" data-ad-slot="' . e($slot) . '"'
            . ' data-ad-format="auto" data-full-width-responsive="true"' . (Settings::get('gads_test', '0') === '1' ? ' data-adtest="on"' : '') . '></ins></aside>';
    }

    /** Put the "inside the article" unit after the Nth paragraph of a long article (never inside a quote, list, table or picture). */
    public static function inject(string $html): string
    {
        if (!self::enabled() || !self::allowed() || self::slot('article_mid') === '') return $html;
        $total = substr_count($html, '</p>');
        $min = max(2, (int) Settings::get('gads_min_paras', '8'));
        $after = max(1, (int) Settings::get('gads_mid_after', '4'));
        if ($total < $min || $total <= $after) return $html;
        $pos = -1;
        for ($i = 1; $i < $total; $i++) {
            $pos = strpos($html, '</p>', $pos + 1);
            if ($pos === false) return $html;
            if ($i < $after) continue;
            $head = substr($html, 0, $pos);
            $open = true;
            foreach (['blockquote', 'ul', 'ol', 'table', 'figure', 'pre', 'details'] as $tag) {
                if (substr_count($head, '<' . $tag) !== substr_count($head, '</' . $tag . '>')) { $open = false; break; }
            }
            if ($open) return substr($html, 0, $pos + 4) . self::html('article_mid') . substr($html, $pos + 4);
        }
        return $html;
    }

    /** Hidden settings holder and the script tag, added at the end of a page that uses Google ads (or has Auto ads switched on). */
    public static function boot(): string
    {
        if (!self::enabled() || !self::allowed()) return '';
        $auto = Settings::get('gads_auto', '0') === '1';
        if (!self::$used && !$auto) return '';
        return '<div id="gads-boot" hidden data-client="' . e(self::client()) . '" data-npa="' . (Settings::get('gads_npa', '0') === '1' ? '1' : '0') . '"'
            . ' data-consent="' . (Settings::get('gads_consent', '0') === '1' ? '1' : '0') . '"'
            . ' data-t-msg="' . e(t('gads.consent_msg')) . '" data-t-yes="' . e(t('gads.consent_yes')) . '" data-t-no="' . e(t('gads.consent_no')) . '"></div>'
            . '<script src="' . asset('js/ads.js') . '" defer></script>';
    }

    /** Content-Security-Policy header value; Google hosts are allowed only while Google ads are on. */
    public static function csp(): string
    {
        $google = ['https://*.googlesyndication.com', 'https://*.google.com', 'https://*.doubleclick.net', 'https://*.googleadservices.com',
                   'https://*.gstatic.com', 'https://*.adtrafficquality.google', 'https://*.googletagservices.com'];
        $on = false;
        try { $on = self::enabled(); } catch (\Throwable) { $on = false; }
        $g = $on ? ' ' . implode(' ', $google) : '';
        return "default-src 'self'; img-src 'self' data: blob: https:; style-src 'self'; style-src-attr 'unsafe-inline'; script-src 'self'" . $g
            . "; font-src 'self'" . ($on ? "; frame-src $g; connect-src 'self' " . trim($g) : '')
            . "; frame-ancestors 'self'; base-uri 'self'; form-action 'self'";
    }

    /** /ads.txt: the line Google asks for, built from the publisher ID. */
    public static function adsTxt(): void
    {
        if (!self::enabled() || Settings::get('gads_ads_txt', '1') !== '1') abort(404);
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        echo 'google.com, pub-' . substr(self::client(), 7) . ", DIRECT, f08c47fec0942fa0\n";
    }
}
