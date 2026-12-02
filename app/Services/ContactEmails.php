<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{DB, I18n};

/** Email addresses by purpose (general contact, advertising, support, press, your own). Edited in Tech > Site content > Emails. */
final class ContactEmails
{
    public const MAX_ROWS = 12;
    private static ?array $cache = null;

    /** @return list<array<string,mixed>> every row, in order */
    public static function all(): array
    {
        if (self::$cache === null) {
            try {
                self::$cache = DB::all('SELECT * FROM contact_emails ORDER BY sort_order, id');
            } catch (\Throwable $e) {
                self::$cache = [];      // table missing before the migration ran
            }
        }
        return self::$cache;
    }

    public static function label(array $r): string
    {
        $bn = trim((string) ($r['label_bn'] ?? ''));
        return (I18n::locale() === 'bn' && $bn !== '') ? $bn : (string) $r['label_en'];
    }

    /** The address for one purpose; the older single settings are the fallback for general and advertising. */
    public static function address(string $purpose): string
    {
        foreach (self::all() as $r) {
            if ($r['purpose'] === $purpose && trim((string) $r['email']) !== '') return trim((string) $r['email']);
        }
        if ($purpose === 'general') return trim((string) setting('contact_email', ''));
        if ($purpose === 'advertising') return trim((string) setting('ads_contact_email', ''));
        return '';
    }

    /** @return list<array{purpose:string,label:string,email:string}> shown on the Contact page */
    public static function publicList(): array
    {
        $out = [];
        foreach (self::all() as $r) {
            $e = trim((string) $r['email']);
            if ($e !== '' && (int) $r['show_public'] === 1) $out[] = ['purpose' => (string) $r['purpose'], 'label' => self::label($r), 'email' => $e];
        }
        return $out;
    }

    /** @return array<string,string> purpose => label, the choices of the Contact form (messages to them are mailed to that address) */
    public static function formChoices(): array
    {
        $out = [];
        foreach (self::all() as $r) {
            if ((int) $r['in_form'] === 1 && trim((string) $r['email']) !== '') $out[(string) $r['purpose']] = self::label($r);
        }
        return $out ?: ['general' => t('contact.purpose_general')];
    }
}
