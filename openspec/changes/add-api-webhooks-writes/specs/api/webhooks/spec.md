# api/webhooks Specification (delta)

## ADDED Requirements

### Requirement: The page's code
Adding, changing and removing an end point through the set `webhooks` SHALL run the same functions as Setup > GraphQL.

#### Scenario: Removing an end point
- **WHEN** an end point is removed through `webhooks.delete`
- **THEN** `expGraphQLWebhooks::removeEndpoint()` takes it out of settings/override and removes its own signing secret

### Requirement: A secret is shown once
A new signing secret SHALL be answered only by the call that made it (`webhooks.create`, `webhooks.secret.rotate`).

#### Scenario: Reading after creating
- **WHEN** an end point is created and then read with `webhooks.get`
- **THEN** the creation answered the secret and the read answers only `secretSet: true`

#### Scenario: Rotation
- **WHEN** the secret is rotated
- **THEN** the answer holds a new secret, different from the first, and the next test ping is signed with it

### Requirement: Recipient-only events never go to webhooks
An end point SHALL NOT be created or changed to name an event kind declared for one recipient.

#### Scenario: notification.created
- **WHEN** `webhooks.create` names the event `notification.created`
- **THEN** the answer is 422 `recipient_only` and nothing is written
