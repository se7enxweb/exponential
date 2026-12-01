# Spec Delta

## Purpose

What the kernel does with a trigger workflow process that holds an operation (for a publish: a pending content
version) when the process is resumed, cancelled, or loses its workflow or the event it waits in.

## ADDED Requirements

### Requirement: One outcome for a waiting process that ends without its operation

When a waiting workflow process is ended without resuming its operation, the system SHALL, in one transaction, set
its still pending version back to draft, close its approval request, and remove its operation mementos and the
process. Nothing is published. The same outcome SHALL apply to a cancel in the workflow process list and to every
end the system decides because the workflow or event is gone.

#### Scenario: Cancel in the process list
- **WHEN** an administrator cancels a waiting publish process in the workflow process list
- **THEN** its version is a draft again, its approval request is closed, its mementos and the process are removed,
  and the page reports this as before

#### Scenario: Version no longer pending
- **WHEN** a waiting process is ended this way and its version was already published, archived or a draft
- **THEN** the version keeps its status and the mementos and the process are still removed

### Requirement: A process whose current event is gone is cancelled, not resumed

When a waiting process is run and the event it waits in no longer exists, the system SHALL NOT run a later event
and SHALL NOT resume the held operation. The workflow cronjob SHALL end the process with the outcome of "One outcome
for a waiting process that ends without its operation" and write one error-log line naming process, workflow, object,
version and reason. Any other caller SHALL receive the status "cancelled".

#### Scenario: Approval event row deleted, cron run
- **WHEN** a publish waits in an approval event, the event's row is deleted without the workflow admin, and the
  workflow cronjob runs
- **THEN** the version is not published, it is a draft again, the object keeps its previous published version, the
  process and its mementos are gone, and the error log names the object and version

#### Scenario: First of two events deleted
- **WHEN** a publish waits in the first of two events, the first event's row is deleted, and the cronjob runs
- **THEN** the second event is not executed and the publish is not resumed

#### Scenario: Process not yet in an event
- **WHEN** a process has not entered any event yet (it starts with the first event)
- **THEN** it runs as before; it is not treated as orphaned

### Requirement: A process whose workflow is gone is cancelled without stopping the cron run

When the workflow of a waiting process no longer exists, the workflow cronjob SHALL end the process with the outcome
of "One outcome for a waiting process that ends without its operation", write the log line, and go on with the next
process. It SHALL NOT stop with an error.

#### Scenario: Deleted workflow, next process still runs
- **WHEN** one waiting process belongs to a deleted workflow and another, later one belongs to an existing workflow
  whose event accepts, and the cronjob runs
- **THEN** the first is cancelled with its version back to draft, and the second is resumed and its version published

### Requirement: Removing events or a workflow in the admin cancels the processes waiting in them

When a workflow is stored in the workflow admin after events were removed from it, every process of that workflow
that waits in a removed event SHALL end with the outcome of "One outcome for a waiting process that ends without its
operation", each with the log line. Processes waiting in events that remain SHALL be untouched. When a workflow is
deleted, every process of it SHALL end the same way.

#### Scenario: Gate removed and stored
- **WHEN** a publish waits in an event, an administrator removes that event in the workflow admin and stores the
  workflow
- **THEN** the version is a draft again (not pending), the approval request is closed, no operation memento of the
  process remains, and the error log names the object and version

#### Scenario: Other events stored unchanged
- **WHEN** a workflow is stored after removing an event and a second publish waits in an event that remains
- **THEN** the second process, its mementos and its pending version are untouched and the cronjob resumes it later

#### Scenario: Workflow deleted
- **WHEN** an administrator deletes a workflow while a publish waits in it
- **THEN** the version is a draft again and the process and its mementos are gone

### Requirement: Removing a process tolerates a cleanup event that is gone

When a process is removed and an event recorded for cleanup no longer exists, the system SHALL skip that event's
cleanup, write a warning, and still remove the process.

#### Scenario: Payment event removed
- **WHEN** a process whose cleanup list names an event that has been deleted is cancelled
- **THEN** the process is removed and no fatal error occurs

### Requirement: A multi-event workflow advances on every database backend

A workflow with two or more events SHALL execute them in placement order on every supported database backend: after
an event accepts, the process SHALL run the event with the next placement.

#### Scenario: Two accepting events
- **WHEN** a process runs a workflow whose two events both accept
- **THEN** both events are executed, in placement order, and the process ends as done
