# Proposal

Feature set 28 of the headless program (content tree and menus), after `add-api-access`. Meant for upstream
(se7enxweb/exponential).

## Why

Every front end draws a menu and a breadcrumb; today each writes its own tree queries and repeats the menu classes of
menu.ini and the siteaccess's root.

## What Changes

- The set `navigation` (`expApiNavigationOperations`): `navigation.menu` (classes of menu.ini or given, 1 to 4 levels,
  the parent's sort order, hasChildren) and `navigation.breadcrumb` (from the siteaccess's root). Public, as the
  requester may read.

## Capabilities

### New Capabilities
- `api/navigation`: menus and breadcrumbs.

## Impact

Kernel: `kernel/classes/api/sets/`, `settings/rest.ini`, EN and DE documentation, tests. Off by default.
