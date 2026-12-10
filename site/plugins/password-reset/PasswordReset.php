<?php

/**
 * Password reset by a 6-digit code by email, on top of Kirby's password-reset challenge:
 * Kirby hides whether an account exists, stores the code hashed, binds it to this browser session,
 * expires it (auth.challenge.timeout, 10 min) and counts wrong codes against auth.trials.
 * The mail guard limits the requests and the mail budget on top.
 */
class PasswordReset
{
    public const MIN_LENGTH = 8;

    /**
     * Requests a code. The answer never depends on whether the address has an account.
     *
     * @return 'ok'|'ip'|'address'|'paused'
     */
    public static function request(string $email): string
    {
        $email  = trim($email);
        $status = MailGuard::check('reset', $email);

        if ($status === 'ok') {
            try {
                kirby()->auth()->createChallenge($email, false, 'password-reset');
            } catch (Throwable $e) {
                // rate limit (auth.trials) or a failing transport: the visitor sees the usual answer
                error_log('password-reset: ' . $e->getMessage());
            }
        }

        return $status;
    }

    /** A code was requested in this browser and has not expired */
    public static function pending(): bool
    {
        $session = kirby()->session();
        $timeout = $session->get('kirby.challenge.timeout');

        return $session->get('kirby.challenge.mode') === 'password-reset'
            && is_string($session->get('kirby.challenge.email'))
            && is_int($timeout) && $timeout >= time();
    }

    /** When this browser may ask for a new code, null if it may now */
    public static function nextCodeAt(): ?int
    {
        $email = kirby()->session()->get('kirby.challenge.email');

        return is_string($email) ? MailGuard::nextAllowed('reset', $email) : null;
    }

    /** Forgets the requested code to ask for a new one; a code that still works is kept while no new one may be sent */
    public static function restart(): void
    {
        if (static::pending() === false || static::nextCodeAt() === null) {
            static::clear();
        }
    }

    protected static function clear(): void
    {
        kirby()->auth()->challenges()->clear(kirby()->session());
    }

    /**
     * Sets the new password with the code from the mail and logs the user in.
     *
     * @return 'ok'|'password'|'code'|'expired'
     */
    public static function complete(string $code, string $password): string
    {
        // before the code, so a short password doesn't use up an attempt
        if (mb_strlen($password) < static::MIN_LENGTH) {
            return 'password';
        }

        // Kirby answers wrong and expired codes alike
        if (static::pending() === false) {
            static::clear();
            return 'expired';
        }

        $kirby = kirby();

        try {
            $user = $kirby->auth()->verifyChallenge(trim($code));
        } catch (Throwable $e) {
            return 'code';
        }

        if ($user === null) {
            return 'code';
        }

        $user->changePassword($password);

        // the password is known again: no further reset without a new code
        $kirby->session()->remove('kirby.resetPassword');

        EmailVerification::markVerified($user);

        return 'ok';
    }
}
