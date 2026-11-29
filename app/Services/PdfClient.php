<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Env;

/** Talks to the separate PDF maker container (see /pdf): HTML in, PDF out. */
final class PdfClient
{
    public static function enabled(): bool { return setting('pdf_enabled', '1') === '1'; }

    private static function base(): string { return rtrim((string) Env::get('PDF_URL', 'http://pdf:8080'), '/'); }

    private static function token(): string { return (string) (Env::get('PDF_TOKEN') ?? Env::get('APP_KEY', '')); }

    /** @return array{ok:bool, msg:string} */
    public static function health(): array
    {
        $ch = curl_init(self::base() . '/health');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5, CURLOPT_CONNECTTIMEOUT => 3]);
        $out = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($code === 200 && trim((string) $out) === 'ok') return ['ok' => true, 'msg' => 'ok'];
        return ['ok' => false, 'msg' => $err !== '' ? $err : 'HTTP ' . $code];
    }

    /** Make a PDF from a complete, self-contained HTML document. Null when the PDF maker could not do it ($error says why). */
    public static function render(string $html, string $title = '', ?string &$error = null): ?string
    {
        $error = null;
        $ch = curl_init(self::base() . '/render?title=' . rawurlencode(mb_substr($title, 0, 150)));
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $html, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 180, CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER => ['X-Token: ' . self::token(), 'Content-Type: text/html; charset=utf-8'],
        ]);
        $out = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($code === 200 && is_string($out) && str_starts_with($out, '%PDF')) return $out;
        $error = $err !== '' ? $err : ('HTTP ' . $code . (is_string($out) ? ' ' . mb_substr($out, 0, 160) : ''));
        return null;
    }

    /** Send a finished PDF to the browser as a download (or to open inline). */
    public static function send(string $pdf, string $filename, bool $inline = false): never
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '-', $filename) ?: 'document.pdf';
        header('Content-Type: application/pdf');
        header('Content-Length: ' . strlen($pdf));
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $safe . '"');
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: private, no-store');
        echo $pdf;
        exit;
    }
}
