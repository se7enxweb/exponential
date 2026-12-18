## 2026-12-18: Apps edit a draft in place over REST, publish with an expected version, and read the exact answers of the access set from the core contract

### Added

- Added: `editorial.drafts.update`, `PATCH /api/content/v1/editorial/objects/{objectId}/versions/{version}`
  (GraphQL `editorialDraftsUpdate`): writes field values into a draft of the requester, the same version, with the
  field encoding of `editorial.content.create` and an optional `language`. The rules are content/edit (the author of
  the draft who may edit the object in the language); a field the class does not have answers 400, an empty field list
  422, a version that is no draft 409 `not_a_draft`, all as RFC 9457 problems. It runs through the writer of GraphQL
  `updateDraft` (audit, cache expiry, the mutation event), without the `DraftEditing` switch that GraphQL needs.
- Added: Versions carry an ETag (the version, its status, its last change and every field value it holds).
  `editorial.version`, `editorial.drafts.create` and `editorial.drafts.update` answer it; `editorial.drafts.update`
  and `editorial.drafts.publish` take it as `If-Match` and answer 412 `precondition_failed` when the draft changed
  since it was read. The contracts have the shared parameter `IfMatch` and the problem status 412.
- Added: `editorial.drafts.publish` takes `expectedVersion`, the version published when the draft was read (as GraphQL
  `publishDraft`): 409 `conflict` with `currentVersion` when someone published another version first; nothing is
  published then.

### Updated

- Updated: The answer schemas of `access.capabilities` and `access.check` (`AccessCapabilities`, `AccessNode`,
  `AccessChecks`, `AccessResult`) describe every member and are closed (`additionalProperties: false`): the order of
  the items, one per distinct node or function pair, what an unreadable node answers, and when `create` is true.
- Updated: The core and extended contract documents (`share/api/exponential-core.openapi.json`,
  `exponential-extended.openapi.json`) regenerated; clients generated from them gain `editorialDraftsUpdate`, the
  `If-Match` parameter, `expectedVersion` and the documented access answers.
- Updated: Versions and editorial work, Access, The headless contract and Feature sets (English and German) describe
  the draft writes, the preconditions and the access answers.
