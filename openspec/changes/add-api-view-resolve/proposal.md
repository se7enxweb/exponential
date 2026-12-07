# Proposal

Feature set of the headless program, after `add-api-seo`. Meant for upstream (se7enxweb/exponential).

## Why

A front end that copies a design of the site (a React or Node copy of the `media` design) has to show, for every
address, what the PHP design would show: the location, the view mode and the template override that `content/view`
picks from `override.ini`. Today it can only re-implement the override matching by reading `override.ini` itself,
which drifts from the kernel (Priority order, url_alias as a subtree, list keys, rules without conditions) and from
the siteaccess's own design list.

## What Changes

- The set `view` (`expApiViewOperations`), its own set so it can be switched on apart from `seo`:
  - `view.resolve` (public): routes as `seo.resolve` (redirects keep the view parameters, as the web kernel does for a
    moved alias); for content the location, the view mode, the override of `node/view/<viewMode>.tpl`, the template
    file and its design, and the view parameters of the address. `nodeId` resolves a location without its address.
- `eZNodeviewfunctions::nodeViewKeys()`: the design keys of a node view, taken out of `generateNodeViewData()`,
  which uses it unchanged.
- `eZTemplateDesignResource::matchingOverride()` and `overrideConditionsMatch()`: the override matching, taken out of
  `handleResource()`, which uses it (the same rules as the compiled override cache).

## Capabilities

### New Capabilities
- `api/view`: the view of an address on the contract.

## Impact

Kernel: `kernel/classes/api/sets/`, `kernel/classes/eznodeviewfunctions.php`, `kernel/common/eztemplatedesignresource.php`,
`settings/rest.ini` (`ProviderList[]`), EN and DE documentation, tests. Off by default.
