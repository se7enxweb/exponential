## 2026-12-15: Exponential 6.0.15 supports PHP 8.6 in every installation, and every requirements and install page says so

### Updated

- Updated: The support statement of the kernel (`expPhpSupport`, `settings/setup.ini` and the notice of Exponential
  Velocity) reads PHP 8.0 to 8.6 supported and PHP 7.4 usable without support.
- Updated: The English and German requirements, install, update, hosting, adopter, business and government pages say
  the same. The page [PHP 8.6 support](../../../eng-us/bc/6.0/php-8.6-support.md) states the support without
  reservation.
- Updated: `settings/syscard.ini` knows the end of the security support of PHP 8.6, and the PHP 8.6 CI jobs are
  required checks.
- Left unchanged on purpose: history pages and earlier changelogs, the PHP 8.1 to 8.5 deprecations guide, the SQL
  Server test matrices, the container images (built for PHP 8.0 to 8.5) and the PHP range of the request shield
  extension.
