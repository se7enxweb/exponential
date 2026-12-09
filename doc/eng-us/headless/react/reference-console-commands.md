# Reference: console commands

> Exponential React · developer and operations guide · [All pages](README.md)

Every command a developer or operator uses around `react_media`: the extension's own two, the kernel's GraphQL,
upgrade and Velocity commands, the runners of the SSR service, and the npm scripts. Run the `./console` commands from
the installation root as the site's system user. Commands that change something are dry runs without `--apply`
unless the table says otherwise.

## The extension's commands

### exp:react:parity (`bin/php/reactparity.php`)

Compares pages as PHP media renders them (`X-Exp-SSR: off`) and as React renders them; exit code 1 when a page is
below `--min`.

| Option | Meaning |
|---|---|
| `--url=<page>` | a page of the React siteaccess; repeat for several (required) |
| `--ssr=<origin>` | fetch the React page from the service directly (`http://127.0.0.1:7390`) |
| `--min=<percent>` | lowest body similarity that passes (default `100`) |
| `--json` | print the report as JSON |
| `--show=<n>` | how many differing tokens to list per page (default `10`) |
| `--screens=<dir>` | also compare screenshots (1440, and 960 at scale 2, light and dark); needs Playwright in `ssr/` |

```bash
./console exp:react:parity --url=https://www.example.com/react/ --ssr=http://127.0.0.1:7390 --min=99 --json
```

### exp:react:config (`bin/php/reactconfig.php`)

Writes `ssr/site.config.json` from the settings of a siteaccess, keeping `holdAliases`, `enabledTypes`,
`enabledModules`.

| Option | Meaning |
|---|---|
| `--siteaccess=<name>` | the siteaccess whose settings are read (the console's global option) |
| `--dry-run` | print the JSON, write nothing |
| `--file=<path>` | where to write (default: the extension's `ssr/site.config.json`) |

## The kernel's GraphQL commands

| Command | Used for |
|---|---|
| `./console exp:graphql:enable --siteaccess=react --apply` | switch GraphQL on for the React siteaccess (also `--origin=`, `--key-for=`, `--mutations`, `--draft-editing`, `--layout-editor`) |
| `./console exp:graphql:public-key --siteaccess=react [--new] [--days=N] [--apply]` | a public read key for the service; `--list`, `--revoke=<id> --apply` |
| `./console exp:graphql:keys --create --public ...` | the same through the general key command |
| `./console exp:graphql:webhooks --add=react_ssr --url=... --events=... --apply` | register the service's webhook (the secret is shown once) |
| `./console exp:graphql:webhooks --test=react_ssr --apply` | a signed test ping; the service answers `204` |
| `./console exp:graphql:webhooks --rotate=react_ssr --grace=86400 --apply` | a new secret; both are accepted during the grace period |
| `./console exp:graphql:webhooks --deliver --apply`, `--log --limit=50` | deliver now; read the delivery log |
| `./console exp:graphql:query '<query>' --siteaccess=react` | run a query as the service would (`--as=<login>`, `--variables=`, `--format=table`, `--id=`) |

## Upgrades and deploys

| Command | Used for |
|---|---|
| `./console exp:upgrade:status` | what is done and pending |
| `./console exp:upgrade --stages=scripts` | dry run of the scripts stage: lists `6.0.15-sevenx-themes-react-ssr-bundle` |
| `./console exp:upgrade --apply` | runs every stage (code, libraries, database, scripts, finish); puts the pinned SSR bundle back |
| `xne plan`, `xne upgrade`, `xne rollback` | the staged, backed-up upgrade of a whole installation; xne runs `exp:upgrade` |
| `./console exp:velocity deploy --allow-root-user` | the kernel's deploy: autoloads, INI and template caches, FPM reload, Velocity restart, content caches (`--dry-run`, `--kernel`, `--packer`, `--no-autoload`, `--no-fpm`, `--no-velocity`, `--rebuild-phar`) |
| `./console exp:velocity mod enable node` | Velocity's node module (from the Velocity release that ships it) |
| `php bin/php/ezcache.php --clear-tag=ini --allow-root-user` | the INI cache after a settings change |

## The SSR service's runners

| Command | Runner |
|---|---|
| `vcc node enable <site> --prefix=/react/ --siteaccess=react --entry=<...>/ssr/dist/server.js [--port=] [--node=] [--timeout=] [--env=]` | vcc on Plesk |
| `vcc node status`, `vcc node restart <site>`, `vcc node disable <site>` | vcc (`--dry-run`, `--json` on each) |
| `systemctl enable --now exp-react-ssr@<site user>`, `systemctl restart exp-react-ssr@<site user>` | systemd unit of the extension |
| `journalctl -u exp-react-ssr@<site user>` / `-u vcc-node@<site>` | the log in the journal |

## npm scripts (`ssr/package.json`)

| Script | Runs |
|---|---|
| `npm run deps` | `npm install --no-audit --no-fund` |
| `npm run typecheck` | `tsc --noEmit -p tsconfig.json` |
| `npm run build` | the browser bundle (`vite.client.config.ts`), then the server (`vite.server.config.ts`) |
| `npm test` | `npm run build && node --test test/*.test.mjs` |
| `npm start` | `node dist/server.js` |

## See also

- [Reference: environment variables](reference-environment.md)
- [Upgrading an installation with React through xne](xne-upgrade.md)
- [Upgrading with the console](../../guides/upgrading-with-the-console.md)
- [Testing: unit, PHP and parity](testing.md)
