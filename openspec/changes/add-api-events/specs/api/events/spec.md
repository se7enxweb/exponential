# api/events Specification

## Purpose

Lets clients poll the event journal through the API contract, with the rules of the GraphQL subscriptions.

## Requirements

### Requirement: A cursor moves past what is not answered
`events.feed` SHALL answer the events after `after` that match the filter and that the requester may read, and a
`position` after the last event it looked at, so events passed over are never looked at again.

#### Scenario: An unreadable event between two readable ones
- **WHEN** the journal holds a publish of a readable object, one of an unreadable object, and an update of a readable one
- **THEN** the feed answers the publish and the update, and its position is after the update

### Requirement: No cursor, no events
`events.feed` without `after` SHALL answer no events and the position of the end of the journal.

#### Scenario: First request of a client
- **WHEN** a client asks for the feed without a cursor
- **THEN** the answer has no events and the current end as position

### Requirement: Public fields only
An event of the feed SHALL carry only the fields of `ContentEvent`, never the class id, section, owner, states, paths
or acting user.

#### Scenario: A publish recorded with its section
- **WHEN** the journal records a publish with sectionId and ownerId
- **THEN** the feed's event has neither field
