## 2026-12-29: The content cache follows a change of a user's groups

### Fixed

- Fixed: When a user gets, loses or changes a group and a policy with the limitation `Group` exists, the content cache is
  cleared, because such a policy also compares the groups of the owner of a content. New: `eZUser::groupsChanged()`.
