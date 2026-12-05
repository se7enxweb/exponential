# api/editorial Specification

## Purpose

Versions, drafts, differences and approvals through the API contract.

## Requirements

### Requirement: Only approvers decide
`editorial.approval.approve` and `.reject` SHALL decide only a waiting approval, and only for one of its approvers.

#### Scenario: Deciding twice
- **WHEN** an approver approves an approval that is already approved
- **THEN** the answer is 409 decided

### Requirement: Secrets stay out of differences
`editorial.diff` SHALL never answer the value of a user or password field.

#### Scenario: A user object
- **WHEN** two versions of a user object are compared
- **THEN** the user field has from and to null and is not counted as changed

### Requirement: Drafts only
`editorial.drafts.discard` SHALL remove only a draft.

#### Scenario: The published version
- **WHEN** a client discards the published version
- **THEN** the answer is 409 not_a_draft
