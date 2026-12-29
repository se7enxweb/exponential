## 2026-12-28: A test run opens no database it was not given

### Added

- Added: The kernel refuses a database connection in a process of a test run unless the run named the server and the
  database has a test name (`expTestRunDatabase`). Tests start commands of `bin/php`, and those read the settings of the
  installation: on a machine with a live site they worked on its database. `tests/bootstrap.php` sets `EXP_TEST_RUN`,
  which every process a test starts inherits. `eZDB::instance()`, the drivers and their read replicas, the cluster
  backends and gateways, the REST configuration and the connections made with PDO ask before they connect. Database
  files of the installation are refused as well, except in `var/tmp` and, with a test name, in `var/datatable`. The
  variable is read from the environment of the process and never from a request; on a site, where it is not set,
  nothing changes.
- Added: The test guide says how a run names its database server.

### Updated

- Updated: `EXP_TEST_DB_USER`, `EXP_TEST_DB_PORT` or `EXP_TEST_SITEACCESS` alone no longer opens the database server of
  the installation's settings in a test run. Name the server too: `EXP_TEST_DB_HOST` or `EXP_TEST_DB_SOCKET`.
- Updated: `expMongoDBStoredDataLiveTest` runs the index script on the server it was given, not on 127.0.0.1.
