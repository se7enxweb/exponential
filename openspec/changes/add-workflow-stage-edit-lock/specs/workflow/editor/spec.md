## ADDED Requirements

### Requirement: Edit rule in the stage panel
The stage panel SHALL offer the four edit choices as a group of options, with a short explanation of each, and SHALL
write the chosen value into the stage. Choosing "anyone" SHALL remove the key from the saved definition. The
choices and texts SHALL be shown in the reader's language.

#### Scenario: Choose nobody
- **WHEN** the author selects "Nobody" for a stage and saves
- **THEN** the saved definition carries `edit: nobody` on that stage and the box shows a lock mark

#### Scenario: Back to default
- **WHEN** the author selects "Anyone" again
- **THEN** the saved stage has no `edit` key
