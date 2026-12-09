<?php
/**
 * Cancel or withdraw (linked in the footer); also Stripe's return page for an aborted checkout.
 * #cancel-contract is the cancellation button of § 312k BGB, #withdraw the withdrawal button of § 356a BGB.
 * Both work without login: masked mailto links, see site/plugins/contract-requests.
 */
  $user  = $kirby->user();
  $tiers = option('kreativ-anders.memberkit.tiers');
  $mask  = ContractRequests::mask(...);
?>
<?php snippet('header') ?>

<main class="container account-page">
  <article>
    <header>
      <h2>Cancel subscription</h2>
      <p>Premium runs until the end of the period you paid for. Then your account switches to <?= esc($tiers[0]['name']) ?> and your bookmarks stay.</p>
    </header>

    <?php if ($user && $user->isPremium()): ?>

      <?php if ($user->stripe_cancel_at()->isNotEmpty()): ?>
      <section>
        <h3>Already canceled</h3>
        <p><?= esc($user->tier()) ?> runs until <strong><?= $user->stripe_cancel_at()->toDate('F j, Y') ?></strong>. Changed your mind? You can renew it under <em>Manage Subscriptions</em>.</p>
        <a role="button" class="contrast" data-no-instant data-pirsch-event="Manage Subscription" href="<?= url($user->getStripePortalURL()) ?>">Manage Subscriptions</a>
      </section>
      <?php else: ?>
      <section>
        <h3>In your account</h3>
        <p>Open <em>Manage Subscriptions</em> and cancel there.</p>
        <a role="button" class="contrast" data-no-instant data-pirsch-event="Manage Subscription" href="<?= url($user->getStripePortalURL()) ?>">Manage Subscriptions</a>
      </section>
      <?php endif ?>

    <?php elseif ($user): ?>

      <section>
        <h3>Nothing to cancel</h3>
        <p>Your account has no subscription.</p>
        <a role="button" class="outline" href="<?= url() ?>">Back to your bookmarks</a>
      </section>

    <?php else: ?>

      <section>
        <h3>In your account</h3>
        <p>Log in, then open <em>Settings</em> and <em>Manage Subscriptions</em>.</p>
        <a role="button" class="contrast" href="<?= url('login') ?>">Log in</a>
      </section>

    <?php endif ?>

    <section id="cancel-contract">
      <h3>Cancel contracts here</h3>
      <p>No login needed. The button opens an email with the text filled in. Add your name and the email of your account, then send it. We reply to confirm.</p>
      <a role="button" class="danger" href="#cancel-contract" data-mailto="<?= esc($mask(ContractRequests::mailto('cancel')), 'attr') ?>" data-pirsch-event="Cancel Contract">Cancel now</a>
    </section>

    <section id="withdraw">
      <h3>Withdraw from contract</h3>
      <p>Bought Premium less than 14 days ago? You can withdraw without giving a reason and get your money back. This button also opens a prepared email.</p>
      <a role="button" class="danger" href="#withdraw" data-mailto="<?= esc($mask(ContractRequests::mailto('withdraw')), 'attr') ?>" data-pirsch-event="Withdraw Contract">Confirm withdrawal</a>
    </section>

    <footer>
      <p><small>Both buttons need an email app on your device. If nothing opens, write to <strong data-mail-text="<?= esc($mask(ContractRequests::recipient()), 'attr') ?>"><?= esc(ContractRequests::spelled()) ?></strong> with your name and the email of your account.</small></p>
      <p><small>Left the checkout without paying? Nothing was charged.</small></p>
    </footer>
  </article>
</main>

<?php snippet('footer') ?>
