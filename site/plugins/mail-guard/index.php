<?php

/**
 * Protects the mail budget (Brevo free plan): per IP, per address and for the whole site.
 *
 * Options (config.<host>.php), defaults below:
 * - kreativ-anders.mail-guard.perIp        mail requests per IP and hour (reset + verify)
 * - kreativ-anders.mail-guard.perAddress   seconds between two mails of one kind to one address
 * - kreativ-anders.mail-guard.perHour      mails of the whole site per hour
 * - kreativ-anders.mail-guard.perDay       … per day
 * - kreativ-anders.mail-guard.perMonth     … per month
 * - kreativ-anders.mail-guard.verifyShare  part of the hourly/daily budget verification mails may use
 * - kreativ-anders.mail-guard.minSeconds   a form sent faster than this after rendering is a bot
 */

require_once __DIR__ . '/MailGuard.php';

Kirby::plugin('kreativ-anders/mail-guard', [
    'options' => [
        'cache'       => true,
        'perIp'       => 3,
        'perAddress'  => 3600,
        'perHour'     => 50,
        'perDay'      => 200,
        'perMonth'    => 900,
        'verifyShare' => 0.5,
        'minSeconds'  => 2,
    ],
    'components' => [
        // every mail of the site passes here: reserved domains and the site budget can't be bypassed
        'email' => function (Kirby\Cms\App $kirby, array $props = [], bool $debug = false): Kirby\Email\Email {

            foreach (['to', 'cc', 'bcc'] as $field) {
                foreach ((array)($props[$field] ?? []) as $key => $value) {
                    // Kirby passes ['address', …] or ['address' => 'name', …]
                    if (MailGuard::isReserved(is_string($key) ? $key : (string)$value)) {
                        return MailGuard::unsent($props);
                    }
                }
            }

            if (MailGuard::budgetLeft() === false) {
                if (MailGuard::markPaused()) {
                    error_log('mail-guard: mail budget exhausted, mails are not sent until the next window');
                }

                return MailGuard::unsent($props);
            }

            MailGuard::record();

            $beforeSend          = $props['beforeSend'] ?? null;
            $domain              = Kirby\Toolkit\Str::after((string)($props['from'] ?? ''), '@');
            $props['beforeSend'] = function ($mailer) use ($beforeSend, $domain) {
                // a hanging SMTP server must not hold the request for PHPMailer's default 300 s
                $mailer->Timeout = 10;

                // Message-ID and HELO name the sender domain, not the machine (e.g. bookmark-cards.localhost),
                // which spam filters rate badly
                if ($domain !== '') {
                    $mailer->Hostname = $domain;
                }

                return $beforeSend instanceof Closure ? ($beforeSend->call($this, $mailer) ?? $mailer) : $mailer;
            };

            return new Kirby\Email\PHPMailer($props, $debug);
        },
    ],
]);
