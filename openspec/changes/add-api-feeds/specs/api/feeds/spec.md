# api/feeds Specification

## Purpose

Gives the RSS exports as JSON Feed 1.1 through the API contract.

## Requirements

### Requirement: The same items
`feeds.items` SHALL answer the items the feed's public address carries, with the same titles, links and dates.

#### Scenario: A feed of ten items
- **WHEN** a client reads a feed whose RSS 2.0 address has ten items
- **THEN** the JSON Feed has the same ten items in the same order

### Requirement: No items in a list of feeds
`feeds.items` SHALL answer 409 no_items for an OPML export.

#### Scenario: An OPML export
- **WHEN** a client asks for the items of an OPML export
- **THEN** the answer is 409
