# Verification Report

**Change:** `add-api-key-siteaccess-limit`
**Verified at:** 2026-12-03

## Scenario coverage

| Requirement | Scenario | Test | Result |
|---|---|---|---|
| A key works only in its siteaccesses | Inside the list; Outside the list; A key without a list | `expApiKeyTest::testSiteAccessLimit` (AK-12); `ApiKeyLiveTest::testAKeyLimitedToASiteAccessIsRefusedInAnother` (AL-08, a test installation); live on alpha: 200 in `site`, 401 with the audit reason `siteaccess` in `smarty` | pass |
| (D3) the early answer | a limited key is never answered from another siteaccess's entry | `expGraphQLResponseCacheTest::testAKeyLimitedToSiteAccessesIsAnsweredEarlyOnlyFromEntriesOfThem` | pass |
| A public read key | Making a public key with a write scope (and without a siteaccess, an owner who writes) | `expApiKeyTest::testPublicReadKeys` (AK-13) | pass |
| A public read key | its own rate limit | `expGraphQLRateLimiterTest::testEachKindOfRequestHasItsIdentityAndLimit` | pass |
| (D4) console | the options of the commands | `expGraphQLCommandContractTest` | pass |

## Project checks

- `php vendor/bin/phpunit tests/tests/kernel/classes/apikey/ tests/tests/kernel/classes/graphql/`: green;
  `TranslationFilesValidTest` and `expAdminTranslationsRegisteredTest` green (the new labels reuse translated texts);
  the root gates `--fast` before each push.
- No table change on any engine: the siteaccesses and the mark `public` are entries of the scope string.
