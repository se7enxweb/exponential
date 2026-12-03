# Proposal

Part of the kernel work for the TypeScript SDK of Exponential (decision 14 of the SDK plan: a public read-only key
limited per siteaccess for anonymous reads, plus visitor sign-in). Meant for upstream (se7enxweb/exponential).

## Why

A personal API key reads in every siteaccess whose API is enabled, with its owner's policies. A front end that wants
its own rate limit and its own audit trail for public reads (instead of sharing `RateLimitAnonymous` with every
visitor's address) has no key it may ship: any key in a page is public, and today such a key would also work in
the editing siteaccess.

## What Changes

- A key can be limited to siteaccesses (a list chosen when it is made, empty: all, as today).
- A key used in a siteaccess outside its list is refused (401, `invalid_key`) before anything runs.
- A key can be marked public: only `graphql:read`, at least one siteaccess, its owner must be a user whose roles only
  read (the check is shown when it is made); it has a rate limit of its own (`RateLimitPublicKey`).
- The API access page, `oauthadmin/keys` and the audit show the siteaccesses of a key.

## Capabilities

### New Capabilities
- `api-keys/siteaccess-limit`: personal API keys limited to siteaccesses, and public read keys.

## Impact

- Kernel: the API key model and its table (a column `siteaccess_list`, an upgrade script for every database engine),
  the REST key resolution, the API access pages (admin and admin4), `rest.ini [ApiKeySettings]`, the API keys guide
  EN/DE, tests.

## Out of scope

- Visitor sign-in for front ends (OAuth2 authorization code with PKCE for public clients): a change of its own.
