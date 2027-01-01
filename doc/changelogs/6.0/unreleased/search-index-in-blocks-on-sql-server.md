## 2026-12-31: The search index is written in blocks on SQL Server

### Updated

- Updated: On SQL Server the built-in search engine writes the words of an object with one INSERT for up to 160 rows, and looks up and counts up to 500 words at a time, as on the other databases. It sent one statement for every word before.
