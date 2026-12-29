## 2026-12-29: Cache keys name the user when the policies for reading depend on the user

### Fixed

- Fixed: `eZUser::limitValueList()` (`limited_assignment_value_list` in templates) also names the user, and the
  locations of the user's groups, when the policies for `content/read` or `content/view_embed` are limited to `Owner` or `Group`. The caches that
  use it in their keys, such as the view cache, the tree menu and cache-blocks, then have entries for this user alone.
  All other users keep their keys. The assignments themselves are in `eZUser::limitList()`, as before.
- The view cache tweaks `ignore_userroles` and `ignore_userlimitedlist` do not leave this part out.
- Fixed: For a user with several roles, of which at least one is assigned with a limitation, the same list also says
  which role has which limitation. The cache entries of these users are built once more after the update.
