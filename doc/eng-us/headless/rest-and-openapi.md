# The content REST API and the contract (OpenAPI 3.1 and GraphQL SDL)

**What this is.** Exponential describes its own content model. Every installation serves an OpenAPI 3.1 document and a
GraphQL schema (SDL), both generated from the content classes, both with a hash. Clients are generated from them:
TypeScript with `@exponentialcms/codegen`, PHP, Dart, Swift and others with openapi-generator. Nobody writes content
shapes by hand, so the server and its clients cannot drift apart. Beside the GraphQL API there is a plain JSON REST API,
`/api/content/v1`, for any front end that prefers HTTP and JSON.

**Optional, always.** The REST API is off unless headless is switched on, exactly like the GraphQL API (by default it
follows graphql.ini `Enabled`, which is `disabled`). All of it is part of the kernel and needs no Node.js or npm,
neither to install nor to run; Node is only used, if at all, by a front end at build time. A kernel test
(`NoNodeInDefaultInstallTest`) keeps it so.

**A first request:**

```bash
curl -s https://www.example.com/api/content/v1/version
```

```json
{"api":1,"apiVersions":[1],"openapi":{"version":"3.1.0","url":"https://www.example.com/api/openapi.json","hash":"cd7750bd72ef"},
 "schemaHash":"cd7750bd72ef","graphql":{"enabled":true,"url":"https://www.example.com/api/graphql",
 "sdlUrl":"https://www.example.com/api/graphql/schema.graphql","schemaHash":"19deb36636de"},
 "kernel":"6.0.15","siteaccess":"site","classes":92}
```

## One source of truth

| | REST (`/api/content/v1`) | GraphQL (`/api/graphql`) |
|---|---|---|
| Classes | the class catalogue (graphql.ini `ClassList[]`, `ExcludedClassList[]`, `HiddenFieldList[]`, `HiddenDatatypeList[]`) | the same catalogue |
| Schema | OpenAPI 3.1: `/api/openapi.json` | SDL: `/api/graphql/schema.graphql` |
| Per class | components `<Name>`, `<Name>Fields`, `<Name>Page`, operation `list<Name>Items` | object type `<type name>` implementing `Content` |
| Value types | `Image`, `RichText`, `Price`, `Link` ... | the same names and fields (a test pins it) |
| Hash | `X-Exponential-Schema`, `info.version` = `1.0.0+<hash>` | `X-GraphQL-Schema`, `siteaccess { schemaHash }` |
| Classes shown | those the requester may read (`readableBy()`) | the same rule for `contentClasses` and the SDL |
| Deprecation | `deprecated: true` | `@deprecated(reason:)` |
| Permissions | the user's policies | the same |
| Needs | nothing beyond the kernel | webonyx/graphql-php |

Both formats come from one class catalogue, and a kernel test (`expContentApiOpenApiTest`) proves they match: the
same classes, the same fields, the same nullability and lists, the same deprecations, for every datatype.

The component name of a class is its GraphQL type name in PascalCase (`x-graphql-type` keeps the GraphQL name). A class
whose name equals a core schema, ignoring case (a class `image` and the value type `Image`), gets `Content` appended:
`ImageContent`. Fields are keyed by the attribute identifier.

## Addresses

All addresses are per siteaccess, like every REST route (host, path, or the `X-Siteaccess` header).

| Method and path | Operation | Answer |
|---|---|---|
| `GET /api/content/v1/version` | `getVersion` | API version, kernel version, both schema hashes, the contract URLs |
| `GET /api/openapi.json`, `GET /api/content/v1/openapi.json` | `getOpenApiDocument` | the OpenAPI document |
| `GET /api/graphql/schema.graphql` | | the SDL, `ETag` and `X-GraphQL-Schema` = its hash |
| `GET /api/content/v1/classes` | `listClasses` | the classes and their fields |
| `GET /api/content/v1/classes/{identifier}` | `getClass` | one class |
| `GET /api/content/v1/classes/{identifier}/items` | `list<Name>Items` | a page of that class (typed per class) |
| `GET /api/content/v1/content/{contentId}` | `getContent` | one content (`Content`: one of the class schemas) |
| `GET /api/content/v1/content/remote/{remoteId}` | `getContentByRemoteId` | one content by remote id |
| `GET /api/content/v1/locations/{locationId}` | `getLocation` | the content at a location |
| `GET /api/content/v1/locations/{locationId}/children` | `listChildren` | a page of the content below it |
| `GET /api/content/v1/resolve?urlAlias=/about/company` | `resolvePath` | the content at a URL alias (`/` is the root); `path` is the old name of `urlAlias`, deprecated since 6.0.15 |
| `GET /api/content/v1/search?q=...` | `search` | a page of search results (the site's search engine) |

### Parameters

| Parameter | Where | Meaning |
|---|---|---|
| `lang` | every content route | the translation (`eng-GB`); default: the siteaccess languages in order |
| `imageAliases` | every content route | comma separated aliases each image field lists (default rest.ini `ImageAliases[]`); at most 10; an unknown alias is a 400 |
| `limit`, `offset` | lists | the page; `limit` defaults to `DefaultLimit` (25), at most `MaxLimit` (100) |
| `cursor` | lists | the `nextCursor` of the page before, instead of `offset` (the same opaque cursor as GraphQL) |
| `sort`, `order` | children, class items | `PATH`, `PUBLISHED`, `MODIFIED`, `SECTION`, `DEPTH`, `CLASS_IDENTIFIER`, `CLASS_NAME`, `PRIORITY`, `NAME`, `NODE_ID`; `ASC` or `DESC` |
| `class` | children, search | comma separated class identifiers |
| `depth` | children | 1 (the default: the children) to 10 |
| `parentLocationId` | class items, search | below this location (default for class items: the root of the siteaccess) |

### A content answer

```json
{"id":57,"remoteId":"9b47...","classIdentifier":"article","className":"Article","name":"Hello",
 "language":"eng-GB","languages":["eng-GB"],"mainLanguage":"eng-GB",
 "published":"2026-12-04T10:00:00+00:00","modified":"2026-12-04T10:00:00+00:00",
 "ownerId":14,"sectionId":1,"mainLocationId":59,"url":"https://www.example.com/news/hello",
 "location":{"id":59,"parentId":2,"contentId":57,"depth":2,"pathString":"/1/2/59/","urlAlias":"news/hello", "...":"..."},
 "href":"https://www.example.com/api/content/v1/content/57",
 "fields":{"title":"Hello","intro":{"html":"<p>...</p>","text":"...","xml":"<?xml ..."},
           "image":{"alt":null,"url":"https://...","width":800,"height":600,"mimeType":"image/jpeg","variations":[...]},
           "related":[{"id":60,"classIdentifier":"article","name":"Other","href":"https://.../content/60","...":"..."}]}}
```

A relation field gives `ContentReference` values (only content the user may read); follow `href` for all of it.

**Tags (eztags).** An eztags field keeps its own property, the serialized string of eztags, for one release as a
deprecated field (since 6.0.15). Beside it, `<identifier>_tags` lists its tags as `Tag` objects (`id`, `keyword` in the
translation of the field, `remoteId`, `parentId`, `mainTagId` for a synonym, `depth`, `pathString`, `languages`), an
empty list without tags. Read the list; the string leaves the contract in the next release.

### A page

```json
{"items":[...],"total":42,"limit":10,"offset":0,"nextCursor":"ZXhwOjk=",
 "links":{"self":"...?limit=10&offset=0","next":"...?limit=10&offset=10","prev":null}}
```

## Headers, caching and errors

- **ETag** on every 200 answer (a hash of the body). Send it back as `If-None-Match` and get `304 Not Modified`.
- **Cache-Control**: `public, max-age=<AnonymousMaxAge>` for anonymous answers, `private, no-cache` for signed-in
  ones; `Vary: Accept-Language, Authorization, X-Siteaccess`.
- **X-Exponential-Schema**: the hash of the OpenAPI document. A client compares it with the hash it was generated from
  (generated TypeScript code exports `SCHEMA_HASH`).
- **X-Exponential-Cache-Tags** (and httpcache.ini `TagHeader`): the same tags as the GraphQL API (`c<object>`,
  `l<node>`, `pl<parent>`, `p<node>`, `dq` for search); the event journal names the tags to purge
  ([Cache tags and invalidation](caching.md)). Contract answers carry `exp-schema`.
- **Rate limits**: one budget with the GraphQL API (graphql.ini `RateLimitPerMinute`, `RateLimitPublicKey`); keys
  also count against rest.ini `RateLimitPerMinute`.
- **CORS**: rest.ini `[CorsSettings]`, as for every REST route ([CORS, rate limits and the request
  shield](cors-rate-limits-and-shield.md)).

Errors are `application/problem+json` (RFC 9457):

```json
{"type":"urn:exponential:problem:not_found","title":"Not found","status":404,
 "detail":"There is no such content, or it may not be read.","code":"not_found"}
```

| Status | `code` | When |
|---|---|---|
| 400 | `bad_request` | a parameter is not valid (cursor, sort, depth, image alias, language) |
| 401 | | a key or token that is not valid (answered by the REST layer) |
| 403 | `forbidden` | the contract is not readable for this request (`SchemaAccess`) |
| 404 | `not_found` | not there, not readable by this user, or its class is not in the API |
| 404 | `disabled` | the API is switched off in this siteaccess |
| 429 | `rate_limited` | over the rate limit; see `Retry-After` |
| 503 | `internal` | `/api/graphql/schema.graphql` without the GraphQL library |

## Which classes a schema shows

The OpenAPI document, `/classes` and `/api/graphql/schema.graphql` (and the GraphQL root query `contentClasses`) show
only the classes the requester may read, by one rule (`expGraphQLClassCatalogue::readableBy()`):

- the classes of the API (graphql.ini `ClassList[]`, `ExcludedClassList[]`, `HiddenFieldList[]`, `HiddenDatatypeList[]`);
- narrowed to the classes of the requester's `content/read` policies (a policy without a Class limitation allows
  every class);
- for a public request (anonymous, or a public read key) never the internal classes: `user`, `user_group`,
  `common_ini_settings`, `template_look`, everything in `ExcludedClassList[]` (even when `ClassList[]` names it), and
  every class with an account or password attribute.

So two requesters may get two documents with two hashes; each is the contract of what that requester can read. The
console (`exp:api:openapi:export`) exports the whole API.

## Class changes are contract changes

- **The hash is in every answer**: `X-Exponential-Schema` (REST) and `X-GraphQL-Schema` (GraphQL).
- **Deprecate before you remove.** List the field in graphql.ini and leave it in place for a release:

  ```ini
  [GraphQLSettings]
  DeprecatedFieldList[]
  DeprecatedFieldList[article/short_title]=Use title.
  # or for every class: DeprecatedFieldList[*/legacy_code]=Not used any more.
  ```

  The field is then `deprecated: true` in the OpenAPI document and `@deprecated(reason: "Use title.")` in the SDL;
  generated TypeScript marks it in its doc comment. Remove the attribute in a later release.
- **A removed field stays for one version.** When an administrator removes an attribute from a class of the contract,
  the class edit warns before OK is pressed ("Removing fields changes the API contract"). After the store the field is
  still in both formats, with its type, marked deprecated ("Removed from the class in 6.0.15; reads null and leaves
  the contract with the next release."); it reads `null`, or the empty value of a type without null (an empty list,
  `false`, `""`). With the installation's next release it leaves the contract, and the contract check accepts that,
  because the field was deprecated in the baseline. The record is one row of `ezsite_data`
  (`exp_api_retired_fields`).
- **Check before a class change goes live**, against the last exported document:

  ```bash
  ./console exp:api:openapi:export --siteaccess=site --output=contract/openapi.json     # the baseline, kept in your repository
  # ... change classes ...
  ./console exp:api:contract:check --siteaccess=site --against=contract/openapi.json
  ```

  Breaking (exit 1): a class, path or field removed (a field may go once it was deprecated in the baseline), a field
  whose type or nullability changed. New classes, fields and paths are additive (exit 0); new deprecations are listed.
  Two documents without a site: `--against=<baseline> --current=<document>`; the kernel's CI checks its core document
  this way against the base branch of every pull request.

## Authentication

The same credentials as the GraphQL API ([Authentication](authentication.md)), always as `Authorization: Bearer ...`:

- none: the anonymous user and its policies;
- a personal API key with the scope `read` **or** `graphql:read` (so a public read key works here too; rest.ini
  `RouteScopes[]` may name several scopes separated by `|`);
- an OAuth2 access token.

## Settings: rest.ini `[ContentApiSettings]`

| Setting | Default | Meaning |
|---|---|---|
| `Enabled` | `graphql` | `graphql`: on wherever the GraphQL API is on (one switch for headless); `enabled` (with `SiteAccessList[]`) or `disabled` |
| `SiteAccessList[]` | empty | with `Enabled=enabled`: the siteaccesses; empty: all |
| `SchemaAccess` | `graphql` | who reads the OpenAPI document, the classes and the SDL: `graphql` follows graphql.ini `Introspection` (everybody by default: anonymous requests read the public contract); `signed-in`, `enabled` or `disabled`. `/version` is always open |
| `DefaultLimit`, `MaxLimit` | 25, 100 | page sizes |
| `AnonymousMaxAge` | 60 | seconds a shared cache may keep an anonymous answer |
| `ImageAliases[]` | `original` | the aliases an image field lists by default |

Headless is on by default in every siteaccess (graphql.ini `Enabled=enabled`); the REST API follows. Switch it off with
`./console exp:graphql:disable --siteaccess=site --apply`, or set up CORS and a key in one command with
`./console exp:graphql:enable --siteaccess=site --origin=... --key-for=... --apply` (see
[Operations](operations.md#switching-the-api-on)).

## When a class changes

Nothing has to be regenerated on the server. The class catalogue is cached per class change (the expiry
`class-identifier-cache`, set by every class store and, since 6.0.15, by a class removal), and the OpenAPI document
and the SDL are cached by the catalogue and their hash. The next request after a class edit gets the new document and
the new hash, on every node. The event journal records a `clear` event (scope `graphql`), so front ends whose webhook
or subscription asks for `clear` drop what they cached. `ezcache --clear-id=graphql` removes the catalogues, documents
and SDLs.

## Commands

```bash
./console exp:api:openapi:export --siteaccess=site --output=openapi.json
./console exp:api:openapi:export --siteaccess=site --server-url=https://www.example.com/api/content/v1
./console exp:api:openapi:export --core --output=share/api/exponential-core.openapi.json
./console exp:graphql:schema:export --siteaccess=site --output=schema.graphql      # writes schema.graphql.sha too
./console exp:api:contract --siteaccess=site                                       # versions and hashes
./console exp:api:contract --siteaccess=site --check=cd7750bd72ef                  # exit 1 on drift
./console exp:api:contract:check --siteaccess=site --against=contract/openapi.json # exit 1 on a breaking change
```

The core document (`share/api/exponential-core.openapi.json`, committed) is the document without classes: the value
types, `ContentBase`, `Location`, pages and errors. `@exponentialcms/datatypes` generates its value types from it.

## Generating clients

Clients are generated from the server's document; no client code is written by hand.

**TypeScript** (types and a typed client, no runtime dependency):

```bash
npx -p @exponentialcms/codegen exponential-codegen --openapi https://www.example.com/api/openapi.json --out src/exponential.ts
# or from the GraphQL SDL
npx -p @exponentialcms/codegen exponential-codegen --sdl https://www.example.com/api/graphql/schema.graphql --out src/exponential-graphql.ts
```

`EXPONENTIAL_API_KEY` is sent as the bearer token when it is set (the contract is readable for signed-in requests by
default). Add `--check` in CI: it exits 1 when the file is out of date.

**Other languages.** The document is plain OpenAPI 3.1, so any generator that reads it works (openapi-generator for
PHP, Dart, Swift, Kotlin and others). Tested recipes for PHP, Dart and Swift, generated and compiled in CI, are
planned; today CI proves the TypeScript generation and the validity of the document (workflow `api-contract.yml` of the
kernel, and the tests of `exponentialcms-codegen`).

## Versioning policy

- The major version is in the path: `/api/content/v1`. Within v1 changes are additive only: new routes, new optional
  parameters, new fields in answers, new classes. Clients must ignore fields they do not know.
- A breaking change gets `/v2`, served beside `/v1` for at least 12 months; `/version` lists `apiVersions`.
- `info.version` is `1.0.0+<schema hash>`: the API version, and the content model as build metadata.
- The schema hash changes when the content model changes (a class, an attribute, a datatype, the naming) or the
  generator changes, and never because of the host. It is not a version: compare it for equality only.

See also: [GraphQL API reference](graphql-reference.md), [Datatypes](datatypes.md),
[Headless with Astro and React in 10 minutes](astro-react-in-10-minutes.md).
