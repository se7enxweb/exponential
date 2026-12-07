# Analytics and audit

**What this is.** Two feature sets ([Feature sets](feature-sets.md)) for dashboards and compliance tools, read-only:
`analytics` (view counts, popular content, publishing activity) and `audit` (the audit log as the audit console reads
it).

| Operation | REST | GraphQL | Policy | What |
|---|---|---|---|---|
| `analytics.views` | `GET /api/content/v1/analytics/views/{nodeId}` | `analyticsViews` | `analytics/read` | the view count of a location |
| `analytics.popular` | `GET /api/content/v1/analytics/popular[?subtree=2&classes=&limit=10]` | `analyticsPopular` | `analytics/read` | the most viewed locations of a subtree the requester may read |
| `analytics.publishing` | `GET /api/content/v1/analytics/publishing?from=&to=[&classes=]` | `analyticsPublishing` | `analytics/read` | content published per day (UTC) and class, every day of the period (at most 366 days) |
| `audit.events` | `GET /api/content/v1/audit/events` | `auditEvents` | `audit/read` | events, newest first, with the console's filters: `channel`, `name` (`access.apikey.*`), `user`, `login`, `object`, `target`, `result`, `severity`, `request`, `from`, `to`, `q`; `limit` up to 500, `offset` |
| `audit.event` | `GET /api/content/v1/audit/events/{id}` | `auditEvent` | `audit/read` | one event |
| `audit.chains` | `GET /api/content/v1/audit/chains` | `auditChains` | `audit/read` | the hash chain state of each readable channel (from the last `exp:audit verify`) |

All are internal: never shown to a public request. `analytics/read` is a new policy function (module `analytics`, no
views); `audit/read` keeps its Channel limitation, which narrows `audit.events`, `audit.event` (an event of another
channel is not found) and `audit.chains`.

**Off by default.** Switch them on per siteaccess:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=analytics
EnabledSetList[]=audit
```

## Examples

```bash
curl -s -H 'Authorization: Bearer expk_...' 'https://www.example.com/api/content/v1/analytics/popular?subtree=97&limit=3'
curl -s -H 'Authorization: Bearer expk_...' 'https://www.example.com/api/content/v1/audit/events?name=access.apikey.*&limit=20'
```

```graphql
{ analyticsPublishing(from: "2026-11-01", to: "2026-11-30") { total days { date total } }
  auditEvents(channel: "access", severity: "warning", limit: 50) { total items { time name login result } } }
```

## Notes

- **View counts** are the totals of the kernel's view counter (`ezview_counter`, filled by `exp:viewcount:update` from
  the web server logs), not counts per period.
- **Reading the audit log is itself audited** (`system.audit.read`, view `api/audit.events` or `api/audit.event`), as
  the console does. Events are answered as the console shows them, after the privacy rules of `audit.ini` that applied
  when they were written; the raw record and its file are not answered.
- A malformed filter answers 400 `bad_request` naming it (a wrong filter is never dropped: that would show everything).

## Errors

| HTTP | `code` | When |
|---|---|---|
| 400 | `bad_request` | a malformed filter; a period that runs backwards or is longer than 366 days |
| 401 / 403 | `unauthorized` / `forbidden` | without the policy; `channel=` of a channel the user may not read |
| 404 | `not_found` | a location the requester may not read, an event of another channel or none, or the set is off |

## Tests

`tests/tests/kernel/classes/api/expApiAnalyticsAuditOperationsTest.php`: descriptors, policies and never public, the
`analytics/read` function, publishing per day over a checked period, an event answered as the console shows it.

## Related pages

- [Feature sets: operations on the contract](feature-sets.md)
- [Search](search.md): `search.top` for the phrases people search for
