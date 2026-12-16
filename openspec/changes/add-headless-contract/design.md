# Design

## Context

Kernel change, no extension: the contract is part of the kernel since 6.0.15 (`kernel/classes/contentapi/`,
`kernel/classes/graphql/`, `kernel/classes/apikey/`). The decisions below are the owner's (2026-12-15) and bind the
implementation; Ekke reviews the pull requests after they merge on green CI, fixes go on top.

## Decisions

| Question of the ticket | Decision |
|---|---|
| Release | 6.0.15, one PR per change against `main`, merged on green CI |
| API versioning | major version in the URL path (`/api/content/v1`), additive minor changes, schema hash response header |
| Authentication | kernel API keys (`/exp/api_keys`, scopes per class and section) are the default; OAuth with PKCE as well, its tokens act as the signed-in user with the same permissions as GraphQL |
| Breaking class change | the class edit warns; a removed field stays as deprecated for one version; `exp:api:contract:check` fails CI |
| Permissions | the same rule as GraphQL; anonymous sees the public contract; internal classes (users, user groups, settings) never in a public schema |
| GraphQL | `webonyx/graphql-php` a default kernel dependency (`composer.json` `require`); the end point on by default, switchable off by a setting |
| Clients | generated in CI for TypeScript, PHP, Dart, Swift, C++/Qt (KDE), Vala/GObject (GNOME), Python (PyQt/PyGObject usable); one repository per language, `se7enxweb/exponentialcms-client-<lang>`, first version 0.0.1; TypeScript and OpenAPI validation first |
| No Node | a CI job runs Exponential in a container without node or npm binaries and passes the contract tests |
| Proof | the contract live on alpha with a TypeScript client demo |

### Defaults

- The library comes through the php floor, not the kernel's `require` (owner decision 2026-12-15): the metapackage
  `se7enxweb/exponential-graphql` 1.0.0 requires `webonyx/graphql-php ^15.32.3`, and `se7enxweb/exponential-php-floor`
  1.1.18, 1.2.18 and 1.3.19 require it, so every kernel installation gets the library by default. Exponential Platform
  Legacy and Nexus (and their starters) require `se7enxweb/graphql-php ^0.13`, which replaces `webonyx/graphql-php`;
  their root `composer.json` replaces `se7enxweb/exponential-graphql`, so Composer installs only their own library. A
  hard requirement in the kernel would have made their install unsolvable (proved with `composer update --dry-run`).
  Without the library `/api/graphql` answers `503` and nothing else changes; the content API and the OpenAPI document
  need none. The kernel keeps the library in `suggest` and `require-dev`.
- `settings/graphql.ini [GraphQLSettings] Enabled=enabled` (was `disabled`), `SiteAccessList[]` empty: every
  siteaccess. A site switches it off with `Enabled=disabled` in an override or a siteaccess, or with
  `./console exp:graphql:disable`.
- `settings/graphql.ini [GraphQLSettings] Introspection=enabled` (was `signed-in`): the SDL, `contentClasses` and the
  OpenAPI document (`rest.ini [ContentApiSettings] SchemaAccess=graphql` follows it) are read by everybody, each
  filtered by the requester's policies and, for a public request, never with `ExcludedClassList[]` or the internal
  classes.
- The administration's setup pages and `exp:graphql:status` say "on (default)".
- Upgrade note `doc/eng-us/bc/6.0/headless-api.md` and its German page: the defaults changed; how to keep the API off.

### Retired fields

- When a defined class is stored (`eZContentClass::storeVersioned()` calls `expContentApi::classChanged()`), the
  attributes of the previous defined version that are gone are recorded with the kernel release
  (`eZPublishSDK::version()`) in the site data row `exp_api_retired_fields` (table `ezsite_data`, no new table).
- The class catalogue adds a recorded field to its class as `deprecated` ("Removed from the class in <release>; ...")
  with `retired: true`. Both formats keep the field's type (a nullability change would itself be breaking); reads
  answer `null`, or the empty value of a type without null (an empty list, `false`, `""`).
- A record is active only while the installation runs the release recorded (one version); with the next release the
  field leaves the contract.
- `exp:api:contract:check` already accepts the removal of a field deprecated in the baseline, so the next release's
  check passes, and a direct removal without the retirement still fails.
- The class edit (`kernel/class/edit.php`, designs admin and admin4) shows a warning when a stored attribute is
  marked for removal on a class the contract shows: translation context `kernel/class/edit`, EN and DE.

### Key scopes per class and section

- Two new scope prefixes beside `siteaccess:`: `class:<identifier>` and `section:<id>`, stored in `expapikey.scopes`
  (no schema change). No prefix: every class and section the owner may read.
- `expGraphQLClassCatalogue::readableBy()` and the content API's reads intersect the owner's policies with the key's
  lists; the contract documents of such a key show only those classes.
- The key page of `/exp/api_keys` lets the owner pick classes and sections (admin and admin4, no inline CSS).

### CI

- `.github/workflows/api-contract.yml`: a job `contract-check` exports the document of the pull request and of its
  base (`share/api/exponential-core.openapi.json` at the merge base) and runs `bin/php/expapicontractcheck.php`;
  exit 1 fails the run.
- A job `no-node`: a container from the kernel's `docker/` image with node, npm, npx, yarn, pnpm and bun absent (the
  job asserts it), `composer install --no-dev`, the SQLite install, then the testsuite `contract`
  (`expContentApiOpenApiTest`, `expGraphQLSchemaTest`, `NoNodeInDefaultInstallTest`).

### Clients

- One repository per language, generated from the core document and from a site's exported document:
  `exponentialcms-client-typescript` (the kernel's own generator `@exponentialcms/codegen`), `-php`, `-dart`, `-swift`,
  `-qt` (C++/Qt), `-vala` (GObject), `-python`. Each CI fetches the contract of a kernel tag, validates it, generates,
  builds and tests, and releases on a tag; versions start at `0.0.1` and follow the release rules (last position counts
  on, tags immutable).

## Policies

No new policy. `content/read` with its Class and Section limitations decides what a requester sees; `apikey/create`
with its `Scope` limitation decides which scopes a key may hold.

## Database

No new table. Retired fields: one row in `ezsite_data` (`name = 'exp_api_retired_fields'`), written on demand.

## Risks / Trade-offs

- On by default exposes `/api/` on every upgraded site. Mitigation: the upgrade note names the switch, the public
  contract never contains internal classes, and the rate limits and the request shield apply.
- Anonymous introspection reveals the public content model. That model is visible on the site already; private
  classes stay hidden by the policies.
- Seven client repositories have to be maintained; they are generated, so their maintenance is the generator's and
  their CI's.
