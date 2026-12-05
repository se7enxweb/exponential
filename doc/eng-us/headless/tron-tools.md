# The tron tool catalogue

**What this is.** tron, the MCP server of an installation, offers agents tools: each with a name, a JSON Schema of its
arguments, often a JSON Schema of its answer, flags (writes, destructive, idempotent, dry run) and the Exponential
policy a caller needs. The feature set `tron` ([Feature sets](feature-sets.md)) puts that catalogue on the API
contract, so agent frameworks and generated clients read it over plain HTTP or GraphQL, and can tell exactly when a
tool changed: every tool has a hash, and so has the catalogue.

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `tron.tools` | `GET /api/content/v1/tron/tools[?program=&write=]` | `tronTools(program, write)` | the tools the requester may run, the catalogue hash, the programs |
| `tron.tool` | `GET /api/content/v1/tron/tools/{name}` | `tronTool(name)` | one of them (404 when there is none the requester may run) |
| `tron.catalogueHash` | `GET /api/content/v1/tron/hash` | `tronCatalogueHash` | only the hash and the count, to poll for changes |

The set is there only where the tron extension is installed (its classes `tronRegistry`, `tronTool`, `tronFactory`
and `tronKernel`). It reads tron's own registry: the programs tron loads, minus those switched off in Setup > tron.
Nothing about a tool is described twice.

**Off by default.** Switch it on per siteaccess:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=tron
```

The content API must be on as well (`rest.ini [ContentApiSettings] Enabled`).

## Reading the catalogue

```bash
curl -s -H 'Authorization: Bearer expk_...' 'https://www.example.com/api/content/v1/tron/tools?program=content'
```

```json
{"hash":"ded0be33c176df0c","count":2,"programs":["content"],
 "tools":[{"name":"content_node_read","title":"Read a node","description":"One node with its fields.",
           "program":"content",
           "inputSchema":{"type":"object","required":["nodeId"],"properties":{"nodeId":{"type":"integer","minimum":1}}},
           "outputSchema":null,"write":false,"destructive":false,"idempotent":true,"limitedOk":true,"dryRun":false,
           "policy":{"module":"content","function":"read"},"hash":"e0197be71ef1b617"}]}
```

```graphql
{ tronTools(write: true) { hash count tools { name program destructive dryRun hash inputSchema } } }
```

`inputSchema` and `outputSchema` are JSON Schemas; in GraphQL they are of the scalar `JSONValue`.

## The hashes

- A **tool hash** is the first 16 hexadecimal digits of the SHA-256 of the tool's entry without `hash`, as canonical
  JSON: object keys sorted by byte, no white space, slashes and Unicode not escaped.
- The **catalogue hash** is the SHA-256 (16 digits) of the lines `<name> <hash>` of the listed tools, sorted by name
  and joined by a line feed.

A client can recompute both from the JSON alone; `@exponentialcms/ai-tools` does in its tests. The catalogue hash is of
the tools *listed*: two users with different policies see different hashes, and a filter (`program`, `write`) changes
it too.

## The exported catalogue and the SDK

```bash
./console exp:tron:catalogue:export --output=tron-catalogue.json   # writes tron-catalogue.json and tron-catalogue.json.sha
./console exp:tron:catalogue:export --check=<hash>                 # exit 1 when the catalogue changed
```

The export holds every tool of the installation (whatever a user may run), with `format`
(`exponential-tron-catalogue`) and `version` (1) in front. `@exponentialcms/ai-tools` commits such a file and generates
its tool types from it (`exponential-tron-types --catalogue tron-catalogue.json`); its CI fails when the committed
types and the catalogue drift apart. A site generates its own from its own export or from `/api/content/v1/tron/tools`.

## Permissions

| Operation | Policy | Public request (anonymous, public read key) |
|---|---|---|
| all three | `tron/use` | never (internal) |

Each tool is listed only when the requester holds its own policy too, the same decision tron makes for `tools/list`:
`yes`, or `limited` where the tool says `limitedOk`. A tool without a policy is listed for everybody with `tron/use`.
An API key needs the scope `read` (or `graphql:read`).

## Errors

| HTTP | `code` | When |
|---|---|---|
| 404 | `not_found` | `tron.tool`: no tool of that name the requester may run; or the set is off or tron is not installed |
| 401 / 403 | `unauthorized` / `forbidden` | without `tron/use` |
| 503 | `unavailable` | tron is installed but cannot start (its settings or audit log); the error log says why |

## Cache

Answers carry the cache tag `exp-tron-catalogue`. Signed-in answers are private, so a shared cache does not keep
them.

## Tests

`tests/tests/kernel/classes/api/expApiTronOperationsTest.php`: valid descriptors, internal operations, tools filtered as
tron filters `tools/list` (limited only with `limitedOk`), answers fitting their schemas, pinned hashes (pinned in
`@exponentialcms/ai-tools` too), an entry from a real `tronTool` when tron is installed.

## Related pages

- [Feature sets: operations on the contract](feature-sets.md)
- The tron extension's own documentation (`extension/tron/doc/`): programs, tools, tokens and the audit log
