# graphql/cache-tags Specification

## Purpose

Lets a client, a front end or a proxy cache the answers of the GraphQL API and drop exactly those a content change
concerns, with the purge tags the kernel's HTTP cache uses for its pages.

## Requirements

### Requirement: The answer of a query names its purge tags
The answer of a query SHALL carry the header `X-Exponential-Cache-Tags` with the purge tags of the content it shows,
in the names of the kernel's HTTP cache, `ez-all` first, separated by spaces, while the setting `CacheTags` is enabled.

#### Scenario: A node with its children
- **WHEN** a query reads a node and two of its children
- **THEN** the header names `ez-all`, each content (`c<object>`, `s<section>`, `ct<class>` where known), each location
  (`l<node>`), its parent (`pl<parent>`) and the nodes of its path (`p<node>`), and the list (`pl<node>`), and no
  content the answer does not show

#### Scenario: A search
- **WHEN** a query searches
- **THEN** the header names `dq`, which every content change purges

#### Scenario: Too many tags
- **WHEN** an answer would name more than 500 tags
- **THEN** it names `ez-all` only

#### Scenario: A mutation
- **WHEN** the request runs a mutation
- **THEN** the answer names no tags

#### Scenario: Switched off
- **WHEN** `CacheTags` is disabled
- **THEN** no answer names tags

### Requirement: A purging proxy gets the same tags
When `httpcache.ini [HttpCacheSettings] TagHeader` names a header, the answer SHALL carry the same tags in that
header too.

#### Scenario: Varnish with xkey
- **WHEN** `TagHeader=xkey`
- **THEN** the answer has `xkey` with the value of `X-Exponential-Cache-Tags`

### Requirement: A cached answer keeps its tags
An answer kept by the response cache SHALL be sent with the tags it had when it was made, also when it is answered
before the kernel starts.

#### Scenario: Early answer
- **WHEN** an anonymous GET of a persisted query is answered from the response cache
- **THEN** it carries the same tag headers as the answer the kernel made
