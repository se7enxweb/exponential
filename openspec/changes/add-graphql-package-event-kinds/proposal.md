# Proposal

Redmine: to be created. Until then this change has no ticket number; the link will be
`https://pm.team.in-mv.com/issues/<n>` once the ticket exists.

Meant for upstream (se7enxweb/exponential): a kernel change of the GraphQL API, written for any Exponential
installation. The code comments are self-contained and carry no decision ids.

## Why

The GraphQL API tells others what happens through one event journal, read by two consumers: signed webhooks and
subscriptions (`/api/graphql/subscribe`). The kinds of events are fixed in the kernel: `publish`, `update`, `trash`,
`delete`, `move`, `hide`, `reveal` and `mutation` (and `ping`, only for a webhook test). A webhook that names any
other kind is refused as a whole, the subscription enum `ContentEventKind` has exactly these values, and the setup
page offers exactly these.

Packages have their own events that a headless front end or an external system wants to hear: a newsletter
subscription was confirmed, an order was paid, a form was submitted, a workflow reached a stage. Today the only way
in is the kind `mutation` with a name of the package's choosing. That is a misuse:

- the event did not have to come from a GraphQL mutation (a click on a page of the site, a cronjob, an import);
- a client cannot ask for "newsletter events" — it has to take every `mutation` and filter by name;
- the record has a fixed set of fields, so a package can say nothing beyond an object id and a name;
- an event without a content object is dropped by the listener (except `mutation`), and never reaches a subscriber,
  so an event that concerns no content (an account, a submission) cannot be told at all.

## What Changes

- **Packages register event kinds.** A schema extension (the existing `SchemaExtensionList[]` mechanism) may also
  declare event kinds: a namespaced name (`newsletter.subscription.confirmed`), a description, the fields it carries,
  and who may hear it. A kind is known in a siteaccess while its extension is available there.
- **Naming.** A package kind has at least two dot-separated segments of lower-case letters and digits; core kinds have
  none, so the two never collide. In the subscription enum the dots become underscores
  (`newsletter_subscription_confirmed`); the event itself, the webhook header and the payload keep the dotted name.
- **Emitting.** A package notes its event through one kernel call; the kernel checks the kind and the fields, writes
  it at the end of the request like every other event, and never lets a failure reach the caller.
- **Fields.** An event of a package kind carries a `data` map with the fields its kind declares (scalars and lists of
  scalars, bounded in number and size). Undeclared fields are dropped. The declaration is the review point that keeps
  person data out.
- **Who hears it.** A kind bound to a content object reaches a subscriber who may read that object, as content events
  do. A kind without object names a policy (module/function); only a subscriber with unlimited access to it hears it.
  Both may be combined.
- **Webhooks.** An end point names package kinds in `Events[]`, one by one or by namespace (`newsletter.*`). An end
  point without `Events[]` keeps getting the core kinds only, as today. A package kind that is not registered in the
  siteaccess reading the settings is a warning, not a refusal of the end point.
- **Subscriptions.** `contentEvents(events: [...])` accepts the registered kinds; without `events` it follows the core
  kinds only, as today. `ContentEvent` gets the field `data`. An event of a kind the schema does not know (its package
  was switched off) is skipped, never an error.
- **Setup and console.** The webhook form of Setup > GraphQL and `exp:graphql:status` list the registered kinds with
  their extension.
- **Unchanged:** the core kinds, their payloads, the kind `mutation` and its use by the kernel and existing packages.

## Capabilities

### New Capabilities
- `graphql/package-event-kinds`: event kinds that packages register for the event journal, and how they reach
  webhooks and subscriptions.

### Modified Capabilities

## Impact

- Kernel: `kernel/classes/graphql/` (events, listener, webhooks, subscriptions, schema builder, a new optional
  interface beside `expGraphQLMutationExtension`), the setup view of the playground, `settings/graphql.ini`
  (comments only), `doc/eng-us/features/6.0/graphql.md`, the example settings pages, tests in the suite
  `kernel-classes`.
- No database table; the journal stays files. The journal record gains one optional field (`data`); readers of the
  old format are unaffected.
- Packages: none changes in this step. `add-newsletter-graphql` uses the extension point once it exists.

## Out of scope

- Moving existing `mutation` events of the kernel (`migration`, the content mutations) to kinds of their own.
- Person data in events, and a consent model for it.
- Webhook payload `query` for events without content object (the persisted query keeps its variables; for such
  events they are null).
- Replaying or re-sending events of kinds that were not registered when they were written.
