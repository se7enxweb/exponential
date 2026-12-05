# api/editorial Specification (delta)

## ADDED Requirements

### Requirement: Dates only where the kernel reads them
`editorial.schedule.set` SHALL write the publish date only into the field a wait-until-date event of the workflow on
content/publish lists and the take-down date only into the field of [HideSettings] HideDateAttributeList[], and only
into a draft of the requester.

#### Scenario: A class without a take-down field
- **WHEN** a client sets takeDownAt for a class [HideSettings] does not name
- **THEN** the answer is 409 no_take_down_date and nothing is written

#### Scenario: Publishing to wait for the date
- **WHEN** a client sets a future publishAt with publish true
- **THEN** the version is pending, the answer says deferred true and status pending, and version.scheduled is noted

### Requirement: Editorial events wherever they happen, only where the set is served
version.created, version.scheduled, approval.requested and approval.decided SHALL be noted from the kernel code that
causes them, bound to the object and content/versionread, and SHALL be a no-op where the set is off.

#### Scenario: An approval decided through the API
- **WHEN** an approver rejects a waiting approval
- **THEN** approval.decided with decision denied and the decider's id is in the event feed of a reader of the object
