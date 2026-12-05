# api/bookmarks Specification

## Purpose

Gives signed-in users their bookmarks of content through the API contract.

## Requirements

### Requirement: Own bookmarks only
A bookmark of another user SHALL answer 404 to every operation.

#### Scenario: Removing another user's bookmark
- **WHEN** a user removes a bookmark id of another user
- **THEN** the answer is 404 and the bookmark stays

### Requirement: Readable nodes
`bookmarks.add` SHALL bookmark only a node the user may read.

#### Scenario: Another user's ticket
- **WHEN** a customer bookmarks the node of another user's ticket
- **THEN** the answer is 404
