# Reference: decline reasons (X-Exp-SSR-Reason)

> Exponential React · developer and operations guide · [All pages](README.md)

When the SSR service leaves a page to PHP media, its answer is `501` (or `503` for a failure) with `X-Exp-SSR: pass`,
`X-Accel-Redirect: @exp_ssr_php` and the reason in `X-Exp-SSR-Reason`. The same text is in the log line (`"pass"`).
This page lists every reason of `sevenx_themes_react` 0.0.1.5, grouped by where it is decided, with the source and
what to do.

See a reason: `curl -sI http://127.0.0.1:7390/<prefix>/<path> | grep -i x-exp-ssr-reason` on the node.

## The request itself (`server.ts`)

| Reason | When | What to do |
|---|---|---|
| `method` | not `GET` or `HEAD` | nothing: forms and API calls are PHP's |
| `off` | the request carries `X-Exp-SSR: off` | nothing: a request for the PHP page |
| `query` | a query string, except on the search page | nothing; tracking parameters also go to PHP |
| `outside prefix` | the path is not below `EXP_SSR_PATH_PREFIX` | check the prefix and the front's route |
| `view parameters` | `(offset)/12` and the like, except on the search page | nothing: paged addresses are PHP's |
| `module switched off` | a module page or node view not in `enabledModules` | switch it on when it passed parity |
| `session form` | a visitor with a session asks for a module page that is not drawn per session | nothing: PHP writes the session's form token |
| `media head unavailable: <message>` | media's page head could not be read in time and no earlier head is kept; messages include `media page head answered <status>` and `media page head has no stylesheet` | check that PHP answers for the prefix; raise `EXP_SSR_HEAD_TIMEOUT_MS` |
| `render takes longer than <n> ms` | a page without any copy was not rendered within `EXP_SSR_RENDER_WAIT_MS` | none on a cold start; tune the API or the wait |
| `error` (status 503) | the render threw (API timeout, API error) | the `render-failed` log line has the message |

## Pages drawn for one session (`server.ts renderSession()`)

| Reason | When |
|---|---|
| `signed in` | `user/login` or `user/register` for a signed-in visitor |
| `not signed in` | `user/edit` or `shop/wishlist` for a visitor who is not signed in |
| `no session yet` | `user/register` without the kernel's session cookie (PHP's cookie check comes first) |
| `no sign-in form`, `no profile`, `no registration form`, `no account` | the session end point gave no such part |
| `session end point <status>` | the session end point answered other than 200 (404: GraphQL off; 405: request shield) |
| `no accountForms` | the answer had no `accountForms` or had errors (an older kernel) |
| `session basket: no answer`, `session basket: a shipping line (its link is not in the API)`, `session wish list: no answer` | the basket or wish list cannot be drawn as media draws it |

## Content and layout (`data.ts`, `lib.ts`)

| Reason | When | What to do |
|---|---|---|
| `switched off: <class>` | the class is not in `enabledTypes` | switch it on after parity |
| `held back: <reason>` | the alias is in `holdAliases` | remove it once fixed |
| `not ported: <class>` | no full view and not a layout page | port the class |
| `no content at the address (<kind>)` | no node; `view.resolve` names a kind React leaves to PHP (`redirect`, `module`, `forbidden`, `notFound` without an error page) | nothing |
| `no content at the address (unresolved)` | `view.resolve` gave no kind | check the API |
| `no content at the address (view.resolve unavailable)` | the call failed, usually because the set `view` is off | `EnabledSetList[]=view` |
| `no content at the node` | a node view (site map, tag cloud) of a node the API does not give | nothing |
| `the API has no tagCloud`, `no tags under the node` | the tag cloud cannot be drawn | update the kernel; nothing |
| `no layout for the page` | the API found no layout | nothing |
| `block not ported: <definition>` or `<definition>/<view type>` | a block React does not draw, at any depth | port the block |
| `full view not ported` | a `full_view` block on a page whose class has no full view | port the full view |
| `empty dynamic collection` | a dynamic collection without items and without a total | update the kernel (`LayoutBlock.totalCount`) |
| `paged collection without total` | a paged dynamic collection without its total | update the kernel |
| `contact form: <message>`, `contact form: no fields` | `Content.formFields` failed or was empty | update the kernel; check the form's fields |

## The search page (`module/search.ts`)

| Reason | When |
|---|---|
| `no search.page` | the API gave no `searchPage` (the set `search` is off) |
| `a hit of a class the content API does not serve` | a hit with `exposed: false` |
| `fields of <class> unknown` | the fields media shows of a hit's class could not be learned |
| `a hit could not be read` | one hit's fields could not be read |
| `vimeo or dailymotion video` | a hit is a video media draws with a thumbnail from that provider |

## See also

- [Why did PHP answer?](why-php-answered.md)
- [Reference: HTTP headers](reference-http-headers.md)
- [The switches](switches.md)
- [The decline contract and the PHP fallback](decline-and-fallback.md)
