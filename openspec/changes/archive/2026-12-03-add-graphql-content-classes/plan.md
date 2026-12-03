# Plan

1. Write the test first: `contentClasses` refused for an anonymous request, listed for a key, filtered by
   `identifiers`, hidden fields left out, type names in both naming styles, `graphqlType` and `options`.
2. Extend the catalogue and `summary()`; add the types and the root query; reserve the names.
3. Run `tests/tests/kernel/classes/graphql/` and `expGraphQLCommandContractTest`; write the docs and the changelog.
4. Gate the commit with the root gates (`--fast`) and push to main.
