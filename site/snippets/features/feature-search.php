<section class="container feature">
  <h2><mark>Feature #2</mark> Search as you type</h2>
  <dl>
    <dt>One bar to add and search</dt>
    <dd>Type a title, URL or tag and the grid filters instantly.</dd>
    <dt>Duplicate detection</dt>
    <dd>Before you save a link twice, the card you already have shows up.</dd>
    <dt>Runs in your browser</dt>
    <dd>Filtering happens on your device, so there is no waiting.</dd>
  </dl>
  <picture>
    <source srcset="/assets/images/feature-search.webp?v=<?= @filemtime(kirby()->root('index') . '/assets/images/feature-search.webp') ?: 0 ?>" type="image/webp">
    <img src="/assets/images/feature-search.png?v=<?= @filemtime(kirby()->root('index') . '/assets/images/feature-search.png') ?: 0 ?>" width="1280" height="720" loading="lazy" alt="Typing into the search bar filters the bookmark cards instantly">
  </picture>
</section>
