# api/workflows Specification

## ADDED Requirements

### Requirement: The process list's own code
The set `workflows` SHALL build its process answers and its cancel only through the process list of the administration
(`Exponential\View\Kernel\Workflow\Processlist`), so a status filter, a status word, the overview and a cancel are the
same through the API and on the page.

#### Scenario: Cancelling a deferred publish
- **WHEN** `workflows.processes.cancel` is called for a process waiting to publish version 3 of an object
- **THEN** version 3 is a draft again, nothing is published, and the process is gone

### Requirement: Nothing private in a process
A process answer SHALL NOT contain the memento key or the settings of an event, and SHALL answer `contentName: null`
when the requester may not read the content.

#### Scenario: Content the requester may not read
- **WHEN** a process runs for content the requester may not read
- **THEN** its `contentName` is null and its `contentId` is given

### Requirement: Administrators only
Every operation SHALL be listed and callable only with `workflow/*` (`workflows.triggers`: `trigger/*`), never for a
public request; the cancel SHALL need an API key with the scope `edit`.

#### Scenario: An editor
- **WHEN** an editor without `workflow/*` asks for the operation list
- **THEN** no operation of the set `workflows` is in it
