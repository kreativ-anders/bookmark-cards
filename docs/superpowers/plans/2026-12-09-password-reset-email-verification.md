# Password reset, email verification and mail budget Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Users can reset a forgotten password by mail code and confirm their email address by link, and no request pattern can make the site send more mails than a fixed budget.

**Architecture:** Three small Kirby plugins with static classes that hold the logic (testable with Pest): `mail-guard` (limits, budget, replaced `email` component), `email-verification` (token, link route, user hook), `password-reset` (wraps Kirby's `password-reset` challenge). Controllers and templates stay thin; the form flows are covered by Cypress.

**Tech Stack:** PHP 8.5, Kirby 6.0.2, Pest, Cypress, SMTP2GO via Kirby `email.transport`.

**Spec:** `docs/superpowers/specs/2026-12-09-password-reset-email-verification-design.md`

## Global Constraints

- No breaking changes: existing routes, form fields (`email`, `password`, `current_password`, `update`, `delete`, `login`, `register`, `bc_hp`), selectors and asset paths stay as they are. Existing accounts keep working without any action.
- Verification restricts nothing.
- Limits (options `kreativ-anders.mail-guard.*`, defaults): `perIp` 3 per hour, `perAddress` 3600 s between mails per address and kind, `perHour` 50, `perDay` 200, `perMonth` 900, `verifyShare` 0.5, `minSeconds` 2.
- Never send to reserved domains: `example.com`, `example.net`, `example.org` (and subdomains), TLDs `.test`, `.invalid`, `.localhost`, `.example`.
- No plain email addresses or IPs in cache files: keys are sha256 hashes (IP via `$kirby->visitor()->ip(hash: true)`).
- Reset response never depends on whether an account exists.
- Tests never send real mail: `Kirby\Email\Email::$debug = true` in every test.
- UI copy in English; contact link `https://kreativ-anders.de/kontakt`.
- `site/config/config.php` holds placeholders only; README and legal pages name no concrete limits.
- Reset code valid 10 min (Kirby default), verification link valid 24 h, token 48 random characters stored as sha256.
- Commits: gitmoji subject like the repo history, ending with `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.

## Review Focus

1. **Reloading or going back on `/reset` step 2** — the user expects the code form again, not a crash or step 1 while the code is still valid. (Task 5: test that `PasswordReset::pending()` stays true after `request()` until `complete()` or timeout.)
2. **Code typed with or without the space (`123 456` / `123456`) or with surrounding whitespace** — both must work. (Task 5: test both forms.)
3. **Clicking an old verification link after requesting a new one, or clicking the valid link twice** — old link: "invalid or expired"; second click on the valid link: harmless, still verified. (Task 3: tests.)
4. **Admin saves the user in the Panel** — the hidden token fields and the bookmarks must survive the save. (Task 3: test that `update()` with only `emailVerified` keeps `emailVerifyToken`.)
5. **Mail transport fails (SMTP down)** — registration and the account page must not show an error page; reset shows the normal message. (Task 2: test that a throwing transport inside the component is caught by the callers in Tasks 3–5; each caller wraps the send in try/catch and logs.)

---

### Task 1: MailGuard limits

**Files:**
- Create: `site/plugins/mail-guard/index.php` (plugin registration, options, autoload of the class)
- Create: `site/plugins/mail-guard/MailGuard.php`
- Modify: `tests/Pest.php` (set `Kirby\Email\Email::$debug = true` and reset `Email::$emails = []` in `beforeEach`; set `$_SERVER['REMOTE_ADDR'] = '203.0.113.10'` before the App is created so the visitor has an IP)
- Test: `tests/Feature/MailGuardTest.php`

**Interfaces:**
- Produces (all static on `MailGuard`):
  - `check(string $kind, string $email): string` — `$kind` is `'reset'` or `'verify'`. Returns `'ok'`, `'ip'`, `'address'` or `'paused'`. Order: paused (via `budgetLeft($kind)`) → per IP → per address. Every call that passes the paused check counts for the IP; the address is recorded only on `'ok'`.
  - `isBot(): bool` — true if `get('bc_hp')` is non-empty, or the session value `mail-guard.form` is missing or less than `minSeconds` old.
  - `stampForm(): void` — writes `time()` to session key `mail-guard.form`.
  - `isReserved(string $email): bool`
  - `budgetLeft(string $kind = 'reset'): bool` — false when hour/day/month counters reached; for `'verify'` the hour and day limits are multiplied by `verifyShare` (floor).
  - `record(): void` — counts one sent mail in the hour, day and month windows.
  - `markPaused(): void`, `pausedSince(): ?int` — first blocked send time in the current window.
  - `sentThisMonth(): int`, `limit(string $window): int` (`'hour'|'day'|'month'`).
- Cache: `kirby()->cache('kreativ-anders.mail-guard')` (enable plugin cache in the plugin options), keys `ip.<hash>.<YmdH>`, `addr.<kind>.<hash>`, `sent.h.<YmdH>`, `sent.d.<Ymd>`, `sent.m.<Ym>`, `paused.<YmdH>`; TTLs in minutes matching the window.

- [ ] **Step 1: Write the failing tests** in `tests/Feature/MailGuardTest.php`:
  - `it('allows the first request')` → `check('reset','jane@kreativ-anders.de')` is `'ok'`.
  - `it('allows one mail per address and hour')` → second `check('reset', same)` is `'address'`; `check('verify', same)` is `'ok'` (kinds are separate); address is case-insensitive (`JANE@…` → `'address'`).
  - `it('limits requests per ip')` → after 3 calls with 3 different addresses the 4th returns `'ip'`.
  - `it('pauses when the hourly budget is used up')` → call `record()` 50 times, then `budgetLeft()` false and `check()` `'paused'`; `budgetLeft('verify')` false already after 25.
  - `it('honours the day and month budget')` → set the day counter to 200 / month to 900 via `record()` loop or option override (`perDay` => 2), assert `budgetLeft()` false.
  - `it('detects bots')` → honeypot: clone app with request body `['bc_hp' => 'x']` → `isBot()` true; no stamp → true; stamp 1 s ago (session set `time()-1`) → true; stamp 5 s ago → false.
  - `it('knows reserved domains')` → true for `a@example.com`, `a@sub.example.org`, `a@x.test`, `a@x.invalid`, `a@localhost`/`a@x.localhost`, `a@x.example`; false for `a@kreativ-anders.de`, `a@example.co`.
  - `it('stores no plain addresses')` → after `check('reset','jane@kreativ-anders.de')`, no file under `$this->tmp . '/cache'` contains `jane`.
- [ ] **Step 2: Run** `vendor/bin/pest tests/Feature/MailGuardTest.php` — expected: FAIL (class MailGuard not found).
- [ ] **Step 3: Implement** `MailGuard` with the interface above and register the plugin `kreativ-anders/mail-guard` with `options` (`cache` => true plus the limit defaults from Global Constraints).
- [ ] **Step 4: Run** `vendor/bin/pest` — expected: all tests pass (the whole suite, since `Pest.php` changed).
- [ ] **Step 5: Commit** `🛡️ Mail guard: limits per IP, address and site budget`.

### Task 2: Budget enforced for every mail

**Files:**
- Modify: `site/plugins/mail-guard/index.php` (add `'components' => ['email' => …]`)
- Test: `tests/Feature/MailGuardTest.php`

**Interfaces:**
- Consumes: `MailGuard::isReserved`, `budgetLeft`, `record`, `markPaused`.
- Produces: replaced Kirby `email` component `function (App $kirby, array $props = [], bool $debug = false): Kirby\Email\Email`. Behaviour: if any recipient in `$props['to']` is reserved → return `new Kirby\Email\PHPMailer($props, true)` (not sent, not counted). Else if `!MailGuard::budgetLeft()` → `markPaused()`, `error_log('mail-guard: budget exhausted, mail not sent')` once per window, return the not-sent mail. Else → `record()` and return `new Kirby\Email\PHPMailer($props, $debug)`.
- Note: with `Email::$debug = true` (tests) PHPMailer collects the mail in `Email::$emails` instead of sending; with `$debug = true` passed in, it neither sends nor collects. Tests rely on that difference.

- [ ] **Step 1: Write the failing tests:**
  - `it('sends and counts a normal mail')` → `kirby()->email([... 'to' => 'jane@kreativ-anders.de' ...])` → `Email::$emails` has 1 entry, `sentThisMonth()` is 1.
  - `it('never sends to reserved domains')` → to `jane@example.com` → `Email::$emails` empty, `sentThisMonth()` 0.
  - `it('stops sending when the budget is used up')` → option `perHour` => 1; two mails → `Email::$emails` has 1, `pausedSince()` not null.
- [ ] **Step 2: Run** `vendor/bin/pest tests/Feature/MailGuardTest.php` — expected: the three new tests FAIL.
- [ ] **Step 3: Implement** the component in the plugin registration.
- [ ] **Step 4: Run** `vendor/bin/pest` — expected: PASS.
- [ ] **Step 5: Commit** `🛡️ Mail guard: hard budget and reserved domains for every mail`.

### Task 3: Email verification core, link route, Panel toggle

**Files:**
- Create: `site/plugins/email-verification/index.php`, `site/plugins/email-verification/EmailVerification.php`
- Modify: `site/blueprints/users/user.yml` (meta tab: `emailVerified` toggle labelled "Email verified", text `[Not verified, Verified]`; `emailVerifyToken` and `emailVerifyExpires` as `type: hidden`)
- Test: `tests/Feature/EmailVerificationTest.php`

**Interfaces:**
- Consumes: `MailGuard::check('verify', $email)`, the email component from Task 2.
- Produces (static on `EmailVerification`):
  - `isVerified(User $user): bool` — `$user->emailVerified()->toBool()`.
  - `send(User $user): string` — returns `MailGuard::check` result; on `'ok'`: new token (`Str::random(48, 'alphaNum')`), store `emailVerifyToken` = sha256, `emailVerifyExpires` = `time() + 86400` via `impersonate('kirby')`, send plain-text mail (from/fromName from `auth.challenge.email.*`, subject "Confirm your email for Bookmark.cards", body with `url()`. Link: `url('verify', ['query' => ['user' => $id, 'token' => $token]])`). Transport exceptions are caught and logged; return `'ok'` anyway (the token is stored, the user can request again). Already verified → returns `'verified'` without mail.
  - `verify(string $userId, string $token): bool` — user by id, `hash_equals`, not expired → `markVerified()`. Already verified with no token → true.
  - `markVerified(User $user, bool $verified = true): void` — sets `emailVerified`, clears both token fields.
- Hook `user.changeEmail:after` → `markVerified($newUser, false)`.
- Route `verify` (GET): calls `verify(get('user'), get('token'))`, stores flash message in session key `user.success` (logged in, success) or `login.alert` and redirects to `/user` or `/login`. Messages: "Your email address is verified." / "This link is invalid or expired. You can request a new one on your account page."

- [ ] **Step 1: Write the failing tests:**
  - `it('treats existing accounts as not verified')` → `registerUser('jane@kreativ-anders.de')` → `isVerified` false.
  - `it('sends a link and verifies with it')` → `send()` returns `'ok'`, `Email::$emails[0]` body contains `/verify?user=`; extract token by regex; `verify($id, $token)` true; `isVerified` true; token fields empty.
  - `it('rejects wrong, expired and replaced tokens')` → wrong token false; set `emailVerifyExpires` to `time()-1` → false; send twice (second send after clearing the per-address limit by option `perAddress` => 0) → first token false, second true.
  - `it('accepts the valid link twice')` → second `verify` with same args true.
  - `it('keeps the token when only the toggle is saved')` → `update(['emailVerified' => false])` keeps `emailVerifyToken`.
  - `it('forgets verification when the email changes')` → verified user, `changeEmail('new@kreativ-anders.de')` → `isVerified` false.
  - `it('does not send to verified users')` → `send()` returns `'verified'`, no mail.
  - `it('has the toggle in the Panel')` → user blueprint field `emailVerified` exists with type `toggle`.
  Note: test users need a non-reserved domain (`@kreativ-anders.de`), otherwise Task 2 swallows the mail.
- [ ] **Step 2: Run** `vendor/bin/pest tests/Feature/EmailVerificationTest.php` — expected: FAIL.
- [ ] **Step 3: Implement** plugin, class, hook, route, blueprint fields.
- [ ] **Step 4: Run** `vendor/bin/pest` — expected: PASS.
- [ ] **Step 5: Commit** `✉️ Email verification by link, Panel toggle`.

### Task 4: Verification on the account page and after registration

**Files:**
- Modify: `site/controllers/user.php` (new branch `elseif ($kirby->request()->is('post') && get('verify'))`, before the existing `update` branch is untouched; calls `EmailVerification::send($kirby->user())`, maps result to messages; also `MailGuard::stampForm()` on every GET)
- Modify: `site/templates/user.php` (in section "Email", below the existing form: status line and, when not verified, a small form with CSRF, honeypot `bc_hp` and submit `name="verify"` value "Send verification link")
- Modify: `site/controllers/register.php` (after the user is created and logged in, before `go('/#welcome')`: if `MailGuard::budgetLeft('verify')` then `EmailVerification::send($user)` in try/catch)
- Modify: `site/controllers/login.php` + `site/templates/login.php` (show `login.alert` flash from Task 3 via the existing `alert` snippet)
- Test: `cypress/e2e/email-verification.cy.js`

**Interfaces:**
- Consumes: `EmailVerification::send/isVerified`, `MailGuard::isBot/stampForm`.
- Messages on the account page: `'ok'` → success "We sent you a link. Please check your inbox."; `'address'` → "We already sent you a link. Please check your inbox and spam folder."; `'ip'` → "Too many requests. Please try again in an hour."; `'paused'` → "Sending emails is paused right now. Please try again later or <a href=\"https://kreativ-anders.de/kontakt\">contact us</a>." (check that the `alert` snippet allows this link, otherwise render the link next to the message); bot → same text as `'ok'`.

- [ ] **Step 1: Write the failing Cypress test** `email-verification.cy.js`: register a fresh `@example.com` user (`cy.register`), visit `/user`, expect text "Not verified" and a button "Send verification link"; wait 2 s, click it, expect "We sent you a link"; existing selectors `input[name="email"]`, `#password`, `input[name="update"]` still present.
- [ ] **Step 2: Run** `unset ELECTRON_RUN_AS_NODE; npx cypress run --spec cypress/e2e/email-verification.cy.js` — expected: FAIL.
- [ ] **Step 3: Implement** controller and template changes as above.
- [ ] **Step 4: Run** the Cypress spec and `npx cypress run --spec cypress/e2e/auth.cy.js` (unchanged auth flows) — expected: PASS; then `vendor/bin/pest` — PASS.
- [ ] **Step 5: Commit** `✉️ Verification status and link on the account page, link after registration`.

### Task 5: Password reset

**Files:**
- Create: `site/plugins/password-reset/index.php`, `site/plugins/password-reset/PasswordReset.php`
- Create: `content/reset/reset.txt` (Title: Reset password, Text: short intro), `site/blueprints/pages/reset.yml` (like `login.yml`), `site/controllers/reset.php`, `site/templates/reset.php`
- Modify: `site/templates/login.php` (footer: add "Forgot password? <a href=\"…/reset\">Reset it</a>" as its own line; the register line stays)
- Test: `tests/Feature/PasswordResetTest.php`, `cypress/e2e/password-reset.cy.js`

**Interfaces:**
- Consumes: `MailGuard::check('reset', …)`, `isBot`, `stampForm`, `EmailVerification::markVerified`.
- Produces (static on `PasswordReset`):
  - `request(string $email): string` — `MailGuard::check('reset', $email)`; on `'ok'` → `kirby()->auth()->createChallenge($email, false, 'password-reset')` in try/catch (log). Returns the check result.
  - `pending(): bool` — session has `kirby.challenge.email` and mode `password-reset` and timeout not passed.
  - `complete(string $code, string $password): string` — `'password'` if `mb_strlen < 8` (checked first); trims code; `verifyChallenge($code)` → on success `changePassword`, `session()->remove('kirby.resetPassword')`, `EmailVerification::markVerified($user)` → `'ok'`. `ChallengeTimeoutException` or no challenge → `'expired'`; any other exception → `'code'`.
- Controller: GET → `stampForm()`; POST `request` (field `email`) → bot → show step 2 with the success text; otherwise `request()` and map: `'ok'`/`'address'` → step 2 with "If an account exists for this address, we sent you a code. It is valid for 10 minutes." (`'address'` adds "If you didn't get it, check your spam folder."); `'ip'` → step 1 with "Too many requests. Please try again in an hour."; `'paused'` → step 1 with the paused message + contact link. POST `complete` (fields `code`, `password`) → `'ok'` → `go('/')` with session flash; `'password'` → "Please enter an eight character password"; `'code'` → "Invalid or expired code."; `'expired'` → step 1 with "The code has expired. Please request a new one." Step 2 is shown whenever `pending()` is true. Logged-in users → `go('/')`. Link "Send a new code" → `?restart=1` clears the challenge (`auth()->logout()` is not needed; use `session()->remove` for `kirby.challenge.*` keys via `kirby()->auth()->challenges()->clear(session())` if public, else remove the keys).

- [ ] **Step 1: Write the failing Pest tests:**
  - `it('sends a code and resets the password')` → `registerUser('jane@kreativ-anders.de','OldPassword1')`; `request(...)` `'ok'`; code from `Email::$emails[0]` body by `/(\d{3}) (\d{3})/`; `complete($code, 'NewPassword1')` `'ok'`; `validatePassword('jane@…','NewPassword1')` succeeds; user is verified; session has no `kirby.resetPassword`.
  - `it('accepts the code without space and with whitespace')` → `complete(' 123456 ' style)` `'ok'`.
  - `it('answers the same for unknown addresses')` → `request('nobody@kreativ-anders.de')` `'ok'`, no mail, `pending()` true.
  - `it('sends only one code per hour per address')` → second `request` `'address'`, still 1 mail.
  - `it('rejects a wrong code')` → `'code'`, password unchanged.
  - `it('checks the password before the code')` → `complete($validCode, 'short')` `'password'`, then `complete($validCode, 'NewPassword1')` `'ok'`.
  - `it('stays pending until done')` → after `request` `pending()` true; after `complete` ok → false.
  - `it('expires the code')` → option `auth.challenge.timeout` => 1, sleep 2 → `'expired'`.
- [ ] **Step 2: Run** `vendor/bin/pest tests/Feature/PasswordResetTest.php` — expected: FAIL.
- [ ] **Step 3: Implement** class, plugin, page, blueprint, controller, template (two forms like `login.php`, `autocomplete="one-time-code"` and `inputmode="numeric"` for the code, `autocomplete="new-password"`), login link.
- [ ] **Step 4: Write Cypress** `password-reset.cy.js`: login page has link "Reset it" to `/reset`; `/reset` shows email field; after 2 s submit `jane@example.com` → shows "If an account exists" and the code + password fields; wrong code `000000` with a valid password → "Invalid or expired code."
- [ ] **Step 5: Run** `vendor/bin/pest` and `unset ELECTRON_RUN_AS_NODE; npx cypress run` — expected: PASS (all specs).
- [ ] **Step 6: Commit** `🔑 Password reset by email code`.

### Task 6: Panel tiles, config, docs

**Files:**
- Modify: `site/plugins/panel-stats/index.php` (site methods), `site/plugins/panel-stats/README.md`, `site/blueprints/dashboard/users.yml`
- Modify: `site/config/config.bookmark-cards.localhost.php` (`'kreativ-anders.mail-guard.perIp' => 1000` with comment like `registerLimit`)
- Modify: `content/privacy/default.txt` (SMTP2GO as processor for reset and verification mails), `README.md` (options `kreativ-anders.mail-guard.*` by name only, `email.transport` + `auth.challenge.email.from` needed in `config.<host>.php`)
- Test: `tests/Feature/PanelStatsTest.php` (create if missing) or extend an existing panel test

**Interfaces:**
- Consumes: `MailGuard::sentThisMonth`, `limit('month')`, `pausedSince`, `EmailVerification::isVerified`.
- Produces site methods: `verifiedUsers(): int`, `verifiedUsersInfo(): string` (e.g. "40% of all users"), `mailsThisMonth(): string` ("12 / 900"), `mailsInfo(): string` ("Paused since 09.12. 14:32" or "this month"), `mailsTheme(): string` (`positive`, `notice` above 80 %, `negative` when paused or at limit).
- Tiles in the `users` stats: "Verified Users" (icon `check`) and "Emails" (icon `email`, theme `{{ site.mailsTheme }}`).

- [ ] **Step 1: Write the failing tests** for the five site methods (two users, one verified → `verifiedUsers()` 1, info "50%…"; `record()` × 720 → theme `notice`; `markPaused()` → `negative` and info starts with "Paused since").
- [ ] **Step 2: Run** — expected: FAIL.
- [ ] **Step 3: Implement** methods, tiles, config line, privacy text, README.
- [ ] **Step 4: Run** `vendor/bin/pest` — expected: PASS. Open the Panel (Users › Statistics) locally and check both tiles render.
- [ ] **Step 5: Commit** `📊 Panel tiles for verified users and mail budget, docs`.
