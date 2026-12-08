---
title: Compare React and media
audience: website-creator, admin, designer
category: website-creation
order: 45
summary: Compare a React page with the PHP media page at the same address - exp:react:parity and its options (--url, --ssr, --json, --min, --screens), what the similarity numbers mean, and the screenshot comparison in light and dark at 1440 and 960 pixels.
keywords: compare, parity, exp:react:parity, DOM diff, similarity, screenshots, --screens, --url, --ssr, --json, --min, Playwright, 1440, 960, 200 percent, light, dark, X-Exp-SSR off
type: help
---
# Compare React and media

Every page can be served both ways at the same address: with the request header `X-Exp-SSR: off` you get the PHP
media page, without it the React page. The command `exp:react:parity` fetches both and compares them.

## Compare pages

```bash
./console exp:react:parity --url=https://www.example.com/react/
./console exp:react:parity --url=https://www.example.com/react/ --url=https://www.example.com/react/recipes
```

For each page it prints the similarity of the **body** and of the **head**, in percent, as a normalized DOM:
elements, significant attributes and text count; whitespace, attribute order and the address form of image aliases
do not.

## Options

| Option | What it does |
|---|---|
| `--url=<address>` | a page to compare; repeat it for more pages (at least one) |
| `--ssr=<origin>` | ask the SSR service directly, for example `--ssr=http://127.0.0.1:7390` (on the server) |
| `--json` | the result as JSON, for scripts |
| `--min=<percent>` | fail when a page is below this similarity (default 100) |
| `--screens=<dir>` | add the screenshot comparison, saved into that directory |

## Screenshots

`--screens` takes four screenshots of each design: 1440 pixels wide, and 960 pixels at 200 % zoom, each in light and
dark mode, and reports the share of pixels that differ. It needs Playwright on the machine. Service workers are
blocked during the run, so it always compares what the server sends.

## Reading the result

- 100 % body and head: the page is equal.
- A little below 100 %: usually known, harmless differences (for example the React footer line, or the order of
  tags in the head).
- Clearly lower: hold the address back on PHP ([hold back a page](hold-back-a-page.md)) and report it.

## Related pages

- [React or PHP: which answered?](react-or-php-which-answered.md)
