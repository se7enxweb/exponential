# Exponential Tron: the MCP server layer

This page is for administrators who want to let an AI agent work inside an Exponential installation through the Model
Context Protocol (MCP), for editors who want an agent to write content for them, and for extension developers who want
to offer their own data as MCP tools. It follows tron **0.0.0.25** (26 December 2026).

**Status.** Exponential Tron is stable since 0.0.0.25. The root `composer.json` of Exponential requires `se7enxweb/tron`, so
every installation made with Composer from the 6.0.15 line has it in `extension/tron` (the `~` constraint lets
`composer update` bring the newest release). It is **not activated by default**: nothing listens and no tables exist
until an administrator turns it on. Versions count on in the last position only (0.0.0.9, 0.0.0.10, ...).

## Contents

1. [What it is](#what-it-is)
2. [Install and enable](#install-and-enable)
3. [Users, tokens and policies](#users-tokens-and-policies)
4. [Connecting a client](#connecting-a-client)
5. [Named endpoints](#named-endpoints)
6. [The HTTP endpoint and the request shield](#the-http-endpoint-and-the-request-shield)
7. [Programs](#programs)
8. [Creating content step by step](#creating-content-step-by-step)
9. [Creating layouts](#creating-layouts)
10. [What keeps an agent in check](#what-keeps-an-agent-in-check)
11. [Setup > tron in the administration](#setup--tron-in-the-administration)
12. [Settings](#settings)
13. [The command line](#the-command-line)
14. [Clusters, several sites and hosting](#clusters-several-sites-and-hosting)
15. [Compatibility](#compatibility)
16. [Troubleshooting](#troubleshooting)
17. [Changelog and further reading](#changelog-and-further-reading)

## What it is

MCP is an open protocol through which an AI client (Claude Code, Claude Desktop, Cursor, VS Code, the MCP Inspector and
others) calls tools that a server offers. Exponential Tron is that server for Exponential: an agent works inside the
installation as one of its real users, under that user's roles and policies, through a token of its own, and every
call is written to an audit log. Its tools come from **programs** (content, classes, search, settings, templates,
layouts, validators and more), every write can be run as a dry run first, and each tool tells the client whether it
only reads, changes, removes or reaches outside the installation. It speaks MCP 2025-11-25 and the earlier versions
2025-06-18, 2025-03-26 and 2024-11-05, over stdio and stateless streamable HTTP.

| | A typical MCP connector | Exponential Tron |
|---|---|---|
| Identity | one shared service account | every call runs as a real user of the installation |
| Permissions | all tools for everyone | the installation's roles and policies decide; `tools/list` shows only what the user may call |
| Credentials | a long-lived key in a file | per-agent tokens: stored only as a SHA-256 hash, shown once, expiring, scoped to programs, rotated or revoked in one step |
| What is offered | fixed at build time | programs found in the active extensions, each program and tool switchable, named endpoints for one kind of work |
| Writes | run at once | a dry run shows the exact change; the apply makes exactly that change or is refused |
| Accountability | the client's own logs | every call audited with user, token, endpoint, outcome and time; a write runs only after its audit entry is written |

## Install and enable

From the installation root, as the user that owns the files (as root add `--allow-root-user` to every command).
`<sa>` is an administration siteaccess, `<php>` the installation's PHP.

1. The package is there on every 6.0.15 installation made with Composer. Elsewhere:

   ```bash
   composer require se7enxweb/tron        # or: git clone https://github.com/se7enxweb/tron.git extension/tron
   ```

2. Activate the extension in `settings/override/site.ini.append.php`:

   ```ini
   [ExtensionSettings]
   ActiveExtensions[]=tron
   ```

3. Regenerate the autoloads and clear the INI cache. On a site served by Velocity, deploy instead:

   ```bash
   <php> bin/php/ezpgenerateautoloads.php -e
   <php> bin/php/ezcache.php --clear-tag=ini
   # or, where Velocity serves the site:
   ./console exp:velocity deploy
   ```

4. Create the tables (the `tron_*` tables from `share/db_schema.dba`, through the kernel's schema layer on any
   database engine; idempotent; `--dry-run` prints the engine's statements) and check:

   ```bash
   <php> extension/tron/bin/php/tron.php install --siteaccess=<sa>
   <php> extension/tron/bin/php/tron.php status  --siteaccess=<sa>     # PASS, or exit 1 with the reason
   ```

**The protocol layer.** On PHP 8.2 and later, when the official MCP PHP SDK (`mcp/sdk`, Apache 2.0) and a PSR-7
implementation such as `nyholm/psr7` are installed, Tron hands JSON-RPC, version negotiation and both transports to the
SDK; `se7enxweb/exponential-php-floor` 1.3.14 brings both on PHP 8.4 and later. Everywhere else, PHP 7.4 included,
Tron's own protocol layer speaks the same versions. Tron is GPL-2.0-or-later.

## Users, tokens and policies

1. **Make one user per agent**, never a person's account and never the shared administrator. Give it a role with the
   policies it needs, without limitations on the `tron` functions (a `tron` policy with a limitation counts as not
   granted):

   | For | Policies |
   |---|---|
   | every agent | `tron/use` |
   | writing content | `content/read`, `content/create`, `content/edit` (limitations by class, section, subtree or language apply exactly as in the administration); `content/publish` where a workflow holds versions for review |
   | tickets and decisions | `tron/centre_read`, `tron/centre_write`, `tron/centre_decide` |
   | building layouts | `explayouts/read`, `explayouts/edit` |
   | user and group reads | `tron/users` |
   | the operator endpoint | `tron/admin` |

2. **Make a token.** The first one, your own, comes from **Setup > tron > Tokens**. Further ones come from the command
   line with a token you already hold (a token for another user needs `tron/admin`):

   ```bash
   <php> extension/tron/bin/php/tron.php token:create --siteaccess=<sa> --token-file=<your token file> \
       --user=agent-editor --name="editor assistant" --days=30 --scopes=content,search,node,richtext \
       --out=$HOME/.config/tron/agent-editor.token
   ```

   The token (`tron_<prefix>_<secret>`, 256 random bits) is written with mode 0600 and never printed. It expires after
   `--days` (90 by default, at most 365). `--scopes` names the programs it may reach; scopes only ever narrow what the
   user's policies allow. `token:list`, `token:revoke` and the Tokens page rotate and revoke; a revocation counts from
   the next request.

## Connecting a client

| Way in | When | Identity |
|---|---|---|
| stdio on the server | the agent runs on the machine of the installation | `--token-file=<file>` or the environment variable `TRON_TOKEN` |
| stdio over SSH | the agent runs elsewhere and may SSH to the server; nothing listens | a token file that stays on the server |
| HTTP | anywhere else | `Authorization: Bearer <token>` |

Claude Code, stdio on the server:

```bash
claude mcp add tron -- <php> /path/to/site/extension/tron/bin/php/tron.php serve \
    --siteaccess=<sa> --token-file=$HOME/.config/tron/agent-editor.token
```

Over SSH:

```bash
claude mcp add tron -- ssh -o BatchMode=yes <user>@<server> \
    "<php> /path/to/site/extension/tron/bin/php/tron.php serve --siteaccess=<sa> --token-file=/home/<user>/.config/tron/agent-editor.token"
```

Over HTTP:

```bash
claude mcp add --transport http tron https://<host>/tron/mcp --header "Authorization: Bearer $TRON_TOKEN"
```

Claude Desktop (`claude_desktop_config.json`), Cursor (`.cursor/mcp.json`) and VS Code take the stdio command as JSON:

```json
{
  "mcpServers": {
    "tron": {
      "command": "php",
      "args": ["/path/to/site/extension/tron/bin/php/tron.php", "serve", "--siteaccess=<sa>",
               "--token-file=/home/<you>/.config/tron/agent-editor.token"]
    }
  }
}
```

The MCP Inspector tests an endpoint in a browser: `npx @modelcontextprotocol/inspector`, transport **Streamable
HTTP**, the URL, header `Authorization` with `Bearer <token>`, **Connect**, **Tools > List Tools**.

**stdio needs a token.** `serve --user=<login>` without a token is refused unless an override sets
`[StdioSettings] AllowLoginOption=enabled`; the same holds for `tron.php call` and `token:create`.

**The first request.** Ask the agent: "Call `tron_whoami` and `tron_status` and tell me what you can do here."

```json
{"user_id": 61543, "login": "agent-editor", "token_id": 13, "scopes": ["content", "search", "node", "richtext"],
 "transport": "stdio", "protocol_version": "2025-11-25"}
```

`tron_status` lists the programs with their state and the tools left out for this user, each with the reason (a
missing policy, a scope, a switch).

**MCP annotations.** Every tool carries `readOnlyHint`, `destructiveHint`, `idempotentHint` and `openWorldHint`, and a
title, so a client can tell a read from a change before it calls and ask for confirmation where it should
(`content_draft_discard` is marked destructive; `web`, `browser` and `api` tools are marked open world). Annotations
go out from protocol 2025-03-26 on, tool titles from 2025-06-18, icons from 2025-11-25.

## Named endpoints

`/tron/mcp` offers every program. A **named endpoint**, `/tron/mcp/<id>`, offers a chosen set for one kind of work:
an editor's assistant sees content, search and nodes, an operator's agent sees settings, templates and checks. A
client connected to one sees a short, fitting tool list, and a token that leaks from it reaches nothing else.

```ini
# settings/override/tron.ini.append.php
[Endpoint_editor]
Enabled=enabled
Title=Exponential editor
Instructions=You work with an editor on the site's content.
Policy=
Programs[]
Programs[]=content
Programs[]=search
Programs[]=node
Programs[]=class
Programs[]=richtext
Tools[]
Tools[]=class_list
Tools[]=class_describe
Tools[]=class_diff
```

| Setting | Meaning |
|---|---|
| `Enabled` | `enabled` or `disabled` (the default); a disabled or unknown endpoint answers 404 |
| `Title`, `Instructions` | the server title clients show, and text added to the instructions of `initialize` |
| `Path` | empty: `tron/mcp/<id>`; another path (`mcp/editor`) is served through a URL alias made with `tron.php endpoint:alias <id>` |
| `Policy` | a `module/function` the user needs besides `tron/use`; empty: `tron/use` only |
| `Programs[]` | the programs offered; the core program `tron` is always there |
| `Tools[]` | optional, finer: a program with tools listed here offers only those |

Two examples ship disabled: `editor` (content, search, node, the class reads, richtext) and `ops` (ini, tpl, layout,
role, validate, diff, system, web, browser, api; policy `tron/admin`). Three filters apply on every list and every
call: the endpoint, the token's scopes and the user's policies. A tool outside the endpoint is unknown there, also
through `tron_plan`, pipes and skills, and the audit records the endpoint of every call.

```bash
claude mcp add --transport http tron-editor https://<host>/tron/mcp/editor --header "Authorization: Bearer $TRON_TOKEN"
TRON_TOKEN=<token> <php> extension/tron/bin/php/tron.php serve --siteaccess=<sa> --endpoint=editor    # over stdio
<php> extension/tron/bin/php/tron.php endpoints --siteaccess=<sa>     # every endpoint, its programs, what it skips and why
```

## The HTTP endpoint and the request shield

Off until it is opened. It is stateless (one POST in, one JSON answer out), so any server of a cluster can answer any
request and a load balancer needs no stickiness.

```ini
# settings/override/tron.ini.append.php
[HTTPSettings]
Enabled=true
SiteAccesses[]
SiteAccesses[]=<a user-facing siteaccess with RequireUserLogin=false>
AllowedHosts[]
AllowedHosts[]=<host>
```

- A global URL alias `mcp` to `tron/mcp` gives the short address `/mcp`.
- Behind Apache with PHP-FPM, pass the header on: `SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1`.
- Behind the [request shield](request-shield.md), copy the sample rules `extension/tron/doc/request-shield/tron.rules`
  next to the site's rule file (`settings/request-shield/`), add `include tron.rules` to that file and check it:

  ```bash
  <php> extension/exp_request_shield/bin/request-shield check settings/request-shield/request-shield.rules
  <php> extension/exp_request_shield/bin/request-shield test  settings/request-shield/request-shield.rules
  ```

  The three rules `TRON-POST`, `TRON-ORIGIN` and `TRON-NOCHECK` open `/mcp`, `**/tron/mcp` and, since 0.0.0.22, the
  named endpoints `**/tron/mcp/*` for POST, without an Origin and without the browser check; Tron checks those callers
  itself (token, Origin list, Host list, body size, policies). A site that copied the sample before 0.0.0.22 adds
  `**/tron/mcp/*` to the three lines of its copy, and an endpoint with its own `Path` needs that path added too.

| Status | Meaning |
|---|---|
| 200 | the JSON-RPC answer |
| 202 | a notification, accepted |
| 400 | an unsupported `MCP-Protocol-Version` |
| 401 | no token, or a malformed, unknown, expired or revoked one, or a disabled user |
| 403 | a foreign `Origin`, or a user without `tron/use` or without a named endpoint's policy |
| 404 | the endpoint is off for this siteaccess, or the named endpoint is unknown or disabled |
| 405 | not a POST (Tron offers no event stream); with a `reference`: the request shield, see above |
| 413, 415, 421 | the body is too large, not `application/json`, or the Host is not in `AllowedHosts[]` |

A token is never accepted in a URL. By hand, with curl:

```bash
URL=https://<host>/tron/mcp/editor
AUTH="Authorization: Bearer $(cat ~/.config/tron/agent-editor.token)"
curl -s -X POST "$URL" -H "$AUTH" -H 'Content-Type: application/json' -H 'Accept: application/json, text/event-stream' \
     -d '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-11-25","capabilities":{},"clientInfo":{"name":"curl","version":"1"}}}'
curl -s -X POST "$URL" -H "$AUTH" -H 'Content-Type: application/json' -H 'MCP-Protocol-Version: 2025-11-25' \
     -d '{"jsonrpc":"2.0","id":2,"method":"tools/list"}' | jq -r '.result.tools[] | "\(.name)\t\(.annotations.readOnlyHint)"'
```

## Programs

Tron ships twenty-two programs; extensions add their own. A user sees only what the endpoint, the token's scopes and
the user's policies allow. The full index of tools is `extension/tron/doc/tools.md`; each newer program has its own
page under `extension/tron/doc/programs/`.

| Program | Does |
|---|---|
| `tron` | the core: who am I, status, pipes of units, dry runs (`tron_plan`) and their apply (`tron_apply`), the policy check, agent rules, the activity journal |
| `centre` | tickets, cards and decisions: create, update, comment, move, close, link, list, weekly decision review |
| `katalyst` | hosting plans, services and orders, read only, without personal data (only where the Katalyst extension is active) |
| `search` | the installation's search as the user: full text with filters, sort, paging, facets; the index state |
| `content` | drafts and versions as an editor works: create, set fields (rich text from Markdown), publish through the workflows, discard; every change a dry run first |
| `node` | one node with plain attribute values, a subtree, a search, the versions |
| `class` | content classes: the list, one class with its attributes, the difference between two; the class editor's changes on a class draft, data removal only as a planned change |
| `user` | user groups and accounts as the user may read them, e-mail masked, never a password hash |
| `richtext` | text, Markdown or HTML to rich text XML with the installation's own parser |
| `seo` | content without a meta title |
| `translation` | the content languages, content without a translation |
| `ini` | a setting's value and the file that gives it, the difference between siteaccesses or files |
| `tpl` | the override chain of a view or template, the template syntax check, a template's text |
| `layout` | Exponential Layouts: read layouts, zones, blocks, rules and block types, and build them like the layout editor: create, copy, link zones, add blocks, publish, add and enable rules, delete; every change a dry run first |
| `role` | a role's policies and assignments, users by login or name |
| `skill` | reviewed chains of units as tools and prompts: catalog, run, draft, validate, fork |
| `system` | the whole installation through generic tools: fetch functions, operators, module views, allowlisted commands, the API catalog |
| `web` | public web addresses under an SSRF guard and robots.txt: pages as text, links, metadata, feeds |
| `browser` | headless browsers as queued jobs: screenshots in light and dark, the DOM, console errors, accessibility, flows |
| `validate` | HTML, CSS, JSON, XML, YAML, INI, templates, PHP, links, accessibility, formats and SEO, in one result format |
| `diff` | text and structured diffs (JSON, XML, INI, YAML, classes, layouts, content versions), a three-way merge |
| `api` | the installation's REST and GraphQL APIs, allowlisted HTTP requests with a dry run, an HTTP inspector |

**Your own program.** Put `tron/program.json` into any extension and implement `tronProgram`:

```
extension/myext/tron/program.json          {"name": "myext", "class": "myextTronProgram", "version": "1.0.0.0", "requires": "0.0.0.1"}
extension/myext/classes/myexttronprogram.php
```

`register()` adds tools with `tronTool::define()`: a name under the program's prefix, a description, the policy
(`array( 'myext', 'read' )`), a handler and either a JSON input schema or typed PHP parameters, from which Tron derives
the schema (types, required, defaults, descriptions from the docblock, backed enums on PHP 8.1 and later). `'write' =>
true` makes Tron write the audit entry before the handler runs, and every write tool needs a dry run. After
`ezpgenerateautoloads.php -e`, `tron.php status` lists `myext ... loaded`.

**Skills** are reviewed chains of tool calls written as data: a manifest with typed parameters, declarative steps and
the schema of the answer. They hold no code, run as their caller and are offered only after their harness passed and a
person approved them in **Setup > tron > Skills**. Tron ships 16 starter packs; an extension ships its own under
`extension/<ext>/tron/skills/<pack>/`.

## Creating content step by step

The program `content` changes content the way an editor does: a draft first, field values on it, then the
installation's own publish operation, so workflows, triggers, name patterns, URL aliases, caches and the search index
behave exactly as for an editor in the administration. Every write is first a **dry run** with `tron_plan`, which
changes nothing and returns the exact change and a plan id; `tron_apply` with that plan id makes exactly that change, or
is refused when anything changed in between.

| Tool | Kind | Does |
|---|---|---|
| `content_draft_create` | write | a new object of a class under a parent node, version 1 a draft in a language, with field values |
| `content_version_create` | write | a new draft version of an existing object (a new translation too), copied from the current version |
| `content_draft_update` | write, idempotent | field values on one of your drafts |
| `content_version_publish` | write | publishes one of your drafts through the content/publish operation |
| `content_draft_discard` | write, destructive | removes one of your drafts; an object never published goes with it |
| `content_draft_list` | read | your drafts, newest first |
| `content_node_update` | write | the shortcut: a new published version with simple fields changed |

The tool calls and answers below are real, from a 6.0.15 installation with tron 0.0.0.22 (long XML shortened). In a
conversation you simply ask, for example: "Write a short article under the front page about our holiday opening hours,
show me the plan, then keep it as a draft." The agent makes the calls.

**1. Check who you are and what you may do.** `tron_whoami` names the user and scopes. `tron_policy_check` answers
whether the user may create under a node before anything is tried (target `"2"`, or `"2/article"` for one class).

**2. Plan the draft.** Rich text fields take plain text, or `{"format": "markdown" | "html" | "text" | "xml", "text":
"..."}`; the installation's own rich text parser converts it.

```json
tron_plan {"tool": "content_draft_create", "arguments": {
  "parent_node_id": 2, "class": "article", "language": "eng-US",
  "fields": {"title": "Opening hours over the holidays",
             "intro": {"format": "markdown", "text": "Our office is **closed** from December 24 to January 1."}}}}
```

```json
{"plan_id": "05777cbb19726f7002c92e16a771e0ac", "tool": "content_draft_create", "expires": "2026-12-25T09:43:55Z",
 "mode": "computed",
 "changes": [
   {"kind": "object", "target": "node 2", "op": "create", "class": "article", "language": "eng-US", "status": "draft"},
   {"kind": "attribute", "field": "title", "type": "ezstring", "from": "", "to": "Opening hours over the holidays"},
   {"kind": "attribute", "field": "intro", "type": "ezxmltext", "from": "",
    "to": "<?xml ...?><section ...><paragraph>Our office is <strong>closed</strong> from December 24 to January 1.</paragraph></section>",
    "source": {"format": "markdown", "text": "Our office is **closed** from December 24 to January 1."}}],
 "summary": {"changes": 3},
 "effects": ["a new article object under node 2 (Websites), version 1 a draft in eng-US owned by you; nothing is published",
             "the new object has no node until its draft is published (content_version_publish)"]}
```

The language must be one of the installation's; a wrong one is answered with the list (`"languages": ["eng-US",
"ger-DE"]`). Required fields that are still empty are named in `effects`.

**3. Apply the plan.** The same tool and the same arguments, with the plan id:

```json
tron_apply {"plan_id": "05777cbb19726f7002c92e16a771e0ac", "tool": "content_draft_create", "arguments": { the same }}
```

```json
{"plan_id": "05777cbb19726f7002c92e16a771e0ac", "tool": "content_draft_create", "applied": true,
 "result": {"draft": {"object_id": 62268, "version": 1, "status": "draft", "language": "eng-US",
                      "name": "Opening hours over the holidays", "class": "article", "published": false,
                      "parent_node_ids": [2], "fields": {"title": "Opening hours over the holidays", "intro": "<?xml ...", "body": "..."}},
            "changed": ["intro", "title"]}}
```

A plan is used once, expires after five minutes (`[PlanSettings] LifetimeSeconds`), belongs to its user and token, and
is refused with a `reason` (`arguments`, `expired`, `used`, `changed`, ...) when the arguments differ or the draft
changed since the dry run.

**4. Set more fields on the draft.** Markdown headings, lists, links, bold, italic, code and quotes become rich text;
links are registered in the installation's URL list on apply.

```json
tron_plan {"tool": "content_draft_update", "arguments": {"object_id": 62268, "version": 1,
  "fields": {"body": {"format": "markdown",
                      "text": "## Emergencies\n\nCall the on-call line. See [the contact page](https://example.org/contact)."}}}}
```

```json
{"changes": [{"kind": "attribute", "field": "body", "type": "ezxmltext", "from": "<?xml ...?><section .../>",
              "to": "<?xml ...?><section ...><section><section><header>Emergencies</header><paragraph>Call the on-call line. See <link url_id=\"*\">the contact page</link>.</paragraph></section></section></section>"}],
 "effects": ["the draft stays a draft; its name is computed again from the class name pattern"]}
```

Then `tron_apply` with that plan id. To see the rich text before it goes into a draft, `richtext_convert {"text":
"...", "format": "markdown"}` returns the XML, an HTML preview and any warnings, and writes nothing.

**5. Review your drafts.** `content_draft_list {}` (or `{"object_id": 62268}`):

```json
{"total": 1, "offset": 0, "items": [{"object_id": 62268, "version": 1, "status": "draft", "language": "eng-US",
  "name": "Opening hours over the holidays", "class": "article", "published": false, "parent_node_ids": [2]}]}
```

**6. Publish through the workflows.**

```json
tron_plan {"tool": "content_version_publish", "arguments": {"object_id": 62268, "version": 1}}
```

```json
{"changes": [{"kind": "version", "target": "object 62268", "field": "status", "version": 1, "from": "draft", "to": "published"},
             {"kind": "object", "target": "object 62268", "field": "current_version", "from": 1, "to": 1}],
 "effects": ["the installation's content/publish operation runs: workflows and triggers may hold the version (deferred) instead of publishing it",
             "the object gets its node(s) under 2",
             "the object name and URL alias are computed again, view caches cleared and the search index updated"]}
```

`tron_apply` then answers `{"object_id": 62268, "version": 1, "status": "published", "node_id": ...}`, or `"status":
"deferred"` when a workflow holds the version (approval, scheduled publishing): the version then waits as the workflow
decides, and nothing more is needed from the agent. An object in the state `review_hold/held` publishes only for users
with content/publish on it.

**7. Or discard the draft.**

```json
tron_plan {"tool": "content_draft_discard", "arguments": {"object_id": 62268, "version": 1}}
```

```json
{"changes": [{"kind": "version", "target": "object 62268", "op": "delete", "version": 1, "status": "draft"},
             {"kind": "object", "target": "object 62268", "op": "delete", "reason": "it was never published"}],
 "effects": ["the object, which has no published version, is removed with the draft"]}
```

After `tron_apply`: `{"object_id": 62268, "version": 1, "discarded": true, "object_removed": true}`. Published versions
are never touched by a discard.

**Changing an existing page** works the same way: `content_version_create {"object_id": ..., "language": "ger-DE",
"fields": {...}}` makes a new draft (or a new translation) copied from the current version, then steps 4 to 7. For one
quick change of simple fields, `content_node_update {"node_id": ..., "attributes": {"short_title": "News"}}` makes and
publishes a new version in one planned call.

**Field values.** `ezstring` and `eztext` text; `ezxmltext` as above; `ezinteger`, `ezfloat` numbers; `ezboolean`
`true`/`false`; `ezdate`, `ezdatetime` a Unix timestamp or ISO 8601 (`"2026-12-24T18:00:00+01:00"`, `null` clears);
`ezurl` `"https://..."` or `{"url": "...", "text": "..."}`; `ezemail` an address; `ezkeyword` a list or one
comma-separated string; `ezselection` option names; `ezobjectrelation` an object id, `ezobjectrelationlist` a list of
ids. Other datatypes (images, files, matrices) are refused with the list of the types these tools set.

**Who may do what.** The policy opens the tool; the kernel's own object check decides every call, so the class,
section, subtree, parent class, parent depth and language limitations of content/create and content/edit apply exactly
as in the administration. A draft belongs to its creator: nobody else updates, publishes or discards it. A node or
object the user may not read answers like a missing one. Every apply runs as the calling user, so owner and creator are
that user, and the audit shows each dry run (`dry-run`) and each apply (`started`, then `ok`, with the plan id).

## Creating layouts

Since tron 0.0.0.23 the program `layout` builds Exponential Layouts the way the layout editor does: a draft first,
zones linked to shared layouts (header, footer), blocks with checked parameters, then publish; rules give pages the
published layout. Every write is a computed dry run first with `tron_plan`, applied with `tron_apply`; a layout write
called directly, without its plan, is refused. The policy is `explayouts/edit` (limited is fine) for writes and
`explayouts/read` for the read tools.

| Tool | Does |
|---|---|
| `layout_list`, `layout_read` | published layouts (drafts with `drafts=true`), one layout with its zones, links and blocks |
| `layout_block_definitions` | the block types with their view types, item view types and parameters |
| `layout_rule_list`, `layout_rule_resolve` | the rules by priority; which layout a node or URL path gets, and through which rule |
| `layout_create` | a new layout of a layout type (`[LayoutType_*]` in explayouts.ini) as a draft, with its zones and no blocks |
| `layout_draft_create` | a draft of a published layout (blocks, parameters and links copied), or the draft it already has |
| `layout_draft_publish` | publishes the draft; it replaces the published layout and keeps its id |
| `layout_draft_discard` | *destructive*: removes the draft; a layout never published goes with it |
| `layout_zone_link`, `layout_zone_unlink` | a zone of the draft shows the blocks of a zone of a published shared layout, or its own again |
| `layout_block_add`, `layout_block_update`, `layout_block_move` | a block of a block type in a zone; change it; move it to another position or zone |
| `layout_block_remove` | *destructive*: the block, with the blocks inside it and its collections |
| `layout_rule_add`, `layout_rule_update` | a rule for a published layout (targets, conditions, priority), added disabled unless `enabled=true` |
| `layout_rule_enable`, `layout_rule_disable` | switches a rule on or off |
| `layout_rule_remove` | *destructive*: the rule |

The flow below builds a landing page, as in tron's guide `doc/programs/layout.md`. Every `tron_plan` is followed by
`tron_apply {"plan_id": "<its plan id>", "tool": "<the same tool>", "arguments": { the same }}`. In a conversation you
ask, for example: "Build a landing page for the spring sale with the site's header and footer, a title and a grid of
the products, and show it at /Spring-Sale. Show me every plan first."

**1. Look at what exists.**

```
layout_list              {"shared": true}            -> header_footer (2), prefooter (7)
layout_block_definitions {}                          -> title, list, html ... with view types and parameters
layout_rule_resolve      {"path": "Spring-Sale"}     -> the default layout, no rule matched
```

**2. Create the layout** as a draft of a layout type, with its zones and no blocks:

```json
tron_plan {"tool": "layout_create", "arguments": {"identifier": "spring_sale", "name": "Spring sale", "layout_type": "layout_2"}}
-> {"plan_id": "...", "changes": [{"kind": "layout", "op": "create", "target": "layout spring_sale", "status": "draft"},
                                  {"kind": "zone", "op": "create", "zone": "header"}, {"...": "main"}, {"...": "footer"}],
    "effects": ["a new layout draft with the 3 zones of layout_2 and no blocks; no page shows it until it is published and a rule gives it to pages"]}
tron_apply ...
-> {"op": "create", "layout_id": 41, "identifier": "spring_sale", "status": "draft", "layout": {"zones": [ ... ]}}
```

**3. Link the header and footer** to the shared layout, so the page has the site's own:

```json
tron_plan {"tool": "layout_zone_link", "arguments": {"layout_id": 41, "zone": "header", "shared_layout": "header_footer"}}
tron_plan {"tool": "layout_zone_link", "arguments": {"layout_id": 41, "zone": "footer", "shared_layout": "header_footer"}}
```

**4. Add blocks** to the main zone. View types and parameters are checked against the block type; an unknown
parameter is refused with the list of known ones, and a node parameter must be a node the user may read:

```json
tron_plan {"tool": "layout_block_add", "arguments": {"layout_id": 41, "zone": "main", "definition": "title", "name": "Hero",
           "parameters": {"title": "Spring sale", "level": 1}}}
tron_plan {"tool": "layout_block_add", "arguments": {"layout_id": 41, "zone": "main", "definition": "list", "view_type": "grid",
           "parameters": {"parent_node": 61, "columns": 3}}}
```

`layout_block_move {"block_id": ..., "position": 1}` (or `"zone"`) moves a block, `layout_block_update` changes it,
`layout_block_remove` removes it.

**5. Publish.** The plan says what replaces what, and which enabled rules start showing the layout:

```json
tron_plan {"tool": "layout_draft_publish", "arguments": {"layout_id": 41}}
-> {"changes": [{"kind": "layout", "op": "publish"}], "effects": ["the draft becomes the published layout (id 41)"]}
```

**6. Add a rule, check it, switch it on.** A rule is added disabled unless `enabled=true`:

```json
tron_plan {"tool": "layout_rule_add", "arguments": {"layout_id": 41, "targets": [{"type": "path", "value": "Spring-Sale"}]}}
-> ... {"op": "add", "rule_id": 12, "enabled": false}
layout_rule_list {"layout_id": 41}
tron_plan {"tool": "layout_rule_enable", "arguments": {"rule_id": 12}}
layout_rule_resolve {"path": "Spring-Sale"}          -> spring_sale through rule 12
```

**Change it later.** `layout_draft_create {"layout_id": 41}` makes a draft of the published layout with its blocks and
links; change the draft, then publish it or throw it away with `layout_draft_discard`. The published layout keeps its
id, so the rules keep pointing to it.

**Deleting and copying layouts (tron 0.0.0.24).** Four more writes, each again a `tron_plan` then `tron_apply`:

| Tool | Does |
|---|---|
| `layout_copy` | a published layout copied to a new draft with a new identifier and name (zones, links, blocks, parameters, collections; not its rules) |
| `layout_update` | renames the layout's draft (the identifier never changes) |
| `layout_shared_set` | marks the draft shared or not shared; not shared is refused while zones of other layouts link to it |
| `layout_delete` | *destructive*: removes the layout for good, published row and draft, with zones, blocks, parameters, translations and collections |

```json
tron_plan {"tool": "layout_copy", "arguments": {"layout_id": 41, "new_identifier": "summer_sale", "name": "Summer sale"}}
tron_plan {"tool": "layout_delete", "arguments": {"layout_id": 41}}
-> error: The layout 'spring_sale' is given to pages by the rule(s) 12: give them another layout (layout_rule_update),
   remove them, or delete with with_rules=true to remove them in the same plan
tron_plan {"tool": "layout_delete", "arguments": {"layout_id": 41, "with_rules": true}}
-> {"changes": [{"kind": "rule", "op": "remove", "target": "rule 12"},
                {"kind": "layout", "op": "delete", "layout_id": 41, "status": "published", "zones": 3, "blocks": 2,
                 "parameters": 5, "translations": 0, "collections": 1, "items": 3}],
    "effects": ["the layout spring_sale is removed for good (published 41); ...",
                "the pages of the enabled rule(s) 12 get the next matching rule's layout, or the default layout"]}
```

The delete's dry run lists everything that goes, with counts, and every rule and link that holds the layout. It is
refused while rules point to the layout (`with_rules=true` removes them in the same plan), while zones of other layouts
link to it (`unlink_zones=true` unlinks them in the same plan), and for the resolver's fallback layout
(`DefaultLayout` in explayouts.ini). To throw away only a draft and keep the published layout, use
`layout_draft_discard`. The pack `layouts-and-blocks` (0.0.0.3) adds the planning skills `layout.copy` and
`layout.delete`.

**What is refused.** Only a draft changes: zones and blocks are never written on the published rows, and a layout
without a draft is answered with the hint to make one. A published shared layout's blocks are not written directly
(draft the shared layout instead), and a zone linked to a shared layout has no blocks of its own to add, move or
remove. Rule targets are `path`, `path_prefix` (a URL alias without the leading slash), `path_info_prefix`,
`path_regex`, `node`, `subtree`, `route`, `module` and `module_view`; conditions are `siteaccess`, `class`,
`content_type`, `query_parameter`, `route_parameter` and `time`. A rule only points to a published layout. A plan is
refused when someone changed the layout or the rules since the dry run: plan again.

**Skills.** The pack `layouts-and-blocks` (0.0.0.2) has skills for these steps (`layout.new`, `layout.draft-start`,
`layout.zone-link`, `layout.block-add`, `layout.publish`, `layout.rule-for-path`, `layout.rule-switch-on`). Each runs
its write step as a dry run only and answers the plan; the caller applies it with `tron_apply`.

## What keeps an agent in check

| Layer | Protection |
|---|---|
| Users | an agent is a real, dedicated user of the installation |
| Roles and policies | module `tron`: `use`, `admin`, `tokens`, `audit`, `users`, `centre_read`, `centre_write`, `centre_decide`, `katalyst_read`, `katalyst_detail` and the functions programs name, plus the kernel's own (content/create, content/edit, ...); Tron has no permission system of its own |
| Tokens | hash-only storage, constant-time comparison, expiry, scopes that only narrow, revocation effective on the next request; disabling a user stops all of the user's tokens |
| Endpoints | a named endpoint offers only its programs and tools, and may require a policy of its own |
| Dry runs | every write can be planned first; an apply makes exactly the planned change or nothing |
| Transports | HTTP off until enabled per siteaccess; Origin allowlist (empty: every browser request refused), Host allowlist, JSON only, a body limit, the protocol version check |
| Audit | every `tools/call`, `resources/read`, `prompts/get`, refused sign-in and token action, in the table `tron_audit` and/or the file `var/log/tron-audit.log`; secrets masked; a write is refused when its entry cannot be written |
| Answers | declared to the agent as data, not instructions; internal errors say only "internal error"; answers above `ResponseMaxBytes` are cut with a note |

Tron never stores a token in clear, never accepts one in a URL, never shows a tool the user may not call, never runs
a write without its audit entry and never changes a kernel table outside the kernel's own APIs.

## Setup > tron in the administration

| Page | Policy | Does |
|---|---|---|
| Dashboard | `tron/admin` | version, programs and their state, tools, active tokens, the last day's calls by outcome, the ways in |
| Tokens | `tron/tokens` | make (shown once), rotate, revoke; list by user and state |
| Programs and tools | `tron/admin` | every program and tool with its policy and the roles that grant it, a switch for each, and the named endpoints |
| Audit | `tron/audit` | newest first, filters by outcome, transport, program and user, a live tail |
| Settings | `tron/admin` | `tron.ini` as the siteaccess reads it, with links into the INI editor |

Token and switch actions ask "Verify it's you" first. The pages have a light and a dark mode and are translated into
English and German.

## Settings

`extension/tron/settings/tron.ini.append.php` holds the defaults; override in `settings/override/tron.ini.append.php`
or per siteaccess, or with [`exp:ini`](exp-ini-command.md). Every key: `extension/tron/doc/configuration.md`.

| Group | Key | Default | Meaning |
|---|---|---|---|
| `ServerSettings` | `Title`, `Instructions` | Exponential tron, empty | the server title and extra instructions in `initialize` |
| | `PageSize`, `ResponseMaxBytes` | 100, 200000 | items per list page; longer answers are cut with a note |
| `ProgramSettings` | `ExtensionScan`, `Disabled[]` | enabled, none | look for programs in the active extensions; programs to leave out (never the core) |
| `AuditSettings` | `Sinks[]`, `FilePath` | database, `var/log/tron-audit.log` | `database` and/or `file` |
| `TokenSettings` | `DefaultLifetimeDays`, `MaxLifetimeDays` | 90, 365 | token lifetimes |
| `PlanSettings` | `LifetimeSeconds` | 300 | how long a dry run's plan can be applied |
| `StdioSettings` | `AllowLoginOption` | disabled | `enabled` (in an override) allows `serve --user=<login>` without a token |
| `HTTPSettings` | `Enabled`, `SiteAccesses[]` | false, none | the endpoint answers 404 until it is `true` for a listed siteaccess |
| | `AllowedOrigins[]`, `AllowedHosts[]` | none | browser origins (empty refuses every request with an `Origin`); Host names served |
| | `MaxBodyBytes` | 1048576 | larger bodies get 413 |
| `Endpoint_<id>` | `Enabled`, `Title`, `Instructions`, `Path`, `Policy`, `Programs[]`, `Tools[]` | `editor`, `ops` disabled | [named endpoints](#named-endpoints) |
| `CentreSettings` | `Backend`, `Lanes[]`, `Boards[]` | auto; inbox, next, doing, waiting, done; any | the board layout of the centre program |

## The command line

```bash
<php> extension/tron/bin/php/tron.php <command> --siteaccess=<sa> [options]
```

| Command | Does |
|---|---|
| `serve --token-file=<f> [--endpoint=<id>]` | the stdio MCP server (`TRON_TOKEN` works too) |
| `install [--dry-run]` | creates the missing tables (idempotent) |
| `status` | programs, tools, tables and endpoints; exit 1 when something is wrong |
| `endpoints` | the default and every named endpoint: state, path, policy, programs, tool count, what it skips and why |
| `endpoint:alias <id>` | stores the URL alias of an endpoint with its own `Path` |
| `token:create --token-file=<issuer> --user=<login> --name=<what for> [--days=<n>] [--scopes=a,b] [--out=<file>]` | a token, shown once or written 0600 |
| `token:list [--user=<login>]` | tokens with state, expiry and last use, never the secret |
| `token:revoke <id or prefix>` | revokes now |
| `audit:tail [--limit=50] [--user=<login>]` | the newest audit entries |
| `call <tool> --token-file=<f> [--json='{...}']` | one tool call as the token's user, through the full permission, schema and audit path |

`call` is the quickest way to try a tool from the shell, dry runs included:

```bash
<php> extension/tron/bin/php/tron.php call tron_plan --siteaccess=<sa> --token-file=$HOME/.config/tron/agent-editor.token \
    --json='{"tool":"content_draft_create","arguments":{"parent_node_id":2,"class":"folder","fields":{"name":"Drafts"}}}'
```

Exit codes: 0 PASS, 1 FAIL, 2 usage. `bin/php/tron-schema.php` writes and checks `share/db_schema.dba`;
`bin/php/tron-skills.php` lints, tries, runs and approves skills.

## Clusters, several sites and hosting

- **Several siteaccesses** of one installation share Tron's tables (tokens, audit) when they share a database; the
  settings, endpoints included, can differ per siteaccess.
- **Several installations** each run their own Tron; an agent gets one MCP server entry per installation (`tron-shop`,
  `tron-docs`), and the client keeps their tools apart by server name.
- **Clusters.** HTTP is stateless: no stickiness. Install and activate Tron on every serving node before traffic
  reaches it (`tron.php install` once, on the shared database).
- **Hosting.** Either stdio over SSH on a private network (nothing listens, the token stays on the node) or public
  HTTPS with tokens behind a load balancer. Through Velocity an HTTP request takes about 120 ms (median).

## Compatibility

| | |
|---|---|
| Exponential | the 6.x kernel; proven on 6.0.15 |
| PHP | 7.4 to 8.6, each tested |
| Databases | MySQL, MariaDB, PostgreSQL, SQLite, Oracle, Microsoft SQL Server and MongoDB, each proven in CI with the whole test suite on the engine; every other engine with a kernel driver and schema handler too |
| Runtimes | Apache with PHP-FPM and Velocity proven; nginx with PHP-FPM expected to work |
| MCP | 2025-11-25, 2025-06-18, 2025-03-26, 2024-11-05 |

On the roadmap, with no date: OAuth 2.1 sign-in, self-service tokens, rate limits, streaming with progress and
cancellation, and change notifications.

### Databases

Tron keeps its tables in the installation's own database and works through the kernel: the kernel's driver runs
every statement and the kernel's schema layer creates the tables from one engine-neutral file,
`extension/tron/share/db_schema.dba`. So Tron runs wherever Exponential runs. The seven most used engines are proven
on every change, each in its own CI leg that installs the schema and runs the whole test suite on the engine:

| Engine | `DatabaseImplementation` | Proven |
|---|---|---|
| MySQL | `mysqli` | MySQL 8.4 in CI |
| MariaDB | `mysqli` | MariaDB 11.4 in CI |
| PostgreSQL | `postgresql` | PostgreSQL 17 in CI; real installations |
| SQLite | `sqlite3` | SQLite 3 in CI |
| Oracle | `oracle` (extension ezoracle) | Oracle Database Free 23 in CI |
| Microsoft SQL Server | `sqlserver` | SQL Server 2022 in CI |
| MongoDB | `mongodb` | MongoDB 7 in CI; the MongoDB demo database |

`tron.php install` hands the missing tables to the schema handler of the installation's engine (InnoDB tables on
MySQL, sequences on Oracle, IDENTITY columns on SQL Server, collections with unique indexes on MongoDB) and reports
the engine, its handler and whether it has transactions. Upgrading keeps the tables that exist. MongoDB has no
transactions; a dry run there writes the rows it changed back right after it. Details: Tron's
`doc/compatibility.md`.

## Troubleshooting

Start every diagnosis with `tron.php status` and `tron.php audit:tail --limit=20`.

| Symptom | Fix |
|---|---|
| "Running scripts as root may be dangerous" | add `--allow-root-user`, also in the client's `serve` command |
| `serve` exits "does not hold the policy tron/use" | grant `tron/use` to the user's role, without a limitation |
| `serve` exits "missing tables" | `tron.php install` |
| `serve --user=...` refused | use a token (`--token-file`, `TRON_TOKEN`); `--user` needs `[StdioSettings] AllowLoginOption=enabled` |
| HTTP 404 | `[HTTPSettings] Enabled` and `SiteAccesses[]`, a named endpoint not `Enabled=enabled`, or Tron is not installed on this node |
| HTTP 403 on a named endpoint | the user does not hold the endpoint's `Policy` |
| HTTP 405 with a `reference` | the request shield: include `tron.rules` (0.0.0.22 or later for `/tron/mcp/<id>`) |
| HTTP 401 although the token works on stdio | Apache drops `Authorization`: pass it on |
| A tool is missing | `tron_status` lists the tools left out and why: the endpoint, roles, scopes, switches |
| `Unknown tool: <name>` | the tool is not part of this named endpoint |
| A content tool says the language is not one of the installation's | use a locale from the list in the answer |
| `tron_apply` refused with `changed` | the draft changed since the dry run: plan again |
| `content_version_publish` answers `deferred` | a workflow holds the version (approval, scheduled publishing); it publishes when the workflow decides |
| A role change is not seen | restart the client: stdio keeps its answers for the process |
| A write refused "audit log is unavailable" | the audit table or file is not writable by this process |

## Changelog and further reading

- Release notes: [github.com/se7enxweb/tron/releases](https://github.com/se7enxweb/tron/releases), and per version in
  the package under `extension/tron/doc/changelog/` (0.0.0.20 named endpoints and annotations, 0.0.0.21 the programs
  content, class, user, richtext, seo and translation, 0.0.0.22 the request shield rules for named endpoints, 0.0.0.23 building layouts with the program `layout`, 0.0.0.24 deleting, copying, renaming and sharing layouts).
- Tron's own documentation, in the package and on [github.com/se7enxweb/tron](https://github.com/se7enxweb/tron):
  `README.md`, `doc/index.md`, `doc/connect-a-client.md`, `doc/endpoints.md`, `doc/dry-run.md`, `doc/programs/content.md`, `doc/programs/layout.md`,
  `doc/tokens.md`, `doc/permissions.md`, `doc/troubleshooting.md`.
- The community article on eZpedia: [Exponential Tron](https://ezpedia.exponential.earth/en/exp/exponential_tron).
- [AI providers, the job queue and MCP](../../help/integrators/ai-job-queue-and-mcp.md) (for integrators),
  [Choosing an interface for an agent](../../help/ai-agents/agentic-workflows/choosing-an-interface.md).
- [The request shield](request-shield.md), [Velocity web server](velocity-web-server.md),
  [Change settings from the command line: exp:ini](exp-ini-command.md).
