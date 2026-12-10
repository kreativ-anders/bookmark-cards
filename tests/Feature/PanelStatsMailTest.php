<?php

/*
| Users › Statistics: verified users and the mail budget (site/plugins/panel-stats)
*/

it('counts verified users', function () {
    registerUser('jane@kreativ-anders.de');
    EmailVerification::markVerified(registerUser('john@kreativ-anders.de'));

    expect(site()->verifiedUsers())->toBe(1)
        ->and(site()->verifiedUsersInfo())->toBe('50% of all users');
});

it('shows the mails of this month', function () {
    MailGuard::record();
    MailGuard::record();

    expect(site()->mailsThisMonth())->toBe('2 / 900')
        ->and(site()->mailsInfo())->toBe('sent this month')
        ->and(site()->mailsTheme())->toBe('positive');
});

it('warns above 80 percent of the monthly budget', function () {
    $this->kirby = $this->kirby->clone(['options' => ['kreativ-anders.mail-guard.perMonth' => 10]]);
    for ($i = 0; $i < 9; $i++) {
        MailGuard::record();
    }

    expect(site()->mailsTheme())->toBe('notice');
});

it('shows when mail is paused', function () {
    $this->kirby = $this->kirby->clone(['options' => ['kreativ-anders.mail-guard.perHour' => 1]]);
    MailGuard::record();
    MailGuard::markPaused();

    expect(site()->mailsTheme())->toBe('negative')
        ->and(site()->mailsInfo())->toStartWith('Paused since ' . date('d.m.'));
});

it('has both tiles on the statistics view', function () {
    createAdmin();
    kirby()->impersonate('admin@example.com');

    $view    = panelStatsView('users');
    $reports = array_column($view['props']['tab']['columns']['users']['fields']['users']['reports'], null, 'label');

    expect($reports['Verified Users']['value'] ?? null)->toBe('0')
        ->and($reports['Emails']['value'] ?? null)->toBe('0 / 900')
        ->and($reports['Emails']['theme'] ?? null)->toBe('positive');
});
