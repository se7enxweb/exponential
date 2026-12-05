# The event feed

**What this is.** The feature set `events` ([Feature sets](feature-sets.md)) puts the event journal on the contract
as a paged feed: what changed after a cursor, as the requester may read it. It is the polling counterpart of the
GraphQL subscriptions and the webhooks ([Events and webhooks](events-and-webhooks.md)): the same journal, the same
rules of who sees which event, the same public fields of `ContentEvent`. A static build asks for the changes since its
last run, an app catches up after it was offline, an agent follows a subtree without a long-lived connection.

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `events.kinds` | `GET /api/content/v1/events/kinds` | `eventsKinds` | the kinds the requester may receive: the content kinds (publish, update, trash, delete, move, hide, reveal, mutation), the explicit kind clear, the package kinds whose policy the requester holds or that concern content; and whether the journal is written here |
| `events.feed` | `GET /api/content/v1/events/feed[?after=&events=&classes=&subtreeId=&limit=]` | `eventsFeed` | the events after the cursor `after`, oldest first, at most `limit` (50, up to 200); without `after`: no events and the position of the end |

```bash
# where the feed ends now: keep the position
curl -s https://www.example.com/api/content/v1/events/feed
# {"events":[],"position":"1.20480","lost":false,"more":false}
# later: what changed below node 60
curl -s 'https://www.example.com/api/content/v1/events/feed?after=1.20480&subtreeId=60'
# {"events":[{"position":"1.20811","id":"...","event":"publish","objectId":11,"classIdentifier":"article",
#   "nodeIds":[61],"purgeTags":["c11","l61","pl60",...],...}],"position":"1.20811","lost":false,"more":false}
```

```graphql
{ eventsFeed(after: "1.20480", events: ["publish", "move"], limit: 20) { position more events { event objectId nodeIds purgeTags } } }
```

**Cursor.** `position` is where the next request starts (`after=`); after a full page `more` is true and the next
request should follow at once. A cursor older than the journal files kept (graphql.ini `[GraphQLEvents]
JournalKeep`) goes on from the oldest file and answers `lost: true`: rebuild what you keep from the content API.
Events the requester may not read or did not ask for are passed over, and the cursor moves past them. One request
looks at 2000 events at most.

**Who sees what.** Public operations: anonymous requests and public read keys get the events of the content they may
read. A content event only while the requester may read that content now; a trashed or deleted object by the
policies of `content/read` against what the event recorded; a package event by the object or the policy its kind
declares; `clear` only when named in `events`. The fields are those of `ContentEvent`: never the class id, section,
owner, states, paths or the user who acted.

**Off by default.** Switch the set on per siteaccess. The journal is written only while the GraphQL API is on
(graphql.ini `Enabled`) and somebody listens: subscriptions, a webhook, or this set. When the set is on in a front
siteaccess only, let the administration's changes reach the journal as well:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=events

[EventsApiSettings]
WriteJournal=enabled
```

`events.kinds` answers `journal: false` while nothing writes the journal.

Tests: `tests/tests/kernel/classes/api/expApiEventOperationsTest.php` (no database): kinds by policy or object, paging
with the cursor, events passed over, the explicit clear, filters by class and subtree, no internal fields.
