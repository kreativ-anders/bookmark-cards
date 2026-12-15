<?php
// rendered as HTML and as FAQPage structured data from the same list
$faqs = [
  ['What is Bookmark.cards?',
   'A free bookmark manager for the browser, made by kreativ-anders, a one-person studio in Germany. Each link becomes a card with tags and search, and known brands get their logo.'],
  ['Is Bookmark.cards free?',
   'Yes. The free plan stores up to ' . option('noPremiumLimit') . ' bookmarks with all core features. Premium removes the limit, and you can cancel it anytime in your settings.'],
  ['What happens when I reach the free limit?',
   'Everything you saved stays, and you can still open, search and export it. The next link you add becomes an upgrade card, and editing pauses until you delete a card or go Premium.'],
  ['How is my data protected?',
   'Bookmark.cards stores your email address, a hash of your password, your bookmarks and a few account details listed on the Privacy page. It never loads the pages you save. Stripe handles payments.'],
  ['Can I bring my bookmarks from another tool?',
   'Not in the app yet. You add links one at a time, and the app warns you about duplicates. You can export everything as JSON or CSV at any time.'],
  ['How do the brand logos on the cards work?',
   'If the title or link names a known brand, such as GitHub or Notion, the card shows its logo. Links without a known brand get a plain title card. Anyone can add logos on GitHub.'],
];
?>
<section id="faq" class="container">
  <h2>Frequently asked questions</h2>
  <?php foreach ($faqs as [$question, $answer]): ?>
  <details>
    <summary><h3><?= esc($question) ?></h3></summary>
    <p><?= esc($answer) ?></p>
  </details>
  <?php endforeach ?>
  <p><a id="faq-register" role="button" class="primary" href="<?= url('register') ?>" data-pirsch-event="Open Register Modal" data-pirsch-meta-source="FAQ">Start free</a></p>
</section>

<script type="application/ld+json">
<?= json_encode([
  '@context'   => 'https://schema.org',
  '@type'      => 'FAQPage',
  'mainEntity' => array_map(fn ($faq) => [
    '@type'          => 'Question',
    'name'           => $faq[0],
    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq[1]],
  ], $faqs),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?>

</script>
