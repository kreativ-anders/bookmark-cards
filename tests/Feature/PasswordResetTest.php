<?php

use Kirby\Email\Email;

/*
| Password reset by email code (site/plugins/password-reset), Kirby's password-reset challenge
| Test users need a real domain, mails to example.com are never sent (mail guard)
*/

/** the 6-digit code from the last mail, as written there ("123 456") */
function resetCode(): string
{
    preg_match('/(\d{3}) (\d{3})/', end(Email::$emails)->body()->text(), $match);

    return $match[0] ?? '';
}

/** checks the stored hash: user objects cached earlier in the request still carry the old password */
function storedPasswordIs(string $password): bool
{
    $user = kirby()->users()->find('jane@kreativ-anders.de');

    return password_verify($password, (string)file_get_contents($user->root() . '/.htpasswd'));
}

beforeEach(function () {
    registerUser('jane@kreativ-anders.de', 'OldPassword1');
});

it('sends a code and resets the password', function () {
    expect(PasswordReset::request('jane@kreativ-anders.de'))->toBe('ok')
        ->and(Email::$emails)->toHaveCount(1)
        ->and(Email::$emails[0]->to())->toHaveKey('jane@kreativ-anders.de');

    expect(PasswordReset::complete(resetCode(), 'NewPassword1'))->toBe('ok');

    $user = freshUser('jane@kreativ-anders.de');

    expect(storedPasswordIs('NewPassword1'))->toBeTrue()
        ->and(EmailVerification::isVerified($user))->toBeTrue() // the code proves the mailbox
        ->and($this->kirby->session()->get('kirby.resetPassword'))->toBeNull()
        ->and($this->kirby->user()?->email())->toBe('jane@kreativ-anders.de');
});

it('accepts the code without space and with whitespace', function () {
    PasswordReset::request('jane@kreativ-anders.de');

    expect(PasswordReset::complete(' ' . str_replace(' ', '', resetCode()) . ' ', 'NewPassword1'))->toBe('ok');
});

it('answers the same for unknown addresses', function () {
    expect(PasswordReset::request('nobody@kreativ-anders.de'))->toBe('ok')
        ->and(Email::$emails)->toBeEmpty()
        ->and(PasswordReset::pending())->toBeTrue();
});

it('sends only one code per hour and address', function () {
    PasswordReset::request('jane@kreativ-anders.de');

    expect(PasswordReset::request('jane@kreativ-anders.de'))->toBe('address')
        ->and(Email::$emails)->toHaveCount(1)
        ->and(PasswordReset::pending())->toBeTrue(); // the first code still works in this browser
});

it('rejects a wrong code', function () {
    PasswordReset::request('jane@kreativ-anders.de');

    expect(PasswordReset::complete('000 000', 'NewPassword1'))->toBe('code')
        ->and(storedPasswordIs('OldPassword1'))->toBeTrue()
        ->and($this->kirby->user())->toBeNull();
});

it('checks the password before the code', function () {
    PasswordReset::request('jane@kreativ-anders.de');
    $code = resetCode();

    expect(PasswordReset::complete($code, 'short'))->toBe('password')
        ->and(PasswordReset::complete($code, 'NewPassword1'))->toBe('ok');
});

it('stays pending until done', function () {
    expect(PasswordReset::pending())->toBeFalse();

    PasswordReset::request('jane@kreativ-anders.de');
    expect(PasswordReset::pending())->toBeTrue();

    PasswordReset::complete(resetCode(), 'NewPassword1');
    expect(PasswordReset::pending())->toBeFalse();
});

it('expires the code', function () {
    $this->kirby = $this->kirby->clone(['options' => ['auth.challenge.timeout' => 1]]);
    PasswordReset::request('jane@kreativ-anders.de');
    $code = resetCode();

    sleep(2);

    expect(PasswordReset::complete($code, 'NewPassword1'))->toBe('expired')
        ->and(storedPasswordIs('OldPassword1'))->toBeTrue();
});

it('answers expired without a pending reset', function () {
    expect(PasswordReset::complete('123 456', 'NewPassword1'))->toBe('expired');
});

it('keeps a valid code while no new one may be sent', function () {
    PasswordReset::request('jane@kreativ-anders.de');
    $code = resetCode();

    expect(PasswordReset::nextCodeAt())->toBeGreaterThan(time());

    PasswordReset::restart();

    expect(PasswordReset::pending())->toBeTrue()
        ->and(PasswordReset::complete($code, 'NewPassword1'))->toBe('ok');
});

it('starts over once a new code may be sent', function () {
    $this->kirby = $this->kirby->clone(['options' => ['kreativ-anders.mail-guard.perAddress' => 0]]);
    PasswordReset::request('jane@kreativ-anders.de');

    expect(PasswordReset::nextCodeAt())->toBeNull();

    PasswordReset::restart();

    expect(PasswordReset::pending())->toBeFalse();
});
