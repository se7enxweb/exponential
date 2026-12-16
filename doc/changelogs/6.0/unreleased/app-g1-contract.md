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
