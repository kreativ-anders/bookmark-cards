<?php

// host specific settings (debug, secrets, Stripe keys) live in the git-ignored config.<host>.php
return [
  'debug' => false,
  'panel' =>[
      'install' => false,
      'slug' => 'dashboard',
      'menu' => [
        'site',
        'bookmarks',
        'users' => [
          'current' => fn (string|null $current = null) => in_array($current, ['users', 'user-statistics'], true)
        ],
        'system'
      ],
      'viewButtons' => [
        'users' => ['create', 'statistics', 'stripe-sync']
      ],
  ],
  'content' => [
    'uuid' => false
  ],
  'noPremiumLimit' => 12,
  'noPremiumTitle' => 'BECOME PREMIUM',
  'noPremiumLink' => '#',
  'noPremiumTags' => 'NO LIMITS',
  'session' => [
    'durationNormal' => 1209600,
    'timeout'        => 604800,
  ],
  'routes' => [
    [
      'pattern' => 'logout',
      'action'  => function() {

        if ($user = kirby()->user()) {
          $user->logout();
        }

        go('login');
      }
    ],
    [
      'pattern' => 'login/success',
      'action'  => function() {

        if ($user = kirby()->user()) {
          go('/#yee-haw');
        }

      }
    ]
  ],
  // mail via Brevo (bookmark.cards is an authenticated domain there): password reset codes and verification links
  'email' => [
    'transport' => [
      'type'     => 'smtp',
      'host'     => 'smtp-relay.brevo.com',
      'port'     => 587,
      'security' => 'tls',
      'auth'     => true,
      'username' => 'xxx',
      'password' => 'xxx',
    ],
  ],
  'auth' => [
    'challenge' => [
      'email' => [
        'from'     => 'noreply@bookmark.cards',
        'fromName' => 'Bookmark.cards',
      ],
    ],
  ],
  'kreativ-anders.memberkit.secretKey'     => 'sk_test_xxx',
  'kreativ-anders.memberkit.publicKey'     => 'pk_test_xxx',
  'kreativ-anders.memberkit.webhookSecret' => 'whsec_xxx',
  'kreativ-anders.memberkit.stripeURLSlug' => 'checkout',
  'kreativ-anders.memberkit.successURL'    => '../success',
  'kreativ-anders.memberkit.cancelURL'     => '../cancel',
  'kreativ-anders.memberkit.tiers'         => [
    ['name' => 'Free',    'price' => null],
    ['name' => 'Basic',   'price' => 'price_xxxx'],
    ['name' => 'Premium', 'price' => 'price_xxxx'],
  ],
  'migrate' => false,
];
