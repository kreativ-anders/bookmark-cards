<section class="container hero">
  <div class="hero-copy">
    <p class="eyebrow">Free, private bookmark manager</p>
    <h1>Every link, a <em class="accent">card</em>.</h1>
    <p>Save a link, call it GitHub or Notion, and the card shows that brand's logo and color. The whole app is just <mark><?= count(glob($kirby->root('snippets') . '/features/*.php')) ?> features</mark>.</p>
    <div class="hero-actions">
      <a role="button" class="primary" href="<?= url('register') ?>" data-pirsch-event="Open Register Modal" data-pirsch-meta-source="Hero">Start free</a>
      <a role="button" class="secondary outline" href="#features" data-pirsch-event="See Features">See features</a>
    </div>
    <p class="hero-trust"><small>Free to start. Hosted in Germany, and the code is public on GitHub.</small></p>
  </div>

  <div class="hero-fan" aria-hidden="true">
    <?php // last card sits in front, the rgb triple tints it like ColorThief does in the app.
    // Only brands with a real relation to the app (tech stack and our own), no third-party showcase logos.
    $own = ['logo' => url('assets/images/hero-bookmark-cards.svg'), 'dark' => url('assets/images/hero-bookmark-cards-dark.svg')];
    foreach (['GitHub' => null, 'Stripe' => '104 92 252', 'Bookmark.cards' => '11 107 100'] as $brand => $tint):
      $logo = $brand === 'Bookmark.cards' ? $own['logo'] : $site->brandLogo($brand);
      $dark = $brand === 'Bookmark.cards' ? $own['dark'] : $site->brandLogoDark($brand); ?>
    <div class="bookmark card-background" style="<?php if ($logo): ?>--logo: url('<?= esc($logo, 'attr') ?>');<?php endif ?><?php if ($dark): ?> --logo-dark: url('<?= esc($dark, 'attr') ?>');<?php endif ?><?php if ($tint): ?> --brand: <?= $tint ?>;<?php endif ?>">
      <header><?= esc($brand) ?></header>
    </div>
    <?php endforeach ?>
  </div>
</section>
