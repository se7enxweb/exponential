# api/search Specification (delta)

## ADDED Requirements

### Requirement: Alerts run as their user
The cronjob `searchalerts.php` SHALL run each due alert with the read rights and the contract classes of the user who
owns the saved search, and SHALL ask only for hits published after the last notice. It SHALL do nothing while
`SavedSearchAlerts` is disabled.

#### Scenario: Content the user may not read
- **WHEN** new content is published that matches a saved search but its user may not read it
- **THEN** no notice is stored for that content

### Requirement: A per-user rate
A user SHALL get at most `AlertNotificationsPerDay` notices in 24 hours; hits over the rate SHALL be told in a later
run, not dropped.

#### Scenario: The rate is reached
- **WHEN** an alert finds new hits after its user already got `AlertNotificationsPerDay` notices today
- **THEN** no notice is stored and the hits are counted in a run after the 24 hours

### Requirement: Notices and events carry no text
A notice of `search.saved_matched` SHALL hold the saved search id, the count and node ids only, and the event
`search.saved.matched` SHALL be declared for one recipient and SHALL never be delivered to a webhook.

#### Scenario: A webhook for every kind
- **WHEN** an end point subscribes to every kind and an alert finds new hits
- **THEN** nothing is queued for the end point

### Requirement: Spelling is the engine's
`search.spell` SHALL answer the correction of the engine's spell checker where the engine has one, and SHALL answer
`supported: false` with no suggestion where it has none.

#### Scenario: The kernel's engine
- **WHEN** a site uses the built-in engine and a client asks for a spelling
- **THEN** the answer is `supported: false` and `suggestion: null`

### Requirement: Similar content respects read rights and field rules
`search.similar` SHALL answer 404 for a location the requester may not read, SHALL take its words only from fields
`expApiOperationCall::fieldShown()` allows, SHALL find hits with the requester's read rights, and SHALL never answer
the location itself.

#### Scenario: A hidden field
- **WHEN** a field of the location is hidden by `graphql.ini HiddenFieldList[]`
- **THEN** none of its words is searched for or shown in `terms`
