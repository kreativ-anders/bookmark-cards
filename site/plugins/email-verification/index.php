<?php

/**
 * Email verification by link: /verify?user=<id>&token=<token>, valid 24 h, information only.
 * Mails go through the mail guard (site/plugins/mail-guard).
 */

require_once __DIR__ . '/EmailVerification.php';

Kirby::plugin('kreativ-anders/email-verification', [
    'hooks' => [
        // a new address is not confirmed yet
        'user.changeEmail:after' => function ($newUser, $oldUser) {
            if ($newUser->email() !== $oldUser->email()) {
                EmailVerification::markVerified($newUser, false);
            }
        },
    ],
    'routes' => [
        [
            'pattern' => 'verify',
            'method'  => 'GET',
            'action'  => function () {
                $kirby    = kirby();
                $verified = EmailVerification::verify((string)get('user', ''), (string)get('token', ''));
                $message  = $verified
                    ? 'Your email address is verified.'
                    : 'This link is invalid or expired. You can request a new one on your account page.';

                if ($kirby->user()) {
                    $kirby->session()->set($verified ? 'user.success' : 'user.alert', $message);

                    return Kirby\Cms\Response::redirect(url('user'));
                }

                $kirby->session()->set('login.alert', [$verified ? 'success' : 'error' => $message]);

                return Kirby\Cms\Response::redirect(url('login'));
            },
        ],
    ],
]);
