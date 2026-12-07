# api/search Specification

## Purpose

Lets front ends search through the API contract with highlights, filters, sort orders, facets and suggestions.

## Requirements

### Requirement: Hits only from readable, exposed classes
`search.query` and `search.suggest` SHALL answer only hits the search engine returns for the requester's rights and of
classes the contract shows the requester.

#### Scenario: Anonymous search
- **WHEN** an anonymous request searches without classes
- **THEN** no user or user group is among the hits

### Requirement: Safe highlights
`highlight` and `snippet` SHALL be HTML in which the text is escaped and only `<mark>` elements are added.

#### Scenario: Markup in a name
- **WHEN** a hit's name contains `<script>`
- **THEN** the highlight contains `&lt;script&gt;`

### Requirement: Honest facets
With an engine without facets, `search.query` SHALL count facets over at most `FacetScanLimit` hits and SHALL answer
`facetsExact: false` when the total exceeds it.

#### Scenario: Many hits on the kernel engine
- **WHEN** 500 hits match and FacetScanLimit is 200
- **THEN** the facets count 200 hits and facetsExact is false

### Requirement: Search statistics for search/stats only
`search.top` SHALL be listed and answered only for users with `search/stats`, never for a public request.

#### Scenario: Anonymous
- **WHEN** an anonymous request asks for the top phrases
- **THEN** the answer is 401
