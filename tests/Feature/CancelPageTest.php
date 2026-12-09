<?php

/*
| /cancel: how to cancel Premium (and Stripe's return page for an aborted checkout)
*/

function cancelPage(): string
{
    $response = kirby()->render('cancel');

    expect($response->code())->toBe(200);

    return $response->body();
}

it('explains login and shows the cancellation form to guests', function () {
    expect(cancelPage())->toContain('Log in')
        ->toContain('Cancel contracts here')
        ->toContain('>Cancel now</a>')
        ->toContain('needs a mail program')
        ->toContain('Nothing was charged');
});

it('tells users without subscription that there is nothing to cancel', function () {
    registerUser('jane@example.com');
    $this->kirby->impersonate('jane@example.com');

    expect(cancelPage())->toContain('Nothing to cancel')
        ->toContain('>Cancel now</a>'); // the button is always there
});

it('links premium users to the Stripe portal', function () {
    registerUser('jane@example.com');
    $customer = freshUser('jane@example.com')->stripe_customer()->value();
    site()->updateStripeSubscriptionWebhook(stripeSubscription($customer, 'price_premium', 'active', 'sub_1'));
    $this->kirby->impersonate('jane@example.com');

    expect(cancelPage())->toContain('Cancel in your account')
        ->toContain('checkout/portal');
});

it('shows the end date when premium is already canceled', function () {
    registerUser('jane@example.com');
    $customer = freshUser('jane@example.com')->stripe_customer()->value();
    $end      = strtotime('+1 month 12:00 UTC');
    site()->updateStripeSubscriptionWebhook(stripeSubscription($customer, 'price_premium', 'active', 'sub_1', ['cancel_at' => $end, 'cancel_at_period_end' => true]));
    $this->kirby->impersonate('jane@example.com');

    expect(cancelPage())->toContain('Already canceled')
        ->toContain(date('F j, Y', $end));
});

it('links cancellation and withdrawal in the footer of every page', function () {
    expect(cancelPage())->toContain('>Cancel contracts here</a>')
        ->toContain('>Withdraw from contract</a>');
});

it('sends a Content-Security-Policy', function () {
    $csp = kirby()->render('cancel')->headers()['Content-Security-Policy'] ?? '';

    expect($csp)->toContain("default-src 'self'")
        ->toContain("object-src 'none'")
        ->toContain("frame-ancestors 'self'")
        ->toContain('https://api.pirsch.io');
});
