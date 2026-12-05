# api/collaboration Specification

## ADDED Requirements

### Requirement: Only the collaboration module's users
The operations of the set `collaboration` SHALL be listed and callable only for requesters with the policy
`collaboration/*`, and SHALL never be listed for a public request.

#### Scenario: An editor without collaboration/*
- **WHEN** a user without `collaboration/*` asks for the operation list
- **THEN** no operation of the set `collaboration` is in it

### Requirement: Only items the requester may open
An item SHALL be answered, marked read, filed or given a message only when `expCollaborationActions::canOpen()` lets
the requester open it, as the collaboration pages decide; another user's item SHALL answer 404 like an unknown one.

#### Scenario: A user who is not a participant
- **WHEN** a user with `collaboration/*` who takes no part in item 5 asks for it
- **THEN** the answer is 404 `not_found`

### Requirement: People by id and name only
Participants and message authors SHALL be answered by id, name and role only, never with an e-mail address or another
field of their account.

#### Scenario: Reading an item
- **WHEN** a participant reads an item with messages
- **THEN** every participant and author carries `id` and `name`, and no address

### Requirement: Messages as the approval page takes them
A message SHALL be refused on a decided approval (409 `closed`) and when empty (422 `empty`), through the same
function the approval page's Comment uses; `editorial.approval.comment` SHALL follow the same rule.

#### Scenario: A comment after the decision
- **WHEN** a participant adds a message to a denied approval
- **THEN** the answer is 409 `closed` and no message is stored

### Requirement: The pages are unchanged
The collaboration item page and the approval page's actions SHALL behave as before the shared functions.

#### Scenario: Opening an item on the page
- **WHEN** a participant opens an unread item on collaboration/item
- **THEN** the item is read afterwards, as before
