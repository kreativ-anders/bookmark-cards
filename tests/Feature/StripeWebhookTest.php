<?php

/*
| memberkit webhook endpoint (site method handleStripeWebhook)
| signature verification, replay protection, event dispatch
*/

/** Signs a payload like Stripe does (Stripe-Signature header) */
function stripeSignature(string $payload, string $secret = 'whsec_fake', ?int $timestamp = null): string
{
    $timestamp ??= time();
    return 't=' . $timestamp . ',v1=' . hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
}

function stripeEvent(string $type, array $object): string
{
    return json_encode(['id' => 'evt_fake', 'object' => 'event', 'type' => $type, 'data' => ['object' => $object]]);
}

beforeEach(function () {
    registerUser('jane@example.com');
    $this->customer = freshUser('jane@example.com')->stripe_customer()->value();
    $this->emailEvent = stripeEvent('customer.updated', ['id' => $this->customer, 'object' => 'customer', 'email' => 'mallory@example.com']);
});

describe('signature verification', function () {

    it('rejects events without signature', function () {
        expect(site()->handleStripeWebhook($this->emailEvent, ''))->toBe(400)
            ->and(freshUser('jane@example.com'))->not->toBeNull();
    });

    it('rejects events signed with another secret', function () {
        expect(site()->handleStripeWebhook($this->emailEvent, stripeSignature($this->emailEvent, 'whsec_attacker')))->toBe(400)
            ->and(freshUser('jane@example.com'))->not->toBeNull();
    });

    it('rejects a tampered payload', function () {
        $signature = stripeSignature($this->emailEvent);
        $tampered  = str_replace('mallory', 'eve', $this->emailEvent);

        expect(site()->handleStripeWebhook($tampered, $signature))->toBe(400);
    });

    it('rejects replayed (old) events', function () {
        expect(site()->handleStripeWebhook($this->emailEvent, stripeSignature($this->emailEvent, timestamp: time() - 3600)))->toBe(400)
            ->and(freshUser('jane@example.com'))->not->toBeNull();
    });

    it('rejects all events when no webhook secret is configured', function (string $secret) {
        $this->kirby = $this->kirby->clone(['options' => ['kreativ-anders.memberkit.webhookSecret' => $secret]]);

        expect(site()->handleStripeWebhook($this->emailEvent, stripeSignature($this->emailEvent, $secret)))->toBe(500)
            ->and(freshUser('jane@example.com'))->not->toBeNull();
    })->with(['empty' => '', 'placeholder' => 'whsec_xxx']);

    it('rejects invalid JSON', function () {
        expect(site()->handleStripeWebhook('not json', stripeSignature('not json')))->toBe(400);
    });
});

describe('event dispatch', function () {

    it('keeps the login email when the Stripe email changes', function () {
        expect(site()->handleStripeWebhook($this->emailEvent, stripeSignature($this->emailEvent)))->toBe(200)
            ->and(freshUser('jane@example.com'))->not->toBeNull()
            ->and(freshUser('mallory@example.com'))->toBeNull();
    });

    it('updates the subscription for a signed subscription event', function () {
        $event = stripeEvent('customer.subscription.updated', stripeSubscription($this->customer, 'price_basic', 'active', 'sub_1')->toArray());

        expect(site()->handleStripeWebhook($event, stripeSignature($event)))->toBe(200)
            ->and(freshUser('jane@example.com')->tier()->value())->toBe('Basic');
    });

    it('acknowledges unhandled event types', function () {
        $event = stripeEvent('invoice.payment_failed', ['id' => 'in_1', 'object' => 'invoice', 'customer' => $this->customer, 'subscription' => 'sub_1']);

        expect(site()->handleStripeWebhook($event, stripeSignature($event)))->toBe(200)
            ->and(freshUser('jane@example.com')->stripe_subscription()->isEmpty())->toBeTrue();
    });

    it('returns 500 (Stripe retries) when the event cannot be processed', function () {
        $event = stripeEvent('customer.subscription.updated', stripeSubscription('cus_unknown', 'price_basic')->toArray());

        expect(site()->handleStripeWebhook($event, stripeSignature($event)))->toBe(500);
    });
});

describe('webhook secret rotation', function () {

    it('accepts events signed with any configured secret', function (string $signedWith) {
        $this->kirby = $this->kirby->clone(['options' => ['kreativ-anders.memberkit.webhookSecret' => ['whsec_new', 'whsec_old']]]);
        $event = stripeEvent('customer.subscription.updated', stripeSubscription($this->customer, 'price_basic', 'active', 'sub_1')->toArray());

        expect(site()->handleStripeWebhook($event, stripeSignature($event, $signedWith)))->toBe(200)
            ->and(freshUser('jane@example.com')->tier()->value())->toBe('Basic');
    })->with(['new endpoint' => 'whsec_new', 'old endpoint' => 'whsec_old']);

    it('rejects events signed with none of the configured secrets', function () {
        $this->kirby = $this->kirby->clone(['options' => ['kreativ-anders.memberkit.webhookSecret' => ['whsec_new', 'whsec_old']]]);

        expect(site()->handleStripeWebhook($this->emailEvent, stripeSignature($this->emailEvent, 'whsec_attacker')))->toBe(400);
    });

    it('rejects invalid JSON with a list of secrets', function () {
        $this->kirby = $this->kirby->clone(['options' => ['kreativ-anders.memberkit.webhookSecret' => ['whsec_new', 'whsec_old']]]);

        expect(site()->handleStripeWebhook('not json', stripeSignature('not json', 'whsec_old')))->toBe(400);
    });

    it('fails closed when the list holds no usable secret', function (array $secrets) {
        $this->kirby = $this->kirby->clone(['options' => ['kreativ-anders.memberkit.webhookSecret' => $secrets]]);

        expect(site()->handleStripeWebhook($this->emailEvent, stripeSignature($this->emailEvent, 'whsec_xxx')))->toBe(500);
    })->with(['empty list' => [[]], 'empty strings' => [['', '']], 'placeholder' => [['whsec_new', 'whsec_xxx']]]);
});

/*
| Real subscription objects from the Stripe sandbox (anonymized), as rendered by the
| live endpoint's API version (2020-08-27) and the SDK's version (2026-11-18.endive):
| both must lead to the same user state before the endpoint is moved to the new version.
*/
function stripeFixture(string $name, string $customer): array
{
    $object = json_decode(file_get_contents(PROJECT_ROOT . '/tests/Fixtures/stripe/' . $name . '.json'), true);
    $object['customer'] = $customer;

    return $object;
}

describe('Stripe API versions', function () {

    it('stores tier, status and end date from a subscription canceled at period end', function (string $version) {
        $object = stripeFixture('subscription.active-canceling.' . $version, $this->customer);
        $event  = stripeEvent('customer.subscription.updated', $object);

        expect(site()->handleStripeWebhook($event, stripeSignature($event)))->toBe(200);

        $user = freshUser('jane@example.com');
        expect($user->tier()->value())->toBe('Basic')
            ->and($user->stripe_subscription()->value())->toBe('sub_fixture1')
            ->and($user->stripe_status()->value())->toBe('active')
            ->and($user->stripe_cancel_at()->value())->toBe(gmdate('c', $object['cancel_at']));
    })->with(['2020-08-27', '2026-11-18.endive']);

    it('resets the user to the free tier when the subscription ends', function (string $version) {
        $created = stripeEvent('customer.subscription.created', stripeFixture('subscription.active-canceling.' . $version, $this->customer));
        $deleted = stripeEvent('customer.subscription.deleted', stripeFixture('subscription.canceled.' . $version, $this->customer));

        expect(site()->handleStripeWebhook($created, stripeSignature($created)))->toBe(200)
            ->and(site()->handleStripeWebhook($deleted, stripeSignature($deleted)))->toBe(200);

        $user = freshUser('jane@example.com');
        expect($user->tier()->value())->toBe('Free')
            ->and($user->stripe_subscription()->isEmpty())->toBeTrue()
            ->and($user->stripe_cancel_at()->isEmpty())->toBeTrue();
    })->with(['2020-08-27', '2026-11-18.endive']);
});
