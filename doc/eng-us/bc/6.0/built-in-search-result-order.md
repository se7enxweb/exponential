# Built-in search: the best matches first

Read this page if your site uses the built-in search engine (`eZSearchEngine`, a site without Solr). Its results now
start with the best matches. Before, they came in the order of a date alone, so that a page with exactly the words you
searched for could stand behind hundreds of others.

## In short

| | |
|---|---|
| What changed | A search that asks for no order gives: 1. the objects with all search words in their title, 2. those with the search text exactly as typed, 3. the rest. Within each, the newest change comes first. |
| Which searches | The search page (`content/search`), `content/advancedsearch`, the search suggestions, `fetch( 'content', 'search' )` without `sort_by`, `eZSearch::search()` without `SortArray`, and the search of the REST and GraphQL APIs (`sort` = `relevance`). |
| Who is affected | Sites whose templates or code count on the former order: the newest change first on the search page, the oldest publication first everywhere else. Which objects are found, and how many, does not change. |
| What stays | A search that names an order gets that order. Sites with `ezfind` keep the ranking of Solr. The index does not change; nothing has to be indexed again. |
| How to go back | `DefaultSortOrder=date` in `[SearchSettings]` of `site.ini` |

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SearchSettings]
DefaultSortOrder=date
*/ ?>
```

A visitor can choose another order under **Sort by** on the search page, also **Relevance** on a site with
`DefaultSortOrder=date`.

## What the title is

The title is what the class makes the object name of. With the name pattern `<short_title|title>`, the attributes
`short_title` and `title` count, whatever they are called. They have to be **Searchable** in the class, or their words
are not in the index.

Words that are too frequent to be searched for (`StopWordThresholdValue`, `StopWordThresholdPercent`) need not be in
the title. In the exact phrase their place counts.

## In templates and code

The order can be asked for by name, `score` or `relevance`:

```smarty
{def $found = fetch( 'content', 'search', hash( 'text', $words, 'sort_by', array( 'score', false() ), 'limit', 10 ) )}
```

```php
$found = eZSearch::search( 'content languages', array( 'SortArray' => array( 'score', false ), 'SearchLimit' => 10 ) );
```

The best matches always come first; the direction makes no difference. To keep the oldest publication first for one
list, name it: `array( 'published', true() )`.

## Databases

The order is the same on SQLite, MySQL and MariaDB, PostgreSQL, Oracle and MongoDB. On MongoDB, which searches the texts
themselves, the title is the object name.

Measured with 50,000 objects, the search for a word in half of them took 3.6 instead of 2.6 seconds on MySQL and 2.1
instead of 1.7 seconds on PostgreSQL, and about as long as before on SQLite and MongoDB; on your server the times differ.
