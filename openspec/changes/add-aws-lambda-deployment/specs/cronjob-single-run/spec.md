# Spec Delta

## Purpose

Cronjob parts can be started by an external scheduler, one part per invocation, safely on several instances and
within a platform time limit.

## ADDED Requirements

### Requirement: One part per invocation
The cronjob runner SHALL run exactly the named cronjob part when called with a part name, and SHALL exit after it.

#### Scenario: Scheduler starts the indexing part
- **WHEN** the runner is called with the part `indexcontent`
- **THEN** only the scripts of that part run, and the process exits

### Requirement: Shared lock across instances
A part SHALL not run twice at the same time across all instances of the installation; a second start while the
first runs SHALL exit without running the part and with the status "already running".

#### Scenario: Two invocations overlap
- **WHEN** a part is started on instance A and, while it runs, again on instance B
- **THEN** B exits with the status "already running" and A is not affected

#### Scenario: Holder died
- **WHEN** the instance holding a part's lock stops without releasing it
- **THEN** the lock expires after the configured lifetime and the next start runs the part

### Requirement: Time budget
When started with a time budget, a part SHALL stop before the budget is used up at a point where no work is lost,
and SHALL report that work remains; the next start SHALL continue where it stopped.

#### Scenario: Indexing queue larger than one run
- **WHEN** the indexing part runs with a budget of 600 seconds and the queue needs 1500 seconds
- **THEN** it stops before 600 seconds with the status "work remains", and three starts later the queue is empty

### Requirement: Exit codes
The runner SHALL exit with distinct codes for: done, work remains, already running, failed.

#### Scenario: Script error
- **WHEN** a script of the part throws an error
- **THEN** the runner logs the script and the error, releases the lock, and exits with the code for failed

### Requirement: Classic crontab unchanged
Without a part name or a time budget, the runner SHALL behave as today.

#### Scenario: Existing crontab line
- **WHEN** a crontab calls the runner as before
- **THEN** all configured parts run in the configured order, with today's output
