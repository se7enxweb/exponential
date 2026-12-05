# api/operations Specification (delta)

## ADDED Requirements

### Requirement: One privacy rule for content fields
Every operation that answers content field values SHALL apply graphql.ini HiddenFieldList[], HiddenDatatypeList[] and, for anonymous requests and public read keys, AnonymousHiddenDatatypeList[] unless AnonymousAllowedFieldList[] names the field.

#### Scenario: A comment read anonymously
- **WHEN** an anonymous client reads a comment with an e-mail field
- **THEN** the answer has no address

#### Scenario: A set without the rule
- **WHEN** a set of ProviderList[] reads content fields without the helper
- **THEN** expApiFieldPrivacyTest fails
