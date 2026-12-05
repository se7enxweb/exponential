# Proposal

Feature set S10 of the headless program (after `add-api-media`). Meant for upstream (se7enxweb/exponential).

## Why

A front end needs the fallback order of a siteaccess for its language switcher and `hreflang`, and translators need to
see which translations are outdated or missing. GraphQL answers the languages of one item, not whether a translation
lags behind its main language, and nothing reports coverage of a subtree.

## What Changes

- The set `i18n` (`expApiI18nOperations`):
  - `i18n.languages` (public): SiteLanguageList[] in order, ShowUntranslatedObjects, every content language.
  - `i18n.status` (public, readable content of a shown class): main language, translations with their last edit and
    `outdated` (the main language edited later), missing languages of the siteaccess.
  - `i18n.coverage` (`content/translations`, internal): published items of a subtree, translated per language.
- Machine translation requests (`i18n.translate.request`) ship with the Intelligence set.

## Capabilities

### New Capabilities
- `api/i18n`: the languages of content on the contract.

## Impact

Kernel: `kernel/classes/api/sets/`, `settings/rest.ini` (`ProviderList[]`), EN and DE documentation, tests. Off by
default.
