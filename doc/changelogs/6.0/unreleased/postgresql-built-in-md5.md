## 2026-12-31: PostgreSQL databases without pgcrypto

### Fixed

- Fixed: Publishing content works in a PostgreSQL database that does not have the extension `pgcrypto`, for example one
  that the Exponential Platform 4.6 has made. The driver uses PostgreSQL's built-in `md5()` with the same result.
  Before, making the address of the content failed with "function digest(unknown, unknown) does not exist", and nothing
  was published.
