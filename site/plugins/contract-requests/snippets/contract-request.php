<?php
/**
 * Cancellation / withdrawal button (site/plugins/contract-requests): opens a prepared mail.
 * The address is masked; assets/js/main.js turns it into a mailto: link when the button is used.
 * @var string $type cancel|withdraw
 */
$cancel = $type === 'cancel';
$mask   = ContractRequests::mask(...);
?>
<section id="<?= $type ?>-form" class="contract-request">
  <h3><?= $cancel ? 'Cancel contracts here' : 'Withdraw from contract here' ?></h3>
  <p><?= $cancel
    ? 'No login needed. <em>Cancel now</em> opens your mail program with a prepared cancellation. Add your name and the email of your account, then send it. We confirm the cancellation and its end date by email.'
    : 'Within 14 days of buying. No login needed. <em>Confirm withdrawal</em> opens your mail program with a prepared withdrawal. Add your name and the email of your account, then send it. We confirm by email and refund your payment.' ?></p>
  <p><small>This button needs a mail program (an email app) on your device. Nothing happens when you click it? Write to <strong data-mail-text="<?= esc($mask(ContractRequests::recipient()), 'attr') ?>"><?= esc(ContractRequests::spelled()) ?></strong> from any email account, with your name and the email of your Bookmark.cards account.</small></p>
  <a role="button" class="danger" href="#<?= $type ?>-form" data-mailto="<?= esc($mask(ContractRequests::mailto($type)), 'attr') ?>" data-pirsch-event="<?= $cancel ? 'Cancel Contract' : 'Withdraw Contract' ?>"><?= $cancel ? 'Cancel now' : 'Confirm withdrawal' ?></a>
</section>
