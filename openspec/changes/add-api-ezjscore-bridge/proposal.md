# Proposal

The second change of the headless feature sets (after `add-api-operation-catalogue`). Meant for upstream
(se7enxweb/exponential). Depends on `add-api-operation-catalogue`.

## Why

About 1,250 ezjscore server functions answer at `/ezjscore/call`, 1,160 of them the declared expservices services:
most of what a headless client could want already exists, but outside the contract (no schema, no generated client,
no contract check). Exposing them one by one by hand would take years; exposing all of them by a generic endpoint
would put debug, configuration and file-system functions on the network. The bridge needs to tell them apart and
expose only what a site opts in to, typed.

## What Changes

- `exp:api:ezjscore:inventory` (`expApiEzjscoreInventory`): every function of every `[ezjscServer_*]` block,
  classified headless-useful, ui-only, unsafe or dead with a reason; required arguments and POST fields read off the
  code; counts per class, Markdown and JSON reports, the allowlist lines of the useful ones, `--fail-on` for CI.
- The set `services` (`expApiEzjscoreBridge`): only functions in `rest.ini [EzjscoreBridgeSettings]
  ExposedFunctionList[]` that the inventory calls headless-useful and whose input is known (expservices declarations,
  `#[expApiFunction]`, `@api-input`/`@api-output`) become operations `services.<section>.<method>`. No generic call.
- A call runs through the ezjscore router's permission model, the expservices guard, the operation's policy and the
  API key's scope; writes need POST and a bearer request or a form token, and are audited.
- Typed answers: `expApiEzjscoreSchemas` (ServicesNode, ServicesObject, ServicesMeta, ServicesCount) and the
  optional `output`/`post` keys of expservices declarations.
- The starting allowlist: 699 headless-useful reads of the expservices domains, without the administration
  internals. The set stays off by default.
- `expApiOperation`: an optional `access` callable beside the policy; `*` as a policy function; the answer check reads
  the answer as JSON; `expApiOperationCall::$bearer`.

## Capabilities

### New Capabilities
- `api/ezjscore-bridge`: inventory and opt-in exposure of ezjscore server functions on the contract.

### Modified Capabilities
- `api/operation-catalogue`: `access` callable, `*` policy function, bearer flag.

## Impact

- Kernel: `kernel/classes/api/ezjscore/` (new), the command `exp:api:ezjscore:inventory`, `settings/rest.ini`, the EN
  and DE headless documentation, tests in `kernel-classes`. No table. Nothing changes until a site switches the set
  `services` on.

## Out of scope

- Writes in the starting allowlist (each site opts in).
- Output schemas for every function (added function by function; the first ten are typed).
