# Install and upgrade reports (6.0.15)

Exponential reports, anonymously, when it is installed or upgraded, so the project can see how many installations
are made, by which install path and version, how many runs stop at the requirements check, and which upgrades are
made. The totals are public on <https://exponential.earth/download/statistics> and, as daily and monthly aggregates
(never a single run), on <https://install.exponential.earth/api/v1/stats/runs>.

## Where the reports go

One address for every install path: `POST https://install.exponential.earth/api/v1/telemetry`, a "run" of schema 2
of <https://install.exponential.earth/schema/telemetry.schema.json>. The request body is JSON. It is sent as
`application/json` from the server, and as `text/plain` from the browser so the browser asks nothing first.

## What is sent

These fields and nothing else:

| Field | Example | What it is |
|---|---|---|
| `kind`, `schema` | `run`, `2` | the shape of the report |
| `run_id` | `9f0c...` (32 hex) | a random id made for the run (not the setup log's run id); every report of the run carries it |
| `type` | `install` | `install` or `upgrade` |
| `channel` | `wizard` | the install path (below) |
| `internal` | `false` | `true` for our own automation (`EXP_TELEMETRY_CHANNEL_INTERNAL=1`): counted on its own line, never in the public figures |
| `exponential` | `6.0.15` | the version from `lib/version.php`, with the state when it is not `stable`; for an upgrade the version after it |
| `upgrade_from` | `6.0.14` | an upgrade only: the version before |
| `php` | `8.5` | PHP major.minor |
| `db` | `mysqli` | the database type chosen (`other` for a type the schema does not list) |
| `reinstall` | `false` | `true` when the run re-installs a site that was installed before, or removes existing data |
| `via` | `server` | `server` or `browser` (the wizard's beacon) |
| `events` | `["start", "view.Welcome"]` | `start`, `view.<Step>` (a page shown), `done.<Step>` (a page answered), `auto.<Step>` (passed without a page), `result.success`, `result.failure` |

No address, host name, path, site name, user name, e-mail or password is sent. The receiver stores none either.

## Install paths

| Channel | How it reports |
|---|---|
| `wizard` | the setup wizard in a browser: each page once from the server and once by a beacon of the browser (`design/standard/javascript/exp_setup_telemetry.js`) |
| `kickstart` | the same wizard driven by `kickstart.ini` (the file is in the installation root); the steps it passes without a page are `auto` |
| `cli` | the kickstarter (`bin/php/kickstarter.php`, `./console exp:install`): its start, then its result with every step it ran as `auto`, two calls with one run id (a dry run reports nothing) |
| `installer`, `basic`, `xne`, `cjw` | the installers that run the kickstarter or `exp:upgrade`: they set `EXP_TELEMETRY_CHANNEL` and `EXP_TELEMETRY_RUN` (their own run id, which they also report with), and the kernel reports the run in their channel under their id |

Upgrades are reported by `./console exp:upgrade --apply` when the code stage runs. The start carries the version
before. The result carries the version after when it changed, or the version aimed at when the upgrade failed. Under
xne the run is xne's. An upgrade is never counted as an installation.

Each run counts once, whichever of its reports arrive. Every call takes at most 1.5 seconds (0.8 seconds to
connect), and its errors are ignored, so an installation never fails or waits long because of a report.

## The notice, and turning it off

Every install path shows one line saying that the installation reports anonymous usage, and how to turn it off: the
wizard's footer, the kickstarter's output and `exp:upgrade` (text output). Any of these turns the reports off, the
line too:

```ini
# settings/override/site.ini.append.php
[SetupSettings]
Telemetry=disabled
```

- the environment variable `EXP_SETUP_TELEMETRY=0` (also `off`, `no`, `false`, `disabled`);
- the environment variable `DO_NOT_TRACK=1`.

`[SetupSettings] TelemetryURL` names another receiver; only an `https://` address is used, anything else turns the
reports off.

The administration's **Setup > Telemetry** page (`setup/telemetry`, policy `setup/administrate`) shows what is sent,
an example report, the last report this installation sent with its answer (`var/log/setup-telemetry-last.json`), and
switches the setting.

## How a run is counted

| Class | The run |
|---|---|
| new installation | reached its end, on a fresh site |
| re-installation | reached its end, on a site that was installed before or with existing data removed |
| requirements check only | never went past the system check (Welcome, SystemCheck, SystemFinetune) |
| failed | reported a failure and did not succeed afterwards; a kickstarter run that ends with a fatal error or an exit before its result was sent reports `result.failure` from a shutdown call |
| left after the checks | stopped somewhere after the checks |

The receiver is the extension expinstaller on install.exponential.earth (repository exponential-installer,
`server/expinstaller`). Per-run rows are kept 3 years, then folded into daily and monthly totals.
