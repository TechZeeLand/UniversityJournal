<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{I18n, Settings};

/**
 * Which profile details exist for which role, and who may see them.
 *  - mandatory-public fields (Tech portal > Profile rules) are shown on the public page whenever they are filled in;
 *  - every other field is hidden unless the person switches it on (the default for new people is also a Tech setting);
 *  - gender is never shown publicly.
 */
final class ProfileFields
{
    /** Every detail that can appear on a public page, in display order. */
    public const PUBLIC = ['uid', 'full_name', 'full_name_bn', 'department_id', 'academic_session', 'batch', 'designation',
                           'bio', 'interests', 'links', 'email', 'phone', 'whatsapp', 'signal_no', 'address', 'blood_group', 'father_name', 'mother_name'];
    /** Details a person can fill in, per role (name, department, bio, interests, links, email are in the form for everybody). */
    public const EXTRA = [
        'student'    => ['batch', 'phone', 'whatsapp', 'signal_no', 'address', 'blood_group', 'father_name', 'mother_name'],
        'teacher'    => ['phone', 'whatsapp', 'signal_no', 'address', 'blood_group', 'father_name', 'mother_name'],
        'moderator'  => ['batch', 'phone', 'whatsapp', 'signal_no', 'address', 'blood_group', 'father_name', 'mother_name'],
        'tech_admin' => ['phone', 'whatsapp', 'signal_no'],
    ];
    public const BLOOD = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    /** @return list<string> */
    private static function list(string $key, string $default): array
    {
        $a = json_decode((string) Settings::get($key, $default), true);
        return is_array($a) ? array_values(array_filter($a, 'is_string')) : [];
    }

    /** @return list<string> */
    public static function mandatory(): array { return self::list('profile_mandatory_public', '[]'); }

    public static function isMandatory(string $f): bool { return in_array($f, self::mandatory(), true); }

    /** @return list<string> fields the person may switch on or off */
    public static function choosable(string $role): array
    {
        $m = self::mandatory();
        $have = array_merge(['full_name', 'full_name_bn', 'department_id', 'bio', 'interests', 'links', 'email'], self::EXTRA[$role] ?? []);
        if ($role === 'student') $have[] = 'academic_session'; elseif ($role === 'teacher') $have[] = 'designation';
        return array_values(array_filter(self::PUBLIC, fn($f) => $f !== 'uid' && in_array($f, $have, true) && !in_array($f, $m, true)));
    }

    /** @return array<string,bool> the person's own choices; unset fields follow the site default */
    public static function choices(?string $json): array
    {
        $a = $json ? json_decode($json, true) : [];
        $def = self::list('profile_default_public', '[]');
        $out = [];
        foreach (self::PUBLIC as $f) {
            $out[$f] = is_array($a) && array_key_exists($f, $a) ? (bool) $a[$f] : in_array($f, $def, true);
        }
        return $out;
    }

    /** Is this field shown to visitors? (the caller still checks that it has a value) */
    public static function shown(string $f, array $row): bool
    {
        if ($f === 'uid' || self::isMandatory($f)) return true;
        return self::choices($row['privacy'] ?? null)[$f] ?? false;
    }

    /** Is the profile photo optional for this person? (women, when the switch is on) */
    public static function photoOptional(array $p): bool
    {
        return Settings::get('profile_female_photo_optional', '1') === '1' && ($p['gender'] ?? '') === 'female';
    }

    public static function bloodGroup(string $v): ?string
    {
        $v = strtoupper(trim(str_replace(' ', '', $v)));
        return in_array($v, self::BLOOD, true) ? $v : null;
    }

    /**
     * The details box on a public page: only filled-in fields that this person lets visitors see.
     * @return list<array{k:string,label:string,value:string,icon:string,href:?string}>
     */
    public static function details(array $row): array
    {
        $out = [];
        $add = function (string $k, string $value, string $icon, ?string $href = null) use (&$out, $row) {
            $value = trim($value);
            if ($value !== '' && self::shown($k, $row)) $out[] = ['k' => $k, 'label' => t('profile.f.' . $k), 'value' => $value, 'icon' => $icon, 'href' => $href];
        };
        $add('uid', (string) ($row['uid'] ?? ''), 'id-card');
        $add('department_id', Profile::departmentName(isset($row['department_id']) && $row['department_id'] !== null ? (int) $row['department_id'] : null), 'graduation-cap');
        $add('academic_session', (string) ($row['academic_session'] ?? ''), 'calendar');
        $add('batch', (string) ($row['batch'] ?? ''), 'users');
        $email = (string) ($row['email'] ?? '');
        $add('email', $email, 'mail', filter_var($email, FILTER_VALIDATE_EMAIL) ? 'mailto:' . $email : null);
        $phone = (string) ($row['phone'] ?? '');
        $add('phone', $phone, 'phone', preg_match('/^\+?[0-9][0-9 \-]{6,28}$/', $phone) === 1 ? 'tel:' . preg_replace('/[^0-9+]/', '', $phone) : null);
        $wa = (string) ($row['whatsapp'] ?? '');
        $add('whatsapp', $wa, 'whatsapp', Socials::whatsappUrl($wa) ?: null);
        $sg = (string) ($row['signal_no'] ?? '');
        $add('signal_no', $sg, 'signal', Socials::signalUrl($sg) ?: null);
        $add('address', (string) ($row['address'] ?? ''), 'map-pin');
        $add('blood_group', (string) ($row['blood_group'] ?? ''), 'droplet');
        $add('father_name', (string) ($row['father_name'] ?? ''), 'user');
        $add('mother_name', (string) ($row['mother_name'] ?? ''), 'user');
        return $out;
    }

    /** Icon for a social or personal link by its host. */
    public static function linkIcon(string $url): string
    {
        $h = strtolower((string) parse_url($url, PHP_URL_HOST));
        $h = preg_replace('/^(www|m|mobile)\./', '', $h) ?? $h;
        foreach (['facebook.com' => 'facebook', 'fb.com' => 'facebook', 'github.com' => 'github', 'instagram.com' => 'instagram', 'linkedin.com' => 'linkedin',
                  'x.com' => 'x', 'twitter.com' => 'x', 'youtube.com' => 'youtube', 'youtu.be' => 'youtube', 'tiktok.com' => 'tiktok',
                  'medium.com' => 'medium', 'behance.net' => 'behance', 'dribbble.com' => 'dribbble', 'wa.me' => 'whatsapp', 'stackoverflow.com' => 'stackoverflow',
                  'signal.me' => 'signal', 'rayaz.org' => 'rayaz'] as $d => $ic) {
            if ($h === $d || str_ends_with($h, '.' . $d)) return $ic;
        }
        return 'globe';
    }

    // ---- titled links ---------------------------------------------------------------------------

    public const MAX_LINKS = 5;

    /** @return list<array{t:string,u:string}> stored links; older profiles stored plain address strings (no title) */
    public static function links(?string $json): array
    {
        $a = $json ? json_decode($json, true) : [];
        $out = [];
        foreach (is_array($a) ? $a : [] as $x) {
            if (is_string($x)) $x = ['t' => '', 'u' => $x];
            if (is_array($x) && is_string($x['u'] ?? null) && $x['u'] !== '') $out[] = ['t' => is_string($x['t'] ?? null) ? $x['t'] : '', 'u' => $x['u']];
        }
        return array_slice($out, 0, self::MAX_LINKS);
    }

    /** What a link is called on the public page: its title, else the site's name (Facebook, GitHub ...), else the host. */
    public static function linkLabel(array $l): string
    {
        $t = trim((string) ($l['t'] ?? ''));
        if ($t !== '') return $t;
        $h = preg_replace('/^(www|m|mobile)\./', '', strtolower((string) parse_url((string) $l['u'], PHP_URL_HOST))) ?? '';
        foreach (['facebook' => 'Facebook', 'github' => 'GitHub', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'x' => 'X', 'youtube' => 'YouTube',
                  'tiktok' => 'TikTok', 'medium' => 'Medium', 'behance' => 'Behance', 'dribbble' => 'Dribbble', 'whatsapp' => 'WhatsApp', 'signal' => 'Signal', 'rayaz' => 'Rayaz'] as $ic => $name) {
            if (self::linkIcon((string) $l['u']) === $ic) return $name;
        }
        return $h !== '' ? $h : (string) $l['u'];
    }

    // ---- cover colour ---------------------------------------------------------------------------

    /** Colours offered on the profile form; the first (empty) one means "the site colour". */
    public const COVER_PRESETS = ['', '#0f766e', '#1d4ed8', '#7c3aed', '#be185d', '#dc2626', '#ea580c', '#ca8a04', '#15803d', '#334155'];

    public static function coverChoice(): bool { return Settings::get('profile_cover_choice', '1') === '1'; }

    public static function validColor(string $c): ?string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', $c) === 1 ? strtolower($c) : null;
    }

    /** A darker shade of a #rrggbb colour (for the second stop of the cover gradient). */
    public static function shade(string $hex, float $by = 0.35): string
    {
        $n = hexdec(substr($hex, 1));
        $c = [($n >> 16) & 255, ($n >> 8) & 255, $n & 255];
        foreach ($c as &$v) $v = (int) round($v * (1 - $by));
        return sprintf('#%02x%02x%02x', ...$c);
    }

    /** Inline style for the cover band of a public profile ('' = the site colours), or '' when people may not choose. */
    public static function coverStyle(?string $color): string
    {
        $c = self::coverChoice() ? self::validColor((string) $color) : null;
        return $c === null ? '' : '--pc:' . $c . ';--pc2:' . self::shade($c);
    }
}
