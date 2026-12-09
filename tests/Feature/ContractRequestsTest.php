<?php

use Kirby\Data\Json;
use Kirby\Email\Email;

/*
| Cancellation (§ 312k BGB) and withdrawal (§ 356a BGB) without login: site/plugins/contract-requests
*/

function storedRequests(): array
{
    return array_map(fn ($file) => Json::read($file), glob(ContractRequests::root() . '/*.json') ?: []);
}

const VALID_CANCEL = ['name' => 'Jane Doe', 'email' => 'Jane@Example.com', 'contract' => 'Premium', 'kind' => 'ordinary'];

describe('cancellation', function () {
    it('stores the request and mails a confirmation of receipt and an operator copy', function () {
        $result = ContractRequests::submit('cancel', VALID_CANCEL);

        expect($result['errors'])->toBe([])
            ->and($result['request']['data']['email'])->toBe('jane@example.com')
            ->and($result['request']['mailed'])->toBe(['customer' => true, 'operator' => true])
            ->and(storedRequests())->toHaveCount(1)
            ->and(Email::$emails)->toHaveCount(2);

        [$customer, $operator] = Email::$emails;

        expect(array_keys($customer->to()))->toBe(['jane@example.com'])
            ->and($customer->subject())->toBe('Bookmark.cards: we received your cancellation')
            ->and($customer->body()->text())->toContain('We received your cancellation on')
            ->toContain('ordinary, at the next possible date')
            ->toContain($result['request']['id'])
            ->and(array_keys($operator->to()))->toBe(['impressum@kreativ-anders.de'])
            ->and($operator->replyTo())->toBe('jane@example.com')
            ->and($operator->body()->text())->toContain('no account with this email');
    });

    it('notes the matching account for the operator', function () {
        $user   = registerUser('jane@example.com');
        $result = ContractRequests::submit('cancel', VALID_CANCEL);

        expect($result['request']['account']['id'])->toBe($user->id())
            ->and(Email::$emails[1]->body()->text())->toContain($user->id());
    });

    it('needs a reason for an extraordinary cancellation', function () {
        $result = ContractRequests::submit('cancel', ['kind' => 'extraordinary'] + VALID_CANCEL);

        expect($result['request'])->toBeNull()
            ->and($result['errors'])->toHaveKey('reason')
            ->and(storedRequests())->toBe([])
            ->and(Email::$emails)->toBe([]);

        $result = ContractRequests::submit('cancel', ['kind' => 'extraordinary', 'reason' => 'Moving away'] + VALID_CANCEL);

        expect($result['errors'])->toBe([])
            ->and(ContractRequests::text($result['request']))->toContain('Reason: Moving away');
    });

    it('rejects missing name, invalid email and unknown contracts', function () {
        $result = ContractRequests::submit('cancel', ['name' => ' ', 'email' => 'nope', 'contract' => 'Free']);

        expect(array_keys($result['errors']))->toBe(['name', 'email', 'contract'])
            ->and(storedRequests())->toBe([]);
    });

    it('keeps the request when the mail cannot be sent', function () {
        Email::$debug = false;
        // no SMTP and an invalid sender: PHPMailer refuses before anything leaves the machine
        $this->kirby = $this->kirby->clone(['options' => ['kreativ-anders.contract-requests.from' => 'not an address']]);

        $result = ContractRequests::submit('cancel', VALID_CANCEL);

        expect($result['request']['mailed'])->toBe(['customer' => false, 'operator' => false])
            ->and(storedRequests())->toHaveCount(1);
    });
});

describe('withdrawal', function () {
    it('stores the request with the optional purchase date', function () {
        $result = ContractRequests::submit('withdraw', ['purchased' => '2026-12-01'] + VALID_CANCEL);

        expect($result['errors'])->toBe([])
            ->and($result['request']['data'])->not->toHaveKey('kind')
            ->and(Email::$emails[0]->subject())->toBe('Bookmark.cards: we received your withdrawal')
            ->and(Email::$emails[0]->body()->text())->toContain('Bought on: 2026-12-01')
            ->toContain('refund');
    });

    it('rejects an invalid purchase date', function () {
        expect(ContractRequests::submit('withdraw', ['purchased' => 'yesterday'] + VALID_CANCEL)['errors'])->toHaveKey('purchased');
    });

    it('shows the form with "Confirm withdrawal" to guests', function () {
        $response = kirby()->render('withdraw');

        expect($response->code())->toBe(200)
            ->and($response->body())->toContain('Withdraw from contract here')
            ->toContain('value="Confirm withdrawal"');
    });
});

it('shows the confirmation after the redirect, once', function () {
    $result = ContractRequests::submit('cancel', VALID_CANCEL);
    kirby()->session()->set('contract-request', $result['request']);

    expect(kirby()->render('cancel')->body())->toContain('Cancellation received')
        ->toContain('We sent this confirmation to jane@example.com')
        ->and(kirby()->render('cancel')->body())->toContain('value="Cancel now"');
});

it('does not show a cancellation confirmation on the withdrawal page', function () {
    $result = ContractRequests::submit('cancel', VALID_CANCEL);
    kirby()->session()->set('contract-request', $result['request']);

    expect(kirby()->render('withdraw')->body())->not->toContain('Cancellation received');
});

it('rejects unknown request types', function () {
    ContractRequests::submit('delete', VALID_CANCEL);
})->throws(InvalidArgumentException::class);
