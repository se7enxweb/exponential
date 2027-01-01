## 2027-01-01: Edits made in a Platform on the same database show in Exponential

### Added

- Added: an Exponential that shares its database with a separate Exponential Platform can notice edits made there and
  make its stored pages again, about two seconds later. Switch it on with `site.ini [ContentSettings]
  SharedWithPlatform=enabled`; it is off by default, and then nothing changes. The Platform has to be of
  line 6, from the core version whose release notes name the setting for it; the guide says which setting that is.
- Added: the cronjob part `platformchanges`, also in the group `frequent`, clears static pages, Velocity's response cache
  and proxies after such an edit. It does nothing while the setting is off. The guide to the caches explains both
  (`doc/eng-us/guides/caches.md`).
