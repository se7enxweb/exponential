# Tasks

## 1. Tags

- [x] 1.1 `expGraphQLContent::classId()`, `cacheTags()`; `expGraphQLLocation::cacheTags()`
- [x] 1.2 `expGraphQLContext::noteContent()`, `noteCacheTags()`, `cacheTags()`, `MAX_CACHE_TAGS`
- [x] 1.3 `resolveType` of `Content` notes each content; `expGraphQLTypes::noteListTags()` for `children` (field and
      root query); `dq` for `search` and the content of a tag
## 2. Headers

- [x] 2.1 `expGraphQLResponseCache::cacheTagHeaders()`, `TAG_HEADER`; `headers()` sends kept `tagHeaders`
- [x] 2.2 `expGraphQLServer::respond()`: tags of a query on MISS, BYPASS and uncached answers, stored with the entry
- [x] 2.3 `settings/graphql.ini` `CacheTags=enabled`
## 3. Tests and documentation

- [x] 3.1 `expGraphQLSchemaTest::testAnAnswerNamesThePurgeTagsOfWhatItShows`
- [x] 3.2 GraphQL page EN/DE ("Cache tags" in Speed, the settings list), generated settings pages EN/DE and the German
      description, changelog, index rows
