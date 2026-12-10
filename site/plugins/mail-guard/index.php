<?php

/**
 * Protects the mail budget (SMTP2GO): per IP, per address and for the whole site.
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
]);
