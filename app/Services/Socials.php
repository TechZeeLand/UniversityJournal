<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Settings;

/**
 * The university's social links (footer "Socials" column, Tech > Header and footer / Contact and social).
 * Web-address networks are stored as full links; WhatsApp and Signal are stored as phone numbers and turned into links here.
 */
final class Socials
{
    /** setting key => [label, icon]. Order = order shown. */
    public const NETWORKS = [
        'facebook' => ['Facebook', 'facebook'], 'instagram' => ['Instagram', 'instagram'], 'x' => ['X', 'x'],
        'youtube' => ['YouTube', 'youtube'], 'linkedin' => ['LinkedIn', 'linkedin'], 'github' => ['GitHub', 'github'],
        'telegram' => ['Telegram', 'send'], 'whatsapp' => ['WhatsApp', 'whatsapp'], 'signal' => ['Signal', 'signal'],
    ];
    public const PHONE_NETWORKS = ['whatsapp', 'signal'];

    /** Digits only, with a leading + kept as international form: "+880 1712-345678" => "8801712345678". */
    public static function digits(string $v): string
    {
        return preg_replace('/\D+/', '', $v) ?? '';
    }

    /** A phone number is acceptable when it has 7 to 15 digits (E.164 length) and only phone characters. */
    public static function validPhone(string $v): bool
    {
        if ($v === '') return true;
        if (preg_match('/^\+?[0-9 ()\-.]{6,24}$/', $v) !== 1) return false;
        $n = strlen(self::digits($v));
        return $n >= 7 && $n <= 15;
    }

    public static function whatsappUrl(string $phone): string
    {
        $d = self::digits($phone);
        return $d === '' ? '' : 'https://wa.me/' . $d;
    }

    public static function signalUrl(string $phone): string
    {
        $d = self::digits($phone);
        return $d === '' ? '' : 'https://signal.me/#p/+' . $d;
    }

    /** @return list<array{key:string,label:string,icon:string,url:string}> only networks that are filled in */
    public static function site(): array
    {
        $out = [];
        foreach (self::NETWORKS as $key => [$label, $icon]) {
            $v = trim((string) Settings::get('social_' . $key, ''));
            if ($v === '') continue;
            if ($key === 'whatsapp') $url = self::whatsappUrl($v);
            elseif ($key === 'signal') $url = self::signalUrl($v);
            else $url = preg_match('#^https?://#i', $v) === 1 ? $v : '';
            if ($url === '') continue;
            $out[] = ['key' => $key, 'label' => $label, 'icon' => $icon, 'url' => $url];
        }
        return $out;
    }
}
