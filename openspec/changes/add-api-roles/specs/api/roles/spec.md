# api/roles Specification

## ADDED Requirements

### Requirement: Read only, for the role module
The set `roles` SHALL consist of queries only and SHALL be listed and callable only for requesters with the policy
`role/*`, never for a public request.

#### Scenario: An editor without role/*
- **WHEN** an editor without `role/*` asks for the operation list
- **THEN** no operation of the set `roles` is in it

### Requirement: Assignments as the role view shows them
`roles.assignments` SHALL answer the assignments `eZRole::assignmentRows()` answers for the same page and filter, in the
same order, with `contentId` and `name` null for an assignment whose user or group is gone.

#### Scenario: A removed user group
- **WHEN** a role is assigned to a user group that was removed
- **THEN** the assignment is listed first with `contentId: null`
