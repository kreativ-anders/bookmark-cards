<section class="container feature">
  <h2><mark>Feature #3</mark> Brand logos, no page screenshots</h2>
  <p>Write GitHub, Notion or Stripe in the title and the card shows that logo. More than <?= count(glob(kirby()->root('assets') . '/brand-names/*.svg')) ?> brands are included, and links without one get a plain title card. Bookmark.cards never loads the pages you save to make a preview.</p>
  <dl>
    <dt>Easy to spot</dt>
    <dd>Find a link by its logo and color.</dd>
    <dt>Open logo collection</dt>
    <dd>Missing a brand? Add the logo on <a href="https://github.com/kreativ-anders/bookmark-cards/tree/main/assets/brand-names">GitHub</a> or open an issue.</dd>
  </dl>
  <picture>
    <source srcset="/assets/images/feature-brands.webp?v=<?= @filemtime(kirby()->root('index') . '/assets/images/feature-brands.webp') ?: 0 ?>" type="image/webp">
    <img src="/assets/images/feature-brands.png?v=<?= @filemtime(kirby()->root('index') . '/assets/images/feature-brands.png') ?: 0 ?>" width="1280" height="720" loading="lazy" alt="Grid of bookmark cards showing brand logos like GitHub, Kirby, Stripe and Notion">
  </picture>
</section>
