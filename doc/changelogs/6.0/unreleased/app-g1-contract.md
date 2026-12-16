## 16 December 2026: The core contract is generated correctly by every client generator: urlAlias for /resolve, Content without allOf

### Updated

- Updated: `GET /api/content/v1/resolve` takes the URL alias as `urlAlias`; `path` stays for one release, deprecated
  (urlAlias wins when both are sent). The generated Dart client sent `path=/resolve` whatever the caller gave: the
  generator's local variable for the request path hid a parameter named `path`.
- Updated: `Content` in the core contract (`share/api/exponential-core.openapi.json`) carries the properties of
  `ContentBase` instead of `allOf`; OpenAPI Generator dropped the nullable types of properties copied out of `allOf`,
  so generated clients failed to decode content without a published date, owner or URL.
- Updated: The core contract carries the operations of the feature sets an app edits with (`editorial`, `media`,
  `access`) as optional operations (`x-exponential-feature-set`, 404 where the set is off, problems as
  `OperationProblem`); the new extended contract (`share/api/exponential-extended.openapi.json`, `exp:api:openapi:export
  --extended`) carries every feature set of the kernel with the same schemas (API gap G1 of the Exponential App). Core
  about 210 KB, extended about 1.1 MB; additive (exp:api:contract:check: no breaking change).

### Added

- Added: The feature set `editorial` changes content the way the GraphQL mutations do, through the same writer, audit,
  cache expiry and event journal, so REST clients generated from the core contract can edit (API gaps G1, G3, G5 of
  the Exponential App): `editorialContentCreate` (`POST /editorial/content`, a draft unless `publish`),
  `editorialTranslationAdd` and `editorialTranslationRemove` (`POST`/`DELETE
  /editorial/objects/{objectId}/translations/{language}`; the removal through content/removetranslation, never the main
  or the last language: 409), `editorialLocationAdd`, `editorialLocationMove`, `editorialLocationHide`,
  `editorialLocationReveal`, `editorialLocationRemove` (to the trash by default) and `editorialPreviewToken`. Writer
  errors answer 403, 404, 400 or 409.
- Added: `GET /editorial/my-drafts` (`editorialMyDrafts`): the requester's drafts across all objects, newest first, as
  My drafts lists them; `GET /editorial/capabilities` (`editorialCapabilities`): whether the GraphQL mutations and draft
  editing are on, edit locks, the largest upload and the languages of the siteaccess. Both contract documents carry
  them (core about 256 KB, additive).
- Updated: Every GET of the contracts that can answer 304 takes the `If-None-Match` parameter, the lists included.
- Added: An eztags field of the content REST API has `<identifier>_tags`, its tags as `Tag` objects; its own property,
  the serialized string of eztags, is deprecated and leaves the contract in the next release (API gap G11).
