## 2026-12-28: The layout tests run with explayouts 1.6

### Fixed

- Fixed: `expGraphQLLayoutsEditorSqliteTest` has the kernel's tables in its database. A publish of explayouts 1.6
  reads `ezsite_data`; without the table the test ended PHP and every test after it.
- Fixed: `AdminLayoutEditorWithoutJQueryTest` knows the editor's script `explayouts-history.js`.
