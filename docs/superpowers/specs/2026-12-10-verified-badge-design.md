# Email status as a badge on the account page

Date: 2026-12-10 · Status: draft for approval · Builds on `2026-12-09-password-reset-email-verification-design.md`

## Why

The first version showed the status as plain small text ("Verified") or a sentence plus a full orange button inside the
email section. The operator found it dull and too loud at the same time. Wanted: "subtle, discreet, optional and still
simple".

## Goal

The status sits in the account page header next to the plan, as a small badge:

```
Settings
jane@mail.de · Free  [✓ Verified]
jane@mail.de · Free  [! Not verified]  Verify now
```

## Approaches (mockups shown in the browser)

- **A · Badge in the header next to the plan (chosen by the operator).** Seen first, takes no extra room, the email
  section stays as before.
- B · Info box in the email section. Explains most, but takes the most room and is louder.
- C · Badge at the "Email" heading with an outline button below. Compact, but still a second button in the form area.

## Design

- Badge: pill shape, small semibold text, icon character hidden from screen readers.
  - Verified: green, using the existing `--success-bg` / `--success-fg` tokens. Text "✓ Verified".
  - Not verified: amber, new tokens `--warn-bg` / `--warn-fg` for light and dark mode, contrast at least WCAG AA
    (4.5:1). Text "! Not verified".
- "Verify now": a small form in the header (POST, CSRF, honeypot), its submit button looks like a text link in the
  accent ink colour. It keeps `name="verify"`, so the controller, messages and limits stay unchanged.
- The old status line and the "Send verification link" button in the email section are removed.
- Messages after "Verify now" keep appearing in the existing alert below the header.

## Constraints

- No breaking changes: `name="verify"` and the Pirsch event `Verify Email` stay. The visible button text changes from
  "Send verification link" to "Verify now" (only Cypress relies on it, updated with it).
- CSS goes into `assets/css/main.css` with `npm run build` for `main.min.css`. Light and dark mode both have to work.

## Left to the builder

Exact spacing and font size of the badge, as long as it matches the header text line.
