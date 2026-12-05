# api/links Specification

## ADDED Requirements

### Requirement: Only the URL management's users
The operations of the set `links` SHALL be listed and callable only for requesters with the policy `url/*`, and SHALL
never be listed for a public request.

#### Scenario: An editor without url/*
- **WHEN** an editor without `url/*` asks for the operation list
- **THEN** no operation of the set `links` is in it

### Requirement: Uses named by read rights
`links.get` SHALL name a use of a link only when the requester may read its content, and SHALL count the other uses in
`hiddenUsages`.

#### Scenario: A link in content the requester may not read
- **WHEN** a link is used in content the requester may not read
- **THEN** that use is not in `usages` and `hiddenUsages` counts it

### Requirement: The URL management's own change
`links.setValid` SHALL change a link's validity exactly as the URL management's "Set valid" and "Set invalid" do.

#### Scenario: Marking a link invalid
- **WHEN** a requester with `url/*` marks a link invalid
- **THEN** `links.list` with `valid=false` lists it
