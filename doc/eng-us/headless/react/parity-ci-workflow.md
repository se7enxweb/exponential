# Parity in CI: seven database engines

> Exponential React · developer and operations guide · [All pages](README.md)

The extension's workflow `.github/workflows/parity.yml` proves parity on a whole fresh site, on every database engine
Exponential supports. It installs the site package `sevenx_multisite_react` from the kernel's main branch, puts this
commit of the extension in place, starts the SSR service with its answer cache in Valkey and the kernel's webhook,
and compares a page set with `exp:react:parity`.

## When it runs

| Trigger | Scope |
|---|---|
| push to `main`, pull request | changes in `ssr/`, `design/`, `classes/`, `bin/`, `settings/`, `tests/ci/` or the workflow |
| nightly, 03:17 UTC | always: the kernel's main branch moves on its own |
| by hand (`workflow_dispatch`) | with an optional `min` to try another floor |

## The matrix

| Engine | PHP | Install options (excerpt) |
|---|---|---|
| SQLite | 8.5 | `--db=sqlite` |
| MySQL 8.4 | 8.5 | `--db=mysql --db-host=127.0.0.1 --db-port=3306 ...` |
| PostgreSQL 17 | 8.5 | `--db=pgsql ... --db-port=5432` |
| MongoDB 7 | 8.4 | `--db=mongodb ... --db-port=27017` |
| Oracle Free 23 | 8.4 | `--db=oracle ... --db-name=FREEPDB1` |
| SQL Server 2022 | 8.5 | `--db=sqlserver ... --db-trust-server-certificate` |
| Firebird 5 | 8.5 | `--db=firebird ... --db-user=SYSDBA` |

`fail-fast: false`: every engine reports, whatever the others do. A Valkey 8 service container runs next to each job.

## The steps

1. Start the database in a container; check out the kernel (`main`) and the extension; set up PHP and Node.js;
   Composer.
2. Replace the extension Composer installed with this commit.
3. Install the site: `php bin/php/install.php <db options> --package=sevenx_multisite_react --url=... --apply
   --no-crontab`. The package builds the SSR service; when it did not, the job builds it (`npm run deps && npm run
   build`).
4. Start PHP's built-in server with the extension's `tests/ci/php-server-router.php`, which sends `/api/` to
   `index_rest.php`; check the front page (200) and a GraphQL query with `X-Siteaccess: site` (200).
5. Register the kernel's webhook for the service:
   `exp:graphql:webhooks --add=react_ssr --url="$SSR_URL/_ssr/webhook" --events=publish,update,trash,delete,move,hide,reveal,clear,layout.publish --apply`;
   the secret is masked and handed to the service.
6. Start the SSR service with `EXP_SSR_SITEACCESS=site`, `EXP_SSR_PATH_PREFIX=/site`, generous timeouts
   (`EXP_SSR_API_TIMEOUT_MS`, `EXP_SSR_RENDER_WAIT_MS`, `EXP_SSR_HEAD_TIMEOUT_MS` at 60000) and
   `EXP_SSR_VALKEY_URL=redis://127.0.0.1:6379/0`; wait for `/_ssr/health`.
7. Send the webhook's signed ping (`--test=react_ssr`); the service log must show `"event":"webhook","status":204`.
8. Parity: the front page, `/recipes` and the first article found below `/fitness`; one warm-up pass, then
   `reactparity.php ... --ssr="$SSR_URL" --min="$PARITY_MIN" --json`.
9. `tests/ci/parity-report.php` prints one line per page and a Markdown table into the job summary, and fails the job
   when a page is below the floor **or was not rendered by the SSR service**.
10. Always: the cache counters (`/_ssr/health`) and the artifact `parity-<db>` with `parity.json` and the service log;
    on failure the last lines of every log.

## The floor

`PARITY_MIN` is 96 by default, raised as the gaps close; the goal is 99.9 (the owner's 0.1 %). The first run on
SQLite measured the front page at 96.76 %, `/recipes` at 98.43 % and an article at 98.39 %; the job log lists per page
what differs ("only in media").

## Reproducing a CI job locally

```bash
php bin/php/install.php --db=sqlite --package=sevenx_multisite_react --url=http://127.0.0.1:8080 \
  --password=<admin password> --title="React parity" --apply --no-crontab
php -S 127.0.0.1:8080 -t . extension/sevenx_themes_react/tests/ci/php-server-router.php &
EXP_SSR_SITE_URL=http://127.0.0.1:8080 EXP_SSR_SITEACCESS=site EXP_SSR_PATH_PREFIX=/site \
  node extension/sevenx_themes_react/ssr/dist/server.js &
php extension/sevenx_themes_react/bin/php/reactparity.php --url=http://127.0.0.1:8080/site/ --ssr=http://127.0.0.1:7390 --min=96
```

Use a throwaway folder for this site and remove it when done.

## See also

- [The parity gate](parity-gate.md)
- [Parity: the normalized DOM diff](parity-dom-diff.md)
- [Recording parity results](parity-defect-classes.md)
- [Purging with the kernel's webhooks](purging-and-webhooks.md)
