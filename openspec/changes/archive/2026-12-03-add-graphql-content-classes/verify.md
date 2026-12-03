# Verification Report

**Change:** `add-graphql-content-classes`
**Verified at:** 2026-12-03

## Task completion

- [x] Every task of tasks.md is done

## Scenario coverage

| Requirement | Scenario | Test | Result |
|---|---|---|---|
| The content classes of the schema are listed | A generator reads the classes; Only some classes; Hidden attributes stay hidden | `expGraphQLSchemaTest::testContentClassesDescribeTheSchemaForCodeGenerators` | pass |
| The classes are answered where introspection is allowed | Anonymous request with the default setting; Introspection switched off (console) | same test | pass |

## Project checks

- `php vendor/bin/phpunit tests/tests/kernel/classes/graphql/`: 139 tests, 1486 assertions, OK (1 skipped: the query
  budget test needs `GRAPHQL_BUDGET_DB`)
- `php vendor/bin/phpunit tests/tests/kernel/private/classes/commands/expGraphQLCommandContractTest.php`: OK
- `php -l` on every changed PHP file; the root gates (`--fast`) before the push
