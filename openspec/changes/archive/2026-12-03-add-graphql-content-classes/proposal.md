# Proposal

Part of the kernel work for the TypeScript SDK of Exponential (`@exponentialcms/*`): the SDK's code generator needs a
description of the content classes it can rely on. Meant for upstream (se7enxweb/exponential): a kernel change of
the GraphQL API, written for any Exponential installation.

## Why

The GraphQL schema of a siteaccess is generated from its content classes, a type per class and a field per
attribute. A code generator that writes a TypeScript type per class needs to know more than the schema language
says: which class a type stands for, which attribute a field is, its datatype, whether it is required, translatable
or searchable, and the choices of a selection. Today it has to parse them out of the free-text descriptions of the
introspection result, or run `exp:graphql:schema --format=summary` on the server, which a front-end build cannot.

## What Changes

- A root query `contentClasses(identifiers: [String!]): [ContentClass!]!` answers the classes of the schema with
  their type names and, per attribute, the field name, datatype, GraphQL type, `mapped`, `required`, `translatable`,
  `searchable` and the choices of a selection.
- It is answered where introspection is allowed (`Introspection`, signed-in requests by default): it is the schema.
- The class catalogue keeps `container`, `translatable` and `searchable`; the summary of `exp:graphql:schema` has the
  same fields.
- The siteaccess (`siteaccess { name languages rootNodeId schemaHash }`) and the languages (`translations`) are
  already in the schema; no new end point is added.

## Capabilities

### New Capabilities
- `graphql/content-classes`: the content classes of the schema, described for code generators.

### Modified Capabilities

## Impact

- Kernel: `kernel/classes/graphql/` (schema builder, types, class catalogue, naming), the EN and DE GraphQL pages,
  the 6.0.15 changelog, tests in the suite `kernel-classes`. No setting, no table.

## Out of scope

- A REST or JSON end point beside GraphQL (the SDK's transport is GraphQL first).
- Writing TypeScript: that is the SDK's `codegen` package.
- Mutation input types per class (the SDK writes them from `contentClasses`).
