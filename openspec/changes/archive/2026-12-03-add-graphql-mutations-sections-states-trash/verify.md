# Verification Report

**Change:** `add-graphql-mutations-sections-states-trash`
**Verified at:** 2026-12-03

## Scenario coverage

| Requirement | Scenario | Test | Result |
|---|---|---|---|
| A section is assigned under the section policy | Allowed; Not allowed | `expGraphQLWriterSectionsStatesSqliteTest::testAnAdministratorAssignsASectionAndTheAnonymousUserMayNot` | pass |
| Object states are set under the state policy | A state of a group (and unknown, malformed, kernel groups refused) | `...::testObjectStatesAreSetByGroupAndStateIdentifier` | pass |
| Content is restored from the trash | Back where it was; Not in the trash | `...::testContentIsRestoredFromTheTrash` | pass |
| (wiring) | every mutation reaches the writer, the response cache expires | `expGraphQLMutationsTest::testEveryMutationReachesTheWriter` | pass |

## Project checks

- `php vendor/bin/phpunit tests/tests/kernel/classes/graphql/`: green (the query budget test skipped without
  `GRAPHQL_BUDGET_DB`); `expGraphQLCommandContractTest` green; the root gates `--fast` before the push.
- The database test runs on SQLite only; MySQL, PostgreSQL and Oracle use the same kernel operations.
