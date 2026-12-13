# Setup wizard reports (6.0.15)

The setup wizard reports its use to exponential.earth, so that the project can see how many installations are made,
with which versions, and how many runs stop at the requirements check. The figures are public on
<https://exponential.earth/download/statistics> and as JSON on
<https://exponential.earth/download/statistics/setup-wizard.json>.

## What is sent

One small form post per page of the wizard, with these fields and nothing else:

| Field | Example | What it is |
|---|---|---|
| `r` | `9f0c...` (32 hex) | a random id made when the run starts (`expSetupLog::telemetryId()`); it is not the setup log's run id and is never reused |
| `v` | `6.0.15` | the version from `lib/version.php` (`ExponentialSDK::version()`), with the state when it is not `stable` |
| `php` | `8.5` | PHP major.minor |
| `db` | `mysqli` | the database type chosen in the wizard, empty before that step |
| `k` | `new` | `reinstall` when the wizard runs again on an installed site (the confirmed reinstall) or removes existing data, else `new` |
| `via` | `server` | `server` (the wizard's PHP) or `browser` (the page's beacon) |
| `e` | `done.Welcome,view.SystemCheck` | the step completed, the step shown, and `result.success` (the last page) or `result.failure` (creating the site failed) |

No address, host name, path, site name, user name, e-mail or password is sent; the receiver keeps no address either.
Nothing is sent when the wizard is not used (an installed site, the kickstarter, the console).

## How it is sent

- From the server, at the end of each wizard request: one POST over HTTPS, at most 1.5 seconds (0.8 to connect),
  the answer not read; any error is ignored, so the wizard never fails or waits long because of it
  (`expSetupTelemetry::send()`).
- From the browser, when the page is shown: a beacon (`navigator.sendBeacon`) with the same run id and the page's
  view (`design/standard/javascript/exp_setup_telemetry.js`). The address and the fields come from the server; the
  script reads nothing from the page.
- The receiver de-duplicates by the run id: a run counts once, whether its server, its browser or both reported it.
  It validates and bounds every field and limits new runs and reports per minute.

The footer of every wizard page says, in one line, that the wizard reports anonymous usage and how to turn it off.

## Turning it off

Any of these turns the reports off (the footer line then disappears too):

```ini
# settings/override/site.ini.append.php
[SetupSettings]
Telemetry=disabled
```

- the environment variable `EXP_SETUP_TELEMETRY=0` (also `off`, `no`, `false`, `disabled`);
- the environment variable `DO_NOT_TRACK=1`.

`[SetupSettings] TelemetryURL` names another receiver; only an `https://` address is used, anything else turns the
reports off.

## How a run is counted

| Class | The run |
|---|---|
| new installation | reached the last page, on a fresh site |
| re-installation | reached the last page, on a site that was installed before or with existing data removed |
| requirements check only | never went past the system check (Welcome, SystemCheck, SystemFinetune) |
| failed | creating the site failed and the run did not succeed afterwards |
| left after the checks | stopped somewhere after the checks |

The receiver is the extension exppackagestats (1.0.1 and later) on exponential.earth: its README describes the
endpoint, the storage and the limits.
