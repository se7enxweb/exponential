# Feature sets: operations on the contract

**What this is.** The content REST API and the GraphQL API describe the content classes of a site
([The content REST API and the contract](rest-and-openapi.md)). Feature sets add everything else a headless client
needs, such as search suggestions, image variations, version diffs, notifications or the health of the site, as
**operations** on the same contract. Each operation is described once, in PHP, with a JSON Schema for its input and
its answer. From that one description the kernel makes:

- a REST route below `/api/content/v1`,
- a root field of the GraphQL API (`Query.<name>` or `Mutation.<name>`),
- a path of the OpenAPI document and the matching types of the SDL,
- a part of the schema hash (`X-Exponential-Schema`), which `exp:api:contract:check` compares,
- the list of operations a request may call (`/api/content/v1/operations`).

The same input and the same checks apply on both transports, so REST and GraphQL give the same answer.

**Optional, always.** No set is on in a new installation. A set answers only where the content API is on
(`rest.ini [ContentApiSettings] Enabled`) **and** the set is named in `rest.ini [ApiOperationSettings]
EnabledSetList[]`. While no set is on, the OpenAPI document, the SDL and their hashes are exactly what they were
before feature sets existed. Nothing needs Node.js.

## The sets

| Set (`EnabledSetList[]`) | Page |
|---|---|
| `operations` | this page (comes with the first set) |
| `services` | [The services bridge](services-bridge.md) |
| `health` | [Health and status](health-and-status.md) |
| `tron` | [The tron tool catalogue](tron-tools.md) |
| `search` | [Search](search.md) |
| `media` | [Media](media.md) |
| `i18n` | [Languages (i18n)](i18n.md) |
| `seo` | [SEO and routing](seo-and-routing.md) |
| `webhooks` | [The webhooks API](webhooks-api.md) |
| `account` | [Accounts (self-service)](accounts.md) |
| `sites` | [Multi-site](multi-site.md) |
| `audit`, `analytics` | [Analytics and audit](analytics-and-audit.md) |
| `bulk`, `migration` | [Bulk operations and content jobs](bulk-and-jobs.md) |
| `events` | [The event feed](events-feed.md) |
| `forms` | [Forms](forms.md) |
| `commerce` | [Commerce](commerce.md) |
| `access` | [Access: what may I do?](access.md) |
| `navigation` | [Navigation](navigation.md) |
| `objects` | [Relations, states, sections and the trash](objects.md) |
| `cache` | [Cache: state and purge](cache.md) |
| `mailpreferences` | [E-mail preferences and consent](mail-preferences.md) |
| `bookmarks` | [Bookmarks](bookmarks.md) |
| `community` | [Community: comments, reviews, polls](community.md) |
| `feeds` | [Feeds as JSON Feed](feeds.md) |
| `export` | [Content as PDF](pdf-export.md) |
| `editorial` | [Versions and editorial work](versions-and-editorial.md) |
| `notifications` | [Notifications](notifications.md) |
| `links` | [Links](links.md) |
| `roles` | [Roles](roles.md) |
| `urlaliases` | [URL aliases and wildcards](url-aliases.md) |
| `contentclasses` | [Content classes](content-classes.md) |
| `users` | [Users directory](users.md) |
| `workflows` | [Workflows](workflows.md) |
| `collaboration` | [Collaboration](collaboration.md) |

Extensions add sets of their own (eZ Tags, the newsletter, the help desk ...); their documentation lists them.

## Contents

- [Switching a set on](#switching-a-set-on)
- [What a request sees](#what-a-request-sees)
- [Calling an operation](#calling-an-operation)
- [Errors](#errors)
- [Writing a feature set (for extension authors)](#writing-a-feature-set-for-extension-authors)
- [How the descriptor becomes OpenAPI and GraphQL](#how-the-descriptor-becomes-openapi-and-graphql)
- [Deprecation and the contract check](#deprecation-and-the-contract-check)
- [Generated clients](#generated-clients)
- [Settings](#settings)
- [Tests](#tests)
- [Related pages](#related-pages)

## Switching a set on

In `settings/override/rest.ini.append.php` (or a siteaccess's `rest.ini.append.php`):

```ini
[ApiOperationSettings]
EnabledSetList[]=health
```

Clear the INI cache and the GraphQL caches afterwards:

```bash
php bin/php/ezcache.php --clear-tag=ini --allow-root-user
php bin/php/ezcache.php --clear-id=graphql --allow-root-user
```

The set `operations` comes with the first set you switch on that is there: a set an extension switches on for
itself (`cjw_newsletter`'s `newsletter`) adds nothing, not even `operations`, while its own switch is still off. Which sets exist depends on the kernel version and the
active extensions; `./console exp:api:openapi:export` lists their paths, and every set has its own page in this
section.

## What a request sees

The OpenAPI document (`/api/openapi.json`), the SDL (`/api/graphql/schema.graphql`), the GraphQL schema and
`/api/content/v1/operations` show only the operations the request may call:

| The operation's `policy` | Shown to |
|---|---|
| `public` | everybody |
| `user` | signed-in users |
| `array( module, function )` | users whose roles grant that policy (any limitation counts as granted for the listing; the call checks the object) |
| `internal => true` | never to a public request (anonymous, or a public read key), whatever the policy |

Only the component schemas that the shown operations use are in the document. The schema hash covers what is shown,
so two users with different rights can see two hashes; a generated client compares the hash it was made from with
the one of its own requests.

The console (`exp:api:openapi:export`, `exp:graphql:schema:export`) shows every operation that is switched on.

```bash
curl -s https://www.example.com/api/content/v1/operations
```

```json
{"hash":"3f1c0e9a2b7d",
 "sets":[{"set":"health","description":"Health and status of the installation.","version":"1","operations":3},
         {"set":"operations","description":"The operations of the contract: what this request may call.","version":"1","operations":2}],
 "operations":[{"id":"health.live","set":"health","kind":"query","method":"GET","path":"/health/live",
                "graphqlField":"Query.healthLive","summary":"...","scope":"read","deprecated":null,"events":[]}, "..."]}
```

`/api/content/v1/operations/{id}` (operation `operations.get`, GraphQL `operationsGet`) gives one operation with its
input and output JSON Schema.

## Calling an operation

A query operation is a `GET`. Its arguments are the path parameters and the query string; a list is comma separated
(`states=draft,published`), a boolean is `true` or `false`.

```bash
curl -s 'https://www.example.com/api/content/v1/operations?set=health'
```

The same in GraphQL; the field name is the id in camel case (`operations.list`: `operationsList`):

```graphql
{ operationsList(set: "health") { hash operations { id graphqlField summary } } }
```

A mutation operation is a `POST`, `PUT`, `PATCH` or `DELETE` with a JSON body, and `Mutation.<name>` in GraphQL:

```bash
curl -s -X POST https://www.example.com/api/content/v1/search/saved \
  -H 'Authorization: Bearer expk_...' -H 'Content-Type: application/json' \
  -d '{"name":"Weekly news","query":"news"}'
```

A request runs as its user: anonymous, a personal API key, a public read key or an OAuth token
([Authentication](authentication.md)). With an API key, the key needs the scope of the operation as well: `read` for
a query unless it names another, `edit` for a mutation unless it names another. `graphql:read` counts as `read` and
`graphql:write` as `edit`. The route itself accepts the scopes of `rest.ini [ApiKeySettings]
RouteScopes[expApiOperationRestController_operation]`.

Answers of query operations have an `ETag` (`If-None-Match` gives 304), `X-Exponential-Schema` and the cache tags the
operation names (`X-Exponential-Cache-Tags`); anonymous answers may be kept by a shared cache for
`[ContentApiSettings] AnonymousMaxAge` seconds. Answers of mutations are `private, no-store`. Rate limits are those of
the content API.

## Errors

REST answers `application/problem+json` (RFC 9457); GraphQL gives the error with `extensions.code`:

| HTTP | `code` (REST) | `extensions.code` (GraphQL) | When |
|---|---|---|---|
| 400 | `bad_request` | `BAD_USER_INPUT` | the body is not a JSON object |
| 401 | `unauthorized` | `FORBIDDEN` | an anonymous request calls an operation that needs a user |
| 403 | `forbidden` | `FORBIDDEN` | the user lacks the policy |
| 403 | `insufficient_scope` | `FORBIDDEN` | the API key lacks the scope |
| 404 | `not_found` | `NOT_FOUND` | no such operation here (or the set is off), or the thing asked for is not there |
| 422 | `invalid` | `VALIDATION` | the input does not fit the input schema; `errors[]` lists each failed check (`/limit: greater than 50`) |
| 409 | `conflict` (or a set's own code) | `BAD_USER_INPUT` | the state does not allow it now (a job that already finished, a download that is not ready) |
| 412 | `precondition_failed` | `CONFLICT` | the `If-Match` of a REST request names none of the current ETags (a draft changed since it was read); GraphQL sends no `If-Match` |
| 429 | `rate_limited` | `RATE_LIMITED` | over the rate limit |
| 500 | `internal`, `contract_violation` | `INTERNAL` | the operation failed (the site's error log has the reason), or answered outside its output schema while `ValidateAnswers=enabled` |
| 503 | `unavailable` | `INTERNAL` | a service the operation needs is not there (the secret store, the shop's gateway) |

A set may add codes of its own; its page lists them. A code, once released, stays. A set that took over GraphQL
fields an extension defined before keeps their `extensions.code` (`DISABLED`, say) with the fifth argument of
`expApiProblem( status, detail, code, extra, graphqlCode )`.

## Writing a feature set (for extension authors)

A set is one class implementing `expApiOperationProvider` and a line of settings. The class names its set, a
version, the component schemas and the operations:

```php
class myShopApiOperations implements expApiOperationProvider
{
    public function set() { return 'myshop'; }
    public function description() { return 'Opening hours and stores.'; }
    public function version() { return '1'; }       // a new version changes the schema hash
    public function isAvailable() { return true; }   // e.g. false while a table is missing

    public function schemas()
    {
        // names are PascalCase and start with the set in PascalCase (Myshop...)
        return array(
            'MyshopStore' => array( 'type' => 'object', 'required' => array( 'id', 'name', 'open' ),
                                    'properties' => array( 'id' => array( 'type' => 'integer' ),
                                                           'name' => array( 'type' => 'string' ),
                                                           'open' => array( 'type' => 'boolean' ),
                                                           'note' => array( 'type' => array( 'string', 'null' ) ) ) ),
        );
    }

    public function operations()
    {
        return array(
            array( 'id' => 'myshop.stores.get', 'kind' => 'query', 'http' => array( 'GET', '/stores/{id}' ),
                   'summary' => 'One store with its opening state.',
                   'input' => array( 'type' => 'object', 'required' => array( 'id' ),
                                     'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/MyshopStore' ),
                   'policy' => 'public',
                   'handler' => array( __CLASS__, 'store' ) ),
        );
    }

    public static function store( array $input, expApiOperationCall $call )
    {
        $store = myShopStore::fetch( $input['id'] );
        if ( !$store )
            throw new expApiProblem( 404, 'There is no store ' . $input['id'] . '.' );
        $call->addTags( array( 'myshop-store-' . $input['id'] ) );
        return array( 'id' => $store->id, 'name' => $store->name, 'open' => $store->isOpen(), 'note' => null );
    }
}
```

`extension/myshop/settings/rest.ini.append.php`:

```ini
[ApiOperationSettings]
ProviderList[]=myShopApiOperations
```

The site switches the set on with `EnabledSetList[]=myshop`. The operation is then `GET
/api/content/v1/myshop/stores/{id}` and `Query.myshopStoresGet(id: Int!): MyshopStore!`.

### The descriptor

| Key | Required | What |
|---|---|---|
| `id` | yes | `<set>.<name>[.<name>]`, lower camel case parts. The GraphQL field and the OpenAPI `operationId` are the id in camel case. |
| `kind` | no | `query` (default) or `mutation` |
| `http` | yes | `array( method, path )`: a query is `GET`; a mutation `POST`, `PUT`, `PATCH` or `DELETE`. The path is below the set; `{name}` takes a required input property. |
| `summary` | yes | one sentence; `description` adds more |
| `input` | no | a JSON Schema of `type: object`. Property names are camel case. A `GET` takes only scalars and lists of scalars (they are query parameters). |
| `output` | yes | a JSON Schema, usually `array( '$ref' => '#/components/schemas/<Name>' )` |
| `policy` | yes | `'public'`, `'user'` or `array( module, function )` |
| `scope` | no | the API key scope; default `read` for a query, `edit` for a mutation |
| `handler` | yes | `function( array $input, expApiOperationCall $call )`, returning the answer |
| `deprecated` | no | the reason; marks the operation deprecated in both formats |
| `internal` | no | `true`: never shown to a public request |
| `events` | no | the event kinds the operation can emit (listed in `/operations`) |
| `name` | no | the GraphQL field and `operationId` when they cannot be the id in camel case: a set that took over fields keeps their names (`migration.list`: `migrations`). It starts with the set and is checked like an id (lower camel case, not taken). |
| `problems` | no | status => problem codes the operation answers with beside the shared ones (`409 => array( 'already_submitted' )`): each status becomes a response of the OpenAPI operation, and `Problem.code` lists every code named |

The handler gets the input already checked against the input schema (the kernel's `expJsonSchemaValidator`: types,
`enum`, `required`, `additionalProperties`, lengths, `pattern`, `minimum`/`maximum`, `items`, `oneOf` ...). It reads
through the rights of `$call->user`, as every kernel read does. `$call->public` is true for anonymous requests and
public read keys; never answer internal data then. To refuse, throw `expApiProblem( status, detail, code )`. Any
other exception becomes a 500 with the reason in the error log only. Over GraphQL, `$call->context` is the
`expGraphQLContext` of the request (how it signed in, its HTTP method, the form token check, the request id, the
audit), for a set that applies the GraphQL API's own rules; over REST and in the console it is `null`.

A provider with one fault (a schema without the set prefix, a reference to a missing schema, an id of another set, a
path the content API already has, a `GET` argument that is an object ...) is left out whole, with the reason in the
error log, so a broken set never becomes half a contract.

### Content fields and privacy

An operation that answers values of content fields applies the rule of the GraphQL API (graphql.ini
`[GraphQLSettings]`) through one helper: `expApiOperationCall::fieldShown( class, attribute, datatype, signedIn )`, or
`$call->showsField( $attribute )` for the request. `HiddenFieldList[]` and `HiddenDatatypeList[]` are never answered (by
default user accounts, passwords and the recipient and sender addresses of the standard forms); a field of
`AnonymousHiddenDatatypeList[]` (`ezemail` by default) only to signed-in requests, unless `AnonymousAllowedFieldList[]`
names it. The second factor of a sign-in (`sevenxauthentication2fa`) is never answered, whatever a site's
`HiddenDatatypeList[]` says (`expApiOperationCall::NEVER_DATATYPES`): it belongs to the web form only. A public read
key counts as anonymous. The content REST API answers such a field as `null` for an anonymous
request, and the OpenAPI document marks it nullable, as the SDL does. `expApiFieldPrivacyTest` walks every set of
`ProviderList[]` and fails for one that reads content fields without the helper.

## How the descriptor becomes OpenAPI and GraphQL

| Descriptor | OpenAPI 3.1 | GraphQL |
|---|---|---|
| `id` `search.saved.list` | `operationId: searchSavedList`, tag `search` | field `searchSavedList` |
| `kind: query` | `get` | `Query` |
| `kind: mutation` | `post` / `put` / `patch` / `delete`, JSON `requestBody` | `Mutation` |
| input property, required | a parameter or body property, required | an argument, non-null |
| `string`, `integer`, `number`, `boolean` | the same | `String`, `Int`, `Float`, `Boolean` |
| `enum` of names (`draft`, `published`) | the same | an enum type `<Operation><Property>` or the component's name |
| `array` | the same (`style: form, explode: false` for a query parameter) | a list |
| object with properties | the same, or the component | an object type, `<Name>Input` in arguments |
| `type: [x, "null"]` | the same | nullable |
| object of free form, `oneOf`, `anyOf` | the same | the scalar `JSONValue` |
| component `<Name>` | `#/components/schemas/<Name>` | type `<Name>` |
| `deprecated` | `deprecated: true` | `@deprecated(reason:)` |

### Taking over fields an extension defined before

An extension that had hand-written GraphQL fields moves them onto the catalogue under the same names, so there is one
contract and existing clients keep working:

- the operation ids give the old names (`newsletter.subscribe`: `newsletterSubscribe`);
- the component schemas carry the old type names; a component used only as an argument keeps a name without the
  suffix `Input` with `'x-graphql-name' => '<Name>'` (checked like a component name: the set prefix, not taken);
- an optional argument that clients may send as `null` is typed `array( '<type>', 'null' )`;
- an answer that was nullable is `'output' => array( 'oneOf' => array( array( '$ref' => ... ), array( 'type' => 'null' ) ) )`;
- refusals keep their GraphQL codes (the fifth argument of `expApiProblem`), and `$call->context` gives the GraphQL
  request where the old rules need it;
- a field whose name is not `<set><Name>` keeps it with the descriptor key `name` (`migrations` of `migration.list`);
- the hand-written fields step aside on a kernel with the catalogue (their schema extension answers `isAvailable()`
  false), so no field is defined twice. A kernel set steps them aside only while it is switched on
  (`migration`: `expMigrationGraphQLExtension::servedByTheContract()`), so a site with the set off keeps the fields.

A parity test of the extension compares the SDL of both. `cjw_newsletter` 5.2.1 is the first such set, the kernel's
migrations (`expApiMigrationOperationsTest`) the second.

### Events of a set

A provider whose set emits events of its own kinds implements `expApiOperationEventProvider` (one more method,
`eventKinds()`, with the declarations of `expGraphQLEventExtension`: description, object, policy, fields). The kinds
are registered while the set is switched on, so webhooks, subscriptions and the feed of the set `events` offer them;
the set notes an event with `expGraphQLEventListener::packageEvent()`. The set `bulk` declares the job events this way.

Extensions beside the standard: every OpenAPI operation of a set has `x-exponential-operation` (the id),
`x-graphql-field` (`Query.<name>` or `Mutation.<name>`) and `x-exponential-scope`; the document has
`x-exponential-operations-hash`.

## Deprecation and the contract check

Within version 1 of the API, operations are only added. To remove one, mark it deprecated first
(`'deprecated' => 'Use search.query.'`), release, and remove it in a later release.
`./console exp:api:contract:check --against=<an exported openapi.json>` fails (exit 1) on:

- an operation removed that was not deprecated in the exported document (`POST /search/saved removed`),
- an operation that changed its `operationId`,
- a property of a component schema removed without deprecation, or one whose type or nullability changed.

Removing a deprecated operation is reported as additive (`GET /fixture/old removed after it was deprecated`).

## Generated clients

Clients are generated from the document; nothing is written by hand:

```bash
npx exponential-codegen --openapi https://www.example.com/api/openapi.json --out src/exponential.ts
```

The query operations of the sets come out as typed methods of `createContentApi()` next to the content types
(`api.operationsList({ set: 'health' })`), their answers typed by the component schemas. Mutations (a JSON body) are
in the document and the SDL; the TypeScript generator writes methods for them once it supports request bodies.
The GraphQL fields are in the SDL, for clients that generate from GraphQL.

## Settings

`rest.ini`:

```ini
[ApiOperationSettings]
# the providers (an extension appends its own)
ProviderList[]
# the sets switched on (none by default)
EnabledSetList[]
# enabled: check every answer against its output schema (development and tests)
ValidateAnswers=disabled

[ApiKeySettings]
RouteScopes[expApiOperationRestController_operation]=read|graphql:read|edit|graphql:write|publish|remove
# the signed file routes of the sets (downloads of exports, uploads of media)
RouteScopes[expApiOperationRestController_exportFile]=read|graphql:read
RouteScopes[expApiOperationRestController_uploadFile]=edit|graphql:write
```

`graphql.ini [GraphQLSettings] SchemaExtensionList[]=expApiOperationGraphQLExtension` puts the operations into the
GraphQL schema; it is available only while a set is on, so the schema and its hash do not change otherwise.

## Tests

`tests/tests/kernel/classes/api/expApiOperationTest.php` (no database) proves with a fixture set: the descriptor
checks, the paths and schemas of the document, the hash, what each user sees, a call through both transports with
the same answer and the same refusals, the parity of the GraphQL arguments and types with the OpenAPI operations,
the REST routes, the contract check, and that the default installation has no operation. A set's own tests add
its handlers and permissions.

## Related pages

- [The content REST API and the contract](rest-and-openapi.md)
- [Authentication](authentication.md): keys, scopes and tokens
- [Compatibility and upgrades](compatibility-and-upgrades.md): what stays stable
- [Maintainer guide](maintainer-guide.md)
