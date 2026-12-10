<?php
/**
 * Shown when the mail budget is used up (site/plugins/mail-guard): the user can still reach us
 * @var bool $paused
 */
?>
<?php if (!empty($paused)): ?>
<div class="alert alert-error" role="alert">
  <p>Sending emails is paused right now. Please try again later or <a href="https://kreativ-anders.de/kontakt" target="_blank" rel="noopener">contact us</a>.</p>
</div>
<?php endif ?>
