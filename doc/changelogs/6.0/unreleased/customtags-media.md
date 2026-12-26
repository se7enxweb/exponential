## 2026-12-26: the media family of the custom tag library

### Added

- Added: 250 media custom tags in the kernel library, each with one purpose: images and galleries from the media
  library (figure, gallery, carousel, lightbox, comparison, hotspots, zoom, panorama and more), video and audio players
  with captions, chapters, transcripts and audio description, documents and files, design, music, film and podcast
  tags, maps, and third-party embeds that load nothing from the provider until the reader chose to. Every tag has an
  e-mail form, a reference page in English and German, and editor data; see
  [the media family](../../eng-us/reference/custom-tags/media/index.md).
- Added: the consent kinds `embed`, `frame`, `map`, `route`, `street_view` and `weather` with the provider table
  `expCustomTagMediaProviders`; every frame host is listed in `[CustomTagSettings] ConsentFrameHosts[]`.
- Added: the template fetch functions `media_image`, `media_images`, `media_file` and `media_files` of the module
  `customtag` (`expCustomTagMediaFetch`), which return only what the reader may see.
- Added: the family style sheet `customtags/media.css` on the design tokens in light and dark mode, and vanilla
  JavaScript modules for lightbox, slider, comparison, zoom, playlists, time links and the other interactive tags,
  each stopping motion for prefers-reduced-motion.
