## 2026-12-13: the GraphQL response cache takes a Windows drive path as the shared expiry directory

### Fixed

- Fixed: `graphql.ini [GraphQLSettings] ResponseCacheSharedDirectory` set to an absolute Windows path
  (`D:\cluster\graphql`, `D:/cluster/graphql` or a `\\server\share` path) was taken as a path relative to the
  installation root, because only a leading `/` counted as absolute. The cache then recorded and wrote its expiry
  stamp under `<root>/D:\...`, so a publish on one node of a Windows cluster did not expire the answers the other
  nodes kept. A path is now absolute when it starts with `/`, or on Windows also with `\` or a drive letter, as
  `eZDir::isAbsolutePath()` decides (written out, since the early answer runs before the autoloader). File:
  `kernel/classes/graphql/expgraphqlresponsecache.php`. `expGraphQLResponseCacheTest::testAPublishOnOneNodeExpiresTheAnswersOfEveryNodeThroughTheSharedDirectory`
  failed on every Windows leg of CI for this reason and passes again.
