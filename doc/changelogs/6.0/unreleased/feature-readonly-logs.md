## 2026-12-16: Log entries can go to standard error as JSON lines

### Added

- Added: `expLogStream` and `site.ini [DebugSettings] LogOutput=file|stderr|both`, `LogFormat=json|text` (environment
  `EXP_LOG_OUTPUT`, `EXP_LOG_FORMAT`): every eZDebug entry that is logged and every eZLog log as one line on standard
  error, with time, level, log, message, siteaccess and a request id from `X-Request-Id` or `X-Amzn-Trace-Id`. With
  `stderr` no log file is written. Default `file`, as before.
- Added: configured passwords and keys are masked in log files and on standard error.
- Added: `doc/eng-us/features/6.0/log-stream-output.md`.
