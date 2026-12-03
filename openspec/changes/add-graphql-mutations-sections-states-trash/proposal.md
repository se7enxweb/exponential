# Proposal

Part of the kernel work for the TypeScript SDK of Exponential (decision 3: read and write from the start, including
sections, states and the trash). `@exponentialcms/write` covers every mutation the API has; these three are missing
in the kernel. Meant for upstream (se7enxweb/exponential).

## Why

A front end or an import tool that writes through the GraphQL API cannot move content to another section, set an
object state (a workflow stage, a review state) or restore content from the trash. Today these need the
administration or REST v1.

## What Changes

- `assignSection(nodeId, sectionId, scope: SUBTREE|NODE)`: the kernel operation `content/updatesection`, with its
  workflows; the policy `section/assign` with its limitations, as the administration checks it.
- `setObjectStates(id, states: [{ group, state }])`: the operation `content/updateobjectstate`; the policy
  `state/assign` with its limitations per group and state; groups and states by identifier.
- `restoreContent(id, parentId)`: an object of the trash back to its original location, or below `parentId`; the
  policies `content/restore` and `content/create` below the parent, as the restore view checks them.
- Each answers a `ContentPayload`, is recorded in the audit, and expires the response cache; the event journal gets
  `update` (section, states) or `publish`-like `restore` events as the kernel's own operations trigger them.
- `@exponentialcms/write` adds the three methods once they are merged.

## Capabilities

### New Capabilities
- `graphql/mutations-sections-states-trash`.

## Impact

- Kernel: `kernel/classes/graphql/expgraphqlmutations.php`, `expgraphqlwriter.php`, the GraphQL pages EN/DE, tests
  (`expGraphQLMutationsTest`), the changelog. No table.

## Out of scope

- Emptying the trash (a destructive bulk action stays in the administration).
- Creating sections, state groups or states (administration and migrations).
