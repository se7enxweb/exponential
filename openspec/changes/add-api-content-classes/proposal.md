# Proposal

A new feature set `contentclasses` on the API contract: the content class definitions as the class pages of the
administration show them, read only. Meant for upstream.

## Why

The contract's `/api/content/v1/classes` describes the content API: the classes and fields graphql.ini lets through,
by identifier, with their JSON Schema and GraphQL type. A modelling tool, a migration or a schema review needs the
administrator's view instead: every defined class by id, its groups, remote id, name and URL alias patterns, default
sort, translations, object counts, a draft open in the class editor, and per attribute the placement, edit tab and
information collector flag. The services bridge offered these only as 25 untyped `expclass` and `expclassgroup`
functions.

## What Changes

- `contentclasses.list` (filters group, text, remote id, container), `contentclasses.groups`,
  `contentclasses.datatypes`, `contentclasses.get`, under `/api/content/v1/contentclasses` (the contract's `/classes`
  stays as it is). `inApi` tells whether the content API serves a class or field.
- No default value or datatype setting of an attribute and no field value is answered; the stored remote id is read
  as it is, never through `remoteID()`, which writes one when it is missing.
- The services bridge gains `[EzjscoreBridgeSettings] SupersededFunctionList[<section>::<method>]=<operation id>`: the
  bridged function stays served and is marked deprecated with the operation to use instead. The 25 class functions
  doing the same reads are listed.
- REST routes of the operation catalogue are ordered so a literal segment comes before a parameter
  (`/contentclasses/groups` before `/contentclasses/{id}`); before, the order of the operation ids decided.
- Policy `class/*`, never a public request, read only. Off by default.

## Capabilities

### New Capabilities
- `api/contentclasses`

## Impact

Kernel: `kernel/classes/api/sets/expapicontentclassoperations.php`, `expapiezjscorebridge.php`,
`expapioperationrestcontroller.php`, `settings/rest.ini`, `autoload/ezp_kernel.php`, EN and DE documentation, tests.
No schema change.
