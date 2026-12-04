# api/analytics-audit Specification

## Purpose

Lets dashboards and compliance tools read analytics and the audit log through the API contract.

## Requirements

### Requirement: Channels by limitation
`audit.events`, `audit.event` and `audit.chains` SHALL answer only events and chains of the channels the user's
audit/read Channel limitation allows; an event of another channel SHALL answer 404.

#### Scenario: An event of a forbidden channel
- **WHEN** a user limited to the channel content asks for an event of the channel access
- **THEN** the answer is 404

### Requirement: Reading is audited
Each answered `audit.events` and `audit.event` call SHALL record a `system.audit.read` event, as the console does.

#### Scenario: A dashboard polls the log
- **WHEN** a key reads audit.events
- **THEN** a system.audit.read event names the API view and the filters

### Requirement: Bounded publishing periods
`analytics.publishing` SHALL refuse with 400 a period that runs backwards or is longer than 366 days.

#### Scenario: Eight years
- **WHEN** from is 2018-01-01 and to is 2026-01-01
- **THEN** the answer is 400
