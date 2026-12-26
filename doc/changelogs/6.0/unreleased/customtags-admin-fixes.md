## 2026-12-26: Setup > Custom tags: the preview's style sheets, roles and layout

### Fixed

- Fixed: the live preview (`customtag/preview`) links only the style sheets the design of the chosen siteaccess has;
  loading another siteaccess in a request (`eZSiteAccess::load()`) also forgets the design directories of the one before.
- Fixed: a role is listed once on a tag's page, with all its policies; the copy of a policy that is being edited does
  not count.

### Updated

- Updated: on a tag's page the captions of the preview frames are above the frames, and the definition has one row per term.
