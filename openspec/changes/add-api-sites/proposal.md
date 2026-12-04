# Proposal

Feature set S14 of the headless program (after `add-api-account`). Meant for upstream (se7enxweb/exponential).

## Why

A front end for several sites or languages needs the siteaccesses, their languages, root nodes and addresses. GraphQL
answers the current siteaccess only; the rest lives in INI files a front end cannot read.

## What Changes

- The set `sites` (`expApiSiteOperations`): `sites.list`, `sites.site`, `sites.config`.
- Visibility: the siteaccess of the request and `[SitesApiSettings] PublicSiteAccessList[]` (none by default); every
  siteaccess for `setup/system_info` on a request that is not public.
- `sites.config` answers only `ExposedSettingList[]` entries, never a name of a database, mail, password, secret, key,
  token, salt, server, user or port.

## Capabilities

### New Capabilities
- `api/sites`: the siteaccesses of an installation on the contract.

## Impact

Kernel: `kernel/classes/api/sets/`, `settings/rest.ini` (`ProviderList[]`, `[SitesApiSettings]`), EN and DE
documentation, tests. Off by default.
