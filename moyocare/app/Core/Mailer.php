<?php
declare(strict_types=1);

namespace MoyoCare\Core;

/**
 * Development mailer. With MAIL_DRIVER=log every email/SMS is appended to storage/logs/mail.log
 * so password-reset links can be opened without an SMTP server. Replace send() with an SMTP or
 * SMS gateway implementation before real patients use the system.
 * Never put clinical information in a message body.
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $body): void
    {
        $entry = sprintf("[%s UTC] TO: %s\nSUBJECT: %s\n%s\n%s\n", utc_now(), $to, $subject, $body, str_repeat('-', 60));
        @file_put_contents(ROOT . '/storage/logs/mail.log', $entry, FILE_APPEND | LOCK_EX);
    }
}
