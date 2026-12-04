# Proposal

Feature set S13 of the headless program (after `add-api-sites`). Meant for upstream (se7enxweb/exponential).

## Why

Dashboards and compliance tools need view counts, popular content, publishing activity and the audit log without the
administration. The kernel has the view counter and an indexed audit log with a console, but nothing on the contract.

## What Changes

- The set `analytics` (`expApiAnalyticsOperations`), for the new policy function `analytics/read` (module `analytics`,
  no views): `analytics.views`, `analytics.popular` (readable locations, classes the contract shows),
  `analytics.publishing` (per UTC day and class, at most 366 days).
- The set `audit` (`expApiAuditOperations`), for `audit/read` with its Channel limitation: `audit.events` (the console's
  filters, newest first, paged; a malformed filter answers 400), `audit.event`, `audit.chains`. Reading is audited
  (`system.audit.read`).
- Both internal, never public; off by default.

## Capabilities

### New Capabilities
- `api/analytics-audit`: read-only analytics and audit on the contract.

## Impact

Kernel: `kernel/classes/api/sets/`, `kernel/analytics/module.php`, `settings/module.ini` (`ModuleList[]=analytics`),
`settings/rest.ini` (`ProviderList[]`), EN and DE documentation, tests.
