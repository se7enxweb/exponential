# api-keys/siteaccess-limit Specification

## Purpose

Lets a personal API key work only in the siteaccesses it was made for, and allows a public read key a front end may
ship.

## ADDED Requirements

### Requirement: A key works only in its siteaccesses
A key with a siteaccess list SHALL be accepted only by requests answered in one of those siteaccesses.

#### Scenario: Inside the list
- **WHEN** a key limited to `site` reads `/api/graphql` in the siteaccess `site`
- **THEN** the request runs as the key's owner, with the key's scopes

#### Scenario: Outside the list
- **WHEN** the same key is sent to the siteaccess `admin`
- **THEN** the request is refused with 401 and `invalid_key`, and the audit records the refusal

#### Scenario: A key without a list
- **WHEN** a key has no siteaccess list
- **THEN** it works in every siteaccess, as before

### Requirement: A public read key
A key marked public SHALL carry only `graphql:read`, be limited to at least one siteaccess, and count against a rate
limit of its own.

#### Scenario: Making a public key with a write scope
- **WHEN** a user makes a public key with `graphql:write`
- **THEN** the key is not made and the reason is given (`exp:graphql:keys --public`, `exp:graphql:enable --key-public`;
  public keys are made on the console)
