# Proposal

Feature set S4 of the headless program (after `add-api-tron-catalogue`). Meant for upstream (se7enxweb/exponential).

## Why

Front ends need a search result list and a search box: highlighted hits, filters, sort orders, facets and type-ahead.
The content API's `/search` answers typed content items without highlights, sort or facets, and the kernel's search
engine has no facets at all. Editors need to know what people search for and do not find.

## What Changes

- The set `search` (`expApiSearchOperations`) with the search engine of the siteaccess:
  - `search.query` (public; hits by the engine's read rights, only classes the contract shows the requester): filters
    (classes, subtree, sections, published after/before, language), sort (relevance, published, modified, name),
    facets `class` and `section` (ezfind counts them; with the kernel engine the set counts the first
    `[SearchApiSettings] FacetScanLimit` hits and answers `facetsExact`), `highlight` and `snippet` as escaped HTML
    with `<mark>`. The first page of a text search is logged when `LogSearchStats=enabled`, as the search page does.
  - `search.suggest` (public): content titles, then logged phrases with hits that start like the text.
  - `search.top` (`search/stats`, internal): top phrases, or those without hits.
- The policy function `search/stats` (kernel/search/module.php).
- `rest.ini [SearchApiSettings] FacetScanLimit=200`.

## Capabilities

### New Capabilities
- `api/search`: search for front ends on the contract.

## Impact

Kernel: `kernel/classes/api/sets/`, the search module's function list, `settings/rest.ini`, EN and DE documentation,
tests. Off by default. Spelling, similar content, saved searches and semantic search follow in later changes.
