# api/account Specification (delta)

## ADDED Requirements

### Requirement: Profile fields through the field rules
`account.profile.get` SHALL answer only fields that `expApiOperationCall::fieldShown()` allows, and never a field of
the datatypes `ezuser`, `ezpassword` or `sevenxauthentication2fa` (the second factor), whatever the field rules say.
`account.profile.update` SHALL write only fields of `ProfileFieldList[]` of a text-like datatype that the API may
answer, and never one of those datatypes.

#### Scenario: A field outside the list
- **WHEN** a user changes a field that is not in `ProfileFieldList[]`
- **THEN** the answer is 422 and nothing is published

### Requirement: Re-authentication for the address and deletion
`account.email.change` and `account.gdpr.deletion.request` SHALL require the current password and SHALL refuse a
request signed with an API key (403 forbidden) and an account with two-step sign-in (403 web_form_required).

#### Scenario: A key changes the address
- **WHEN** a client with an API key changes the e-mail address
- **THEN** the answer is 403 forbidden and no confirmation mail is sent

### Requirement: Export and deletion through the kernel's paths
`account.gdpr.export` SHALL answer the row `exp:user:export` writes for the account. A due deletion request SHALL be
carried out only through `expUserDeactivation` (SelfDeletion=deactivate) or `expUserManager::delete()`
(SelfDeletion=remove), after `DeletionCoolingOffDays`; a protected account or the last administrator SHALL never be
removed.

#### Scenario: A request is cancelled in time
- **WHEN** a user cancels a deletion request before it is due
- **THEN** the cronjob leaves the account as it is

### Requirement: Account events for their user only
`account.updated` and `account.gdpr.requested` SHALL be declared for one recipient and SHALL never be delivered to a
webhook.

#### Scenario: A webhook for every kind
- **WHEN** an end point subscribes to every kind and a user changes the profile
- **THEN** nothing is queued for the end point
