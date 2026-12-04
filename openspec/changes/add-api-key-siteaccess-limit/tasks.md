# Tasks

- [x] 1.1 `expApiKey`: `siteaccess:` entries kept by `normaliseScopes()`, `siteAccessList()`, `scopeList()` without them
      (D1); tests without a database
- [x] 1.2 `ezpApiKeyAuthFilter::run()`: the siteaccess check and its refusal (D2); tests
- [x] 1.3 The GraphQL response cache: siteaccesses in the credential, the siteaccess of an entry, the early answer
      check (D3); tests in `expGraphQLResponseCacheTest`
- [x] 1.4 Forms of admin and admin4, `exp:graphql:keys`, `exp:graphql:enable` (D4); template checks, styling test
- [ ] 1.5 Public read keys (D5)
- [x] 1.6 Docs EN/DE: API keys guide, the GraphQL page ("Browser clients"), changelog

Notes (2026-12-03): 1.1 keeps `normaliseScopes()` as it was; `create()` appends the `siteaccess:` entries after it,
so a scope can never be spelled as a siteaccess. 1.4: `exp:graphql:keys --key-siteaccess`, `exp:graphql:enable
--key-limited` (the siteaccesses of `--siteaccess`); admin4 has no own template for the key page, so the one form
serves both. 1.2: the decision is `expApiKey::siteAccessAllowed()`, tested without a database; the filter itself has no
live test yet. 1.6: the GraphQL page links the API keys guide, which carries the section; 1.5 stays open.
