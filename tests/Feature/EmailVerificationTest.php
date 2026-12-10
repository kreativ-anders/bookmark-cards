<?php

use Kirby\Email\Email;

/*
| Email verification by link (site/plugins/email-verification), information only: it restricts nothing
| Test users need a real domain, mails to example.com are never sent (mail guard)
*/

/** user id and token from the link in the last mail */
function verificationLink(): array
{
    $body = end(Email::$emails)->body()->text();
    preg_match('!/verify\?user=([^&\s]+)&token=([A-Za-z0-9]+)!', $body, $match);

    return [$match[1] ?? '', $match[2] ?? ''];
}

it('treats existing accounts as not verified', function () {
    $user = registerUser('jane@kreativ-anders.de');

    expect(EmailVerification::isVerified($user))->toBeFalse();
});

it('sends a link and verifies with it', function () {
    $user = registerUser('jane@kreativ-anders.de');

    expect(EmailVerification::send($user))->toBe('ok')
        ->and(Email::$emails)->toHaveCount(1)
        ->and(Email::$emails[0]->to())->toHaveKey('jane@kreativ-anders.de');

    [$id, $token] = verificationLink();

    expect($id)->toBe($user->id())
        ->and(EmailVerification::verify($id, $token))->toBeTrue();

    $user = freshUser('jane@kreativ-anders.de');

    expect(EmailVerification::isVerified($user))->toBeTrue()
        ->and($user->emailVerifyToken()->isEmpty())->toBeTrue()
        ->and($user->emailVerifyExpires()->isEmpty())->toBeTrue();
});

it('stores only a hash of the token', function () {
    $user = registerUser('jane@kreativ-anders.de');
    EmailVerification::send($user);
    [, $token] = verificationLink();

    expect(freshUser('jane@kreativ-anders.de')->emailVerifyToken()->value())->toBe(hash('sha256', $token));
});

it('rejects wrong and expired tokens', function () {
    $user = registerUser('jane@kreativ-anders.de');
    EmailVerification::send($user);
    [$id, $token] = verificationLink();

    expect(EmailVerification::verify($id, 'wrong'))->toBeFalse()
        ->and(EmailVerification::verify('nobody', $token))->toBeFalse();

    $this->kirby->impersonate('kirby', fn () => freshUser('jane@kreativ-anders.de')->update(['emailVerifyExpires' => time() - 1]));

    expect(EmailVerification::verify($id, $token))->toBeFalse()
        ->and(EmailVerification::isVerified(freshUser('jane@kreativ-anders.de')))->toBeFalse();
});

it('accepts only the latest link', function () {
    $this->kirby = $this->kirby->clone(['options' => ['kreativ-anders.mail-guard.perAddress' => 0]]);
    $user = registerUser('jane@kreativ-anders.de');

    EmailVerification::send($user);
    [$id, $old] = verificationLink();
    EmailVerification::send(freshUser('jane@kreativ-anders.de'));
    [, $new] = verificationLink();

    expect(Email::$emails)->toHaveCount(2)
        ->and(EmailVerification::verify($id, $old))->toBeFalse()
        ->and(EmailVerification::verify($id, $new))->toBeTrue();
});

it('accepts the valid link twice', function () {
    $user = registerUser('jane@kreativ-anders.de');
    EmailVerification::send($user);
    [$id, $token] = verificationLink();

    expect(EmailVerification::verify($id, $token))->toBeTrue()
        ->and(EmailVerification::verify($id, $token))->toBeTrue();
});

it('keeps the token when only the toggle is saved', function () {
    $user = registerUser('jane@kreativ-anders.de');
    EmailVerification::send($user);

    $this->kirby->impersonate('kirby', fn () => freshUser('jane@kreativ-anders.de')->update(['emailVerified' => false]));

    expect(freshUser('jane@kreativ-anders.de')->emailVerifyToken()->isNotEmpty())->toBeTrue();
});

it('forgets the verification when the email changes', function () {
    $user = registerUser('jane@kreativ-anders.de');
    EmailVerification::markVerified($user);

    $this->kirby->impersonate('kirby', fn () => freshUser('jane@kreativ-anders.de')->changeEmail('new@kreativ-anders.de'));

    expect(EmailVerification::isVerified(freshUser('new@kreativ-anders.de')))->toBeFalse();
});

it('sends nothing to verified users', function () {
    $user = registerUser('jane@kreativ-anders.de');
    EmailVerification::markVerified($user);

    expect(EmailVerification::send(freshUser('jane@kreativ-anders.de')))->toBe('verified')
        ->and(Email::$emails)->toBeEmpty();
});

it('passes on the mail guard result', function () {
    $user = registerUser('jane@kreativ-anders.de');
    EmailVerification::send($user);

    expect(EmailVerification::send(freshUser('jane@kreativ-anders.de')))->toBe('address')
        ->and(Email::$emails)->toHaveCount(1);
});

it('verifies through the link route', function () {
    $user = registerUser('jane@kreativ-anders.de');
    EmailVerification::send($user);
    [$id, $token] = verificationLink();

    $this->kirby = $this->kirby->clone(['request' => ['query' => ['user' => $id, 'token' => $token]]]);
    $response    = $this->kirby->call('verify');

    expect($response->code())->toBe(302)
        ->and($response->header('Location'))->toEndWith('/login')
        ->and(EmailVerification::isVerified(freshUser('jane@kreativ-anders.de')))->toBeTrue()
        ->and($this->kirby->session()->get('login.alert'))->toBe(['success' => 'Your email address is verified.']);
});

it('explains an invalid link', function () {
    $this->kirby = $this->kirby->clone(['request' => ['query' => ['user' => 'nobody', 'token' => 'x']]]);
    $this->kirby->call('verify');

    expect($this->kirby->session()->get('login.alert')['error'] ?? '')->toContain('invalid or expired');
});

it('has the toggle in the Panel', function () {
    $user = registerUser('jane@kreativ-anders.de');

    expect($user->blueprint()->field('emailVerified')['type'] ?? null)->toBe('toggle')
        ->and($user->blueprint()->field('emailVerifyToken')['type'] ?? null)->toBe('hidden');
});

it('looks users up by id only, never by email', function () {
    $user = registerUser('jane@kreativ-anders.de');
    EmailVerification::markVerified($user);

    expect(EmailVerification::verify('jane@kreativ-anders.de', 'x'))->toBeFalse()
        ->and(EmailVerification::verify($user->id(), 'x'))->toBeTrue(); // the real link keeps working
});
