<?php

/**
 * Cancellation (§ 312k BGB, /cancel) and withdrawal (§ 356a BGB, /withdraw) without login.
 *
 * "Cancel now" / "Confirm withdrawal" are mailto links: they open the customer's mail program with subject and
 * text filled in. Nothing is stored or sent by the server; the operator processes the mail in Stripe.
 *
 * Option (config.<host>.php):
 * - kreativ-anders.contract-requests.to   recipient, default: the imprint address
 */
class ContractRequests
{
    public const TYPES = ['cancel', 'withdraw'];

    public static function recipient(): string
    {
        return option('kreativ-anders.contract-requests.to', 'impressum@kreativ-anders.de');
    }

    /** Subject and text of the prepared mail; the logged-in user's email is filled in */
    public static function mail(string $type): array
    {
        if (!in_array($type, static::TYPES, true)) {
            throw new InvalidArgumentException('Unknown request type: ' . $type);
        }

        $user  = kirby()->user();
        $email = $user ? (string)$user->email() : '';

        if ($type === 'cancel') {
            return [
                'subject' => 'Cancellation of my Bookmark.cards subscription',
                'body'    => implode("\n", [
                    'Hello,',
                    '',
                    'I cancel my Bookmark.cards subscription at the next possible date.',
                    '',
                    'Name: ',
                    'Email of my account: ' . $email,
                    '',
                    'Please confirm the cancellation and the end date.',
                ]),
            ];
        }

        return [
            'subject' => 'Withdrawal from my Bookmark.cards contract',
            'body'    => implode("\n", [
                'Hello,',
                '',
                'I withdraw from my Bookmark.cards contract (Premium subscription).',
                '',
                'Name: ',
                'Email of my account: ' . $email,
                'Bought on: ',
                '',
                'Please confirm the withdrawal and refund my payment.',
            ]),
        ];
    }

    /** mailto: link with subject and text (RFC 6068: %20 for spaces, %0D%0A for line breaks) */
    public static function mailto(string $type): string
    {
        $mail = static::mail($type);

        return 'mailto:' . static::recipient()
            . '?subject=' . rawurlencode($mail['subject'])
            . '&body=' . rawurlencode(str_replace("\n", "\r\n", $mail['body']));
    }
}

Kirby::plugin('kreativ-anders/contract-requests', [
    'snippets' => [
        'contract-request' => __DIR__ . '/snippets/contract-request.php',
    ],
]);
