<?php

/**
 * /reset: password reset by email code (site/plugins/password-reset)
 * Step 1 asks for the address, step 2 for the code and the new password.
 */
return function ($kirby) {

  if ($kirby->user()) {
    go('/');
  }

  $alert   = null;
  $success = null;
  $paused  = false;
  $sent    = 'If an account exists for this address, we sent you a code. It is valid for 10 minutes.';

  // one code per address and hour (mail guard): say honestly when the next one is possible
  $wait = function (?int $at): string {
    return $at === null
      ? 'Please request a new one.'
      : 'You can request a new code in about ' . max(1, (int)ceil(($at - time()) / 60)) . ' minutes.';
  };

  if (get('restart')) {
    PasswordReset::restart();
    go('reset');
  }

  if ($kirby->request()->is('POST')) {

    if (csrf(get('csrf')) !== true) {

      $alert['error'] = 'Invalid CSRF token!';

    } elseif (get('request')) {

      $email = is_string(get('email')) ? trim(get('email')) : '';

      if (V::email($email) === false) {

        $alert['error'] = 'Please enter a valid email address';

      } else {

        // bots get the usual answer and no mail
        $status = MailGuard::isBot() ? 'ok' : PasswordReset::request($email);

        match ($status) {
          'ok'      => $success = $sent,
          // the earlier code only works in the browser that asked for it
          'address' => PasswordReset::pending()
            ? $success = $sent . ' If you didn\'t get it, check your spam folder.'
            : $alert['error'] = 'A code for this address was already requested. Please use the browser where you asked for it. ' . $wait(MailGuard::nextAllowed('reset', $email)),
          'ip'      => $alert['error'] = 'Too many requests. Please try again in an hour.',
          'paused'  => $paused = true,
        };
      }

    } elseif (get('complete')) {

      // before complete(): an expired code is forgotten together with its address
      $nextCode = PasswordReset::nextCodeAt();

      $status = PasswordReset::complete(
        is_string(get('code')) ? get('code') : '',
        is_string(get('password')) ? get('password') : ''
      );

      if ($status === 'ok') {
        // the account page shows the message (POST/redirect/GET like its own forms)
        $kirby->session()->set('user.success', 'Your password has been changed.');
        go('user');
      }

      $alert['error'] = match ($status) {
        'password' => 'Please enter an eight character password',
        'code'     => 'Invalid or expired code.',
        'expired'  => 'The code has expired. ' . $wait($nextCode),
      };
    }
  }

  // time trap of the email form
  MailGuard::stampForm();

  return [
    'alert'   => $alert,
    'success' => $success,
    'paused'  => $paused,
    'step'    => PasswordReset::pending() ? 'code' : 'email',
    'next'    => PasswordReset::pending() ? PasswordReset::nextCodeAt() : null,
    // the address typed in step 1: password managers save the new password for it, not for the code
    'email'   => PasswordReset::pending() ? (string)$kirby->session()->get('kirby.challenge.email') : '',
  ];
};
