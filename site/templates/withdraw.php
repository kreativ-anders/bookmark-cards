<?php
/**
 * Withdrawal within 14 days (§ 356a BGB, linked in the footer): reachable without login (site/plugins/contract-requests)
 */
?>
<?php snippet('header') ?>

<main class="container account-page">
  <article>
    <header>
      <h2>Withdraw from contract</h2>
      <p>You can withdraw from Premium within 14 days of buying it, without giving a reason. You get your money back and your account becomes <?= esc(option('kreativ-anders.memberkit.tiers')[0]['name']) ?>. Your bookmarks stay.</p>
    </header>

    <?php snippet('contract-request', ['type' => 'withdraw', 'form' => $form]) ?>

    <footer>
      <p><small>Want to stop after the paid period instead? <a href="<?= url('cancel') ?>">Cancel your subscription</a>.</small></p>
    </footer>
  </article>
</main>

<?php snippet('footer') ?>
