# Verification Report

**Change:** `add-graphql-cache-tags`
**Verified at:** 2026-12-03

## Scenario coverage

| Requirement | Scenario | Test | Result |
|---|---|---|---|
| The answer of a query names its purge tags | A node with its children; Too many tags; A mutation; Switched off | `expGraphQLSchemaTest::testAnAnswerNamesThePurgeTagsOfWhatItShows` | pass |
| The answer of a query names its purge tags | A search | by code review (`dq` in the `search` resolver); the fixture repository has no search engine | - |
| A purging proxy gets the same tags | Varnish with xkey | same test (`cacheTagHeaders( ..., 'xkey', ... )`) | pass |
| A cached answer keeps its tags | Early answer | same test (`headers()` of a kept entry) | pass |

## Project checks

- `php vendor/bin/phpunit tests/tests/kernel/classes/graphql/`: 140 tests, OK (1 skipped: `GRAPHQL_BUDGET_DB`)
- `php -l` on every changed PHP file; `exp:help:examples --area=ini-settings` (EN and `--language=ger-de`) for the
  graphql pages; the root gates (`--fast`) before the push
