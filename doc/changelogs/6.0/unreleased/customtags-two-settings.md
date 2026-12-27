## 2026-12-27: Six custom tags offer the settings their templates already read

### Fixed

- Fixed: `slideshow_deck` and `image_mosaic` showed only the first image of their folder: their templates read `limit`,
  which the tags did not declare. Both have the setting "Number of items" now (default 100 and 24), also for tags that
  are already stored.
- Fixed: `video_transcript` has the setting "Captions", and `comment_list`, `event_list` and `member_list` have
  "Content classes" for sites with their own classes. Their templates read them, but no editor could set them.
- Added: A test that a tag's templates read only attributes the tag declares.
