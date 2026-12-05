# api/notifications Specification (delta)

## ADDED Requirements

### Requirement: A notification event is heard by its recipient only
notification.created SHALL be delivered only to the user the notification is for, over GraphQL subscriptions and
events.feed, and SHALL never be sent to a webhook end point; the recipient SHALL not be a public field of the event.

#### Scenario: Two recipients
- **WHEN** one notification is stored for users A and B and A follows the stream
- **THEN** A receives one event, the one of A's notification, and not B's

#### Scenario: An administrator
- **WHEN** an administrator with every policy reads events.feed
- **THEN** another user's notification.created is not in it

#### Scenario: A webhook
- **WHEN** an end point lists notification.created
- **THEN** nothing is queued for it
