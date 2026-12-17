# Logs on standard error: one line per entry, JSON or text

This page is for administrators who run Exponential in containers or on function platforms (AWS Lambda, Google
Cloud Run, Kubernetes), where the platform collects a process's standard error and log files on a local disk are
lost with the instance. From Exponential 6.0.15 every log entry can go to standard error instead of, or as well as,
the log files. It is part of running Exponential serverless (Redmine #16915).

## Settings

```ini
# settings/override/site.ini.append.php
[DebugSettings]
LogOutput=stderr
LogFormat=json
```

| Setting | Environment variable (wins) | Values |
|---|---|---|
| `LogOutput` | `EXP_LOG_OUTPUT` | `file` (default, as before), `stderr` (no log file is written), `both` |
| `LogFormat` | `EXP_LOG_FORMAT` | `json` (default), `text` |

What goes there: every eZDebug entry that is logged (errors, warnings, notices, and debug output when debug output is
enabled) and every log written with `eZLog` (storage, cluster, cronjob, mail, workflow, the request and audit logs
...), each named by its log file in the field `log`.

## Format

One JSON object per line:

```json
{"time":"2026-12-16T09:30:12Z","level":"error","log":"error.log","message":"...","siteaccess":"site","request_id":"Root=1-67891233-abcdef012345678912345678"}
```

`text` gives `2026-12-16T09:30:12Z [error] [error.log] [site] [<request id>] <message>`. Line breaks in a message are
escaped, so an entry is always one line.

**Request id:** the value of an incoming `X-Request-Id` header, else of `X-Amzn-Trace-Id` (AWS load balancers and
Lambda function URLs), else an id made for the request; every line of one request carries the same id.

**Secrets:** the values of configured secrets (the database password, the cluster database password, the passwords
and keys the cache store and object storage settings name, `AWS_SECRET_ACCESS_KEY`, `AWS_SESSION_TOKEN`) are replaced
by `********` before anything is written, in the log files and on standard error.

## Tests

`tests/tests/lib/ezfile/expLogStreamTest.php`: line format, escaping, masking, request id, output selection, and that
`LogOutput=stderr` writes no file.
