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
| `editorial.drafts.update` | `PATCH .../objects/{objectId}/versions/{version}` | `editorialDraftsUpdate` | writes field values into a draft of the requester, the same version (no new one): `fields` in the encoding of `editorial.content.create` (`identifier`, `value`, `format`), optional `language` (default: the language the draft was made in); the fields not given keep their value. Answers the version and its new `ETag`; with `If-Match` 412 `precondition_failed` when the draft changed since it was read (GraphQL `updateDraft`, without the `DraftEditing` switch) |
| `editorial.drafts.discard` | `POST .../objects/{objectId}/versions/{version}/discard` | `editorialDraftsDiscard` | removes a draft (409 `not_a_draft` for any other version) |
| `editorial.drafts.form` | `GET .../objects/{objectId}/versions/{version}/form` | `editorialDraftsForm` | what the edit form of a draft of the requester shows (content/edit/edit.tpl): object and class names, the language and its name, each field with datatype, category, required, stored value (never a password; a field graphql.ini hides comes without value, marked `hidden`), the class attribute settings (`settings`), what a datatype implementing `expApiFormFieldState` answers for its edit template (`state`; ezimage: the image, its edit alias and the existing-image pick), content.ini `AdditionalTemplates`, the session form token and `redirectAfter`. A read: the form itself posts to content/edit, the attribute categories (`categories`: default and names), and `page`: content.ini `AdditionalTemplates` rendered for the draft (`blocks`: template and HTML), the design stylesheets and scripts they require (`stylesheetFiles`, `scriptFiles`) and their packed addresses (`stylesheets`, `scripts`); with edit locks on it takes or extends the lock like opening the page, and `locked` says another user holds it (the page then shows the lock, not the form) |
| `editorial.schedule` | `GET .../objects/{objectId}/schedule` | `editorialSchedule` | publish at (the newest draft's date for the wait-until-date event) and take down at (the published version's date for the hide cronjob): `available`, `field`, `precision`, `why` (no_wait_event, no_hide_setting), `at` |
| `editorial.schedule.set` | `POST .../objects/{objectId}/versions/{version}/schedule` | `editorialScheduleSet` | writes `publishAt` (ISO 8601; missing or null: now) and `takeDownAt` (missing: left; null: cleared) into a draft of the requester; with `publish: true` publishes it through content/publish, where a wait-until-date event holds it until the date (`status` pending, `deferred` true) |
| `editorial.drafts.publish` | `POST .../objects/{objectId}/versions/{version}/publish` | `editorialDraftsPublish` | publishes a draft of the requester through content/publish: `status` published, pending (a workflow waits: an approval, a date) or cancelled; `expectedVersion` (the version published when the draft was read): 409 `conflict` with `currentVersion` when another one is published now; `If-Match`: 412 when the draft changed |
| `editorial.editing` | `GET .../objects/{objectId}/editing` | `editorialEditing` | who is editing: the drafts changed in the last 60 minutes, by `version`, `language`, `creatorId`, `mine`, `modified` |
| `editorial.lock.get` | `GET .../objects/{objectId}/lock?language=` | `editorialLockGet` | the edit lock of the object in `language` (default: its main language): `held`, the holder by `userId` and `userName`, `acquired`, `expires`, `mine`; listed only with [content edit locks](../features/6.0/content-edit-locks.md) on |
| `editorial.lock.acquire` | `POST .../objects/{objectId}/lock` | `editorialLockAcquire` | takes the lock, or extends one's own; 409 `locked` (with the holder in `lock`) while another user holds it, 403 without `content/edit` in the language |
| `editorial.lock.release` | `POST .../objects/{objectId}/lock/release` | `editorialLockRelease` | gives back one's own lock |
| `editorial.lock.forceRelease` | `POST .../objects/{objectId}/lock/force-release` | `editorialLockForceRelease` | breaks the lock of another user: needs `content/unlock` (403 otherwise), is audited (`content.object.lock.break`), and its holder is told at the next store |
| `editorial.inbox` | `GET /api/content/v1/editorial/inbox?status=&role=&type=&limit=&offset=` | `editorialInbox` | the requester's collaboration items (approvals first of all), with `waiting`, `waitingForMe`, `unreadItems` |
| `editorial.approval.approve` | `POST .../approvals/{itemId}/approve` | `editorialApprovalApprove` | approves a waiting approval (optional `comment`); the approval workflow then publishes the version |
| `editorial.approval.reject` | `POST .../approvals/{itemId}/reject` | `editorialApprovalReject` | rejects it |
| `editorial.approval.comment` | `POST .../approvals/{itemId}/comments` | `editorialApprovalComment` | adds a comment (`text`) to an item the requester takes part in, while it is open or waiting, as the approval page does (409 `closed` after the decision); more of the collaboration module: [Collaboration](collaboration.md) |

```bash
curl -s -H "Authorization: Bearer $KEY" "https://www.example.com/api/content/v1/editorial/objects/57/diff?from=1&to=2"
# {"objectId":57,"from":1,"to":2,"language":"eng-US","changed":1,
#  "fields":[{"identifier":"title","datatype":"ezstring","from":"Components","to":"Components (edited)","changed":true}, ...]}
curl -s -X POST -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' -d '{"comment":"Approved."}' \
     https://www.example.com/api/content/v1/editorial/approvals/1/approve
# {"id":1,"type":"ezapprove","state":"approved","objectId":57,"version":2,"isApprover":true,"messageCount":2,...}
```

**Changing content.** These operations change content the way the GraphQL mutations do, through the same writer and
wrapper (`expGraphQLWriter`, `expGraphQLMutations::run()`): the same rights, the kernel's operations with their
workflows, the audit (`content.graphql.mutation`), the expired response cache and the `mutation` event. They answer
`status` (PUBLISHED, DRAFT, PENDING, CANCELLED, DONE, TRASHED, DELETED), `contentId`, `nodeId` and `version`; an error
of the writer answers 403, 404, 400 (`bad_request`) or 409 as GraphQL answers FORBIDDEN, NOT_FOUND, BAD_USER_INPUT or
CONFLICT.

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `editorial.content.create` | `POST .../editorial/content` | `editorialContentCreate` | as `createContent`: `parentNodeId`, `classIdentifier`, `fields` (`identifier`, `value`, `format` RAW, TEXT or HTML), `language`, `remoteId`; a draft unless `publish: true`; policy `content/create` |
| `editorial.translation.add` | `POST .../objects/{objectId}/translations/{language}` | `editorialTranslationAdd` | as `translateContent`: a new version in the language copied from the main language, with `fields`; published unless `publish: false`; `content/edit` in the language |
| `editorial.translation.remove` | `DELETE .../objects/{objectId}/translations/{language}` | `editorialTranslationRemove` | removes a translation through content/removetranslation, as the translations page does (`canRemoveTranslation()`: `content/edit` in that language); 409 `main_language` or `last_language`, 404 for a translation the object does not have |
| `editorial.location.add` | `POST .../objects/{objectId}/locations` | `editorialLocationAdd` | as `addLocation`: one more location below `parentNodeId` |
| `editorial.location.move` | `POST .../locations/{nodeId}/move` | `editorialLocationMove` | as `moveContent`: below `newParentNodeId` |
| `editorial.location.hide` | `POST .../locations/{nodeId}/hide` | `editorialLocationHide` | as `hideContent` (`content/hide`) |
| `editorial.location.reveal` | `POST .../locations/{nodeId}/reveal` | `editorialLocationReveal` | as `revealContent` |
| `editorial.location.remove` | `DELETE .../locations/{nodeId}` | `editorialLocationRemove` | as `deleteContent` with `nodeId`: to the trash unless `moveToTrash: false` (`content/remove`) |
| `editorial.previewToken` | `POST .../objects/{objectId}/versions/{version}/preview-token` | `editorialPreviewToken` | as `createPreviewToken`: `token`, `expires`, `contentId`, `version`, `language` for the GraphQL query `preview(token:)`; optional `language`, `ttl` |
| `editorial.myDrafts` | `GET .../editorial/my-drafts?limit=&offset=` | `editorialMyDrafts` | the requester's drafts across all objects, newest change first, as My drafts (content/draft) reads them, only of objects the requester may read: a version with `language`, `name`, `classIdentifier` |
| `editorial.capabilities` | `GET .../editorial/capabilities` | `editorialCapabilities` | `mutationsEnabled`, `draftEditing` (graphql.ini), `editLocks`, `maxUploadSize` (bytes, graphql.ini MaxUploadSize), `languages` of the siteaccess |

API key scopes: every change needs `edit` (or `graphql:write`), the two reads `read`.

**Permissions.** Versions: `content/versionread` and each version's own check (`canVersionRead()`). Difference:
`content/diff` for the object. Drafts: `content/edit` (`canEdit()`); discarding a draft needs `canVersionRemove()`.
Schedule: `content/edit`. Inbox, approvals and comments: a signed-in user, for their own items; a decision only by an
approver of a waiting approval (by role, or by group where the collaboration handler says so: `inboxIsApprover`).
Signed-in users only; an object, version or item the requester may not see answers 404 like an unknown one. A user or
password field is never answered in a difference.

**Errors.** 404 not found or not visible; 403 the right is missing; 409 `not_a_draft`, `not_an_approval`, `decided`, `closed`;
422 `invalid` (an unknown language, an empty comment).

**Optimistic concurrency.** Every version has an ETag: its number, status and last change and every field value it
holds, so two saves in the same second differ. `editorial.version`, `editorial.drafts.create` and
`editorial.drafts.update` answer it in the `ETag` header. `editorial.drafts.update` and `editorial.drafts.publish`
take it as `If-Match` (strong comparison, `*` names any state, no header: not checked) and refuse with 412
`precondition_failed` when the draft changed since, writing and publishing nothing. `editorial.drafts.publish` also
takes `expectedVersion`, the version that was published when the draft was read (Content `currentVersion`, the same
argument GraphQL `publishDraft` takes): when someone published another version first it answers 409 `conflict` with
`currentVersion`, the version published now, and publishes nothing. An app shows "someone published a newer version"
and lets the editor reload or publish again with the new number.

```bash
# read the draft and its ETag, save into it, publish it over the version that was published when it was read
curl -si -H "Authorization: Bearer $KEY" https://www.example.com/api/content/v1/editorial/objects/57/versions/4 | grep -i '^etag'
# ETag: "5d0c3f0e8b7c4a1f9e2d6b3a8c7f1e20"
curl -s -X PATCH -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' -H 'If-Match: "5d0c3f0e8b7c4a1f9e2d6b3a8c7f1e20"' \
     -d '{"fields":[{"identifier":"title","value":"Components (edited)"}]}' \
     https://www.example.com/api/content/v1/editorial/objects/57/versions/4
# {"objectId":57,"version":4,"status":"draft","mine":true,...}
curl -s -X POST -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' -d '{"expectedVersion":3}' \
     https://www.example.com/api/content/v1/editorial/objects/57/versions/4/publish
# 409 {"type":"urn:exponential:problem:conflict","status":409,"code":"conflict","currentVersion":5,...} when version 5 was published first
```

**Off by default.** Switch it on per siteaccess:

```ini
[ApiOperationSettings]
EnabledSetList[]=editorial
```

**Scheduling.** The dates go where the kernel reads them (`expContentSchedule`): the publish date into the class's date
field that a "Wait until date" event of the workflow on content/publish lists, the take-down date into the field
`content.ini [HideSettings] HideDateAttributeList[<class>]` names. A class without one answers 409 `no_publish_date` or
`no_take_down_date` (`editorial.schedule` says why: `no_wait_event`, `no_hide_setting`); a take-down before the publish
date answers 409 `take_down_before_publish`. Only the author of the draft who may edit the object schedules or publishes
it (403 otherwise, 409 `not_a_draft` for any other version).

```bash
curl -s -X POST -H 'Authorization: Bearer expk_...' -H 'Content-Type: application/json' \
     -d '{"publishAt":"2026-12-07T06:35:40Z","publish":true}' \
     https://www.example.com/api/content/v1/editorial/objects/138/versions/3/schedule
# {"objectId":138,"version":3,"publishAt":"2026-12-07T06:35:40Z","takeDownAt":null,"deferred":true,"status":"pending"}
```

**Events.** The set adds six kinds to the event journal, noted wherever it happens (the administration, the API, a
workflow) while the set is served, each bound to the object and to `content/versionread`:

| Kind | Fields |
|---|---|
| `version.created` | `version`, `language`, `creatorId`, `fromVersion` |
| `version.scheduled` | `version`, `publishAt`, `takeDownAt`, `deferred`, `status` |
| `approval.requested` | `itemId`, `version`, `authorId` |
| `approval.decided` | `itemId`, `version`, `decision` (approved, denied), `deciderId` |
| `content.lock.acquired` | `language`, `userId` (the holder), `expires` |
| `content.lock.released` | `language`, `userId` (the holder), `forced` (an administrator broke it) |

Webhooks, GraphQL subscriptions and `events.feed` offer them. Deciding an approval of "Approve user accounts" through
the API continues its workflow at once, as the approval page does.

Tests: `tests/tests/kernel/classes/api/expApiEditorialOperationsTest.php` (no database).
