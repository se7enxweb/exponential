# Recording parity results: defect classes and verdicts

> Exponential React · developer and operations guide · [All pages](README.md)

A gate is only useful when its results are written down the same way every time: which page, which check, what
differed, who fixes it, and the verdict. This page describes the record the React port keeps: three defect classes,
a defect table, gate verdicts, and the QA sweep that finds defects across the whole site.

## Three classes

| Class | Meaning | Who acts |
|---|---|---|
| **a** | the page is answered by PHP (`php-fallback`): not ported yet | the porting plan; not a defect of a ported page |
| **b** | a ported page (`react-ssr`) differs from media, or errors | the React port: fix, rebuild, gate again |
| **c** | a regression of media itself, seen on both sides or only on the PHP site | media or the kernel; React follows once fixed |

Class c matters: comparing two renderers often finds defects in the original. They are fixed there, and the React
page then has to follow the fixed original.

## The defect table

One row per defect, with a stable id:

| # | Class | Page | Defect | Status |
|---|---|---|---|---|
| D1 | b | `/react/` | the server HTML carries the slider's runtime classes; DOM 99.25 %, JavaScript off differs | FIXED: front DOM 100 %, JS-off equal |
| D9 | b, minor | article and recipe rich text | table-of-contents anchors numbered differently | FIXED: DOM 100 %, head equal |
| D14 | b, visible | landing pages, paged list blocks | Load more without a click handler | FIXED: Load more equal over two rounds |
| D15 | c | a forbidden address (403) | media drew the front page layout without its error block | FIXED in media; React equal |

(The rows are examples from the port's own record, with the addresses shortened.)

Write the status with the evidence: the gate run that proved it, its similarities and pixel percentages.

## Verdicts

A **verdict** closes a gate for a page type or a group of pages:

```text
G4  verdict  tour, contact, cart (react-ssr)
    PASS: DOM 99.6-100 % (rest = script position, a harness link), screens <= 0.49 %, console 0, hydrated
```

A verdict names the pages, the checks, the numbers and what the remaining difference is. PASS switches the pages on;
FAIL lists the defects opened.

## The QA sweep

Besides the gates of single page types, a sweep crawls the React siteaccess and compares every page with its media
twin: status, `X-Exp-Render`, head meta, the normalized DOM of `<main>`, the link sets, broken links, and in a browser
console errors, failed requests, broken images, screenshots at 375, 768 and 1440 in light and dark, hydration,
JavaScript off, and at 375 the menu, search and theme toggle. It sorts every finding into the three classes.

Rules for the sweep:

- it runs on a separate test machine, never on a node that serves visitors;
- the request shield checks new clients with a browser check (429); the sweep passes it once in a browser context
  and fetches through that context;
- forms are clicked through with test data (a test product, a throwaway account) and the test data is removed after.

## Counting coverage

How many pages of the site React draws is a single number worth tracking: fetch a list of the site's addresses,
count `X-Exp-Render: react-ssr`, and group the rest by their decline reason (asked from the service on the node).
The groups are the porting plan, largest first.

## See also

- [The parity gate](parity-gate.md)
- [Parity in CI](parity-ci-workflow.md)
- [Porting a page type: the method](porting-overview.md)
- [Reference: decline reasons](reference-decline-reasons.md)
