# api/webhooks Specification

## Purpose

Lets operators manage the webhooks of an installation through the API contract.

## Requirements

### Requirement: No secret in an answer
`webhooks.list` and `webhooks.get` SHALL answer an end point's address without its user part, query and fragment, and
SHALL never answer the signing secret, its name, the query or the query user.

#### Scenario: A receiver token in the address
- **WHEN** an end point's URL is https://hooks.example.com/in?token=abc
- **THEN** the answer's url is https://hooks.example.com/in

### Requirement: Administrators only
Every operation of the set SHALL be listed and answered only for users with `graphql/administrate`, never for a public
request; `webhooks.test` SHALL need the key scope `edit` or `graphql:write`.

#### Scenario: A read-only key tests an end point
- **WHEN** an administrator's key with graphql:read only calls webhooks.test
- **THEN** the answer is 403 insufficient_scope
