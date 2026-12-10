# Password reset, email verification and mail budget

Date: 2026-12-09 · Status: approved by the operator · 2026-12-10: mail provider switched from SMTP2GO to Brevo (EU)

## Why

Users who forget their password have no way back in today. Mail now works via SMTP2GO (bookmark.cards is a
verified sender domain, credentials in the git-ignored host configs, local and production). Since the site can
send mail, accounts can also confirm their email address.

The operator's priorities, in their words: user-friendliness first, and at the same time maximum protection
against abuse. A script that keeps requesting reset mails must not get through, and nothing may lead to a large
SMTP2GO bill.

## Goals

1. **Password reset** without login: email → 6-digit code by mail → code + new password → logged in.
2. **Email verification**, information only: the account page shows "Verified" / "Not verified" and offers a
   button to send a verification link. New registrations get that link automatically.
3. **Admin override**: in the Panel the admin marks a user as verified (or not) by hand.
4. **Mail protection**: several layers so that no request pattern can send more mails than a fixed budget.
5. **Visibility**: users see a clear message with a contact link when mail is paused; the operator sees it in
   the Panel without reading server logs.

## Non-goals

- Verification restricts nothing. Unverified accounts work exactly as today (login, bookmarks, checkout,
  reset).
- No captcha for now (ALTCHA is the fallback if abuse shows up, see "Later").
- No 2FA, no login by code, no Panel password reset for admins, no HTML mails, no warning mail to the operator
  (it would have to bypass the budget).

## Anti-goals (failure even if it works)

- An existing account loses access or must do something new (hard no-breaking-changes rule).
- The reset form reveals whether an address has an account.
- The site sends more mails than the budget, whatever the request pattern.
- Tests or Cypress send real mails through SMTP2GO.
- A normal user hits a captcha, a puzzle or an unexplained error.

## Constraints

- Kirby 6.0.2. Existing routes, form fields, selectors and asset paths stay unchanged.
- `site/config/config.php` is in git: placeholders only. Secrets stay in `config.<host>.php` (already filled in
  locally and on production by the operator).
- English UI, styled like the existing account pages (`account-page`, `alert` snippet). Light/dark + WCAG AA.
- Plain-text mails from `noreply@bookmark.cards` (option `auth.challenge.email.from`).
- Contact link for users: `https://kreativ-anders.de/kontakt` (already used in imprint and privacy).
- Public docs (README, legal pages) mention no concrete limits (generic-docs rule).

## Approaches considered

**Verification method** (operator picked the link: "simpler for the user")

1. **Link in the mail (chosen).** One click, works on another device, the automatic mail after registration
   doesn't interrupt anything.
2. 6-digit code on the account page. Needs the user logged in on that page; awkward after registration.
3. Kirby's built-in code challenge. Its verification logs the user in again and the mail speaks of a
   "login code".

**Password reset** (operator approved Kirby's defaults)

Kirby's built-in `password-reset` challenge: `createChallenge($email, false, 'password-reset')` and
`verifyChallenge($code)`. Kirby hides whether the user exists (same response, random delay), stores the code
hashed, expires it after 10 min, binds it to the browser session and counts wrong codes against `auth.trials`.

**Where the global mail limit lives**

1. **Replace Kirby's `email` component (chosen).** Every mail of the site passes this one function, including
   Kirby's own reset mails. The limit cannot be bypassed by a future code path.
2. Checks only in our controllers. A future mail path could forget them.
3. SMTP2GO plan limits only. Not under our control; still worth setting as an extra fence.

## Design

### 1. Protection layers (`site/plugins/mail-guard`)

Order in which a mail request is checked. Every layer that rejects returns early.

| # | Layer | Rule | What the visitor sees |
|---|---|---|---|
| 1 | CSRF | token must match | "Invalid CSRF token!" (as today) |
| 2 | Honeypot `bc_hp` | hidden field must be empty | same text as success (bot learns nothing) |
| 3 | Time trap | form submitted ≥ 2 s after it was rendered (timestamp signed with HMAC so it can't be forged) | same text as success |
| 4 | Per IP | max 3 mail requests per hour (reset + verify together) | "Too many requests. Please try again in an hour." |
| 5 | Per address | max 1 mail per hour per address and kind | reset: same text as success, plus "If you didn't get it, check your spam folder." · verify: "We already sent you a link. Please check your inbox." |
| 6 | Account exists | only real accounts get a mail (Kirby, invisible) | same text as success |
| 6b | Reserved domains | never send to `example.com/.net/.org` or `*.test`, `*.invalid`, `*.localhost` (RFC 2606); handled like an unknown address | same text as success |
| 7 | Global budget | 50 / hour, 200 / day, 900 / month for all mails of the site (SMTP2GO free plan: 1,000 / month, 200 / day) | "Sending emails is paused right now. Please try again later or contact us." (link to the contact form) |

Details:
- Layers 3–5 in `MailGuard::check(string $kind, string $email): string` returning `ok`, `bot`, `ip`,
  `address`. Layers 4–5 count every request that passed 1–3, whether the address has an account or not, so the
  answer never depends on the account existing.
- Layer 7 in the replaced `email` component. Over budget → the mail is not sent (PHPMailer with `debug: true`),
  the time of the first block is stored. Under budget → send and count. Only real sends count, so requests for
  unknown addresses never use up the budget.
- Layer 7 must be visible before the request: `MailGuard::budgetLeft(): bool`. The forms check it first and show
  the "paused" message instead of pretending a mail went out. This message is the same for everybody, so it
  reveals nothing about accounts.
- Storage: Kirby file cache in `site/cache/mail-guard`. Keys are hashes (address lowercased + sha256, IP via
  `visitor()->ip(hash: true)`); no plain addresses on disk. Concurrent requests can overshoot a limit by one or
  two; acceptable.
- All limits are options `kreativ-anders.mail-guard.{perIp,perAddress,perHour,perDay,perMonth,minSeconds}` with
  the defaults above, so they can be changed per host without code changes.
- Kirby's own `auth.trials` (10 per IP and per address per hour, shared with failed logins) stays as a further
  layer for reset requests and wrong codes.

- Layer 6b sits in the replaced `email` component too, so it covers every mail. Cypress registers accounts with
  `@example.com`, so test runs never reach SMTP2GO even though the localhost config uses it; such mails are not
  counted against the budget.
- `config.bookmark-cards.localhost.php` raises `perIp` (like `registerLimit` and `auth.trials` already), because
  Cypress sends everything from one IP.

Known weakness (accepted): a script that requests a reset for one specific address every hour keeps that person
from starting their own reset. Their account stays safe and the password login keeps working.

### 2. Password reset (`/reset`)

New page `content/reset/reset.txt`, blueprint `site/blueprints/pages/reset.yml`, controller
`site/controllers/reset.php`, template `site/templates/reset.php`. Logged-in users are redirected to `/`.

Step 1, field `email`:
- Layers 1–5 and 7, then `createChallenge($email, false, 'password-reset')`.
- Message: "If an account exists for this address, we sent you a code. It is valid for 10 minutes." Then step 2
  is shown. Kirby keeps the address in the session.

Step 2, fields `code` and `password` (min. 8 characters, checked before the code so a typo in the password
doesn't burn the code):
- `verifyChallenge($code)` → `changePassword($password)` → remove `kirby.resetPassword` from the session →
  set `emailVerified` (the code proves the mailbox) → redirect to `/` with "Your password has been changed."
- Wrong code: "Invalid or expired code." Expired or no challenge in the session: back to step 1.
- While no new code may be sent (layer 5), step 2 says in how many minutes a new one is possible and keeps the
  current code. Afterwards a link "send a new code" goes back to step 1. The same wait time is shown for an expired
  code and for a second request from another browser.

Login page: one line "Forgot password?" with a link to `/reset`, next to the existing register link. Nothing
else on the login page changes.

### 3. Email verification

User fields, edited via `impersonate('kirby')`:
- `emailVerified` (toggle; empty = not verified, so existing accounts need no migration)
- `emailVerifyToken` (sha256 of the token), `emailVerifyExpires` (timestamp)

Flow:
- Sending creates a new 48-character random token and replaces the old one (only the latest link works). Link:
  `https://bookmark.cards/verify?user=<id>&token=…`, valid 24 h. The user id is not secret; it avoids scanning
  all accounts.
- After registration (`register.php`, after the user is created and logged in) the link mail is sent through
  layers 4, 5, 7. A failed mail never fails the registration. Registrations that fail the honeypot or the time trap get their account as before, but no mail.
- Account page, section "Email": a line "Verified" or "Not verified". When not verified, a button
  "Send verification link" (own small form, POST + CSRF, `name="verify"`). Existing forms and fields unchanged.
- Some mail providers open links in mails to scan them, which would verify the address without a click. Accepted:
  only a scanner of that very mailbox can see the link, so the mailbox still exists.
- Route `verify` (GET, no login needed): look up the user by id, compare the token hash with `hash_equals`,
  check expiry. Match → `emailVerified = true`, token fields cleared, message "Your email address is verified."
  on `/user` (logged in) or `/login`. No match → "This link is invalid or expired. You can request a new one on
  your account page."
- Email change on the account page (`user.changeEmail:after` hook) → `emailVerified` cleared, token cleared.

### 4. Panel

- `site/blueprints/users/user.yml`: toggle "Email verified" on the meta tab. Admins can switch it either way.
- `site/blueprints/dashboard/users.yml` (Users › Statistics), two new tiles:
  - "Verified Users": count and share of all users.
  - "Emails": mails sent this month out of the monthly budget. Theme positive normally, notice above 80 %,
    negative when the budget is reached, with info "Paused since <date time>".

### 5. Privacy and docs

- `content/privacy`: SMTP2GO as processor for reset and verification mails.
- README: new options, and that `config.<host>.php` needs `email.transport` + `auth.challenge.email.from`.
  No concrete limits.

### 6. Tests

- Pest with `Kirby\Email\Email::$debug = true` (mails are collected, never sent):
  reset happy path; wrong code; unknown address gives the identical response; honeypot; time trap; per-IP limit;
  1 per hour per address; global budget stops sending and shows the paused message; verification link works,
  expires, is replaced by a newer one; email change clears the status; reset sets the status; Panel toggle and
  tiles exist.
- Cypress: reset and verification UI render and validate, login link exists, account page shows the status.
  Full mail flows only in Pest, so Cypress never sends through SMTP2GO.

## Budget split (decided)

Verification mails (automatic after registration and via the button) may use at most half of the hourly, daily
and monthly budget. The other half is reserved for password resets, so a registration wave (e.g. 100 sign-ups after a
post) never blocks a reset. When the verification half is used up, registration simply sends no mail and the
account page shows the button; pressing it then shows the "paused" message. Option
`kreativ-anders.mail-guard.verifyShare` (default 0.5).

## Later (not part of this work)

- ALTCHA (invisible proof-of-work, no Google, self-hosted) on the reset form if abuse shows up.
- Optional restrictions for unverified new accounts.

## Left to the builder

- Exact wording of mail texts (English, short).
- Cache layout inside `site/cache/mail-guard`.
- Whether the verification mail uses a Kirby email template or a body string.
