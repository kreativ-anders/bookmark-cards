<?php snippet('header') ?>

<main class="container account-page">
  <article>
    <header>
      <h1>Reset password</h1>
      <p><?= $page->text()->escape() ?></p>
    </header>

    <?php snippet('alert', ['alert' => $alert, 'success' => $success]) ?>
    <?php snippet('mail-paused', ['paused' => $paused]) ?>

    <?php if ($step === 'code'): ?>
    <form action="<?= $page->url() ?>" method="POST">
      <input type="hidden" name="csrf" value="<?= csrf() ?>">
      <label for="reset-email">
        Email
        <input type="email" id="reset-email" name="email" value="<?= esc($email, 'attr') ?>" autocomplete="username" readonly>
      </label>
      <label for="code">
        Code from the email
        <input type="text" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" placeholder="123 456" required autofocus>
      </label>
      <label for="password">
        New password
        <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" required>
      </label>
      <input type="submit" name="complete" value="Set new password" data-pirsch-event="Password Reset Completed">
    </form>
    <?php if ($next !== null): ?>
    <p><small>No email? Check your spam folder. You can request a new code in about <?= max(1, (int)ceil(($next - time()) / 60)) ?> minutes.</small></p>
    <?php else: ?>
    <p><small>No email? Check your spam folder or <a href="<?= $page->url() ?>?restart=1">send a new code</a>.</small></p>
    <?php endif ?>
    <?php else: ?>
    <form action="<?= $page->url() ?>" method="POST">
      <input type="hidden" name="csrf" value="<?= csrf() ?>">
      <?php snippet('honeypot') ?>
      <label for="email">
        Email
        <input type="email" id="email" name="email" autocomplete="email" required autofocus>
      </label>
      <input type="submit" name="request" value="Send code" data-pirsch-event="Password Reset Requested">
    </form>
    <?php endif ?>

    <footer>
      Remembered it? <a href="<?= url('login') ?>">Back to login</a>
    </footer>
  </article>
</main>

<?php snippet('footer') ?>
