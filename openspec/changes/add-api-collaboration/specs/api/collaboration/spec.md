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

### Requirement: A new message is an event for its participants only
Adding a message to a collaboration item SHALL note the event `collaboration.message.added` (item id, item type,
message id; never the text) once for each participant but the author, a user group participant standing for its
enabled members, at most 200 users; the event SHALL never be delivered to a webhook.

#### Scenario: An approval with an approver group
- **WHEN** the author comments on an approval whose participants are the author, an approver and an approver group
- **THEN** the approver and each enabled member of the group hear `collaboration.message.added`, the author does not,
  and no webhook delivery is made for it

#### Scenario: A member of a participant group opens the item
- **WHEN** a user who takes part directly opens an item that also has a user group among its participants
- **THEN** the participant check answers true without an error
