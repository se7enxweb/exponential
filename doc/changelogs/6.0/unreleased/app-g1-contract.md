## 16 December 2026: The core contract is generated correctly by every client generator: urlAlias for /resolve, Content without allOf

### Updated

- Updated: `GET /api/content/v1/resolve` takes the URL alias as `urlAlias`; `path` stays for one release, deprecated
  (urlAlias wins when both are sent). The generated Dart client sent `path=/resolve` whatever the caller gave: the
  generator's local variable for the request path hid a parameter named `path`.
- Updated: `Content` in the core contract (`share/api/exponential-core.openapi.json`) carries the properties of
  `ContentBase` instead of `allOf`; OpenAPI Generator dropped the nullable types of properties copied out of `allOf`,
  so generated clients failed to decode content without a published date, owner or URL.
