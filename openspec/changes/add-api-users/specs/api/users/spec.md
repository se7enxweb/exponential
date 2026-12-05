# api/users Specification

## ADDED Requirements

### Requirement: The page's list
`users.list` SHALL list the accounts the page user/hygiene lists for the same filters, search and order, with the
same states.

#### Scenario: Locked accounts
- **WHEN** `users.list` is asked with `filter=locked`
- **THEN** it answers the accounts the page shows under the filter Locked, each with the state `locked`

### Requirement: Addresses only for role/assign
The set SHALL answer, search, order and compare e-mail addresses only for a requester who may assign roles.

#### Scenario: A requester without role/assign
- **WHEN** a requester with `user/hygiene` but without `role/assign` lists the accounts
- **THEN** every `email` and `sharedEmail` is null, `emailShown` is false, and `filter=duplicate_email` answers 403

### Requirement: No account secrets
The set SHALL NOT answer a password, a password hash or its type, an account key, a session, a passkey or the
two-factor setup, and SHALL answer profile fields only through the field rule of the API and only when the requester
may read the account's object.

#### Scenario: The administrator account
- **WHEN** `users.get` answers the administrator account
- **THEN** its fields carry the name fields and none of `ezuser`, `ezpassword` or `sevenxauthentication2fa`

### Requirement: Administrators only
Every operation SHALL need `user/hygiene` and never be public.

#### Scenario: A member
- **WHEN** a member without `user/hygiene` asks for the operation list
- **THEN** no operation of the set `users` is in it
