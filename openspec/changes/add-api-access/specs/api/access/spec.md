# api/access Specification

## Purpose

Tells clients what the requester may do, per node and per module function.

## Requirements

### Requirement: Limitations are not answered
`access.check` SHALL answer yes, limited or no for each pair and SHALL never name the sections, subtrees, classes or
other values of a limitation.

#### Scenario: A subtree limitation
- **WHEN** a user whose content/create is limited to a subtree asks for content/create
- **THEN** the answer is limited and does not contain the subtree's path

### Requirement: Unreadable nodes
`access.capabilities` SHALL answer a node the requester may not read with read false and every other capability
false or empty, exactly as for a node that does not exist.

#### Scenario: Another customer's ticket
- **WHEN** a customer asks about the node of another user's ticket
- **THEN** the node answers read false and nothing else
