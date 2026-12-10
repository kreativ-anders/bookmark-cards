<?php

use Kirby\Filesystem\Dir;
use Kirby\Filesystem\F;

/*
| Mail guard: limits per IP and address, site budget, bot checks (site/plugins/mail-guard)
*/

describe('limits', function () {

    it('allows the first request', function () {
        expect(MailGuard::check('reset', 'jane@kreativ-anders.de'))->toBe('ok');
    });

    it('allows one mail per address and hour', function () {
        $this->kirby = $this->kirby->clone(['options' => ['kreativ-anders.mail-guard.perIp' => 100]]);
        MailGuard::check('reset', 'jane@kreativ-anders.de');

        expect(MailGuard::check('reset', 'jane@kreativ-anders.de'))->toBe('address')
            ->and(MailGuard::check('reset', 'JANE@kreativ-anders.de'))->toBe('address')
            ->and(MailGuard::check('verify', 'jane@kreativ-anders.de'))->toBe('ok'); // kinds are separate
    });

    it('limits requests per ip', function () {
        MailGuard::check('reset', 'a@kreativ-anders.de');
        MailGuard::check('reset', 'b@kreativ-anders.de');
        MailGuard::check('verify', 'c@kreativ-anders.de');

        expect(MailGuard::check('reset', 'd@kreativ-anders.de'))->toBe('ip');
    });

    it('pauses when the hourly budget is used up', function () {
        for ($i = 0; $i < 25; $i++) {
            MailGuard::record();
        }

        expect(MailGuard::budgetLeft())->toBeTrue()
            ->and(MailGuard::budgetLeft('verify'))->toBeFalse(); // verification gets half of the budget

        for ($i = 0; $i < 25; $i++) {
            MailGuard::record();
        }

        expect(MailGuard::budgetLeft())->toBeFalse()
            ->and(MailGuard::check('reset', 'jane@kreativ-anders.de'))->toBe('paused');
    });

    it('honours the day and month budget', function () {
        $this->kirby = $this->kirby->clone(['options' => ['kreativ-anders.mail-guard.perDay' => 2]]);
        MailGuard::record();
        MailGuard::record();
        expect(MailGuard::budgetLeft())->toBeFalse();

        $this->kirby = $this->kirby->clone(['options' => ['kreativ-anders.mail-guard.perDay' => 200, 'kreativ-anders.mail-guard.perMonth' => 2]]);
        expect(MailGuard::budgetLeft())->toBeFalse()
            ->and(MailGuard::sentThisMonth())->toBe(2)
            ->and(MailGuard::limit('month'))->toBe(2);
    });

    it('stores no plain addresses', function () {
        MailGuard::check('reset', 'jane@kreativ-anders.de');

        $files = Dir::index($this->tmp . '/cache', true);
        $plain = array_filter($files, fn ($file) => is_file($this->tmp . '/cache/' . $file) && str_contains(F::read($this->tmp . '/cache/' . $file), 'jane'));

        expect($files)->not->toBeEmpty()
            ->and($plain)->toBeEmpty();
    });
});

describe('bots', function () {

    it('flags a filled honeypot', function () {
        // clone before the session is opened: two apps on one session file block each other
        $this->kirby = $this->kirby->clone(['request' => ['body' => ['bc_hp' => 'x']]]);
        $this->kirby->session()->set('mail-guard.form', time() - 5);

        expect(MailGuard::isBot())->toBeTrue();
    });

    it('flags forms without stamp or sent too fast', function () {
        expect(MailGuard::isBot())->toBeTrue();

        MailGuard::stampForm();
        expect(MailGuard::isBot())->toBeTrue();

        $this->kirby->session()->set('mail-guard.form', time() - 5);
        expect(MailGuard::isBot())->toBeFalse();
    });
});

it('knows reserved domains', function (string $email, bool $reserved) {
    expect(MailGuard::isReserved($email))->toBe($reserved);
})->with([
    ['a@example.com', true],
    ['a@sub.example.org', true],
    ['a@example.net', true],
    ['a@x.test', true],
    ['a@x.invalid', true],
    ['a@localhost', true],
    ['a@x.localhost', true],
    ['a@x.example', true],
    ['a@kreativ-anders.de', false],
    ['a@example.co', false],
    ['a@myexample.com', false],
]);

describe('every mail', function () {

    $mail = fn (string $to) => kirby()->email([
        'from'    => 'noreply@bookmark.cards',
        'to'      => $to,
        'subject' => 'Test',
        'body'    => 'Hello',
    ]);

    it('sends and counts a normal mail', function () use ($mail) {
        $mail('jane@kreativ-anders.de');

        expect(Kirby\Email\Email::$emails)->toHaveCount(1)
            ->and(MailGuard::sentThisMonth())->toBe(1);
    });

    it('never sends to reserved domains', function () use ($mail) {
        $mail('jane@example.com');

        expect(Kirby\Email\Email::$emails)->toBeEmpty()
            ->and(MailGuard::sentThisMonth())->toBe(0);
    });

    it('stops sending when the budget is used up', function () use ($mail) {
        $this->kirby = $this->kirby->clone(['options' => ['kreativ-anders.mail-guard.perHour' => 1]]);
        $mail('jane@kreativ-anders.de');
        $mail('john@kreativ-anders.de');

        expect(Kirby\Email\Email::$emails)->toHaveCount(1)
            ->and(MailGuard::pausedSince())->not->toBeNull();
    });
});
