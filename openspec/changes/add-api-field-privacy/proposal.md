# Proposal

The privacy rule of the GraphQL API (main 67bfc2cc8f) on every operation of the API contract that answers content fields.

## Why

An anonymous reader could get a commenter's address from community, the content REST API answered e-mail fields to anonymous requests, a content export wrote user accounts.

## What Changes

- `expApiOperationCall::fieldShown()` / `$call->showsField()`: HiddenFieldList[], HiddenDatatypeList[], AnonymousHiddenDatatypeList[] (ezemail), AnonymousAllowedFieldList[].
- Applied in search snippets (#406), forms definition (#419), commerce products (#420), content export (#421), community entries (#429), the content REST API and its OpenAPI document (#433, with main merged), editorial diff (#434).
- `expApiFieldPrivacyTest` walks every set of ProviderList[].

## Capabilities

### Modified Capabilities
- `api/operations`
