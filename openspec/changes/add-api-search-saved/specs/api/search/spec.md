# api/search Specification (delta)

## ADDED Requirements

### Requirement: Saved searches are bookmarks
A saved search SHALL be the bookmark of content/search the administration keeps, and SHALL be answered only to its owner.

#### Scenario: Another user
- **WHEN** a user runs the saved search of another user
- **THEN** the answer is 404

#### Scenario: Saved twice
- **WHEN** a user saves the same search again under another name
- **THEN** there is one saved search with the new name
