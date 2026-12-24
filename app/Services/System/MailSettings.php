<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Models\SiteSetting;

/** The mailbox saved in Admin → Settings → E-mail is used in place of the one in .env. */
class MailSettings
{
    public static function apply(): void
    {
        $get = fn (string $key) => trim((string) SiteSetting::get($key, ''));
        if ($get('mail_host') === '' || $get('mail_username') === '' || $get('mail_password') === '') {
            return;
        }

        $port = (int) $get('mail_port') ?: 465;
        config([
            'mail.default'               => 'smtp',
            'mail.mailers.smtp.url'      => null,
            'mail.mailers.smtp.scheme'   => $port === 465 ? 'smtps' : 'smtp', // 587 switches to TLS by itself
            'mail.mailers.smtp.host'     => $get('mail_host'),
            'mail.mailers.smtp.port'     => $port,
            'mail.mailers.smtp.username' => $get('mail_username'),
            'mail.mailers.smtp.password' => $get('mail_password'),
            'mail.mailers.smtp.timeout'  => 10,
            // Mail servers refuse a sender that is not the mailbox itself.
            'mail.from.address'          => $get('mail_from_address') ?: $get('mail_username'),
            'mail.from.name'             => $get('mail_from_name') ?: 'Prime Booking',
        ]);
    }
}
