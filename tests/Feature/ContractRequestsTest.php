<?php

/*
| Cancellation (§ 312k BGB) and withdrawal (§ 356a BGB) without login: mailto buttons, site/plugins/contract-requests
*/

/** Decoded parts of a mailto: link */
function mailtoParts(string $mailto): array
{
    [$address, $query] = explode('?', substr($mailto, strlen('mailto:')), 2);
    parse_str($query, $params);

    return ['to' => $address] + $params;
}

it('prepares a cancellation mail to the cancellation address', function () {
    $mail = mailtoParts(ContractRequests::mailto('cancel'));

    expect($mail['to'])->toBe('bookmark.cards.cancel@kreativ-anders.de')
        ->and($mail['subject'])->toBe('Cancellation of my Bookmark.cards subscription')
        ->and($mail['body'])->toContain("\r\nI cancel my Bookmark.cards subscription at the next possible date.\r\n")
        ->toContain('Name: ')
        ->not->toContain('reason');
});

it('prepares a withdrawal mail', function () {
    $mail = mailtoParts(ContractRequests::mailto('withdraw'));

    expect($mail['subject'])->toBe('Withdrawal from my Bookmark.cards contract')
        ->and($mail['body'])->toContain('I withdraw from my Bookmark.cards contract')
        ->toContain('Bought on: ');
});

it('encodes spaces as %20, not +', function () {
    expect(ContractRequests::mailto('cancel'))->toContain('subject=Cancellation%20of%20my')
        ->not->toContain('+');
});

it('fills in the email of a logged-in user', function () {
    registerUser('jane@example.com');
    $this->kirby->impersonate('jane@example.com');

    expect(mailtoParts(ContractRequests::mailto('cancel'))['body'])->toContain('Email of my account: jane@example.com');
});

it('shows "Confirm withdrawal" and the mail program hint on /withdraw', function () {
    $response = kirby()->render('withdraw');

    expect($response->code())->toBe(200)
        ->and($response->body())->toContain('Withdraw from contract here')
        ->toContain('>Confirm withdrawal</a>')
        ->toContain('needs a mail program');
});

it('never shows the address in plain text', function () {
    foreach (['cancel', 'withdraw'] as $page) {
        $html = kirby()->render($page)->body();

        expect($html)->not->toContain('bookmark.cards.cancel@')
            ->not->toContain('mailto:bookmark')
            ->toContain('bookmark.cards.cancel (at) kreativ-anders (dot) de')
            ->toContain('data-mailto="' . esc(ContractRequests::mask(ContractRequests::mailto($page)), 'attr') . '"');
    }
});

it('masks reversibly', function () {
    expect(strrev(base64_decode(ContractRequests::mask(ContractRequests::mailto('cancel')))))->toBe(ContractRequests::mailto('cancel'));
});

it('rejects unknown request types', function () {
    ContractRequests::mailto('delete');
})->throws(InvalidArgumentException::class);
