# api/health Specification

## Purpose

Lets monitors and dashboards read the state of an installation through the API contract.

## Requirements

### Requirement: Readiness without details for the public
`health.ready` SHALL answer 200 with status ok when the database answers and var, cache and storage are writable, and
503 with the problem code `unavailable` otherwise; the names of the checks SHALL be given only to users with
`setup/system_info` on a request that is not public.

#### Scenario: Database down, anonymous monitor
- **WHEN** the database cannot be reached and an anonymous request asks for readiness
- **THEN** the answer is 503 `unavailable` without the checks

### Requirement: Status for system information only
`health.status` SHALL be listed and answered only for users with `setup/system_info`, never for a public request, and
SHALL never contain a path, a setting value or a secret.

#### Scenario: Public read key
- **WHEN** a public read key asks for the status
- **THEN** the operation is not in its contract and the call is refused
