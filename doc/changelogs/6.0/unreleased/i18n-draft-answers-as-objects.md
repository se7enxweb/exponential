## 2026-12-26: Translation drafts read answers with an object per string

### Fixed

- Fixed: `./console exp:i18n:draft` reads an answer that gives each translation as an object
  (`{"1": {"translation": "..."}}`). Such a batch counted as not translated and was drafted a second time.
