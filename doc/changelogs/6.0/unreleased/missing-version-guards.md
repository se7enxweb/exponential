## 28 December 2026: Approvals and location removal without a version

### Fixed

- Fixed: An approval whose version was removed while it waited ends the publishing. Before, the workflow cronjob failed
  on it at every run. An approval that names no version never changes the published version.
- Fixed: `content/removenode` answers "not available" when the address names no version. Before, it marked the location
  of the published version for removal.
