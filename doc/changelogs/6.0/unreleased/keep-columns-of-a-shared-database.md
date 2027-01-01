## 2026-12-31: A database shared with Exponential Platform keeps what the platform stores

### Fixed

- Fixed: Saving a content type keeps the values in columns Exponential does not know, in `ezcontentclass` and `ezcontentclass_attribute`. They were set back to their defaults with every save. A copy of a content type takes them along.
- Fixed: A new version keeps its keywords where the platform has linked them to single versions (`ezkeyword_attribute_link.version`). A change of the keywords stays in its version, so do the first keywords of a field, and a discarded draft leaves no links behind.
- Fixed: A new password sets `ezuser.password_updated_at`, where that column exists.
