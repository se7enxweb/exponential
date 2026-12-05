# The services bridge: ezjscore server functions on the contract

**What this is.** An Exponential installation answers about 1,250 ezjscore server functions at
`/ezjscore/call/<section>::<method>`: the 1,160 declared services of expservices (nodes, objects, classes, users,
search, tags, URL aliases, versions, commerce, community ...) and those of ezjscore, ezoe, eztags, ezstarrating,
expai and other extensions. The services bridge puts the ones a site opts in to on the API contract as typed
operations of the set `services` ([Feature sets](feature-sets.md)): a REST route, a GraphQL field, a path of the
OpenAPI document, types in the SDL, part of the schema hash. Generated clients get them like every other operation.

**Nothing is exposed by default, and there is no generic call.** A function becomes an operation only when all of
these hold:

1. the set `services` is switched on (`rest.ini [ApiOperationSettings] EnabledSetList[]=services`),
2. `rest.ini [EzjscoreBridgeSettings] ExposedFunctionList[]` names it,
3. the inventory classifies it **headless-useful** (never ui-only, unsafe or dead), and
4. its input is known: an expservices declaration, or `#[expApiFunction]` / `@api-input` on any other function.

There is no operation that takes a function name: every exposed function is its own operation with its own input
schema, policy and scope.

## Contents

- [The inventory](#the-inventory)
- [Switching the bridge on](#switching-the-bridge-on)
- [What an exposed function looks like](#what-an-exposed-function-looks-like)
- [Permissions](#permissions)
- [Writes](#writes)
- [Typed answers](#typed-answers)
- [Declaring the contract of other functions](#declaring-the-contract-of-other-functions)
- [The starting allowlist](#the-starting-allowlist)
- [Errors](#errors)
- [Settings](#settings)
- [Tests and proof](#tests-and-proof)
- [Related pages](#related-pages)

## The inventory

```bash
./console exp:api:ezjscore:inventory --siteaccess=site            # counts per section and class
./console exp:api:ezjscore:inventory --format=md --output=var/tmp/ezjscore.md
./console exp:api:ezjscore:inventory --category=unsafe --format=json
./console exp:api:ezjscore:inventory --allowlist --reads          # rest.ini lines of the useful reads
./console exp:api:ezjscore:inventory --fail-on=dead               # exit 1 when a declared function is missing (CI)
```

It reads every `[ezjscServer_<section>]` block of `ezjscore.ini` in effect for the siteaccess and sorts each
function into one category, with the reason:

| Category | Meaning | Examples of reasons |
|---|---|---|
| `headless-useful` | a data read or an action with clear inputs and outputs | "declared read with access content/read" |
| `ui-only` | answers HTML, a template, JavaScript or CSS, or helps an admin widget | a template function, `eZTemplate::factory`, the ezjscore packer |
| `unsafe` | debug or configuration internals, file system or program access, a write without a permission or form token check, a write open to anonymous users | `expdebug`, `expini` (INI values may hold secrets), `shell_exec`, `file_put_contents` |
| `dead` | the class or the method is not there | a declared service whose method was removed |

expservices functions are read from their declarations (`summary`, `access`, `write`, `args`, `returns`, and the
optional `post` and `output`); the others from their code. The required arguments and the POST fields are read off
the code: `self::arg( $args, 0, 'int' )` without a default is a required argument, `self::post( 'name', 'string' )` a
required POST field; a helper that receives `$args` is read too.

The classification reads code, so it is a strong hint, not a proof. That is why the bridge needs both: the allowlist
says what the site wants, the inventory says what may never go out.

**Counts on the full installation (all shipped extensions, 2026-12-04):**

| Siteaccess | Functions | headless-useful | ui-only | unsafe | dead |
|---|---|---|---|---|---|
| site | 1,247 | 1,157 | 28 | 62 | 0 |
| admin (expai's functions too) | 1,338 | 1,245 | 31 | 62 | 0 |

The unsafe ones are the debug bar (32), `expini` (10), `exprad` (7), `expdebug` (6), `expvelocity` (5), and single
functions that touch files (`ezajaxuploader::preview`) or write without a check (`ezautosave::saveDraft`).

## Switching the bridge on

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=services
```

The kernel's `rest.ini` already registers the provider (`ProviderList[]=expApiEzjscoreBridge`) and carries a starting
allowlist ([below](#the-starting-allowlist)). To expose fewer functions, empty the list and name your own:

```ini
[EzjscoreBridgeSettings]
ExposedFunctionList[]
ExposedFunctionList[]=expnode::get
ExposedFunctionList[]=expnode::children
ExposedFunctionList[]=expsearch::search
```

An allowlisted function that the inventory does not call headless-useful, or whose input is unknown, is left out
with a warning in the log of the site naming the reason (`expini::get: unsafe (configuration internals ...), never
exposed`).

## What an exposed function looks like

`expnode::children` (declared `args: node_id int, sort string, order string, limit int, offset int, filter json`):

| | |
|---|---|
| Operation | `services.expnode.children` |
| REST | `GET /api/content/v1/services/expnode/children?nodeId=2&limit=10` |
| GraphQL | `servicesExpnodeChildren(nodeId: Int!, sort: String, order: String, limit: Int, offset: Int, filter: String): ServicesExpnodeChildrenResult!` |
| Input | the declared arguments in camel case, in order; `nodeId` required because the code reads it without a default; `filter` (JSON) as JSON text in a query parameter |
| Answer | `{ "data": [ServicesNode ...], "meta": { "total", "offset", "limit", "count", "has_more" } }` |
| Policy | the declaration's `access`: `content/read` |
| Key scope | `read` (a write: `edit`) |

```bash
curl -s 'https://www.example.com/api/content/v1/services/expnode/children?nodeId=2&limit=2'
```

```graphql
{
  servicesExpnodeChildren(nodeId: 2, limit: 2) {
    data { node_id name class url_alias }
    meta { total has_more }
  }
}
```

The names follow fixed rules: the operation is `services.<section>.<method in camel case>`, the path
`/services/<section>/<method in kebab case>`, the field `services<Section><Method>`. Output property names are those
of the function (`node_id`), input property names camel case (`nodeId`).

## Permissions

A call passes four checks, in this order:

1. **The operation's policy**: the expservices `access` declaration (`public`, `user` or `module/function`), or
   `ezjscore/call` for a function of a block with `Functions[]`. An operation is listed only to who passes it.
2. **ezjscore's own model**: the router (`ezjscServerRouter`) checks the block's `Functions[]` against the user's
   `ezjscore/call` policies with the `FunctionList` limitation (and `PermissionPrFunction`, `RequirePolicy`), as for a
   call to `/ezjscore/call`.
3. **The API key's scope**: `read` for a read, `edit` for a write (`graphql:read` and `graphql:write` count as these).
4. **The function's own checks**: expservices `guard()` (login, policy with its limitations), node permissions
   (`canRead`, `canEdit`), and whatever else the function checks.

## Writes

A write (`write => true`) is a `POST` operation and a GraphQL mutation. It needs a POST and either the form token of a
session or a request signed in by a header: an API key or an OAuth token. The bridge tells expservices when the request
was signed in by a header, so no form token is asked for: a browser cannot send such a request on its own, so there is
nothing to forge. Every write is recorded in the audit as when called through ezjscore.

The POST fields of a write come from its declaration (`'post' => array( 'name' => 'string' )`) or are read off its code
(`self::post( 'name', 'string' )`). A write that mentions POST fields in its summary but declares none and reads none
the scan can see is left out.

## Typed answers

The answer of an expservices function is its envelope without `ok`: `{ "data": ..., "meta": {...} }`. `data` is typed
when the declaration has `'output'`, or when `expApiEzjscoreSchemas::OUTPUTS` lists the function; otherwise it is the
scalar `JSONValue` (any JSON) until someone types it. The first typed ones, checked against real answers on a
sandbox: `expnode::get`, `parent`, `children`, `subtree`, `find`, `hidden`, `siblings`, `path`, `locations` and
`expsearch::search` (data `ServicesNode` or a list of them). Components: `ServicesNode`, `ServicesObject`,
`ServicesMeta`, `ServicesCount`.

To type a function, add `'output'` to its declaration:

```php
'get' => array( 'summary' => 'A node with its object', 'access' => array( 'content', 'read' ), 'write' => false,
                'args' => array( 'node_id' => 'int' ), 'returns' => 'node',
                'output' => array( '$ref' => '#/components/schemas/ServicesNode' ) ),
```

Run the site with `rest.ini [ApiOperationSettings] ValidateAnswers=enabled` while you type: an answer outside its
schema is then refused with 500 `contract_violation` and the log names the field.

## Declaring the contract of other functions

A function that is not an expservices service declares its input and output with the attribute `expApiFunction`
(PHP 8):

```php
#[expApiFunction( summary: 'The rating of a node.',
                  input: array( 'type' => 'object', 'required' => array( 'nodeId' ),
                                'properties' => array( 'nodeId' => array( 'type' => 'integer' ) ) ),
                  output: array( 'type' => 'object', 'required' => array( 'average' ),
                                 'properties' => array( 'average' => array( 'type' => 'number' ) ) ) )]
public static function rating( $args ) { ... }
```

or with docblock tags (for code that must run on older PHP):

```php
/**
 * @api-summary The rating of a node.
 * @api-input {"type": "object", "required": ["nodeId"], "properties": {"nodeId": {"type": "integer"}}}
 * @api-output {"type": "object", "required": ["average"], "properties": {"average": {"type": "number"}}}
 */
```

The input properties are the function's positional arguments, in order. `@api-write` (or `write: true`) makes it a
mutation. Its answer is passed on as it is (no envelope).

## The starting allowlist

`rest.ini` ships with 627 functions: the headless-useful **reads** of the expservices domains, made with
`exp:api:ezjscore:inventory --allowlist --reads` on the full installation, without the administration internals
(`expsessionadmin`, `expsession`, `expcache`, `expcronjob`, `expextension`, `exppackage`, `expsystem`, `expaudit`,
`expworkflow`, the catalogue `expservices`). By domain: expnode 33, expuser 32, expobject 25, expclass 25, exptags 21,
explayout 21, exporder 20, expurlalias 18, expproduct 18, expversion 17, expimage 17, expstats 16, expattribute 16,
expsearch 15, expfile 15, and the rest of the content, user, commerce, community and media domains. Writes are
opt-in per site. The set itself stays off until a site switches it on.

### What the default list leaves out

The operations of the feature sets answer content fields under graphql.ini's privacy rule (hidden fields, e-mail
addresses for signed-in requests only, see [Feature sets](feature-sets.md#content-fields-and-privacy)); a bridged
function answers whatever its service returns. So 72 reads are not in the shipped list: every function that answers
values of content fields (`expattribute::get|value|string|history|languages|byDataType`, `expnode::dataMap|attribute`,
`expobject::dataMap|attribute|owner`, `expversion::dataMap|compare|creator|allDrafts`, `exptranslation::content`,
`expproduct::view|viewByObject`, `expsearch::byAttribute`, `expinfocollection::view|summary`), and every one that
answers data of other users (`expuser` lookups, searches, lists, profiles, login state, roles and policies, existence
of a login; `expusergroup` members; `exporder` accounts, searches and customers; `expnotification` subscribers;
`expnewsletter::users`; other users' preferences, baskets and wish lists; `expcollaboration::participants`;
`expcomment`, `expreply` and `exptopic` by user; `expstats::topowners`; discount members; role holders). The
first-class operations (`content`, `editorial`, `forms`, `commerce`, `account` ...) cover what front ends need of
these. **A site that adds a function to `ExposedFunctionList[]` takes responsibility for what it answers**: check
that it answers no field value, address or data of another person to a request that must not see it.

### A function a feature set replaces

When a feature set does the job of bridged functions with its own typed operation, the bridged function is deprecated,
never removed at once. `[EzjscoreBridgeSettings] SupersededFunctionList[<section>::<method>]=<operation id>` keeps its
operation and marks it deprecated with the operation to use instead (`"deprecated": true` in the OpenAPI document,
`@deprecated(reason: "Use the operation contentclasses.get instead.")` in the SDL), so no client breaks and the
contract check lets a later release drop it. The shipped list deprecates 25 functions of `expclass` and `expclassgroup`
for the set [`contentclasses`](content-classes.md); `expclass::drafts` and the class editor's writes have no
replacement yet and are not on it, nor `expattribute::dataTypes` (open to every signed-in user, a different audience).
It also deprecates `expusergroup::rolesOf` for the set [`users`](users.md) (`users.groups`); the other `expuser` and
`expusergroup` reads on the allowlist are open to every signed-in user and stay as they are.

## Errors

The errors of [Feature sets](feature-sets.md#errors), plus:

| HTTP | `code` | When |
|---|---|---|
| 401 / 403 | `unauthorized` / `forbidden` | `ezjscore/call` does not allow the function for this user |
| 404 | `services_disabled` | `expservices.ini [Services] Enabled` is off |
| 4xx | the service's | the service refused (its `expServiceException` code and reason: 400, 401, 403, 404, 409, 422) |

## Settings

```ini
# rest.ini
[ApiOperationSettings]
ProviderList[]=expApiEzjscoreBridge
EnabledSetList[]=services          # off by default

[EzjscoreBridgeSettings]
ExposedFunctionList[]=<section>::<method>
SupersededFunctionList[<section>::<method>]=<operation id>   # deprecated in favour of a feature set's operation
```

## Tests and proof

- `tests/tests/kernel/classes/api/expApiEzjscoreBridgeTest.php` (no database): every category on fixture functions,
  arguments and POST fields read off code (through a helper), attribute and docblock declarations, only allowlisted
  useful functions with a known input exposed (and the reason for each left out), descriptors typed from
  declarations, a call keeping the service's checks (POST, bearer, refusals mapped), the typed components.
- Sandbox (the official container image on SQLite, all shipped extensions): the inventory counts above; with the set
  on, the OpenAPI document had 699 `services` paths (627 since the default list leaves out field values and other users' data) and is valid OpenAPI 3.1; the SDL had 699 fields; reads answered
  over REST and GraphQL; the ten typed functions validated against real answers with `ValidateAnswers=enabled`; a
  write refused anonymously (401) and done with an admin key over REST and GraphQL; `expini::get` and `exp::core`
  allowlisted and still not exposed.

## Related pages

- [Feature sets: operations on the contract](feature-sets.md)
- [The content REST API and the contract](rest-and-openapi.md)
- [Authentication](authentication.md)
- The services themselves: `doc/eng-us/features/6.0/remote-services-expservices.md`
