# api/bulk Specification (delta)

## ADDED Requirements

### Requirement: Job progress as events
While the set `bulk` is switched on and somebody listens, the content job worker SHALL write `job.started`,
`job.progress` (at most every 5 percent, never 100), `job.finished` (done or cancelled) and `job.failed` into the event
journal at once, with the job id, type, state and counts only.

#### Scenario: A job of five nodes
- **WHEN** a hide job of five nodes runs to its end
- **THEN** the feed of the set `events` has `job.started` and `job.finished` with state `done` and percent 100

#### Scenario: Nobody listens
- **WHEN** the set `bulk` is off
- **THEN** no job event is noted and nothing is logged
