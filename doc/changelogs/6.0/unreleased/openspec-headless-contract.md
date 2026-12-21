## 2026-12-16: The OpenSpec change add-headless-contract records the decisions for the headless contract (#16906)

### Added

- Added: The OpenSpec change `openspec/changes/add-headless-contract` (proposal, design, tasks and the spec delta of
  `headless/contract`), so the decisions were visible before the implementation: what 6.0.15 already had (content API
  v1, OpenAPI 3.1, the GraphQL SDL, hashes, one catalogue, the permission filter, the contract check, the Astro/React
  guide, the test without Node.js); the API on by default with webonyx/graphql-php in `require`; anonymous requests
  read the public contract; a removed field stays deprecated for one version and the class edit warns; API key scopes
  per class and section; a contract check and a job without Node.js in CI; one generated client repository per
  language.
- Updated: [Planned changes with OpenSpec](../../../eng-us/standards/planned-changes-with-openspec.md) and its German
  page list the change.
