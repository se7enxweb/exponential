# Tasks

- [x] 1.1 `expApiKey`: `siteaccess:` entries kept by `normaliseScopes()`, `siteAccessList()`, `scopeList()` without them
      (D1); tests without a database
- [x] 1.2 `ezpApiKeyAuthFilter::run()`: the siteaccess check and its refusal (D2); tests
- [x] 1.3 The GraphQL response cache: siteaccesses in the credential, the siteaccess of an entry, the early answer
      check (D3); tests in `expGraphQLResponseCacheTest`
- [x] 1.4 Forms of admin and admin4, `exp:graphql:keys`, `exp:graphql:enable` (D4); template checks, styling test
- [x] 1.5 Public read keys (D5): `expApiKey::publicProblem()`, `isPublic()`, the entry `public`; `RateLimitPublicKey`;
      `exp:graphql:keys --public`, `exp:graphql:enable --key-public`; the key lists mark them. Made on the console only:
      a form option would bring texts the ~120 complete catalogues do not have yet
- [x] 1.6 Docs EN/DE: API keys guide, the GraphQL page ("Browser clients"), changelog

Notes (2026-12-03): 1.1 keeps `normaliseScopes()` as it was; `create()` appends the `siteaccess:` entries after it,
so a scope can never be spelled as a siteaccess. 1.4: `exp:graphql:keys --key-siteaccess`, `exp:graphql:enable
--key-limited` (the siteaccesses of `--siteaccess`); admin4 has no own template for the key page, so the one form
serves both. 1.2: the decision is `expApiKey::siteAccessAllowed()`, tested without a database; the filter end to end in AL-08 of
`ApiKeyLiveTest` (a test installation) and checked live on alpha on 2026-12-03 (401, reason siteaccess). 1.6: the GraphQL page links the API keys guide, which carries the sections.
