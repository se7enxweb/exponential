# graphql/mutations-sections-states-trash Specification

## Purpose

Mutations for the section, the object states and the trash, under the same policies and workflows as the
administration.

## ADDED Requirements

### Requirement: A section is assigned under the section policy
`assignSection` SHALL assign the section to the location (and, with scope SUBTREE, to everything below it) through the
kernel's operation, and SHALL be refused with FORBIDDEN where the user's `section/assign` policy does not allow the
section or the content.

#### Scenario: Allowed
- **WHEN** an editor with `section/assign` for the section assigns it to a node
- **THEN** the content of the node (and of its subtree) is in the section, and the answer is DONE with the content

#### Scenario: Not allowed
- **WHEN** the editor's policy limits `section/assign` to other sections
- **THEN** the answer is FORBIDDEN and nothing changes

### Requirement: Object states are set under the state policy
`setObjectStates` SHALL set each named state through the kernel's operation, and SHALL be refused as a whole with
FORBIDDEN when one of them is not allowed by `state/assign`.

#### Scenario: A state of a group
- **WHEN** a user with `state/assign` sets the group `review` to the state `approved`
- **THEN** the object has that state, and an unknown group or state is BAD_USER_INPUT

### Requirement: Content is restored from the trash
`restoreContent` SHALL restore an object of the trash to its original location, or below `parentId` when that is
given or the original parent is gone, under `content/restore` and `content/create` below the parent.

#### Scenario: Back where it was
- **WHEN** a user who may restore restores an object whose parent still exists
- **THEN** the object is published at its original location again and the answer is PUBLISHED

#### Scenario: Not in the trash
- **WHEN** the object is not in the trash
- **THEN** the answer is NOT_FOUND
