# Design

## Context

Read on 2026-12-03 in this tree: `expGraphQLClassCatalogue` reads the defined classes (identifier, name, description,
attributes with identifier, datatype, name, description, required, options) and filters them by `graphql.ini`;
`expGraphQLSchemaBuilder::summary()` gives `exp:graphql:schema --format=summary` the classes with type and field names
and `mapped`; `expGraphQLContext::allowsIntrospection()` decides introspection; the root query already has
`siteaccess` and `translations`.

## Decisions

### D1 A root query of the existing schema, not an end point of its own
`contentClasses` is a field of `Query`, so it shares the end point, the authentication (tokens, personal API keys with
`graphql:read`), the rate limits, persisted queries and the response cache. The answer is built from `summary()`, the
single place that decides type and field names, so the list, the summary of the console and the schema cannot drift.

### D2 Permission: the introspection rule
The list is the schema. It follows `expGraphQLContext::allowsIntrospection()` and reuses its error code and its
translated message (`This request may not read the schema (introspection).`), so no new string is translated.

### D3 New catalogue fields with defaults
`container` (`is_container`), `translatable` (`can_translate`) and `searchable` (`is_searchable`) are added to the
catalogue. A catalogue without them (a fixture, a test) reads as `false`, `true`, `true`. The cache key of the
catalogue file moves from version 1 to 2, so a cache file without the fields is never read. `hash()` and the schema
hash are unchanged: the fields do not change the schema.

### D4 Reserved type names
`ContentClass` and `ContentClassField` join `expGraphQLNaming::RESERVED_TYPES`; a class that would take one of the
names gets the suffix `Content` like every other clash.

## Risks

- A response cache entry of a persisted query reading `contentClasses` expires with every class change (the catalogue
  already expires the response cache when it is written again).
