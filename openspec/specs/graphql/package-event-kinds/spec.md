# graphql/package-event-kinds Specification

## Purpose

Lets packages register event kinds of their own for the GraphQL event journal, so that webhooks and subscriptions can
tell others about package events without misusing the kind `mutation`.

## Requirements

### Requirement: Packages register event kinds
A package SHALL be able to register event kinds through its GraphQL schema extension. A registered kind SHALL be known
in a siteaccess exactly while the schema extension that declares it is available there. The core kinds (publish,
update, trash, delete, move, hide, reveal, mutation, and ping for webhook tests) SHALL remain unchanged.

#### Scenario: A kind is known while its extension is available
- **WHEN** a schema extension that declares the kind `newsletter.subscription.confirmed` is listed and available in a
  siteaccess
- **THEN** the kind is listed among the event kinds of that siteaccess, with its description and its extension

#### Scenario: A kind is unknown where its extension is not available
- **WHEN** the same extension is not available in another siteaccess (its package is not active there)
- **THEN** the kind is not among the event kinds of that siteaccess, and the subscription enum there has no value for it

#### Scenario: The core kinds are unchanged
- **WHEN** no package registers a kind
- **THEN** the event kinds, the subscription enum, the webhook checks and the payloads are those of before this change

### Requirement: Package kinds are namespaced
A package kind SHALL consist of at least two dot-separated segments of lower-case letters and digits, each starting
with a letter, at most 64 characters in all. A kind that breaks this rule, or that two extensions declare, SHALL NOT
be registered and SHALL be reported.

#### Scenario: A valid kind
- **WHEN** an extension declares `newsletter.subscription.confirmed`
- **THEN** it is registered
#### Scenario: An invalid kind
- **WHEN** an extension declares `Newsletter-Confirmed`, `confirmed` or `publish`
- **THEN** that kind is not registered, the other kinds of the extension are, and the status of the API names the
  refused kind and its extension

#### Scenario: Two extensions declare the same kind
- **WHEN** two available extensions declare `shop.order.paid`
- **THEN** the first in the list of schema extensions keeps it, the second's declaration is refused and reported

### Requirement: The enum name of a package kind
In the subscription enum a package kind SHALL appear with each dot replaced by an underscore; the journal, the webhook
header and payload SHALL use the dotted kind.

#### Scenario: Enum and payload names
- **WHEN** the kind `newsletter.subscription.confirmed` is registered
- **THEN** its enum value is `newsletter_subscription_confirmed`, and a webhook for it carries the header
  `X-Exponential-Event: newsletter.subscription.confirmed`

### Requirement: A package emits an event of its kind
A package SHALL be able to note an event of a registered kind with an optional content object and the fields of its
kind. The event SHALL be written to the journal at the end of the request, as content events are, and only while
somebody listens. Noting an event SHALL never make the request that notes it fail.

#### Scenario: An event with a content object
- **WHEN** a package notes `newsletter.subscription.confirmed` for the content object of a newsletter list, with the
  declared field `listId`
- **THEN** the journal gets one event of that kind with the object's class, locations and languages and
  `data.listId`, written at the end of the request

#### Scenario: An event without a content object
- **WHEN** a package notes a kind that is declared without content object
- **THEN** the event is written without object fields

#### Scenario: An unknown kind
- **WHEN** a package notes a kind that is not registered in the current siteaccess
- **THEN** nothing is written, an error is logged naming the kind, and the request goes on

#### Scenario: Nobody listens
- **WHEN** neither subscriptions nor a webhook are configured
- **THEN** nothing is written, as for content events

### Requirement: The fields of a package event are declared and bounded
An event of a package kind SHALL carry only the fields its kind declares, each of a declared type (integer, string,
boolean, or a list of integers or strings), in a map `data`. Undeclared fields SHALL be dropped, and a field of the
wrong type SHALL be dropped. A declaration SHALL have at most 20 fields; a string at most 1000 characters; a list at
most 100 entries; the encoded `data` at most 8 KB, beyond which the event SHALL be written without `data` and an error
logged.

#### Scenario: An undeclared field is dropped
- **WHEN** a package notes `newsletter.subscription.confirmed` with the declared `listId` and an undeclared `email`
- **THEN** the event carries `data.listId` and no `email`, and a warning names the dropped field

#### Scenario: Data too large
- **WHEN** the fields of an event encode to more than 8 KB
- **THEN** the event is written without `data`, and an error is logged

### Requirement: Who may hear an event of a package kind
A kind SHALL declare whether it is bound to a content object, a policy (module and function), or both. A subscriber
SHALL get an event bound to a content object only if they may read that object at the time of delivery; an event of a
kind with a policy only if their access to that policy is unlimited; an event of a kind with both only if both hold. A
kind with neither SHALL NOT be registered.

#### Scenario: Object-bound event, readable
- **WHEN** a subscriber who may read the newsletter list follows `newsletter.subscription.confirmed`
- **THEN** they get the event

#### Scenario: Object-bound event, not readable
- **WHEN** a subscriber who may not read the list follows the same kind
- **THEN** they do not get the event

#### Scenario: Policy-bound event with limited access
- **WHEN** a kind requires the policy `shop/administrate` and the subscriber has it only with a limitation
- **THEN** they do not get the event

#### Scenario: A kind with neither object nor policy
- **WHEN** an extension declares a kind with neither
- **THEN** the kind is refused and reported

### Requirement: Webhooks deliver package kinds that are named
A webhook end point SHALL get events of package kinds only when its events name them, one by one or by namespace
(`newsletter.*`, covering every kind starting with `newsletter.`). An end point without events SHALL get every core
kind and no package kind. An end point that names a package kind not registered in the siteaccess reading the settings
SHALL stay active, with a warning in its state. Events of package kinds SHALL carry their `data` in the payload and
their kind in the event header.

#### Scenario: Named kind delivered
- **WHEN** an end point's events name `newsletter.subscription.confirmed` and such an event is journaled
- **THEN** the end point gets a signed request whose event is `newsletter.subscription.confirmed`, with `data`

#### Scenario: Namespace delivered
- **WHEN** an end point's events name `newsletter.*`
- **THEN** it gets every event whose kind starts with `newsletter.`, and no core kind unless named too

#### Scenario: No events named
- **WHEN** an end point names no events
- **THEN** it gets the core kinds as before and no package kind

#### Scenario: Kind not registered here
- **WHEN** an end point names `shop.order.paid` and no available extension of the current siteaccess declares it
- **THEN** the end point stays active, its state shows a warning naming the kind, and events of that kind in the
  journal are still delivered to it

#### Scenario: Filters by class or subtree
- **WHEN** an end point filters by class or subtree and an event of a package kind has no content object
- **THEN** the end point does not get that event

### Requirement: Subscriptions follow package kinds that are asked for
A subscription SHALL accept the registered package kinds of the siteaccess in its events argument. Without that
argument it SHALL follow the core kinds only. The event SHALL show its declared fields as name/value pairs. An event in
the journal whose kind the schema does not know SHALL be skipped without an error.

#### Scenario: Subscribing to a package kind
- **WHEN** a client subscribes with `contentEvents(events: [newsletter_subscription_confirmed])`
- **THEN** it gets those events, with `event` = `newsletter_subscription_confirmed` and the fields in `data`

#### Scenario: A package switched off
- **WHEN** a subscription is open and the journal holds an event of a kind no longer known to the schema
- **THEN** the event is skipped and the stream goes on

### Requirement: The schema hash reflects the event kinds
The schema hash SHALL change when the set of registered event kinds of a siteaccess changes.

#### Scenario: A package adds a kind
- **WHEN** a new version of a package declares one more kind
- **THEN** the schema hash of every siteaccess where it is available changes

### Requirement: Setup and status list the kinds
The webhook form of the setup page SHALL offer the registered package kinds next to the core kinds, and the status
command SHALL list the registered kinds with their extension, plus refused declarations with the reason.

#### Scenario: The webhook form
- **WHEN** an administrator with `graphql/administrate` opens the webhook form in a siteaccess with a registered kind
- **THEN** the kind is offered with its description, and saving the form keeps it in the end point's events
