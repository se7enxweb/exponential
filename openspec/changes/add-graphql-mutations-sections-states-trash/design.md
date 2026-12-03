# Design

## Context

`kernel/content/operation_definition.php` has the operations `updatesection` and `updateobjectstate` (with pre and
post triggers for workflows); `eZContentOperationCollection::updateSection()` and the restore view
(`kernel/content/restore.php`, `eZContentObjectTrashNode`) show the checks the administration makes. The GraphQL
mutations run through `expGraphQLMutations::run()` (audit, refusals, response cache) and `expGraphQLWriter` (the
kernel operations and their workflow status).

## Decisions

### D1 The kernel's operations, never direct writes
`eZOperationHandler::execute( 'content', 'updatesection' | 'updateobjectstate', ... )` so the workflows run and a
held operation answers PENDING, as `publishDraft` does.

### D2 The policy checks of the administration
`section/assign`: the limitations Section, Class, Owner, Subtree as `kernel/section/assign` checks them for the
content and the new section. `state/assign`: `eZContentObject::allowedAssignStateIDList()`. Restore:
`$object->checkAccess( 'restore' )` and `canCreate` below the target parent.

### D3 Names, not ids, for states
`states: ["review/approved"]` by identifier (a string per state, so the schema needs no new input type) (stable across installations), resolved with
`eZContentObjectStateGroup::fetchByIdentifier()`.
