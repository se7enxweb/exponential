## 2026-12-16: The ODBC jobs install Microsoft's driver repository again, and PHPStan treats the AWS SDK as optional

### Updated

- Updated: Microsoft's apt source on the GitHub runners answered 403 and was no longer signed, so the ODBC job could
  not install its drivers and ran no test. Both Microsoft driver steps of the PHPUnit workflow install
  `packages-microsoft-prod.deb`, Microsoft's documented setup, and set the runner's older lists of
  packages.microsoft.com aside.
- Updated: The AWS SDK for PHP is only suggested (its current releases need PHP 8.1 or later), so a checkout without it
  reported missing `Aws\S3` classes in the S3 DFS backend and the cluster gateway. `phpstan.neon.dist` ignores the
  `Aws\` classes in those two files, as it does for the optional Cassandra driver.
