# Hover preloading: speculation rules

Read this page if clicks between the pages of a site should feel instant, also for visitors far from the server. It
explains what Exponential 6.0.15 adds for that, how a siteaccess switches it on, every setting, which links are never
fetched ahead, how counters and the request shield treat a page fetched ahead, and how to check it.

Related: [the settings](../../examples/ini-settings/site/SpeculationSettings.md) (`site.ini [SpeculationSettings]`),
[the view counter across nodes](view-count-across-nodes.md), [Pages that expire on time: cache_until](cache-until.md) (another output-time
feature).

## In short

- The pagelayout writes one `<script type="speculationrules">` block into the `<head>`. It tells the browser which of
  the page's links it may load ahead of the click: the site's own links (same origin), except the ones the settings
  exclude.
- With the eagerness **moderate** (the default) the browser loads a link when the pointer rests on it for about
  200 ms, or when a finger touches it. The click then shows a page that is already there: for a visitor 700 ms from
  the server the wait goes from one round trip after the click to none.
- **prefetch** (the default) fetches the page's HTML only. Nothing of the page runs until the visitor clicks, so it
  is safe for every site. **prerender** also renders the page in a hidden tab (its scripts run): faster still, and
  only for a site whose pages do nothing on load that must not happen without a visit.
- **Only anonymous visitors** get the block, **only** on GET requests, **never** in the admin or editors'
  siteaccesses, and never in a siteaccess that requires a login.
- **Off by default.** Browsers without the API (Firefox, Safari as of 2026) ignore the block; nothing changes for
  them.

## Switching it on

```ini
# settings/siteaccess/<siteaccess>/site.ini.append.php
[SpeculationSettings]
Enabled=true
```

The standard pagelayout includes the block. A design with its own pagelayout adds one line to its `<head>`:

```smarty
{include uri='design:page_head_speculation_rules.tpl'}
```

or calls the operator directly: `{speculation_rules()}`. Put it **outside** any `{cache-block}` that signed-in and
anonymous visitors share, or the block of one would be shown to the other. The operator evaluates when the template
runs, never when it is compiled.

A page cache in front of the site (the HTTP cache, Velocity's response cache, a CDN) keeps the block in the anonymous
copy of a page; signed-in visitors must not be answered from that copy, which is how those caches already work.

Clear the INI cache after the change (`php bin/php/ezcache.php --clear-tag=ini`), then the page caches.

## The settings

| Setting | Default | Meaning |
|---|---|---|
| `Enabled` | `false` | `true` writes the block. |
| `Mode` | `prefetch` | `prefetch` or `prerender` (see above). Anything else is read as `prefetch`. |
| `Eagerness` | `moderate` | `conservative` (pointer or finger down), `moderate` (hover about 200 ms, or a touch), `eager`, `immediate`. Anything else is read as `moderate`. |
| `AnonymousOnly` | `true` | `true`: never for a signed-in user. |
| `ExcludeSiteAccesses[]` | `admin`, `edit` | Siteaccesses that never write the block. |
| `ExcludePaths[]` | see below | URL patterns of links that are never loaded ahead. |
| `ExcludeSelectors[]` | see below | CSS selectors of links that are never loaded ahead. |

Every setting is per siteaccess. To replace a list instead of adding to it, start it again with an empty entry:
`ExcludePaths[]`.

### Links that are never loaded ahead

`ExcludePaths[]` holds [URL patterns](https://developer.mozilla.org/en-US/docs/Web/API/URL_Pattern_API): `*` is any
text, `/` included. Each pattern that starts with `/` (and not with `/*`) also holds **behind any prefix**: `/user/*`
also excludes `/eng/user/login` and `/news/user/x`. As shipped:

- signing in and out, registering, every user page: `/user/*`, `/*logout*`, `/*login*`, `/*register*`;
- editing and actions: `/content/edit/*`, `/content/action*`, `/content/removeobject*`, `/content/bookmark*`,
  `/content/collectedinfo/*`, `/content/tipafriend/*`, `/notification/*`, `/shop/*`, and any path with `vote`,
  `digg`, `collect` or `action` in it;
- downloads and files: `/content/download/*`, `/var/*`;
- other layouts of a page and background calls: `/layout/*`, `/ezjscore/*`;
- the admin and editors' siteaccesses by URI: `/admin`, `/admin/*`, `/edit`, `/edit/*`.

`ExcludeSelectors[]` leaves out a link that matches a CSS selector. As shipped: `[rel~=nofollow]`,
`[data-no-prefetch]` (an author's opt-out: `<a href="/x" data-no-prefetch>`), `[download]`, `[href*="?"]` (a link
with a query string: a query can start an action), `form *` (links inside a form) and `[onclick]` (links that run a
script).

The rule set only ever names same-origin links: `href_matches` is `/*`, relative to the page, so a link to another
host is never matched.

### The block

```html
<script type="speculationrules">{"prefetch":[{"source":"document","where":{"and":[{"href_matches":"/*"},
{"not":{"href_matches":["/user/*","/*/user/*", ...]}},{"not":{"selector_matches":["[rel~=nofollow]", ...]}}]},
"eagerness":"moderate"}]}</script>
```

The JSON escapes `<`, `>` and `&`, so no setting can close the `<script>` element.

## Prefetch or prerender

A `prerender` rule set names the same links for `prefetch` too: where the browser does not prerender (its limit of
pages reached, prerendering switched off in its settings, developer tools open) it still has the HTML ahead.

Choose `prerender` only after checking every page type of the siteaccess:

- no counter, vote, "seen" marker or other write happens when a page **loads** (server side or in its scripts);
- no script of the page starts something the visitor would notice (a sound, a dialog, a form submission);
- the analytics tag handles prerendering (Google's tag waits for the page to be shown; a tag of your own can wait for
  `document.prerendering` to become false, event `prerenderingchange`).

Otherwise keep `prefetch`: it fetches the HTML only, and nothing runs until the click.

## Counters and the request shield

A request the browser makes ahead of a click carries the header `Sec-Purpose: prefetch` (prerender:
`prefetch;prerender`). `expSpeculationRules::isSpeculative( $_SERVER )` tells such a request apart.

- **The view counter** (`updateviewcount.php`, `exp:viewcount:update`) reads access logs. A log that records the
  header gets those lines left out (reason `speculative` in the report): with Apache, end the `LogFormat` with
  `"%{Sec-Purpose}i"`; with nginx, `"$http_sec_purpose"`; with a format of its own, a `LineRegexp` with the group
  `purpose`. A log without the header counts a page loaded ahead like a click: only the pages a visitor hovered.
- **The request shield** (exp_request_shield after 0.0.1.17) never shows its browser check or a 429 to a request
  made ahead of a click: such a request that a budget would check or slow down is declined with a short 503, which
  the browser drops; the click itself then meets the shield as always. It still counts in the budgets, so the header
  is no way around them. Its statistics do not count it as a page view.

## Checking it

1. Open a page as an anonymous visitor and look for `<script type="speculationrules">` in the source.
2. In Chrome's developer tools, Application > Speculative loads lists the rules and every link it loaded ahead.
   Hover a link for a moment: it appears there as "Ready", and the network panel shows the request with
   `Sec-Purpose: prefetch`. Click it: the page comes from the prefetch (no new document request).
3. Hover a sign-in, edit or download link: nothing is loaded.
4. Sign in: the block is gone.

## Files

- `kernel/classes/expspeculationrules.php`: the settings, the rule set, who gets it, `isSpeculative()`.
- `kernel/common/expspeculationrulesoperator.php`: the template operator `speculation_rules`.
- `design/standard/templates/page_head_speculation_rules.tpl`, included by `design/standard/templates/pagelayout.tpl`.
- `settings/site.ini [SpeculationSettings]`.
- The view counter: `kernel/classes/viewcount/expviewcountlogparser.php` (the purpose of a line),
  `expviewcountrequestfilter.php` (reason `speculative`).
- Tests: `tests/tests/kernel/classes/expSpeculationRulesTest.php` (testsuite `kernel-classes`, no database).
