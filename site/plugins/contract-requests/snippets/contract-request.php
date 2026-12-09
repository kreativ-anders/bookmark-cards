<?php
/**
 * Cancellation / withdrawal form and its confirmation (site/plugins/contract-requests)
 * @var string $type   cancel|withdraw
 * @var array  $form   ['data' => …, 'errors' => …, 'request' => …] from ContractRequests::controller()
 */
$data      = $form['data'];
$errors    = $form['errors'];
$request   = $form['request'];
$cancel    = $type === 'cancel';
$id        = fn (string $name) => $type . '-' . $name;
$invalid   = fn (string $name) => isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="' . $type . '-' . $name . '-error"' : '';
$error     = fn (string $name) => isset($errors[$name]) ? '<small id="' . $type . '-' . $name . '-error">' . esc($errors[$name]) . '</small>' : '';
?>
<?php if ($request): ?>
<section id="received" class="contract-request-received" role="status">
  <h3><?= $cancel ? 'Cancellation received' : 'Withdrawal received' ?></h3>
  <p><?= nl2br(esc(ContractRequests::text($request))) ?></p>
  <?php if (($request['mailed']['customer'] ?? false) === true): ?>
  <p><small>We sent this confirmation to <?= esc($request['data']['email']) ?>.</small></p>
  <?php else: ?>
  <p><small>We could not send the confirmation by email. Please save or print this page. We process your <?= $cancel ? 'cancellation' : 'withdrawal' ?> anyway.</small></p>
  <?php endif ?>
</section>
<?php else: ?>
<section id="<?= $type ?>-form" class="contract-request">
  <h3><?= $cancel ? 'Cancel contracts here' : 'Withdraw from contract here' ?></h3>
  <p><?= $cancel
    ? 'No login needed. Enter your name and the email of your account, then confirm with <em>Cancel now</em>. You get a confirmation by email right away.'
    : 'Within 14 days of buying. No login needed. Enter your name and the email of your account, then confirm with <em>Confirm withdrawal</em>. You get a confirmation by email right away.' ?></p>

  <?php snippet('alert', ['alert' => $errors['csrf'] ?? null]) ?>

  <form action="<?= url($type) ?>#<?= $type ?>-form" method="POST" novalidate>
    <input type="hidden" name="csrf" value="<?= csrf() ?>">

    <label for="<?= $id('name') ?>">Your name
      <input type="text" id="<?= $id('name') ?>" name="name" value="<?= esc($data['name'], 'attr') ?>" autocomplete="name" maxlength="200" required<?= $invalid('name') ?>>
      <?= $error('name') ?>
    </label>

    <label for="<?= $id('email') ?>">Email of your Bookmark.cards account
      <input type="email" id="<?= $id('email') ?>" name="email" value="<?= esc($data['email'], 'attr') ?>" autocomplete="email" maxlength="200" required<?= $invalid('email') ?>>
      <?= $error('email') ?>
    </label>

    <?php if ($cancel): ?>
    <details<?= $data['reason'] !== '' ? ' open' : '' ?>>
      <summary>Cancel immediately for good cause?</summary>
      <label for="<?= $id('reason') ?>">Reason
        <textarea id="<?= $id('reason') ?>" name="reason" rows="3" maxlength="2000"><?= esc($data['reason']) ?></textarea>
        <small>Without a reason your subscription ends at the end of the paid period.</small>
      </label>
    </details>
    <?php endif ?>

    <!-- people leave this empty -->
    <div class="visually-hidden" aria-hidden="true">
      <label for="<?= $id('website') ?>">Website</label>
      <input type="text" id="<?= $id('website') ?>" name="website" tabindex="-1" autocomplete="off">
    </div>

    <input type="submit" name="contract_request" class="danger" value="<?= $cancel ? 'Cancel now' : 'Confirm withdrawal' ?>" data-pirsch-event="<?= $cancel ? 'Cancel Contract' : 'Withdraw Contract' ?>">
  </form>
</section>
<?php endif ?>
