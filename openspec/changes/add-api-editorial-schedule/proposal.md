# Proposal

Set 7 (versions and editorial), later part: scheduling, publishing, who is editing and the editorial events, after
`add-api-media-uploads`. Meant for upstream.

## Why

Headless editors could create and discard drafts and decide approvals, but not set the publish and take-down dates,
publish a draft, see who else is editing, or hear about versions and approvals through webhooks and subscriptions.

## What Changes

- `editorial.schedule.set`: publish and take-down dates into a draft of the requester through `expContentSchedule`
  (plan(), setDates()), optionally published through content/publish so a wait-until-date event holds it.
- `editorial.drafts.publish`: a draft of the requester through content/publish (its workflows apply).
- `editorial.editing`: the drafts of an object changed in the last hour (version, language, author id).
- Events `version.created` (eZContentObject::createNewVersion()), `version.scheduled`, `approval.requested`
  (eZApproveCollaborationHandler::createApproval()) and `approval.decided` (the approval page and the API), bound to the
  object and content/versionread, noted only where the set is served (`expApiEditorialEvents`).
- Deciding an approval of "Approve user accounts" through the API continues its workflow (expUserApproval::decided()),
  as the approval page does.

## Capabilities

### Modified Capabilities
- `api/editorial`

## Impact

Kernel: `kernel/classes/api/expapieditorialevents.php` (new), `kernel/classes/api/sets/expapieditorialoperations.php`,
`kernel/classes/ezcontentobject.php`, `kernel/classes/collaborationhandlers/ezapprove/ezapprovecollaborationhandler.php`,
EN and DE documentation, tests. Off by default.
