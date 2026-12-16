# Proposal

Redmine #16906 (https://pm.team.in-mv.com/issues/16906): Headless contract: OpenAPI and GraphQL generated from content
classes, generated TypeScript clients. Ships in Exponential 6.0.15 (not 7.0). Meant for upstream (se7enxweb).

This change records the owner's decisions of 2026-12-15 on the open questions of the ticket, the inventory of what
6.0.15 already has, and the remaining work, one pull request per step.

## Why

Most of the contract landed before 6.0.15 (#401, #463, #555): the content REST API at `/api/content/v1` with keys,
ETags and paging, the OpenAPI 3.1 document at `/api/openapi.json` and `exp:api:openapi:export`, the GraphQL SDL at
`/api/graphql/schema.graphql` and `exp:graphql:schema:export`, both generated from one class catalogue, a test that
both formats agree, schema hashes in response headers, `DeprecatedFieldList[]`, `exp:api:contract:check`, the
permission-filtered schema, the guide "Headless with Astro and React in 10 minutes" (EN, DE) and a test that the
default installation needs no Node.js.

What is still missing against the acceptance criteria and the decisions:

- The GraphQL API and the content API are **off** by default, and `webonyx/graphql-php` is only suggested. The
  decision is: a default kernel dependency, and the end point on by default, switchable off by a setting.
- Anonymous requests cannot read the contract (`Introspection=signed-in`). The decision is: anonymous sees the
  public contract, filtered by the same rule as GraphQL.
- A removed attribute disappears from the contract at once unless an administrator listed it in
  `DeprecatedFieldList[]` before. The decision is: removing a field keeps it as deprecated for one version, and the
  class edit warns.
- `exp:api:contract:check` exists but nothing in CI runs it against a baseline. The decision is: the console check
  fails CI.
- Personal API keys are narrowed by route scope and siteaccess only. The decision is: scopes per class and section.
- The No-Node proof is a static test; the decision is a CI job that runs the installation and the contract tests in
  a container without node or npm.
- Clients: only TypeScript types are generated in CI (from `share/api/exponential-core.openapi.json`). The decision
  is one repository per language, each generated and released from the contract by CI.

## What Changes

- Defaults: `webonyx/graphql-php` comes with every installation through the php floor (`se7enxweb/exponential-graphql`); graphql.ini `Enabled=enabled`;
  the content API follows it (`rest.ini [ContentApiSettings] Enabled=graphql`, unchanged); the contract documents are
  readable anonymously, each requester gets the classes and fields it may read. `Enabled=disabled` switches it off.
- Versioning: the major version stays in the URL path (`/api/content/v1`, the REST convention `/api/<prefix>/v<N>`
  of the kernel); changes within v1 are additive; every answer carries the schema hash
  (`X-Exponential-Schema`, `X-GraphQL-Schema`).
- Retired fields: an attribute removed from a class stays in the contract as a deprecated, nullable field that reads
  `null` until the installation's next release; the class edit shows a warning before the removal is stored.
- Key scopes per class and section: a personal API key can be narrowed to content classes and sections; the content
  API, GraphQL and the contract documents show such a key only those.
- CI: the contract check runs against the base branch's document and fails on a breaking change; a container job
  without node or npm installs Exponential and runs the contract tests.
- Clients: `se7enxweb/exponentialcms-client-<lang>` for TypeScript, PHP, Dart, Swift, C++/Qt, Vala/GObject and
  Python, each generated from the contract and released by its own CI, starting at 0.0.1. TypeScript first.
- Documentation: the kernel guide "Headless contract" (EN, DE), the eZpedia article `/en/exp/headless`, the pages
  on doc.exponential.earth (with the 10-minute Astro/React intro, EN and DE), the feature page on exponential.earth,
  and the starter `create-exponentialcms` that the intro walks through.
- Proof on alpha: the contract live with a TypeScript client demo.

## Out of scope

- A second URL scheme `/api/v1`: the version is in the path already; a new major version gets `/api/content/v2`.
- Writing through the content REST API (mutations stay GraphQL and the feature sets).
- Exponential 7.0 work of the ticket's later milestones.

## Capabilities

### New Capabilities
- `headless/contract`: defaults, anonymous public contract, retired fields, key scopes per class and section, the CI
  checks and the generated clients.

### Modified Capabilities
- `graphql/content-classes`: the anonymous request with the default settings gets the public classes.
- `api-keys/siteaccess-limit`: keys gain class and section limits beside the siteaccess limit.
