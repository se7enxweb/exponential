# api/i18n Specification

## Purpose

Lets front ends and translators read the languages of content through the API contract.

## Requirements

### Requirement: Outdated translations
`i18n.status` SHALL mark a translation `outdated` when the last published or archived version made in the main
language is newer than the last one made in that translation's language, or when the translation has none.

#### Scenario: Main language edited after the translation
- **WHEN** eng-GB was last edited at 2000 and ger-DE at 1000, eng-GB being the main language
- **THEN** ger-DE is outdated and eng-GB is not

### Requirement: Coverage for translators only
`i18n.coverage` SHALL be listed and answered only for users with `content/translations` on a request that is not
public, and only for a node the user may read.

#### Scenario: Anonymous
- **WHEN** an anonymous request asks for coverage
- **THEN** the answer is 401
