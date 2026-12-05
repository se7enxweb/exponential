# api/community Specification

## Purpose

Gives front ends comments, reviews and poll results through the API contract.

## Requirements

### Requirement: The content policies decide
`community.comments.add` SHALL publish a comment only when the requester may create the comment class below the node,
and `community.comments.moderate` only for content/hide.

#### Scenario: A guest comment
- **WHEN** an anonymous client comments on a product and the anonymous role may create comments there
- **THEN** the comment is published with the anonymous user as its author

### Requirement: Hidden comments
A comment a moderator hid SHALL be left out for requesters who do not see hidden nodes.

#### Scenario: Hide and reveal
- **WHEN** a moderator hides a comment, then reveals it
- **THEN** an anonymous list leaves it out between the two and shows it afterwards
