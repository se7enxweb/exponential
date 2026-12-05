# Proposal

Set 4 (search), further parts after `add-api-search` and `add-api-search-saved`: alerts for saved searches, spelling
and similar content. Meant for upstream.

## Why

A front end could keep searches but not hear when they found something new, could not offer "Did you mean", and had
no way to show content like the page a visitor reads.

## What Changes

- `search.saved.alert.get|set`, offered only with `rest.ini [SearchApiSettings] SavedSearchAlerts=enabled` (disabled
  by default): an alert per saved search (`expSearchAlert`, a row of `ezsite_data`). The cronjob `searchalerts.php`
  runs each due alert as its user (that user's read rights and contract classes), every `AlertInterval` seconds, for
  hits published after the last notice, and stores a user notification of the new type `search.saved_matched`
  (`expSearchAlertNotificationType`; ids and a count, never text) within `AlertNotificationsPerDay` per user;
  `AlertsPerUser` caps the alerts of a user (409 `alert_limit`).
- The recipient event `search.saved.matched` (savedId, count) for the alert's user only, never a webhook.
- `search.spell`: the engine's own spell checker (ezfind's collation); with the kernel's engine, which has none, a
  documented no-op (`supported: false`).
- `search.similar`: the telling words of a readable location (name, then the text fields `fieldShown()` allows),
  weighted by rarity in the kernel engine's word list, searched one by one with the requester's read rights; never
  the location itself; `rest.ini [SearchApiSettings] SimilarTerms`.
- Every operation of the set names its problems in its descriptor.

## Capabilities

### Modified Capabilities
- `api/search`

## Impact

Kernel: `kernel/classes/api/sets/expapisearchoperations.php`, `kernel/classes/expsearchalert.php`,
`kernel/classes/usernotification/expsearchalertnotificationtype.php`, the cronjob `searchalerts.php`,
`settings/rest.ini`, `settings/cronjob.ini`, `settings/usernotification.ini`, EN and DE documentation, tests. Off by
default (the set, and alerts within it).
