## 2026-12-22: A guide moves the caches of a DFS cluster site into Valkey

### Added

- Added: The guide "Moving caches out of the DFS cluster into Valkey" (English and German): the dispatching cluster
  file handler with Valkey caches and shared expiry timestamps on every node of a site, how to check that no cache
  rows reach `ezdfsfile_cache` any more, and how to remove the old rows and files.
