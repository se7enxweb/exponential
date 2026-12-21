## 2026-12-17: The Db2 and Informix job installs IBM's CLI driver itself before setup-php

### Updated

- Updated: From 17 December 2026 the Db2 and Informix job stopped at "PHP has no pdo_ibm" on both legs (PHP 8.3 and
  8.5): setup-php downloads IBM's Data Server Driver for ODBC and CLI from public.dhe.ibm.com in one try, and that host
  refused connections. The job now installs the driver in `/opt/ibm/clidriver` before setup-php, from IBM's download
  host with retries, else from IBM's own copy of the same archive on GitHub (ibmdb/db2drivers, v12.1), and does the
  ldconfig and libxml2 steps setup-php skips for a driver that is already there. No driver still fails the job.
