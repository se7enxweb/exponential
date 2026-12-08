# Testing: unit, PHP and parity

> Exponential React · developer and operations guide · [All pages](README.md)

`sevenx_themes_react` is tested in three layers: unit tests of the SSR service on Node's own test runner, PHP tests of
the parity tooling and the upgrade step, and the parity proof that installs a whole site and compares its pages with
the PHP media design. All three run in the extension's CI; all three run on a developer's machine too.

## Layer 1: the SSR service (`node --test`)

```bash
cd extension/sevenx_themes_react/ssr
npm run deps
npm run typecheck        # tsc --noEmit, strict
npm test                 # npm run build, then node --test test/*.test.mjs
```

The tests import the **build** (`dist/lib.js`, `dist/apicache.js`, `dist/webhook.js`, `dist/selfsign.js`,
`dist/render.js`, `dist/loadmore.js` ...), so they test exactly what is deployed; that is why `npm test` builds first.

| File | Tests | Covers |
|---|---|---|
| `lib.test.mjs` | 28 | `readConfig` (loopback only, origin required), `parseRequestPath`, `aliasHref`, block classes, links, `layoutDeclineReason` |
| `apicache.test.mjs` | 10 | the API answer cache: what is kept, tags, purges |
| `basket.test.mjs` | 8 | the session basket and wish list views |
| `loadmore.test.mjs` | 7 | the markup of paged collections and the appending of a page |
| `module.test.mjs` | 6 | which module pages React draws (`moduleRoute`), `hasSession` |
| `nodeview.test.mjs` | 5 | the sitemap and tag cloud routes and their switches |
| `webhook.test.mjs` | 5 | signed webhooks purge, unsigned ones are refused |
| `search.test.mjs` | 4 | the search page's view parameters and data |
| `theme.test.mjs` | 4 | reading media's stylesheets from its page head |
| `errors.test.mjs` | 3 | media's error pages for `kernelError` 20 and 3 |
| `head.test.mjs` | 3 | the document head (titles, Open Graph) |
| `selfsign.test.mjs` | 2 | the `X-Exp-Self` signature |

A new test follows the same pattern; keep new logic as pure functions in `lib.ts` so it can be tested this way:

```js
// ssr/test/prefix.test.mjs
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { aliasHref, normalizePrefix } from '../dist/lib.js';

test('a prefix without slashes still links inside the siteaccess', () => {
  assert.equal(aliasHref(normalizePrefix('react/'), 'recipes'), '/react/recipes');
});
```

## Layer 2: PHP

```bash
php tests/parity-dom-test.php          # the normalized DOM tokens of exp:react:parity
php tests/ssr-bundle-unpack-test.php   # the upgrade step that unpacks the prebuilt bundle
```

The extension's CI runs both through the shared extension workflow (PHP lint on every version `composer.json`
admits), checks that `ezinfo.php`, `extension.xml`, `composer.json` and `ssr/package.json` agree on version and
license, and runs layer 1 on Node.js 22 and 24.

## Layer 3: parity

```bash
./console exp:react:parity --url=https://www.example.com/react/ --url=https://www.example.com/react/recipes \
    --ssr=http://127.0.0.1:7390 --min=99
./console exp:react:parity --url=https://www.example.com/react/ --screens=var/parity-screens
```

Each page is fetched as PHP media (`X-Exp-SSR: off`) and as React, both are reduced to tokens (elements,
significant attributes, text) and the body similarity must reach `--min` percent (default 100); differing status
codes fail too. `--screens` adds screenshots (1440, and 960 at scale 2, light and dark; needs Playwright in `ssr/`).
The full method, with the wider gate (375, 768 and 1440 px, JavaScript off, hydration and console checks), is in
[The parity gate](parity-gate.md).

The workflow `.github/workflows/parity.yml` installs `sevenx_multisite_react` from the kernel's main branch on seven
database engines (SQLite, MySQL 8.4, PostgreSQL 17, MongoDB 7, Oracle Free 23, SQL Server 2022, Firebird 5), starts
the service with Valkey, registers the webhook, checks its signed ping, and runs the parity command with the floor
`PARITY_MIN` (96 today; the goal is 99.9). It runs on pushes, pull requests and nightly at 03:17 UTC.

## Testing a change before it reaches visitors

1. Build and run a second service on another port with `EXP_SSR_WARM=off` and its own `EXP_SSR_CACHE_DIR`.
2. Compare against it with `--ssr=http://127.0.0.1:<port>`: the front keeps serving the old build.
3. Deploy the build and restart the real service only when parity holds.

## See also

- [The parity gate](parity-gate.md)
- [Troubleshooting: symptoms and fixes](troubleshooting.md)
- [Hydration mismatches](hydration-mismatches.md)
- [Reference: console commands](reference-console-commands.md)
- [Reference: source files](reference-source-files.md)
