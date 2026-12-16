## 2026-12-16: CI runs on GitHub-hosted runners, pull requests on a slimmer matrix

### Updated

- Updated: the DB-less PHPUnit shards, the Quality jobs and CodeQL run on GitHub-hosted runners unless the repository
  variable `EXP_CI_RUNNER` is `self`, which brings back the own runners on nas (labels `self-hosted`, `linux`,
  `exp-ci`; never for a pull request from a fork) with their doubled time limits. `EXP_CI_NAS` no longer chooses.
- Updated: a pull request runs the DB-less PHPUnit shards on PHP 8.1 and 8.6 only, and the database suites once per
  engine (MySQL and MongoDB on PHP 8.3, PostgreSQL 18 on PHP 8.6). Pushes to `main` and `integration/**`, tags, the
  nightly schedule and manual runs keep the full matrix.
- Updated: the Windows workflow follows the same rule: a pull request runs Windows Server 2025 on PHP 8.1 and 8.5 and
  one leg of the ODBC and upgrade jobs; a push to `main` now runs every leg (it ran one before, and a pull request
  every one).
