## 2026-12-26: The texts of custom tag templates have their place in the tag catalogue

### Added

- Added: A text a library custom tag's template writes itself (context `design/standard/content/datatype/customtag`) is
  translated from `share/translations-customtags/<locale>/translation.ts` (an extension: `translations-customtags/`),
  then from the regular catalogues, then shown in English. Every output uses the same lookup, a locale without a tag
  catalogue follows the translation fallbacks, and the administration's catalogues stay free of tag texts.
- Added: `./console exp:customtag:strings` also collects these template texts with their context, so
  `exp:i18n:draft` drafts and checks them with the labels.

### Updated

- Updated: `TranslationFilesValidTest` checks the texts of tag templates against the tag catalogue (English and German)
  and fails when one is in the administration's files; every other template text is checked as before.
