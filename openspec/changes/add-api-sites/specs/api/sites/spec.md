# api/sites Specification

## Purpose

Lets front ends read the siteaccesses of an installation through the API contract.

## Requirements

### Requirement: Visible siteaccesses
A request without `setup/system_info`, or a public request, SHALL see only the siteaccess it reached and those of
`PublicSiteAccessList[]`; any other siteaccess SHALL answer 404.

#### Scenario: The administration, anonymously
- **WHEN** an anonymous request asks for the siteaccess admin, not in PublicSiteAccessList[]
- **THEN** the answer is 404

### Requirement: No secret setting
`sites.config` SHALL never answer a setting whose file, group or name is one of a database, mail, password, secret,
key, token, salt, server, user or port, whatever `ExposedSettingList[]` names.

#### Scenario: A listed database password
- **WHEN** ExposedSettingList[] names site.ini/DatabaseSettings/Password
- **THEN** the setting is not in the answer
