# graphql/event-feed Specification

## Purpose

What a front end needs to revalidate on demand: an event when the caches are cleared as a whole, webhook delivery
through the job queue, and fixed SDK names for the kinds of the journal.

## ADDED Requirements

### Requirement: A whole cache clear is an event
When the content caches are cleared as a whole (the content view caches, every cache, or the GraphQL cache), the
journal SHALL get one event of the kind `clear` with the scope of the clear and no content object.

#### Scenario: Clearing the content caches
- **WHEN** an administrator clears the content caches (console or Setup > Cache) while somebody listens
- **THEN** one `clear` event with the scope `content` is written at the end of that request

#### Scenario: A receiver that names no events
- **WHEN** a webhook end point or a subscription names no events
- **THEN** it does not get `clear` events

#### Scenario: A receiver that names it
- **WHEN** an end point has `Events[]=clear`
- **THEN** it gets the event, also when it filters by class or subtree (the event concerns every content)

### Requirement: Webhooks can be delivered by the job queue
An end point with `Delivery=queue` SHALL have each delivery run as a job of the job queue while the queue is active,
with the same request, signature, retries and log as an outbox delivery, and SHALL fall back to the outbox while the
queue is not active.

#### Scenario: Queue active
- **WHEN** expqueue is active and an event matches an end point with `Delivery=queue`
- **THEN** one job of the type `graphql.webhook` exists for the delivery, keyed by the delivery id, and a worker sends
  it

#### Scenario: Queue not active
- **WHEN** expqueue is not active
- **THEN** the delivery goes to the outbox and the cronjob part sends it, and the end point's status says so

### Requirement: The SDK names of the events are fixed
The documentation SHALL name the SDK event of each kind: `content.published` (publish, update), `node.moved` (move),
`node.hidden` (hide), `node.revealed` (reveal), `node.deleted` (trash, delete), `cache.cleared` (clear).

#### Scenario: A front end maps an event
- **WHEN** a webhook delivers `X-Exponential-Event: update`
- **THEN** the SDK reports `content.published` with the object id, the node ids and the parents of the event
