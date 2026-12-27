## 2026-12-26: The alignment of custom tags works, and the tag library speaks nine more languages

### Added

- Added: The names, descriptions and texts of the custom tag library in Chinese (simplified), Dutch, French, Italian,
  Japanese, Polish, Portuguese (Brazil), Russian and Spanish (`share/translations-customtags/`).

### Fixed

- Fixed: The alignment of `cta`, `cta_button`, `cta_banner`, `column`, `media_object`, `pull_quote`, `text_align`,
  `figure`, `lightbox_image`, `svg_image`, `theme_image` and `responsive_picture` is the attribute `alignment`. It was
  declared as `align`, which belongs to the `<custom>` element itself, so editors were not offered it and the default
  was not used. A test keeps library tags from declaring a reserved name.
