<section class="container feature">
  <h2><mark>Feature #4</mark> Export or delete anytime</h2>
  <dl>
    <dt>JSON and CSV export</dt>
    <dd>Download every bookmark for a backup or a move to another tool.</dd>
    <dt>Full deletion</dt>
    <dd>Remove single bookmarks or your whole account with all its data.</dd>
  </dl>
  <picture>
    <source srcset="/assets/images/feature-export.webp?v=<?= @filemtime(kirby()->root('index') . '/assets/images/feature-export.webp') ?: 0 ?>" type="image/webp">
    <img src="/assets/images/feature-export.png?v=<?= @filemtime(kirby()->root('index') . '/assets/images/feature-export.png') ?: 0 ?>" width="1280" height="720" loading="lazy" alt="Account settings with export buttons for JSON and CSV">
  </picture>
</section>
