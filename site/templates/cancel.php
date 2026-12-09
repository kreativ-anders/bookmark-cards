<?php
/**
 * How to cancel Premium (linked in the footer); also Stripe's return page for an aborted checkout.
 * The form below is the cancellation button of § 312k BGB: reachable without login (site/plugins/contract-requests).
 */
  $user    = $kirby->user();
  $tiers   = option('kreativ-anders.memberkit.tiers');
?>
<?php snippet('header') ?>

<main class="container account-page">
  <article>
    <header>
      <h2>Cancel subscription</h2>
      <p>Premium stays active until the end of the period you already paid for. After that nothing is charged and your account becomes <?= esc($tiers[0]['name']) ?>. Your bookmarks stay.</p>
    </header>

    <?php if ($user && $user->isPremium()): ?>

      <?php if ($user->stripe_cancel_at()->isNotEmpty()): ?>
      <section>
        <h3>Already canceled</h3>
        <p><?= esc($user->tier()) ?> stays active until <strong><?= $user->stripe_cancel_at()->toDate('F j, Y') ?></strong>. Changed your mind? Renew it under <em>Manage Subscriptions</em>.</p>
        <a role="button" class="contrast" data-no-instant data-pirsch-event="Manage Subscription" href="<?= url($user->getStripePortalURL()) ?>">Manage Subscriptions</a>
      </section>
      <?php else: ?>
      <section>
        <h3>Cancel in your account</h3>
        <p>Open <em>Manage Subscriptions</em> and choose <em>Cancel subscription</em>. You get a confirmation right there.</p>
        <a role="button" class="contrast" data-no-instant data-pirsch-event="Manage Subscription" href="<?= url($user->getStripePortalURL()) ?>">Manage Subscriptions</a>
      </section>
      <?php endif ?>

    <?php elseif ($user): ?>

      <section>
        <h3>Nothing to cancel</h3>
        <p>Your account has no active subscription.</p>
        <a role="button" class="outline" href="<?= url() ?>">Back to your bookmarks</a>
      </section>

    <?php else: ?>

      <section>
        <h3>With your account</h3>
        <p>Log in, open <em>Settings</em> and choose <em>Manage Subscriptions</em>. There you cancel with one click.</p>
        <a role="button" class="contrast" href="<?= url('login') ?>">Log in</a>
      </section>

    <?php endif ?>

    <?php snippet('contract-request', ['type' => 'cancel', 'form' => $form]) ?>

    <footer>
      <p><small>Bought Premium less than 14 days ago? You can also <a href="<?= url('withdraw') ?>">withdraw from the contract</a> and get your money back.</small></p>
      <p><small>Left the checkout without paying? Nothing was charged.</small></p>
    </footer>
  </article>
</main>

<?php snippet('footer') ?>
