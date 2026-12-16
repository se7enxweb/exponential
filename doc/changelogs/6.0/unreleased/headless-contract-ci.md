## 2026-12-15: CI checks the core API contract against the base branch and proves the installation needs no Node.js (#16906)

### Added

- Added: `exp:api:contract:check --current=<file>` compares two OpenAPI documents without a site.
- Added: the workflow API contract runs the contract check of every pull request against the core document of its
  base branch (a breaking change fails the run), and a job no-node that builds the kernel's container image, asserts
  that it has no node, npm, npx, yarn, pnpm, bun or corepack, installs a site on SQLite with `exp:install` inside it and
  runs the contract tests there.
