## 2026-12-20: Publishing works again on PHP 7.4: the request object cache keeps its object memos in SplObjectStorage there

### Updated

- Updated: `expRequestObjectCache::setObjectMemo()` created a `WeakMap`, a class PHP has only from 8.0 on, so on
  PHP 7.4 every publish failed with "Class 'WeakMap' not found", and with it the last step of the installer. The
  cache now uses `WeakMap` where it exists and `SplObjectStorage` otherwise, as `ezdbquerycache.php` already does.
  On PHP 7.4 a memo keeps its object alive until the cache is cleared, at the latest at the end of the request; on
  PHP 8.0 and later nothing changes. Found by the Solr integration test of `se7enxweb/exp_find` on PHP 7.4.
