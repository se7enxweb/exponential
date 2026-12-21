## 2026-12-20: an upgrade step behind a read/write split no longer fails on a table or column the replica shows a moment later

### Fixed

- Fixed: behind a read/write split (ProxySQL sending SELECTs to a replica, as on a second serving node) the check after
  a schema change read the catalogue from a replica that had not applied the CREATE TABLE yet, so
  `expKernelTableSchema::install()` reported "could not create" for a table the writer had created and the upgrade
  rolled back (6.0.15-oauth-public-clients). The table is now read again with a growing pause until it shows, for at
  most `expKernelTableSchema::$settleSeconds` (10 s), and the upgrade runner detects a step again the same way after it
  applied it. A schema handler that reports a failure without an exception now names the connection's last error.
  Test: `tests/tests/kernel/classes/datatable/expKernelTableSchemaSettleTest.php`.
