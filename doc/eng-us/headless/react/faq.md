# Developer and operator FAQ

> Exponential React · developer and operations guide · [All pages](README.md)

Short answers to the questions that come up most when a team runs or extends `react_media`. Each answer links to the
page with the details.

## Running it

**Does the site go down when Node.js stops?**
No. The front (vcc's nginx route, Velocity's node module, or the nginx snippet) serves the PHP media design for every
request the service cannot answer: refused connection, timeout, any 5xx, or a decline. See
[Health and monitoring](health-and-monitoring.md).

**Which Node.js version?**
22 or later; CI tests 22 and 24, and vcc prefers 24, then 22. The built service needs no `node_modules`.

**Do I need to restart after changing `site.config.json`?**
No. The file is read again when its modification time changes. A new build (`ssr/dist`) and a changed environment
variable do need a restart.

**Where does the page cache live?**
In the service process, and on disk in `EXP_SSR_CACHE_DIR` (default `var/react-ssr-cache` of the installation), read
back at start. Search pages and error pages stay in memory only.

**How do I clear it?**
`curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'` on each node. Pages are marked and rendered again; the old
copy is served until then.

**Does `exp:velocity deploy` or `ezcache.php` clear the SSR caches?**
No. They clear the kernel's caches. Purge the service afterwards, or let the kernel's webhook do it on the next
publish.

## Why PHP, why React

**How do I know who answered?**
`X-Exp-Render: react-ssr` or `php-fallback` on the answer; on the node, `X-Exp-SSR-Reason` from the service. See
[Why did PHP answer?](why-php-answered.md).

**Why does a page with `?utm_source=...` come from PHP?**
The service declines every query string (reason `query`), except on the search page, which ignores it as media does.

**Why do paged addresses such as `/(offset)/12` come from PHP?**
View parameters are PHP's (reason `view parameters`), except on the search page.

**Why do signed-in editors see the same page as visitors?**
Pages are rendered from anonymous reads and may be shared; a signed-in visitor gets the same HTML marked
`private, no-store`, and the editor chunk adds inline editing in the browser.

## Security

**Can the service change content?**
No. It renders `GET` and `HEAD` only; every form posts to the kernel. The inline editor runs in the browser with the
editor's own session and the session's form token.

**Do I need a public read key?**
Usually not. With the API answer cache and the webhook, the service stays well below the anonymous limit. A key gives
it a limit of its own but bypasses the answer cache. See [The public read key](public-read-key.md).

**Why does the inline editor's save answer 405?**
The request shield allows `POST` there only after the site adds one rule. See
[The request shield and the SSR service](request-shield-interplay.md).

## Updates

**A Composer or xne update left the site without React. Why?**
Updates bring the extension's sources, not `ssr/dist`. The upgrade step `expReactUpgradeStepSsrBundle` puts the pinned
release bundle back during `./console exp:upgrade --apply`, which xne runs. A build of your own is never replaced.

**The upgrade step does not appear in `exp:upgrade`. Why?**
Extension steps come from the `upgrade.ini` of active extensions. When `sevenx_themes_react` is switched on only in one
siteaccess (`ActiveAccessExtensions[]`), the console does not read its settings. Activate it in `ActiveExtensions[]`.

**Can I run several siteaccesses (languages) with one service?**
One service renders one siteaccess (`EXP_SSR_SITEACCESS`) under one prefix. Run one service per siteaccess, each with
its own port, prefix and cache directory, and share Valkey with one `EXP_SSR_VALKEY_PREFIX` each.

## Developing

**Where do I start to port a page type?**
[Porting a page type: the method](porting-overview.md), then the parity gate.

**How do tests reach the code?**
They import the build (`dist/*.js`), so `npm test` builds first. Keep logic pure in `lib.ts`.

## See also

- [Troubleshooting: symptoms and fixes](troubleshooting.md)
- [Reference: environment variables](reference-environment.md)
- [Reference: console commands](reference-console-commands.md)
