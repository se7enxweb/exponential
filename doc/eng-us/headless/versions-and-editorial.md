# Versions and editorial work

**What this is.** The feature set `editorial` ([Feature sets](feature-sets.md)) gives editorial front ends and agents
the versions of an object, drafts, the field-wise difference of two versions, the publishing schedule, the
collaboration inbox and the decisions of approvals, through the kernel's own rules.

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `editorial.versions` | `GET /api/content/v1/editorial/objects/{objectId}/versions?status=&limit=&offset=` | `editorialVersions` | the versions the requester may read, newest first: `version`, `status` (draft, published, pending, archived, rejected, internal_draft), `creatorId`, `mine`, `created`, `modified`, `initialLanguage`, `languages` |
| `editorial.version` | `GET .../objects/{objectId}/versions/{version}` | `editorialVersion` | one version |
| `editorial.diff` | `GET .../objects/{objectId}/diff?from=&to=&language=` | `editorialDiff` | per field: `identifier`, `datatype`, `from`, `to` (the datatype's string form), `changed`; `to` defaults to the current version |
| `editorial.drafts.create` | `POST .../objects/{objectId}/drafts` | `editorialDraftsCreate` | a new draft from the current version or `fromVersion`, in `language` |
| `editorial.drafts.discard` | `POST .../objects/{objectId}/versions/{version}/discard` | `editorialDraftsDiscard` | removes a draft (409 `not_a_draft` for any other version) |
| `editorial.schedule` | `GET .../objects/{objectId}/schedule` | `editorialSchedule` | publish at (the newest draft's date for the wait-until-date event) and take down at (the published version's date for the hide cronjob): `available`, `field`, `precision`, `why` (no_wait_event, no_hide_setting), `at` |
| `editorial.inbox` | `GET /api/content/v1/editorial/inbox?status=&role=&type=&limit=&offset=` | `editorialInbox` | the requester's collaboration items (approvals first of all), with `waiting`, `waitingForMe`, `unreadItems` |
| `editorial.approval.approve` | `POST .../approvals/{itemId}/approve` | `editorialApprovalApprove` | approves a waiting approval (optional `comment`); the approval workflow then publishes the version |
| `editorial.approval.reject` | `POST .../approvals/{itemId}/reject` | `editorialApprovalReject` | rejects it |
| `editorial.approval.comment` | `POST .../approvals/{itemId}/comments` | `editorialApprovalComment` | adds a comment (`text`) to an item the requester takes part in |

```bash
curl -s -H "Authorization: Bearer $KEY" "https://www.example.com/api/content/v1/editorial/objects/57/diff?from=1&to=2"
# {"objectId":57,"from":1,"to":2,"language":"eng-US","changed":1,
#  "fields":[{"identifier":"title","datatype":"ezstring","from":"Components","to":"Components (edited)","changed":true}, ...]}
curl -s -X POST -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' -d '{"comment":"Approved."}' \
     https://www.example.com/api/content/v1/editorial/approvals/1/approve
# {"id":1,"type":"ezapprove","state":"approved","objectId":57,"version":2,"isApprover":true,"messageCount":2,...}
```

**Permissions.** Versions: `content/versionread` and each version's own check (`canVersionRead()`). Difference:
`content/diff` for the object. Drafts: `content/edit` (`canEdit()`); discarding a draft needs `canVersionRemove()`.
Schedule: `content/edit`. Inbox, approvals and comments: a signed-in user, for their own items; a decision only by an
approver of a waiting approval (by role, or by group where the collaboration handler says so: `inboxIsApprover`).
Signed-in users only; an object, version or item the requester may not see answers 404 like an unknown one. A user or
password field is never answered in a difference.

**Errors.** 404 not found or not visible; 403 the right is missing; 409 `not_a_draft`, `not_an_approval`, `decided`;
422 `invalid` (an unknown language, an empty comment).

**Off by default.** Switch it on per siteaccess:

```ini
[ApiOperationSettings]
EnabledSetList[]=editorial
```

Setting the publish and take-down dates and editing fields stay with the content API's writes and the editor; locks
(who is editing) and the events `version.created`, `approval.requested`, `approval.decided` follow in this set.

Tests: `tests/tests/kernel/classes/api/expApiEditorialOperationsTest.php` (no database).
