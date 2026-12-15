# Bookmark.cards

Bookmark.cards is a free, privacy-friendly bookmark manager. Each link is saved as a card, and if the title names a known brand, the card shows its logo on a soft brand color. Tags, instant search, JSON and CSV export, offline use, light and dark mode, and no tracking cookies.

Built with [Kirby CMS](https://getkirby.com) 6, a small custom stylesheet (no CSS framework) and Stripe (via the local `memberkit` plugin).

## Setup

Requirements: PHP 8.4+ (Composer resolves dependencies for PHP 8.4, see `config.platform`), Composer, Node.js

```bash
git clone https://github.com/kreativ-anders/bookmark-cards.git
cd bookmark-cards
composer install   # Kirby, Stripe (+ Pest for development)
npm ci             # esbuild, fonts (@fontsource), Cypress
```

Local configuration (Stripe keys, tiers) goes into `site/config/config.<host>.php`, e.g. `config.bookmark-cards.localhost.php` (git-ignored).

The first account of an installation must be an admin (Kirby 6), registrations only work once one exists. The Panel installer is disabled (`panel.install`), so create it on the command line. Set the host, so `config.<host>.php` with the Stripe keys is loaded (every account gets a Stripe customer):

```bash
php -r '$_SERVER["SERVER_NAME"] = "bookmark-cards.localhost"; require "kirby/bootstrap.php"; $k = new Kirby\Cms\App(); $k->impersonate("kirby", fn () => $k->users()->create(["email" => "admin@example.com", "role" => "admin", "password" => "…"]));'
```

### Deployment

```bash
composer install --no-dev
```

Production settings go into the git-ignored `site/config/config.<domain>.php` on the server. Keep `debug` off there (default) and set long random secrets for `content.salt` (media and preview URLs) and `cookie.key` (cookie signatures):

```php
'content' => ['salt' => '…'],  // e.g. php -r 'echo bin2hex(random_bytes(32));'
'cookie'  => ['key'  => '…'],
```

The cancellation and withdrawal buttons on `/cancel` are mailto links with a prepared subject and text (`site/plugins/contract-requests`), sent to `bookmark.cards.cancel@kreativ-anders.de` (option `kreativ-anders.contract-requests.to`). The address is masked in the HTML and only turned into a link by `assets/js/main.js` when the button is used. The server sends no mail for these.

Password reset (`/reset`, `site/plugins/password-reset`) and email verification (`/verify`, `site/plugins/email-verification`) do send mail. `config.<host>.php` needs an SMTP transport (`email.transport`) and a sender on a verified domain (`auth.challenge.email.from`, `auth.challenge.email.fromName`). Every mail passes `site/plugins/mail-guard`: limits per IP, per address and a budget for the whole site (options `kreativ-anders.mail-guard.*`, defaults in its `index.php`). Mail to reserved test domains like `example.com` is never sent. When the budget is used up, the Panel shows it under Users › Statistics.

Changing `cookie.key` invalidates existing login cookies once. The Panel runs without the Vue template compiler (`panel.vue.compiler => false`), so Panel plugins must ship precompiled.

`kirby/` and `vendor/` are not committed. Built assets (`assets/css/main.min.css`, `assets/js/main.min.js`, `offline.min.js`) are committed, so no Node.js is needed on the server.

## Assets

CSS and JS are built with esbuild (`build.mjs`):

```bash
npm run build   # one-off
npm run watch   # rebuild on change
```

- `assets/css/main.css` → `main.min.css` (custom design tokens, light + dark mode, WCAG 2.2 AA contrast); fonts Geist + Instrument Serif are self-hosted from npm → `assets/css/fonts/`
- The CSS targets existing IDs/classes used by `main.js`, `offline.js` and Cypress (e.g. `#bookmarks`, `#s_title`, `.card-title`, `span.tag`, `button.edit`, `#changeModal`) – keep them stable
- `assets/js/pico-modal.js` + `assets/js/main.js` → `main.min.js`
- `offline.js` → `offline.min.js`

## Brand Logos

Logos live in `assets/brand-names/*.svg` (see its README for the SVG guideline). The `brands` plugin (`site/plugins/brands`) matches them to bookmarks server-side — no CSS generation needed:

- Bookmark title and file names are normalized to lowercase `a-z`
- The **longest** file name contained in the title wins (`DEVK` → `devk.svg`, not `dev.svg`)
- `site()->brandLogo($title)` returns the logo URL, `/brands.json` serves all logos for the offline page

New SVGs in `assets/brand-names` are picked up automatically.

`npm run logos` optimizes them (SVGO, embedded raster images → downscaled WebP); pass file names to optimize only new ones, e.g. `npm run logos -- github.svg`.

Brand coverage (logos available, bookmarks without logo, suggested file names) is shown in the panel under **Site → Brands**.

## Test

```bash
composer test     # Pest: Stripe integration (offline, fake Stripe client), brand logos, panel stats
npm run cy:test   # Cypress e2e against a running site (Stripe test mode)
```

Cypress uses `http://bookmark-cards.localhost` by default. Override it with `CYPRESS_BASE_URL`, e.g. for PHP's built-in server:

```bash
php -S bookmark-cards.localhost:8000 kirby/router.php
CYPRESS_BASE_URL=http://bookmark-cards.localhost:8000 npm run cy:test
```

CI (`.github/workflows/ci.yml`) runs on every pull request, including Dependabot: Pest on PHP 8.4 and 8.5, a check that the committed `*.min.*` files match `npm run build`, and the Cypress suite against PHP's built-in server with [stripe-mock](https://github.com/stripe/stripe-mock) instead of Stripe (option `kreativ-anders.memberkit.apiBase`), so no secrets are needed.

In VS Code's integrated terminal run `env -u ELECTRON_RUN_AS_NODE npm run cy:test` (VS Code sets `ELECTRON_RUN_AS_NODE=1`, which prevents Cypress from starting). Kirby blocks an IP after 10 failed logins per hour — when running the suite often, raise `'auth' => ['trials' => 100]` in your local config.

## License

Bookmark.cards is source available under the [Functional Source License, Version 1.1, MIT Future License](LICENSE.md) (FSL-1.1-MIT). You may read, self-host for your own use, change and contribute to the code. Offering it as a competing commercial service is not permitted. Each version becomes MIT licensed two years after it is released.

Not covered by this license:

- Kirby CMS has its own license, see [getkirby.com/license](https://getkirby.com/license).
- The brand logos in `assets/brand-names` are trademarks of their respective owners and are shown for illustration only.

## Support

In case you like Bookmark.cards or host it yourself consider supporting kreativ-anders by donating via [PayPal](https://paypal.me/kreativanders) or becoming a **GitHub Sponsor**.
