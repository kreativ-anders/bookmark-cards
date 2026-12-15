<?php
/**
 * @var float|null $price   yearly Premium price in EUR, null if Stripe is unreachable
 * @var float|null $monthly monthly Premium price in EUR, null if Stripe is unreachable
 */
$price   ??= null;
$monthly ??= null;
?>
<section class="container" id="pricing" style="text-align: center;">
  <h2>Simple pricing</h2>
  <p><em>Start free, upgrade when your bookmark collection grows.</em></p>
  <div class="grid">
    <article>
      <header>
        <h3>Free</h3>
      </header>
      <p class="price">0€ <small>/ month</small></p>
      <p>Up to <?= option('noPremiumLimit'); ?> bookmarks with every core feature.</p>
      <a id="pricing-register" href="<?= url('register') ?>" role="button" class="primary" data-pirsch-event="Open Register Modal" data-pirsch-meta-source="Pricing">Start free</a>
    </article>
    <article>
      <header>
        <h3>Premium</h3>
      </header>
      <p class="price"><?= $monthly !== null ? esc((string)$monthly) . '€' : '—' ?> <small>/ month</small></p>
      <?php if ($price !== null): ?>
      <p><small>or <?= esc((string)$price) ?>€ / year</small></p>
      <?php endif ?>
      <p>Unlimited bookmarks and no banners, and you keep a one-person studio running. Cancel anytime in your settings.</p>
      <a id="pricing-premium" href="<?= url('register') ?>" role="button" class="secondary outline" data-pirsch-event="Open Register Modal" data-pirsch-meta-source="Pricing Premium">Start free, upgrade later</a>
    </article>
  </div>
</section>
