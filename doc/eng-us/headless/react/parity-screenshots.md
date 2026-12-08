# Parity: screenshots in light and dark at 375, 768 and 1440

> Exponential React · developer and operations guide · [All pages](README.md)

Two pages with equal DOM can still look different: a missing class on a wrapper, an image of another size, a slider
in another state. The screenshot check renders both sides in a real browser, full page, in light and dark mode at
three widths, and compares them pixel by pixel. It also checks every image.

## The cases

| Width x height | Scale | Schemes | Used for |
|---|---|---|---|
| 375 x 812 | 1 | light, dark | phones |
| 768 x 1024 | 1 | light, dark | tablets |
| 1440 x 900 | 1 | light, dark | desktops |
| 960 x 800 | 2 | light, dark | a desktop browser at 200 % zoom (`exp:react:parity --screens`) |

The color scheme is the browser context's `colorScheme`, so media's and React's color mode guard choose the dark
theme on their own. Each case takes a **full-page** screenshot of both sides.

## With exp:react:parity

```bash
cd extension/sevenx_themes_react/ssr && npm i -D playwright && npx playwright install chromium
./console exp:react:parity --url=https://www.example.com/react/ --ssr=http://127.0.0.1:7390 --screens=var/parity-screens
#     screens 1440-light   0.000 % of pixels, first screen 0.000 %
```

The command runs `ssr/scripts/screens.mjs` per page: 1440 at scale 1 and 960 at scale 2, light and dark. The
script also takes `--widths=375,768,1440` for those widths at scale 1, light and dark, and `--tolerance=<percent>`
(default 0.1). It prints one JSON line per case and exits 1 when a case is above the tolerance.

What the script does to make the two sides comparable:

- **service workers blocked** (`serviceWorkers: 'block'`), so both sides show what the server sends;
- **cookie banner dismissed** with the consent cookie `ng-cc-consent=v1.rejected` set before loading;
- the PHP side with `X-Exp-SSR: off`; the React side as served, or routed to the test service (`--ssr`) for the page
  and its `/_ssr/` assets;
- console errors and page errors of the React side collected per case.

## The comparison

The pixel comparison runs in the browser itself (canvas): both images are drawn into canvases of the larger size,
and a pixel differs when its color distance is above a threshold of 24. The result is the share of differing pixels
of the whole page, plus the same for the first screen. A page of a different height differs in every pixel below
the shorter one, so a height difference shows up at once.

| Tolerance | Where |
|---|---|
| 0.1 % of pixels | the default of the screenshot check and the owner's goal |
| 0.05 % | stricter gates for page types where everything is static |

## Images

The same browser run checks every image of the React page:

- **none broken**: an `<img>` whose `naturalWidth` is 0 after loading is a broken image;
- **same rendered size**: each image (matched by its `src`) has the same rendered width and height as on media.

A size difference usually means a different alias or a missing `width`/`height`, `srcset` or `sizes`.

## Reading a failure

1. Look at the first-screen percentage: 0 there and a difference further down often means one element of another
   height pushes everything below it.
2. Open the two PNGs side by side, or a crop of the area that differs.
3. Compare the DOM of that area ([DOM diff](parity-dom-diff.md)); a pixel difference without a DOM difference points
   to CSS classes added at run time, an image, or capture timing.
4. Repeat the case once: animations and lazy images can make a single capture differ. A difference that does not
   repeat is recorded as capture timing, with the evidence.

## Where to run it

On a test machine next to the site, never on a node that serves visitors: a full run is several browsers and
hundreds of screenshots.

## See also

- [The parity gate](parity-gate.md)
- [Parity: pages without JavaScript](parity-javascript-off.md)
- [Parity: hydration and console checks](parity-hydration-checks.md)
- [Parity in CI](parity-ci-workflow.md)
