## 2026-12-22: Subtree cache-blocks and Velocity's public cache roots work with the dispatching cluster file handler

### Fixed

- Fixed: A cache-block with `subtree_expiry` never expired on publish while `file.ini [ClusteringSettings]
  FileHandler=expDispatchClusterFileHandler`: eZSubtreeCache deletes subtree caches only through an eZFSFileHandler,
  and eZTemplateCacheBlock only looked up `modified_subnode` for the DFS handler. It now looks it up for the
  dispatching handler too (`eZTemplateCacheBlock::expiresBySubtreeModification()`).
- Fixed: Velocity stopped serving the packed scripts and stylesheets another node made from the DFS mount once the
  dispatching handler was on: `expVelocity::staticRoots()` now follows `[DispatchClusteringSettings] StorageHandler`
  (`expVelocity::storageHandler()`), the side that keeps the public caches.
