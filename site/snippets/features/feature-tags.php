<section class="container feature">
  <h2><mark>Feature #1</mark> Organize bookmarks with tags</h2>
  <dl>
    <dt>Tags on every card</dt>
    <dd>Give a link several tags and browse by topic.</dd>
    <dt>Top tags at a glance</dt>
    <dd>Your most used tags sit in the navigation, one click away.</dd>
    <dt>Tags plus search</dt>
    <dd>Pick a tag, then type to narrow it down.</dd>
  </dl>
  <picture>
    <source srcset="/assets/images/active-tag.webp?v=<?= @filemtime(kirby()->root('index') . '/assets/images/active-tag.webp') ?: 0 ?>" type="image/webp">
    <img src="/assets/images/active-tag.png?v=<?= @filemtime(kirby()->root('index') . '/assets/images/active-tag.png') ?: 0 ?>" width="1280" height="720" loading="lazy" alt="Bookmark grid filtered by the tag dev, with the selected tag highlighted">
  </picture>
</section>
