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
        ->and($mail['subject'])->toBe('Cancel my Bookmark.cards subscription')
        ->and($mail['body'])->toContain("\r\nI cancel my Bookmark.cards subscription at the next possible date.\r\n")
        ->toContain('Name: ')
        ->not->toContain('reason');
});

it('prepares a withdrawal mail', function () {
    $mail = mailtoParts(ContractRequests::mailto('withdraw'));

    expect($mail['subject'])->toBe('Withdraw from my Bookmark.cards contract')
        ->and($mail['body'])->toContain('I withdraw from my Bookmark.cards Premium contract.')
        ->toContain('Bought on: ');
});

it('encodes spaces as %20, not +', function () {
    expect(ContractRequests::mailto('cancel'))->toContain('subject=Cancel%20my%20Bookmark.cards')
        ->not->toContain('+');
});

it('fills in the email of a logged-in user', function () {
    registerUser('jane@example.com');
    $this->kirby->impersonate('jane@example.com');

    expect(mailtoParts(ContractRequests::mailto('cancel'))['body'])->toContain('Account email: jane@example.com');
});

it('shows both buttons and the email app hint on /cancel', function () {
    $html = kirby()->render('cancel')->body();

    expect($html)->toContain('id="cancel-contract"')
        ->toContain('>Cancel now</a>')
        ->toContain('id="withdraw"')
        ->toContain('>Confirm withdrawal</a>')
        ->toContain('need an email app');
});

it('never shows the address in plain text', function () {
    $html = kirby()->render('cancel')->body();

    expect($html)->not->toContain('bookmark.cards.cancel@')
        ->not->toContain('mailto:bookmark')
        ->toContain('bookmark.cards.cancel (at) kreativ-anders (dot) de');

    foreach (['cancel', 'withdraw'] as $type) {
        expect($html)->toContain('data-mailto="' . esc(ContractRequests::mask(ContractRequests::mailto($type)), 'attr') . '"');
    }
});

it('masks reversibly', function () {
    expect(strrev(base64_decode(ContractRequests::mask(ContractRequests::mailto('cancel')))))->toBe(ContractRequests::mailto('cancel'));
});

it('rejects unknown request types', function () {
    ContractRequests::mailto('delete');
})->throws(InvalidArgumentException::class);
