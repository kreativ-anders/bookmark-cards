<?php

use Kirby\Cms\User;
use Kirby\Toolkit\Str;

/**
 * Confirms that an account's email address reaches its owner. Information only: unverified accounts
 * keep every feature. Existing accounts start as not verified (empty field), no migration needed.
 *
 * User fields: emailVerified (toggle), emailVerifyToken (sha256 of the link token), emailVerifyExpires (timestamp)
 */
class EmailVerification
{
    public const TOKEN_LENGTH = 48;
    public const LIFETIME     = 86400;

    public static function isVerified(User $user): bool
    {
        return $user->emailVerified()->toBool();
    }

    /**
     * Sends a new verification link, the previous one stops working.
     *
     * @return 'ok'|'verified'|'ip'|'address'|'paused'
     */
    public static function send(User $user): string
    {
        if (static::isVerified($user)) {
            return 'verified';
        }

        $status = MailGuard::check('verify', (string)$user->email());

        if ($status !== 'ok') {
            return $status;
        }

        $kirby = kirby();
        $token = Str::random(static::TOKEN_LENGTH, 'alphaNum');

        $user = $kirby->impersonate('kirby', fn () => $user->update([
            'emailVerifyToken'   => hash('sha256', $token),
            'emailVerifyExpires' => time() + static::LIFETIME,
        ]));

        $link = url('verify', ['query' => ['user' => $user->id(), 'token' => $token]]);

        try {
            $kirby->email([
                'from'     => option('auth.challenge.email.from'),
                'fromName' => option('auth.challenge.email.fromName', 'Bookmark.cards'),
                'to'       => $user,
                'subject'  => 'Confirm your email for Bookmark.cards',
                'body'     => implode("\n", [
                    'Hello,',
                    '',
                    'please confirm your email address for Bookmark.cards with this link:',
                    '',
                    $link,
                    '',
                    'The link is valid for 24 hours. If you did not create an account, you can ignore this mail.',
                ]),
            ]);
        } catch (Throwable $e) {
            // the token is stored, the user can ask for a new link later
            error_log('email-verification: could not send the link to user ' . $user->id() . ': ' . $e->getMessage());
        }

        return 'ok';
    }

    /** Checks a link; a second click on a valid link stays harmless */
    public static function verify(string $userId, string $token): bool
    {
        // by id only: find() also takes an email address, which would tell anyone whether it has an account
        $user = kirby()->users()->get($userId);

        if ($user === null) {
            return false;
        }

        $hash = $user->emailVerifyToken()->value();

        if (empty($hash)) {
            return static::isVerified($user);
        }

        if (!hash_equals($hash, hash('sha256', $token)) || $user->emailVerifyExpires()->toInt() < time()) {
            return false;
        }

        static::markVerified($user);

        return true;
    }

    /** Sets or clears the status; any pending link stops working */
    public static function markVerified(User $user, bool $verified = true): void
    {
        kirby()->impersonate('kirby', fn () => $user->update([
            'emailVerified'      => $verified,
            'emailVerifyToken'   => null,
            'emailVerifyExpires' => null,
        ]));
    }
}
