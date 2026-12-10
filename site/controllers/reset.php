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
            : $alert['error'] = 'A code for this address was already requested in the last hour. Please use the browser where you asked for it, or try again in an hour.',
          'ip'      => $alert['error'] = 'Too many requests. Please try again in an hour.',
          'paused'  => $paused = true,
        };
      }

    } elseif (get('complete')) {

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
        'expired'  => 'The code has expired. Please request a new one.',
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
  ];
};
