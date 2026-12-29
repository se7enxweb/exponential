## 2026-12-29: The file with a user's rights knows how often the rights were cleared

### Fixed

- Fixed: The file with a user's groups, roles and policies is generated again after the rights were cleared, also when it
  was written in the same second. The file holds the count of clearings (`user-info-cache-sequence`) it was made with.
