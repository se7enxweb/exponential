## 2026-12-31: the built-in search shows the best matches first

### Added

- Added: `site.ini [SearchSettings] DefaultSortOrder` for the built-in search engine: `relevance` (shipped) or `date`, the order as before.
- Added: The sort orders `score` and `relevance` for `fetch( 'content', 'search' )` and `eZSearch::search()` with the built-in engine, and **Relevance** under **Sort by** on its search page.

### Updated

- Updated: A search of the built-in engine that asks for no order lists first the objects with all search words in their title, then those with the search text exactly as typed, then the rest, the newest change first within each. The same on SQLite, MySQL, PostgreSQL, Oracle and MongoDB. See [the BC note](../../../eng-us/bc/6.0/built-in-search-result-order.md).
