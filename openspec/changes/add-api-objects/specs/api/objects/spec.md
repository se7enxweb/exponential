# api/objects Specification

## Purpose

Reads relations, states, sections and the trash through the API contract.

## Requirements

### Requirement: Readable ends only
`objects.relations` SHALL answer a relation only when the requester may read the object at its other end, and SHALL
answer 404 for an object the requester may not read.

#### Scenario: An image relation
- **WHEN** an anonymous client asks for the relations of a product whose image attribute relates to three images
- **THEN** the three images are answered with kinds attribute and attribute image

### Requirement: The trash for content/restore
`objects.trash` SHALL be answered only to holders of content/restore, with where each item was.

#### Scenario: A customer
- **WHEN** a customer without content/restore asks for the trash
- **THEN** the answer is 403
