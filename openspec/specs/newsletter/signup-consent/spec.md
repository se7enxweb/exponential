# newsletter/signup-consent Specification

## Purpose

A sign-up records what the person agreed to: the exact consent text shown and its version, on the HTML form and on the
API alike, so a site can show later which text a subscriber accepted, also after the text changed.

## Requirements

### Requirement: Configured consent text with a version
A site SHALL be able to configure a consent text and its version per siteaccess, and a different text and version for
a single list. The text a sign-up shows SHALL be the list's own when it has one, else the siteaccess's. Without any
configured text the HTML form SHALL behave as today.

#### Scenario: List with its own text
- **WHEN** the siteaccess has text T1 version `2026-11` and list B has text T2 version `b-1`
- **THEN** a sign-up to list B shows T2 and records version `b-1`, a sign-up to another list shows T1 and records `2026-11`

#### Scenario: Nothing configured
- **WHEN** no consent text is configured
- **THEN** the HTML form shows no consent text, needs no tick, and records the sign-up as today

### Requirement: The HTML form shows and requires the consent
When a consent text applies, the HTML form SHALL show it next to a box the person must tick, and SHALL refuse a
sign-up without the tick with a warning. The form SHALL send the version it showed; a version that is no longer
current SHALL be refused with a warning and the form shown again with the current text.

#### Scenario: Box not ticked
- **WHEN** a consent text applies and a person submits the form without ticking the box
- **THEN** the form is shown again with a warning and nothing is stored or sent

#### Scenario: Text changed while the form was open
- **WHEN** the version changed from `2026-11` to `2026-12` after the form was rendered and the person submits it
- **THEN** the form is shown again with the text of `2026-12` and a warning, and nothing is stored or sent

### Requirement: The API names the version it showed
A sign-up through the API SHALL name the consent version it showed. A sign-up that names no version or another one
than the current SHALL be refused with `BAD_USER_INPUT` that names the current version, and nothing SHALL be stored or
sent.

#### Scenario: Old version
- **WHEN** the current version is `2026-12` and a sign-up names `2026-11`
- **THEN** it is refused with `BAD_USER_INPUT` naming `2026-12`

### Requirement: Text and version are recorded
A sign-up with a consent text SHALL store the version and the channel (form or API) on every subscription it
creates, and SHALL write the consent log row of the pending subscription with the exact text shown, its version and
the source sign-up. Later rows (confirmation, unsubscribe) stay as they are. Without a consent log on the site, the
version and channel SHALL still be stored.

#### Scenario: Sign-up through the API
- **WHEN** `new@example.org` signs up to list A through the API with version `2026-11`
- **THEN** the subscription to A carries version `2026-11` and channel API, and the consent log has a row for
  `new@example.org` with source `signup`, the action `pending` and the wording "T1" with version `2026-11`

#### Scenario: Sign-up through the form
- **WHEN** a person signs up through the HTML form with version `2026-11`
- **THEN** the subscription carries version `2026-11` and channel form, and the consent log row has the same wording

#### Scenario: Known address
- **WHEN** a known address signs up again through either channel
- **THEN** no subscription is changed and no consent row is written (the information mail is sent instead)

### Requirement: The HTML form checks before it looks up the address
The HTML form SHALL check its fields (a list chosen, a valid address, the consent tick, the fields of the feature
areas) before it looks up whether the address is known, so a known and a new address get the same warnings for the
same input.

#### Scenario: No list chosen, known address
- **WHEN** a person submits the form for a known address without choosing a list
- **THEN** the form shows the warning "You must choose a list for subscription.", as for a new address, and no mail is sent
