## 2026-12-16: The class edit warns about removed contract fields in the administration too

### Fixed

- Fixed: The class edit warning "Removing fields changes the API contract" showed only when the class was edited in a siteaccess that serves the APIs. The administration is usually left out of SiteAccessList[], so the warning never appeared there. The class now counts as part of the contract when GraphQL or the content API is on in any siteaccess.
