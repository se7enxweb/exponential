# api/notifications Specification

## Purpose

The requester's user notifications through the API contract.

## Requirements

### Requirement: Own notifications only
Every operation SHALL answer only the requester's own notifications; another user's SHALL answer 404.

#### Scenario: A dismissed notification
- **WHEN** a user dismisses a notification and asks for it again
- **THEN** the answer is 404

### Requirement: The same rows as the bell
A notification SHALL be answered as expUserNotificationFeed::row() builds it.

#### Scenario: Gone content
- **WHEN** the content of a notification is gone
- **THEN** its url is empty
