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

### Requirement: The console rotates and replays with the same code
`exp:graphql:webhooks --rotate=<name> --grace=<seconds>` and `--replay=<delivery>` (or `--replay=<name> --from --to
--result`) SHALL call the functions the operations call (`rotate()`, `rotateRefusal()`, `replay()`, `replayRange()`,
`replayRangeProblem()`), and SHALL change nothing without `--apply`.

#### Scenario: A dry run of a replay
- **WHEN** an administrator runs `--replay=<delivery>` without `--apply`
- **THEN** every check of a replay is made, the answer says whether it would be queued, and the outbox is unchanged

#### Scenario: A secret read from the environment
- **WHEN** `--rotate` names an end point whose secret is `env:VARIABLE`
- **THEN** the command exits 2 with the same reason the operation answers with 422
