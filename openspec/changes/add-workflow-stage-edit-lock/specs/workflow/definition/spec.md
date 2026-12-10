## ADDED Requirements

### Requirement: Stage edit rule
A stage MAY carry `edit` with one of `anyone`, `author`, `assignees`, `nobody`. Any other value SHALL be reported by
validation at that stage. `assignees` SHALL be reported on a stage that has no assignees and no way to choose
reviewers, since nobody could then edit. Definitions without `edit` SHALL stay valid and mean `anyone`.

#### Scenario: Unknown value
- **WHEN** a stage has `edit: editors`
- **THEN** validation reports an error on that stage

#### Scenario: Assignees without assignees
- **WHEN** a stage has `edit: assignees`, no assignees, and no transition letting the author choose reviewers
- **THEN** validation reports a finding on that stage

#### Scenario: Old definitions
- **WHEN** a definition written before this setting existed is validated
- **THEN** it is as valid as before
