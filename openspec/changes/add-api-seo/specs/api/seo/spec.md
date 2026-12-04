# api/seo Specification

## Purpose

Lets front ends route addresses as the site does and read search engine data through the API contract.

## Requirements

### Requirement: The order of a web request
`seo.resolve` SHALL answer a redirect of exp_url_redirect first, then a URL alias (a moved, redirecting or differently
cased alias as redirect 301 to the current address), then a wildcard, then a system address.

#### Scenario: Old address with a query
- **WHEN** exp_url_redirect sends /index.php?id=12 to node:101 with 301
- **THEN** resolving path /index.php with query id=12 answers kind redirect, status 301, location the node's address

### Requirement: Nothing hidden leaks
`seo.resolve` SHALL answer kind notFound with status 404 for content the requester may not read or whose class the
contract does not show.

#### Scenario: A user's address, anonymously
- **WHEN** an anonymous request resolves the address of a user object
- **THEN** the answer is notFound

### Requirement: Redirects for the URL translator only
`seo.redirects` SHALL be listed and answered only for users with `content/urltranslator`, never for a public request.

#### Scenario: Anonymous
- **WHEN** an anonymous request lists the redirects
- **THEN** the answer is 401
