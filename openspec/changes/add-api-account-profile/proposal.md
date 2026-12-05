# Proposal

Set 15 (accounts), last part: profile, picture, e-mail change, data export and deletion requests, after
`add-api-account-security`. Meant for upstream.

## Why

A front end had no way to show or change the user's own profile and picture, to change the e-mail address, or to give
the user their data and a way to leave (GDPR export and erasure).

## What Changes

- `account.profile.get|update`: the fields of the user's own object through the field rules of the API
  (`fieldShown()`; never `ezuser` or a password); only the fields of `[AccountApiSettings] ProfileFieldList[]` (none
  by default) and only text-like datatypes are written, checked first, published as a new version; needs
  `user/selfedit`.
- `account.avatar.set|delete`: the image field `AvatarField` (base64, at most `AvatarMaxBytes`, the upload and image
  checks of the kernel).
- `account.email.change`: with the current password, never with an API key or for 2FA accounts
  (web_form_required); through `expMailAddressChange` (confirmation from the new mailbox, notice to the old one).
- `account.gdpr.export`: the row of `exp:user:export` (`expUserBulk::export()`).
- `account.gdpr.deletion.status|request|cancel`, offered only with `SelfDeletion=deactivate|remove`: the request is
  remembered (`expAccountDeletion`, `ezsite_data`), the cronjob `accountdeletions.php` carries it out after
  `DeletionCoolingOffDays` through `expUserDeactivation` or `expUserManager::delete()`; protected accounts never.
- Events `account.updated` and `account.gdpr.requested`, for their recipient only (never a webhook).
- Audit names `access.user.deletion.request`, `access.user.deletion.cancel`.

## Capabilities

### Modified Capabilities
- `api/account`

## Impact

Kernel: `kernel/classes/api/sets/expapiaccountoperations.php`, `kernel/classes/user/expaccountdeletion.php`, the
cronjob `accountdeletions.php`, `settings/rest.ini`, `settings/cronjob.ini`, the audit taxonomy, EN and DE
documentation, tests. Off by default; deletion off unless SelfDeletion is set.
