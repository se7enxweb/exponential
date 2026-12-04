# api/ezjscore-bridge Specification

## Purpose

Puts the ezjscore server functions a site opts in to on the API contract as typed operations, and never the others.

## Requirements

### Requirement: Every function is classified
The inventory SHALL list every function of every `[ezjscServer_*]` block in effect for a siteaccess with exactly one
category (headless-useful, ui-only, unsafe, dead) and the reason for it.

#### Scenario: Debug internals
- **WHEN** a function belongs to the section `expdebug`
- **THEN** it is unsafe with the reason "debug internals"

#### Scenario: A declared service without its method
- **WHEN** an expservices class declares a service whose method does not exist
- **THEN** it is dead

### Requirement: Only opted-in useful functions are exposed
A function SHALL be an operation only when the allowlist names it, the inventory classifies it headless-useful and its
input is known; there SHALL be no operation that calls a function by name.

#### Scenario: An unsafe function in the allowlist
- **WHEN** the allowlist names `expini::get`
- **THEN** no operation is made for it and the log names the reason

#### Scenario: No allowlist
- **WHEN** the allowlist is empty
- **THEN** the set `services` has no operation

### Requirement: Calls keep every check
A call SHALL pass the operation's policy, ezjscore's `Functions[]` check, the API key's scope and the function's own
checks; a write SHALL need POST and either a form token or a request signed in by a header.

#### Scenario: Anonymous write
- **WHEN** an anonymous request calls a write whose policy is `content/edit`
- **THEN** it is refused with 401

#### Scenario: Write with an API key
- **WHEN** an editor's API key with the scope `edit` posts a write
- **THEN** the function runs without a form token and the write is audited
