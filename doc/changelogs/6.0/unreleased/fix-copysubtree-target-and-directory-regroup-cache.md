## 2026-12-16: Copying a subtree checks the chosen target, and a directory login no longer keeps the rights of removed groups

### Fixed

- Fixed: The `CopySubtree` action of content/copysubtree read the first node of the browse result without a check,
  in `run()` and on the options page. A browse confirmed without a usable node gave "Undefined array key 0" and a copy
  to an undefined target. Both places read it through `Copy::selectedNodeID()`, as content/copy already does. Test:
  `expContentViewInputTest::testCopySubtreeReadsTheSelectedNodeThroughTheCheck`.
- Fixed: `eZLDAPUser::publishUpdateUser()` re-maps the groups of a directory account in its own transaction, but the
  user cache was purged before that transaction was committed, so a request in between could rebuild the cached
  rights from the old groups. The cache is purged once more after the commit whenever a location changed. Test:
  `eZLDAPUserRegroupCacheTest` (database).
