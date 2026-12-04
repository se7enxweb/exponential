# Plan

1. Tests first: the wiring of the three mutations to the writer (`expGraphQLMutationsTest`), then a database test on
   SQLite with the clean data (`expGraphQLWriterSectionsStatesSqliteTest`): allowed and refused for the administrator
   and the anonymous user, bad input.
2. `expGraphQLWriter::assignSection()`, `setObjectStates()`, `restore()` on the kernel's operations and checks.
3. The mutation fields, German messages, docs EN/DE, changelog; root gates `--fast`; push.
