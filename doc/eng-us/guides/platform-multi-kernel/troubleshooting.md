---
title: Troubleshooting the Multi-Kernel Bridge
audience: developer, admin, hosting
summary: What to do when something in a Multi-Kernel Bridge setup does not work - where to look first (doctor, status, route:match, the correlation id), and the known symptoms with their cause and fix - Composer cannot find the packages, kernel:add refuses, Cannot redeclare __(), the branded 502 page, a proxied user is not signed in, the signing keys are not read, an Exponential target loses its session, WordPress answers 200 for unknown pages, purges and events are refused, the mode changed after a line upgrade, and the exit codes.
keywords: troubleshooting, kernel:doctor, kernel:status, route:match, correlation id, X-Request-Id, release, constraint, refused, exit code 2, Cannot redeclare, collision scanner, 502, circuit breaker, error page, EXP_MKB_KEYS_FILE, env[], JSON quotes, prefix_cookies, eZSESSID, permalinks, 404, webhook 401, 409, --kernel-version, --reconfigure, pool PHP, persistent workers, Velocity, FrankenPHP
type: guide
---
# Troubleshooting

[MKB guide](README.md) · Previous: [Compatibility matrix](compatibility-matrix.md)

## Where to look first

```bash
bin/console exponential:kernel:doctor -v                         # every finding with its fix
bin/console exponential:kernel:status                            # does each proxied upstream answer (exit 5 if not)
bin/console exponential:kernel:route:match https://www.example.com/blog/hello   # who serves this address
bin/console exponential:kernel:list --format=yaml                # mode and mode_reason of each instance
```

When a visitor sees the platform's error page, it shows a **correlation id**. The same id is in the platform's log line
and in the upstream's request (`X-Request-Id`), so you can find the request on both sides.

## Symptoms

| Symptom | Cause | Fix |
|---|---|---|
| Composer cannot find a version of the bundle or a bridge | The constraint names another line's release | Require the release of your line: `~1.4.0.0` on DXP 6.x, `~1.3.0.0` on 5.x, `~1.2.0.0` on 4.6, `~1.1.0.0` on 3.3, `~1.0.0.0` on 2.5 |
| `kernel:add` says the version is outside the supported versions | The installed profile marks it removed or does not list it | Use a listed version; `composer update` the profile package for new upstream versions |
| `kernel:add` refuses in-process mode | The matrix says proxy for this line, kernel, database or PHP (see `mode_reason`) | Leave `--mode=auto`, or use `--mode=proxy`; see [Compatibility matrix](compatibility-matrix.md) |
| `--version` does something else | The Symfony console keeps `--version` for itself | Use `--kernel-version` |
| `kernel:add` refuses because of the table prefix | Tables with that prefix already exist | Choose another `--table-prefix` or `--name` |
| "Cannot redeclare __()" or `site_url()` | Two in-process kernels declare the same global function (Laravel or CodeIgniter next to WordPress) | The collision scanner moves the newer instance to proxy; re-add it with `--mode=proxy` if it was forced |
| The branded error page with 502 | The upstream does not answer: its pool is down, the socket path is wrong, or the circuit breaker is open after repeated failures | `kernel:status`; check the pool (`kernel:system:apply --dry-run` shows the expected file); the breaker closes again after its wait (`transport.breaker`) |
| The pool was generated but nothing answers | Without `--apply-system` nothing outside the project changes | `bin/console exponential:kernel:system:apply <name>` |
| A proxied application shows no signed-in user | The companion is missing, the keys differ, the audience is wrong, or the clocks differ by more than the assertion's lifetime | Compare `EXP_MKB_INSTANCE` with the instance name and the key ids on both sides; keep the clocks in sync (NTP) |
| The companion cannot read its keys | PHP-FPM's `env[]` strips the quotes of a JSON value | Use `EXP_MKB_KEYS_FILE` (the file `kernel:add` wrote) instead of `EXP_MKB_KEYS` |
| Signing in to an Exponential target does not stick | Its `eZSESSID` has the platform's own cookie name, which never goes upstream | Set `prefix_cookies: true` on the instance |
| `--identity=oidc` and the doctor says the issuer is not ready | The issuer's discovery document lacks OpenID Connect | Use an Exponential kernel that serves `/.well-known/openid-configuration`; check `--oauth-issuer` |
| Registering an OAuth client is refused | The redirect is plain `http` on a host that is not a loopback address | Use an `https` redirect URI |
| A proxied WordPress answers 200 for every unknown page | Plain permalinks: WordPress serves the front page | Use pretty permalinks and set `home` to the public URL |
| A drush, artisan or wp-cli command fails as root | It must run as the pool user with the pool's PHP | Run it through `exponential:kernel:run <name> -- ...` |
| WordPress under Velocity or FrankenPHP workers misbehaves in-process | In-process WordPress serves one main request per process | Add it with `--mode=proxy` |
| A signed event is answered 401 | No or a wrong `X-Exp-Mkb-Signature`, or the event is older than `webhooks.max_age` | Sign `"<time>.<body>"` with the instance's `webhook.secret`; send it at once |
| A signed event is answered 409 | The event id was used before (replay) | Give every event a new id |
| A purge does not reach Cloudflare by tag | The plan has no tag purge | `purge.cloudflare.tag_purge: false` purges the URLs the tag index saw |
| After moving to the next platform line the doctor reports mode changes | The new line's Synergy or PHP decides differently | Follow the doctor: `kernel:remove <name>` (keeps data), then `kernel:add` again with `--set reconfigure=1` |
| The doctor reports advisory ignores | The project ignores an advisory that is not in the documented fork-evidence list | Refresh the list with `exponential:kernel:advisories:refresh`; never ignore an advisory without its fork evidence |
| `bin/mkb-install register` fails on 2.5 with exit 2 | The changed `AppKernel.php` did not pass `php -l`; the previous file was written back | Check the bundle class name you passed; the backup is in `var/multi-kernel/backup/<time>/` |

## Exit codes

| Code | Meaning | What to do |
|---|---|---|
| 0 | OK | |
| 1 | Error | Read the message; nothing half-done stays behind for planned steps |
| 2 | Refused, nothing changed | The plan was refused before any step (a version, a mode, `--refuse-if-data`) |
| 3 | Rolled back | A step failed; every step before it was undone |
| 4 | Rollback incomplete | A step failed and undoing failed too; the plan file lists what is left |
| 5 | Warnings | For example an upstream that does not answer (`kernel:status`) |

## Getting help

Open an issue in the repository of the bundle or the bridge concerned, with the doctor's output, the plan file and the
correlation id: [bundle issues](https://github.com/se7enxweb/exponential-platform-multi-kernel-bundle/issues). The
community overview is on [eZpedia](https://ezpedia.se7enx.com/en/platform/exponential_platform_multi_kernel_bridge).
