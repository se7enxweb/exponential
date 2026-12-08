# The parity gate: how a page type is accepted

> Exponential React · developer and operations guide · [All pages](README.md)

A page type goes to visitors in React only after it has passed the parity gate: the React page and the PHP media
page of the same address are compared in several independent ways, and every check must pass. The gate is what makes
`react_media` "the media design, rendered by React" rather than a look-alike. This page lists the checks and how a
gate run is organized; each check has a page of its own.

## The two sides of one address

Every page is fetched twice on the same address:

- **PHP media**: with the request header `X-Exp-SSR: off`, which the front and the SSR service both honor;
- **React**: as served (`X-Exp-Render: react-ssr`), or straight from a test service with `--ssr=http://127.0.0.1:<port>`
  before the front routes to it.

The answer header `X-Exp-Render` tells which side answered; a React side that says `php-fallback` is not a React
result, and the run must say so instead of counting it as a pass.

## The checks

| Check | What it proves | Page |
|---|---|---|
| Status | both sides answer the same HTTP status (200, 302, 404 ...) | [DOM diff](parity-dom-diff.md) |
| Body DOM | elements, significant attributes and text of `<body>` match | [DOM diff](parity-dom-diff.md) |
| Head | title, meta, canonical, Open Graph, Twitter, JSON-LD, stylesheets match | [Head diff](parity-head-diff.md) |
| Screenshots | full-page pixels at 375, 768 and 1440 px, light and dark | [Screenshots](parity-screenshots.md) |
| JavaScript off | the page is complete and equal without scripts | [Without JavaScript](parity-javascript-off.md) |
| Hydration and console | hydrated, no hydration warnings, no new console or page errors, controls work | [Hydration checks](parity-hydration-checks.md) |
| Images | none broken, each the same rendered size as on media | [Screenshots](parity-screenshots.md) |
| Interactions | Load more, menus, search, theme toggle and forms behave the same | [Interactive parts](interactive-parts.md) |

## Thresholds

| Check | Pass |
|---|---|
| Body DOM | `--min` percent of `exp:react:parity` (default 100); gates of ported pages aim at 99.7 or more; CI floor 96, goal 99.9 |
| Head | equal, apart from the documented order React 19 gives the viewport meta |
| Screenshots | differing pixels within the gate's tolerance: 0.05 to 0.1 % of pixels; the owner's goal is 0.1 % |
| Console | no error of the React side that media does not have too |

A difference is either fixed or explained. "Explained" means a cause that is not the design's, such as capture timing
of an animated image or a harness artifact, and it is written down with the verdict.

## Where it runs

- **On a test machine next to the site**, never on a node that serves visitors: a test SSR service on its own port
  (`EXP_SSR_WARM=off`, its own `EXP_SSR_CACHE_DIR`) renders the pages the gate asks for, and the browser runs there.
- **In CI**: the extension's `parity.yml` installs a whole site on seven database engines and runs
  `exp:react:parity` against a page set ([Parity in CI](parity-ci-workflow.md)).
- **By hand**: `./console exp:react:parity` on the installation, for one page while porting.

## A gate run, in order

1. Build the service from the branch and start it on a test port.
2. Warm both sides once (the first render after a start waits for cold kernel caches).
3. Run the DOM and head diff for the page set.
4. Run the screenshots, JavaScript-off and hydration checks in a browser for the same set.
5. For pages with paged collections or forms, run the interaction checks.
6. Record the result per page: similarities, pixel percentages, console counts, verdict
   ([Recording results](parity-defect-classes.md)).
7. Only a PASS switches the class on in `enabledTypes` (or the page in `enabledModules`).

## See also

- [Parity: the normalized DOM diff](parity-dom-diff.md)
- [Parity: screenshots](parity-screenshots.md)
- [Parity in CI](parity-ci-workflow.md)
- [Recording parity results](parity-defect-classes.md)
- [Porting a page type: the method](porting-overview.md)
