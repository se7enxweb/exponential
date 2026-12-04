# Tasks

## 1. Catalogue

- [x] 1.1 `expApiOperationProvider`, `expApiOperation` (descriptor check, names), `expApiOperationCall`, `expApiProblem`
- [x] 1.2 `expApiOperationCatalogue`: providers of the settings, enabled sets, faulty providers left out whole,
      `visibleTo()`, hash, `addToDocument()`, `run()`, query coercion
- [x] 1.3 The set `operations` (`expApiCoreOperations`): `operations.list`, `operations.get`
- [x] 1.4 `expJsonSchemaValidator`: `minimum`, `maximum`, `exclusiveMinimum`, `exclusiveMaximum`

## 2. Transports and contract

- [x] 2.1 `expApiOperationGraphQLExtension`: query and mutation fields, JSON Schema to GraphQL types, `JSONValue`,
      the request's view, resolvers through `run()`
- [x] 2.2 `expApiOperationRestController`: routes per path, input from path, query and body, problems
- [x] 2.3 Hooks: `expContentApiOpenApi::withOperations()` (document, cache key), `expContentApiRestProvider` routes
- [x] 2.4 `expContentApiOpenApi::compare()`: operations of every method, deprecation allows removal
- [x] 2.5 Settings `rest.ini [ApiOperationSettings]`, `RouteScopes[expApiOperationRestController_operation]`,
      `graphql.ini SchemaExtensionList[]`; reserved type names

## 3. Tests and documentation

- [x] 3.1 `tests/tests/kernel/classes/api/expApiOperationTest.php`
- [x] 3.2 `doc/eng-us/headless/feature-sets.md`, `doc/ger-de/headless/funktionsbereiche.md`, both indexes
