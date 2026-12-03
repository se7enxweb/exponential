# Tasks

## 1. Catalogue, summary and root query

- [x] 1.1 `expGraphQLClassCatalogue`: `container`, `translatable`, `searchable`; cache key version 2
- [x] 1.2 `expGraphQLSchemaBuilder::summary()`: name, description, container per class; name, description,
      required, translatable, searchable, graphqlType and options per field
- [x] 1.3 `expGraphQLTypes::contentClass()` (`ContentClass`, `ContentClassField`); names reserved in
      `expGraphQLNaming::RESERVED_TYPES` and `expGraphQLCommandContractTest`
- [x] 1.4 Root query `contentClasses(identifiers:)`, refused where introspection is not allowed
- [x] 1.5 Test `expGraphQLSchemaTest::testContentClassesDescribeTheSchemaForCodeGenerators`

## 2. Documentation

- [x] 2.1 `doc/eng-us/features/6.0/graphql.md` and `doc/ger-de/funktionen/6.0/graphql.md`: root query table and
      "Content classes for code generators"
- [x] 2.2 Changelog 6.0.15; the index row of this change (EN, DE)
