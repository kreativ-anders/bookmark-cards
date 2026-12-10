# Email status badge Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Show the email status on the account page as a small badge in the header next to the plan, with a link-styled "Verify now" when not verified.

**Architecture:** Template change in `site/templates/user.php` plus badge and link-button styles in `assets/css/main.css` (built to `main.min.css`). The controller branch `get('verify')` in `site/controllers/user.php` stays unchanged.

**Tech Stack:** Kirby 6 templates, plain CSS with the site's custom properties, esbuild (`npm run build`), Cypress.

**Spec:** `docs/superpowers/specs/2026-12-10-verified-badge-design.md`

## Global Constraints

- No breaking changes: keep `name="verify"`, `data-pirsch-event="Verify Email"`, CSRF and honeypot on the verify form; all other account-page selectors unchanged.
- Visible texts: "✓ Verified", "! Not verified", "Verify now". Icons are `aria-hidden="true"`.
- Colours: verified uses `--success-bg` / `--success-fg`; not verified uses new `--warn-bg` / `--warn-fg`, defined for light and dark, contrast ≥ 4.5:1.
- The old status block (`.email-status` paragraph and form) in the Email section is removed.

## Review Focus

1. Narrow screens (≤ 400 px): the header line wraps cleanly, the badge and "Verify now" don't overflow. (Task 1: Cypress check at 375 px viewport that the badge is visible and inside the card.)
2. Keyboard users: "Verify now" is reachable with Tab and shows the focus ring. (Task 1: Cypress check that the button is a focusable `input[type=submit]`/`button`.)
3. Dark mode contrast of the amber badge. (Task 1: contrast computed for both themes in the step that defines the tokens.)

---

### Task 1: Badge in the account header

**Files:**
- Modify: `site/templates/user.php` (header `<p>` and Email section)
- Modify: `assets/css/main.css` (tokens in both themes, `.status-badge`, `.status-badge--ok`, `.status-badge--warn`, `.inline-form`, `.link-button`), then `npm run build`
- Test: `cypress/e2e/email-verification.cy.js`

**Interfaces:**
- Consumes: `EmailVerification::isVerified(User $user): bool`, snippet `honeypot`, controller branch `get('verify')`.

- [ ] **Step 1: Update the Cypress spec:** after `cy.register` and `cy.visit('/user')`: `main article > header .status-badge` contains "Not verified"; `main article > header input[name="verify"]` has value "Verify now"; the Email section contains no `input[name="verify"]`; at viewport 375×740 the badge is visible; after 2.1 s click "Verify now" → text matches `/We (sent|already sent) you a link/`.
- [ ] **Step 2: Run** `env -u ELECTRON_RUN_AS_NODE npx cypress run --spec cypress/e2e/email-verification.cy.js` — expected: FAIL (no `.status-badge`).
- [ ] **Step 3: Implement** the header markup and CSS; compute contrast of `--warn-fg` on `--warn-bg` for both themes (≥ 4.5:1); `npm run build`.
- [ ] **Step 4: Run** the spec, then `vendor/bin/pest` and the full Cypress suite — expected: all pass. Look at the page light and dark, desktop and 375 px.
- [ ] **Step 5: Commit** `💅 Email status as a badge in the account header`.
