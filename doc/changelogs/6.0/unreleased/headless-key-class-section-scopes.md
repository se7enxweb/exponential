## 2026-12-15: Personal API keys can be limited to content classes and sections (#16906)

### Added

- Added: a personal API key can be limited to content classes and sections (`class:<identifier>`, `section:<id>` in
  its scopes), on the page API access and with `exp:graphql:keys --key-class= --key-section=`. The request acts as the
  owner narrowed to them (`expApiKeyUser`): every check of a content function with the limitations Class and Section
  keeps to the limit, in the content REST API, in GraphQL and in the contract (OpenAPI document, SDL,
  `contentClasses`) the key reads. Caches keyed by a users rights keep the keys answers apart.
