# Tasks

Already in 6.0.15 before this change (#401, #463, #555):

- [x] Versioned content API `/api/content/v1` with keys, ETag and paging
- [x] OpenAPI 3.1 from the content classes at `/api/openapi.json`, `exp:api:openapi:export`
- [x] GraphQL SDL at `/api/graphql/schema.graphql`, `exp:graphql:schema:export`, schema hash
- [x] One catalogue, two formats; `expContentApiOpenApiTest::testBothFormatsAreOneContractSameClassesFieldsAndNullability`
- [x] Schema hash headers `X-Exponential-Schema`, `X-GraphQL-Schema`; `DeprecatedFieldList[]`; `exp:api:contract:check`
- [x] Permission-filtered contract, internal classes never public (`testAPublicSchemaNeverShowsInternalClasses`)
- [x] OAuth with PKCE, tokens act as the signed-in user
- [x] "Headless with Astro and React in 10 minutes", EN and DE
- [x] `NoNodeInDefaultInstallTest`; CI validates the core document as OpenAPI 3.1 and type-checks generated TypeScript

This change, one pull request each:

- [x] 1 This OpenSpec change with the owner's decisions (#593)
- [x] 2 Defaults: GraphQL and the content API on by default, anonymous public contract; tests, upgrade note EN/DE (#594)
- [x] 2b `webonyx/graphql-php` by default through the php floor: `se7enxweb/exponential-graphql` 1.0.0, floor 1.1.18, 1.2.18,
      1.3.19; Platform Legacy, Nexus and their starters replace the metapackage
- [x] 3 Retired fields: removed attributes stay deprecated for one version, class edit warning (admin, admin4,
      translations EN/DE), tests, documentation (#600)
- [x] 4 Key scopes per class and section; tests, documentation (#598)
- [ ] 5 CI: contract check against the base branch; No-Node container job running the contract tests
- [ ] 6 Kernel guide "Headless contract", EN and DE
- [ ] 7 `exponentialcms-client-typescript` generated and released by CI (0.0.1), then PHP, Dart, Swift, C++/Qt,
      Vala/GObject, Python
- [ ] 8 eZpedia `/en/exp/headless`, doc.exponential.earth pages, exponential.earth feature page, `create-exponentialcms`
      starter walked through by the intro
- [ ] 9 The contract live on alpha with a TypeScript client demo
