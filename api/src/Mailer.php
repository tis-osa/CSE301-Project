<?php
declare(strict_types=1);

/**
 * T6: sends plain-text emails with PHP mail(). Set MAIL_FROM in api/.env to a mailbox on the
 * site's domain (e.g. noreply@jeffquant.site). Without it no email is sent, only in-app
 * notifications, which is what happens on a laptop with no mail server
 */
final class Mailer {
    private static string $from = '';
    private static string $siteUrl = '';

    public static function init(array $cfg): void {
        self::$from = $cfg['mail_from'];
        self::$siteUrl = $cfg['site_url'];
    }

    public static function send(string $to, string $subject, string $text): void {
        if (self::$from === '') {
            return;
        }
        $headers = [
            'From' => 'JeffQuant <' . self::$from . '>',
            'Content-Type' => 'text/plain; charset=utf-8',
        ];
        $body = $text . "\n\nOpen JeffQuant: " . self::$siteUrl . "\n";
        $subject = mb_encode_mimeheader($subject, 'UTF-8'); // titles may hold non-English letters
        if (!mail($to, $subject, $body, $headers)) {
            error_log("Email to $to could not be sent"); // the in-app notification is still there
        }
    }
}
