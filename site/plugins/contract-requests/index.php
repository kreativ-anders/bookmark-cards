<?php

use Kirby\Data\Json;
use Kirby\Filesystem\Dir;
use Kirby\Toolkit\Str;
use Kirby\Toolkit\V;

/**
 * Cancellation (§ 312k BGB, /cancel) and withdrawal (§ 356a BGB, /withdraw) without login.
 *
 * The customer fills in the form and confirms with "Cancel now" / "Confirm withdrawal". The request is stored
 * as JSON in site/requests (git-ignored), the customer gets a confirmation of receipt by email (text form,
 * with date and time) and the operator a copy to process it in Stripe. Nothing is changed in Stripe here:
 * without login anyone could enter someone else's email.
 *
 * Options (config.<host>.php):
 * - email.transport                          Kirby's mail transport (SMTP), without it PHP's mail() is used
 * - kreativ-anders.contract-requests.from     sender, must be a mailbox of kreativ-anders.de (bookmark.cards has SPF -all)
 * - kreativ-anders.contract-requests.to      operator address for the copy
 * - kreativ-anders.contract-requests.root    storage folder, default site/requests
 */
class ContractRequests
{
    public const TYPES = ['cancel', 'withdraw'];

    public static function root(): string
    {
        return option('kreativ-anders.contract-requests.root') ?? kirby()->root('site') . '/requests';
    }

    /** Paid tiers, by name: what a customer can cancel or withdraw from */
    public static function contracts(): array
    {
        $names = [];

        foreach (option('kreativ-anders.memberkit.tiers', []) as $tier) {
            if (!empty($tier['price'])) {
                $names[] = (string)$tier['name'];
            }
        }

        return $names;
    }

    /** Prefilled form values: the logged-in user's email and tier */
    public static function defaults(): array
    {
        $user = kirby()->user();

        return [
            'name'     => '',
            'email'    => $user ? (string)$user->email() : '',
            'contract' => $user && in_array((string)$user->tier(), static::contracts(), true) ? (string)$user->tier() : '',
            'kind'     => 'ordinary',
            'reason'   => '',
            'purchased' => '',
        ];
    }

    /**
     * Validates, stores and confirms a request.
     *
     * @return array{data: array, errors: array, request: array|null}
     */
    public static function submit(string $type, array $input): array
    {
        if (!in_array($type, static::TYPES, true)) {
            throw new InvalidArgumentException('Unknown request type: ' . $type);
        }

        $field = fn (string $key, int $max = 200) => Str::substr(trim(is_string($input[$key] ?? null) ? $input[$key] : ''), 0, $max);

        $data = array_merge(static::defaults(), [
            'name'      => $field('name'),
            'email'     => Str::lower($field('email')),
            'contract'  => $field('contract'),
            'kind'      => $field('kind') === 'extraordinary' ? 'extraordinary' : 'ordinary',
            'reason'    => $field('reason', 2000),
            'purchased' => $field('purchased', 10),
        ]);

        $errors = [];

        if ($data['name'] === '') {
            $errors['name'] = 'Please enter your name';
        }
        if (V::email($data['email']) === false) {
            $errors['email'] = 'Please enter a valid email address';
        }
        if (!in_array($data['contract'], static::contracts(), true)) {
            $errors['contract'] = 'Please choose the contract';
        }
        if ($type === 'cancel' && $data['kind'] === 'extraordinary' && $data['reason'] === '') {
            $errors['reason'] = 'Please give the reason for the extraordinary cancellation';
        }
        if ($data['purchased'] !== '' && (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data['purchased'], $m) !== 1 || !checkdate((int)$m[2], (int)$m[3], (int)$m[1]))) {
            $errors['purchased'] = 'Please enter a valid date';
        }

        if ($errors !== []) {
            return ['data' => $data, 'errors' => $errors, 'request' => null];
        }

        if ($type === 'cancel') {
            unset($data['purchased']);
        } else {
            unset($data['kind'], $data['reason']);
        }

        $account = kirby()->users()->findBy('email', $data['email']);
        $request = [
            'id'       => date('Ymd-His') . '-' . $type . '-' . Str::random(6, 'alphaNum'),
            'type'     => $type,
            'received' => date('c'),
            'data'     => $data,
            // for the operator: is there an account with this email, and its subscription
            'account'  => $account ? [
                'id'              => $account->id(),
                'tier'            => (string)$account->tier(),
                'stripe_customer' => (string)$account->stripe_customer(),
            ] : null,
            'mailed'   => [],
        ];

        $request['mailed'] = static::mail($request);
        static::store($request);

        return ['data' => $data, 'errors' => [], 'request' => $request];
    }

    protected static function store(array $request): void
    {
        Dir::make(static::root());
        Json::write(static::root() . '/' . $request['id'] . '.json', $request);
    }

    /** Sends the confirmation and the operator copy; a failed mail never loses the stored request */
    protected static function mail(array $request): array
    {
        $from   = option('kreativ-anders.contract-requests.from', 'impressum@kreativ-anders.de');
        $to     = option('kreativ-anders.contract-requests.to', 'impressum@kreativ-anders.de');
        $body   = static::text($request);
        $what   = $request['type'] === 'cancel' ? 'cancellation' : 'withdrawal';
        $result = [];

        $mails = [
            'customer' => [
                'to'      => $request['data']['email'],
                'replyTo' => $to,
                'subject' => 'Bookmark.cards: we received your ' . $what,
                'body'    => $body,
            ],
            'operator' => [
                'to'      => $to,
                'replyTo' => $request['data']['email'],
                'subject' => 'Bookmark.cards: ' . $what . ' ' . $request['id'],
                'body'    => $body . "\n\nAccount: " . ($request['account'] ? json_encode($request['account'], JSON_UNESCAPED_SLASHES) : 'no account with this email') . "\n",
            ],
        ];

        foreach ($mails as $key => $mail) {
            try {
                kirby()->email(['from' => $from, 'fromName' => 'Bookmark.cards'] + $mail);
                $result[$key] = true;
            } catch (Throwable $e) {
                error_log('contract-requests: ' . $key . ' mail for ' . $request['id'] . ' failed: ' . $e->getMessage());
                $result[$key] = false;
            }
        }

        return $result;
    }

    /** The confirmation of receipt, also shown on the page */
    public static function text(array $request): string
    {
        $data     = $request['data'];
        $received = date('F j, Y, H:i T', strtotime($request['received']));

        if ($request['type'] === 'cancel') {
            $lines = [
                'We received your cancellation on ' . $received . '.',
                '',
                'Name: ' . $data['name'],
                'Email: ' . $data['email'],
                'Contract: Bookmark.cards ' . $data['contract'],
                'Kind: ' . ($data['kind'] === 'extraordinary' ? 'extraordinary (for good cause)' : 'ordinary, at the next possible date'),
            ];
            if ($data['kind'] === 'extraordinary') {
                $lines[] = 'Reason: ' . $data['reason'];
            }
            $lines[] = '';
            $lines[] = $data['kind'] === 'extraordinary'
                ? 'We check the reason and confirm the end of your contract by email.'
                : 'Your subscription ends at the end of the period you already paid for. Nothing is charged after that. We confirm the exact end date by email.';
        } else {
            $lines = [
                'We received your withdrawal on ' . $received . '.',
                '',
                'Name: ' . $data['name'],
                'Email: ' . $data['email'],
                'Contract: Bookmark.cards ' . $data['contract'],
            ];
            if ($data['purchased'] !== '') {
                $lines[] = 'Bought on: ' . $data['purchased'];
            }
            $lines[] = '';
            $lines[] = 'We end your subscription and refund the payment within 14 days, to the payment method you used.';
        }

        $lines[] = '';
        $lines[] = 'Reference: ' . $request['id'];
        $lines[] = '';
        $lines[] = 'kreativ-anders, Manuel Steinberg, Am Tennisplatz 2, 91126 Rednitzhembach, Germany';

        return implode("\n", $lines);
    }

    /** Shared controller of /cancel and /withdraw: Post/Redirect/Get, the confirmation survives via the session */
    public static function controller(string $type): array
    {
        $kirby   = kirby();
        $page    = $kirby->site()->page($type);
        $form    = ['data' => static::defaults(), 'errors' => [], 'request' => null];
        $session = $kirby->session();

        if ($kirby->request()->is('POST') && get('contract_request') !== null) {
            if (csrf(get('csrf')) !== true) {
                $form['errors']['csrf'] = 'The form expired, please send it again';
            } elseif (get('website')) {
                // honeypot (hidden field people never fill): nothing is stored or sent
                go($page->url());
            } else {
                $form = static::submit($type, $kirby->request()->body()->toArray());

                if ($form['request'] !== null) {
                    $session->set('contract-request', $form['request']);
                    go($page->url() . '#received');
                }
            }
        }

        $received = $session->pull('contract-request');
        if (is_array($received) && ($received['type'] ?? null) === $type) {
            $form['request'] = $received;
        }

        return ['form' => $form];
    }
}

Kirby::plugin('kreativ-anders/contract-requests', [
    'snippets' => [
        'contract-request' => __DIR__ . '/snippets/contract-request.php',
    ],
]);
