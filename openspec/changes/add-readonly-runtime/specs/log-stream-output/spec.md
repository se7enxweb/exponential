# Spec Delta

## Purpose

An Exponential installation can send its log entries to standard error, so that container and function platforms
collect them, instead of or in addition to log files.

## ADDED Requirements

### Requirement: Log entries on standard error
When stream output is selected, every entry the installation logs (errors, warnings, notices and debug entries that
are enabled, and the named logs such as storage or cluster logs) SHALL be written to standard error as exactly one
line.

#### Scenario: Error in a request
- **WHEN** a request logs an error with a message that contains line breaks
- **THEN** standard error receives one line with the time, the level, the log name and the message, with the line breaks escaped

### Requirement: Format
Stream output SHALL be available as plain text and as one JSON object per line with the fields time, level, log,
message, siteaccess and request id.

#### Scenario: JSON format
- **WHEN** the format is JSON and a warning is logged
- **THEN** the line parses as JSON and contains the level `warning` and the current siteaccess

### Requirement: Output selection
The installation SHALL support writing logs to files only (today's behaviour and the default), to standard error
only, or to both.

#### Scenario: Stream only
- **WHEN** the output is set to standard error only
- **THEN** no log file is created or written

### Requirement: No configured secrets in log output
Log output SHALL replace the values of configured secrets (database, cluster, cache store and object storage
passwords and keys) with a placeholder wherever they appear in a message, in files and on standard error.

#### Scenario: Database error with the connection string
- **WHEN** a database connection fails and the message contains the configured database password
- **THEN** the logged line shows a placeholder instead of the password

### Requirement: Request id
Every line of one request SHALL carry the same request id: the value of an incoming request id header when present
(`X-Request-Id`, or the platform's trace header), otherwise an id generated for the request.

#### Scenario: Request behind a load balancer
- **WHEN** a request arrives with an `X-Request-Id` header and logs two warnings
- **THEN** both lines carry that header's value as request id
