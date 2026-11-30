# Design

## Context

Read on 30.11.2026 in this tree (kernel in upstream's version of the GraphQL API, 6.0.15 line):

- `kernel/classes/graphql/expgraphqlevents.php`: the journal. `const ALL` lists the kinds (publish, update, trash,
  delete, move, hide, reveal, mutation), `PING` is extra for webhook tests, `isEvent()` checks against `ALL`.
  `record()` keeps a fixed whitelist of fields (ints, int lists, strings, string lists); `matches()` filters by
  events, classes, parent, subtrees, root nodes and languages — with `events` empty it lets **every** kind through;
  `publicFields()` builds what a client sees. The class is plain PHP: no kernel class needed to read the journal.
- `expgraphqleventlistener.php`: `published()`, `moved()`, `hidden()`, `trashed()`, `deleted()`, `mutation()` note
  events; `note()` drops an event without `objectId` unless it is `mutation`, notes only while `active()` (API on and
  subscriptions on or a webhook configured), and flushes at the end of the request (`eZExecution` cleanup handler, or
  after 50 notes). `complete()` adds class, nodes, parents, paths, states from the object.
- `expgraphqlwebhooks.php`: `endpoint()` reads `[GraphQLWebhook_<name>]`; `problem()` returns "unknown event …" for
  any kind not in `ALL`, which disables the whole end point (`wants()` returns false while `problem` is set);
  `wants()` calls `matches()` with the end point's events, classes, subtrees; `request()` sends `publicFields()` as
  `data.contentEvent` and the kind in `X-Exponential-Event`.
- `expgraphqlsubscriptions.php`: `kindType()` builds the enum `ContentEventKind` from `ALL` (value names are the
  lower-case kinds); `FIELDS` maps the root fields to kinds (`contentEvents` = the `events` argument);
  `deliverEvent()` returns nothing for an event without `objectId`, checks trash/delete by `snapshotReadable()` and
  other kinds by `contentById()` as the subscriber.
- `expgraphqlschemaextension.php` / `expgraphqlschemaextensions.php`: `SchemaExtensionList[]` in `graphql.ini
  [GraphQLSettings]`; each extension says `isAvailable()` and `name()`; the schema hash includes the names.
  `expGraphQLMutationExtension` (since 6.0.15) is an optional second interface on the same class, asked with
  `instanceof` in `expGraphQLTypes::extensionMutationFields()`.
- `kernel/private/classes/views/graphql/playground.php`: the webhook form offers `ALL` (line 88) and keeps only kinds
  of `ALL` when saving (line 172). `kernel/private/classes/commands/expgraphqlstatus.php`: `exp:graphql:status`.
- Tests: `tests/tests/kernel/classes/graphql/expGraphQLRealTimeTest.php` (journal, listener, webhooks, subscriptions,
  without database), `expGraphQLMutationExtensionTest.php` (pattern for an optional extension interface).

## Goals / Non-Goals

**Goals:**
- Packages register kinds through the mechanism they already use for the schema, with no new setting to maintain.
- Existing end points, subscriptions and payloads behave exactly as before.
- No person data by accident: fields are declared, typed and bounded.
- The journal stays readable without the kernel; the extension point adds no database table.

**Non-Goals:**
- Moving the kernel's own `mutation` events (content mutations, `migration`) to kinds of their own.
- Typed per-kind GraphQL objects for `data` (one generic shape for all kinds).
- Delivering package events through the webhook payload `query`.

## Decisions

### D1 Registration: an optional interface on the schema extension
New interface `expGraphQLEventExtension` (file `kernel/classes/graphql/expgraphqleventextension.php`, one line in
`autoload/ezp_kernel.php`), implemented by a class already listed in `SchemaExtensionList[]`, beside
`expGraphQLSchemaExtension` (and optionally `expGraphQLMutationExtension`):

```php
interface expGraphQLEventExtension
{
    /** @return array kind => array( description, object (bool), policy (array( module, function ) or null),
     *                               fields (name => int|string|bool|int[]|string[]) ) */
    public function eventKinds();
}
```

The registry is a new class `expGraphQLEventKinds` (kernel, `kernel/classes/graphql/expgraphqleventkinds.php`):
`fromExtensions( array $extensions )` collects the kinds of the available extensions that implement the interface, in
list order, validates each (D2, D4, D5), and keeps refused declarations with their reason; `forSiteAccess()` caches it
per request from `expGraphQLSchemaExtensions::fromSettings()`; `known()`, `definition( $kind )`, `refused()`.

Why: availability per siteaccess, the schema hash and the status output come for free from the existing mechanism,
and a package that ships GraphQL fields declares its events in the same class. The `instanceof` pattern is the one of
`expGraphQLMutationExtension`.
Rejected: an INI list `[GraphQLEvents] PackageEvents[]` with per-kind blocks — field types and access rules would be
strings to parse, it would be available independently of the package's code, and a deactivated package's INI could
still declare kinds. Rejected: changing `const ALL` — packages cannot extend a constant.

### D2 Naming: dotted, lower case, no underscore
Pattern `/^[a-z][a-z0-9]*(\.[a-z][a-z0-9]*)+$/`, at most 64 characters. Core kinds have no dot, so no package kind can
collide with one, nor with `ping`. No underscore, so the enum name — dots replaced by `_` — maps back uniquely
(`expGraphQLEventKinds::enumName()` / `kindOfEnumName()`). The first segment is the package's namespace by
convention; the kernel only refuses a kind two extensions declare (first in `SchemaExtensionList[]` wins).
`expGraphQLEvents::isPackageKind( $name )` checks the pattern without the kernel (journal readers, webhooks).
Rejected: upper-case enum names (`NEWSLETTER_SUBSCRIPTION_CONFIRMED`) — the core enum values are lower-case
(`publish`), a mixed enum would surprise clients.

### D3 Emitting: `expGraphQLEventListener::packageEvent()`
`packageEvent( $kind, array $fields = array(), $objectId = 0, array $nodeIds = array() )` returns bool:

- unknown kind in the current siteaccess (`expGraphQLEventKinds::forSiteAccess()`), or object required but missing →
  `eZDebug::writeError` naming the kind, false;
- fields filtered by D4; `note()` then as for other events, with `event` = the kind, `data` = the fields, `objectId`
  and `nodeIds` when given (`complete()` adds class, locations, languages, states).

`note()` today drops events without `objectId` unless `mutation`; it gains "or a package kind declared without
object". Inside a migration a package event follows `none` (dropped) and otherwise gets the `migration` field, but
is never folded into a summary (it is not a content change). Every failure is caught as today; the caller's request
never fails because of an event.

### D4 Fields: a declared, typed, bounded `data` map
`record()` gets one more field `data`: a map of declared name → value (int, string, bool, list of int, list of
string). Limits: 20 fields per declaration (more → kind refused), name pattern `/^[a-z][A-Za-z0-9]*$/`, strings at
most 1000 characters (longer → truncated, warning), lists at most 100 entries (more → cut, warning), encoded `data`
at most 8192 bytes (more → event written without `data`, error). Undeclared or mistyped fields are dropped with a
warning naming field and kind, never the value. `publicFields()` adds `data` for an event of a package kind (an
empty JSON object when it has none) and leaves it out for the core kinds, so their webhook payloads stay byte for
byte as before; the GraphQL field `ContentEvent.data` resolves to an empty list for them.

The declaration is the place to keep person data out: the interface's docblock and the documentation say that
fields carry ids and states, not addresses or names; the kernel cannot tell, so it enforces only the declaration.
Rejected: extending the fixed whitelist of `record()` per package — the journal's fields would grow with every
package, and their meaning would be shared across kinds. Rejected: free-form `data` — no review point. The limits (20 fields, 8 KB) are confirmed by the owner.

### D5 Access: object, policy, or both
Each kind declares `object` (bool) and `policy` (`array( module, function )` or null); at least one is required, else
the kind is refused (D1). Subscriptions (`deliverEvent()`):

- package kind with object → the existing check (`contentById()` as the subscriber); no `objectId` in the event →
  nothing;
- package kind with policy → `eZUser::hasAccessTo( module, function )` must answer `yes`; `limited` refuses, because
  a limitation cannot be judged without an object (the same rule as `snapshotReadable()` for an unknown limitation);
  confirmed by the owner, no package-supplied check;
- both → both.

The rule is one plain function, `expGraphQLSubscriptions::packageEventReadable( $definition, $event, $hasAccessTo,
$contentReadable )`, so it is tested without a database; `deliverEvent()` passes the subscriber's
`hasAccessTo()` and `contentById()`.

Webhooks are configured by an administrator and are not checked per user, as today; the end point's filters (D6)
decide. The webhook payload `query` runs as before; for an event without object its variables are null.

### D6 Webhooks: package kinds only when named
`problem()`: a name that is neither a core kind nor `isPackageKind()` nor a namespace pattern `<segment>.*` (one or
more segments) is still a problem ("unknown event"). A valid package kind or namespace that the current siteaccess
does not register is **not** a problem; `endpoint()` adds `warnings[]` (shown by `exp:graphql:webhooks` and Setup).
The cronjob reads the settings of one siteaccess, but the journal is written by every siteaccess sharing the VarDir;
refusing the end point for a kind registered elsewhere would silence it.

`wants()`: if the end point names no events → only core kinds (`matches()` with `events` = `ALL`, so package events
are not suddenly sent to end points that asked for "everything" before packages had kinds); else the event's kind
must be named or under a named namespace. Class and subtree filters keep their meaning: an event without object has
no class and no location, so a filtered end point does not get it (as `matches()` already behaves). `request()` adds
`data` to the payload event; `X-Exponential-Event` carries the dotted kind. "No events named → core kinds only" is confirmed by the owner.

### D7 Subscriptions: enum per siteaccess, unknown kinds skipped
`kindType()` builds `ContentEventKind` from `ALL` plus the registered kinds (enum name D2, value the dotted kind,
description from the declaration), from the extensions the schema is built with (`expGraphQLTypes::eventKinds()`,
the same list as its fields, so a schema built for tests or another siteaccess has its own kinds). `contentEvents`
without `events` follows `ALL` only (D6, same reason); the other
root fields keep their fixed kinds. `ContentEvent` gets `data: [ContentEventDatum!]!` with `ContentEventDatum { name:
String!, value: String, values: [String!] }` — scalars as strings in `value`, lists in `values` (no JSON scalar
exists in the kernel; adding one only for this would be a second, untyped way into the schema). Both type names go
into `expGraphQLNaming::RESERVED_TYPES`.

The stream (`deliverEvent()`) skips an event whose kind is not in the schema's enum (a package switched off, or
another siteaccess's kind): returning nothing, as for an unreadable event, instead of an enum serialisation error.

### D8 Schema hash
`expGraphQLSchemaBuilder::schemaHash()` appends `'|events:' . implode( ',', <sorted kinds with their field names> )`.
The extension names alone are not enough: a new package version can add a kind under the same name.

### D9 Setup page and status
The webhook form (`playground.php`, template of Setup > GraphQL) offers core kinds, the registered kinds with
their descriptions, and one namespace per registered package (`newsletter.*`) as further check boxes; saving keeps
every name `expGraphQLWebhooks::isEventName()` accepts (instead of intersecting with `ALL`). Check boxes instead of a
free text field: a field needs a new label and help text, which every administration translation would have to
follow, while kind and namespace names are data and need no translation. The table of webhooks marks a named kind
that is not registered here with its warning as the tag's title, as it shows a problem today. `exp:graphql:status` gets a block "Event kinds": kind, extension, object/policy, fields;
then refused declarations with the reason. `exp:graphql:webhooks` shows an end point's `warnings[]`.

### D10 Where the change lives
Kernel only: `kernel/classes/graphql/` (events, listener, webhooks, subscriptions, schema builder, naming, two new
files), `kernel/private/classes/views/graphql/playground.php` and its template, `kernel/private/classes/commands/
expgraphqlstatus.php` and the webhooks command, `autoload/ezp_kernel.php` (two lines by hand, as for WebDAV),
`settings/graphql.ini` (comments of `[GraphQLWebhooks]` and `[GraphQLEvents]`: package kinds, namespaces; no new
key), `doc/eng-us/features/6.0/graphql.md` (sections "Real time" and "Schema extensions") and its German page, the example pages under
`doc/eng-us/examples/ini-settings/graphql/`. No database table, no new policy: setup keeps `graphql/administrate`, and the
policies a kind names belong to its package.

Justification for the kernel edit: the kinds, their checks and the enum live in the kernel; a package cannot add a
kind from outside. Code comments are self-contained, without decision ids.

## Risks / Trade-offs

- [An end point that asked for every event no longer gets "everything"] → it never got package events before, so
  nothing changes for it; the documentation says that package kinds must be named.
- [The enum differs per siteaccess] → already the case for extension queries; the schema hash tells clients (D8).
- [A package puts person data into a declared field] → the kernel cannot judge content; the declaration is
  reviewable, the documentation says what belongs in it, and the status command lists every field.
- [Journal lines grow by `data`] → bounded at 8 KB per event; the journal rotates by size as before.
- [A kind registered in one siteaccess only] → webhooks still deliver it (D6); a subscription in a siteaccess where
  it is unknown cannot ask for it, which is correct: its extension is not available there.
