# api/webhooks Specification (rotation grace period, replay)

## ADDED Requirements

### Requirement: Two signatures during a grace period
After `webhooks.secret.rotate` with `graceSeconds`, every request SHALL carry the signatures of the new and the old
secret until the period ends, and only the new one afterwards.

#### Scenario: A receiver still on the old secret
- **WHEN** a delivery is sent within the grace period
- **THEN** `X-Exponential-Signature` holds `sha256=<new>, sha256=<old>` and a receiver with either secret accepts it

#### Scenario: The period is over
- **WHEN** a delivery is sent after `graceUntil`
- **THEN** it carries one signature and the old secret is no longer in the secret store

### Requirement: A replay keeps the delivery id
`webhooks.replay` SHALL send a delivery again with the delivery id it had, and SHALL never send an event meant for one
recipient.

#### Scenario: Replaying a sent delivery
- **WHEN** an administrator replays a delivery the receiver answered with 2xx
- **THEN** the receiver gets the same body with the same `X-Exponential-Delivery` again

#### Scenario: A delivery still waiting
- **WHEN** the delivery is still in the outbox
- **THEN** it is answered with reason `pending` and not queued twice
