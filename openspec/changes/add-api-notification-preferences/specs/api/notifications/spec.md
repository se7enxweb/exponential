# api/notifications Specification (channel preferences)

## ADDED Requirements

### Requirement: One's own account only
`notifications.preferences.set` SHALL change only the requester's own preferences; its input SHALL have no user id.

#### Scenario: Switching off e-mail
- **WHEN** a signed-in user switches off `email` for `search.saved_matched`
- **THEN** their next notification of that type is stored (`system`) but not mailed, and other users still get mail

### Requirement: Only the site's channels, never the list
A user SHALL only switch off a channel the site sends the type to, and SHALL never switch off `system`.

#### Scenario: Switching off the system channel
- **WHEN** a user asks to switch off `system`
- **THEN** the answer is 409 `required_channel` and nothing changes

#### Scenario: A channel the site does not use for the type
- **WHEN** a user asks to switch off `email` for a type the site sends to `system` only
- **THEN** the answer is 422 `not_a_channel`

### Requirement: The same switches in the administration
The administration SHALL offer the user's own channel switches as the page usernotification/preferences (My account),
storing through the same code as the API, behind usernotification/use and the form token.

#### Scenario: Switching off e-mail on the page
- **WHEN** a signed-in user unchecks E-mail for a kind and saves
- **THEN** the page comes back with a saved notice, E-mail is off for that kind, and the list channel is still shown as always on
