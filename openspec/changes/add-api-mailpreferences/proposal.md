# Proposal

Feature set 26 of the headless program (consent and mail preferences), after `add-api-cache`. Meant for upstream
(se7enxweb/exponential).

## Why

A headless site draws its own preference page and receives the links of the mails it sends; the preferences, the
double opt-in and the consent log exist only behind the mailpreferences views.

## What Changes

- The set `mailpreferences` (`expApiMailPreferenceOperations`): `get`, `set` (categories, frequencies, master),
  `unsubscribeAll`, `requestLink`; the person signed in or by the token of a mail's link; every change through
  `expMailPreferences` (double opt-in, essential categories, consent log with source page or link).

## Capabilities

### New Capabilities
- `api/mailpreferences`: a person's e-mail preferences and consent.

## Impact

Kernel: `kernel/classes/api/sets/`, `settings/rest.ini`, EN and DE documentation, tests. Off by default.
