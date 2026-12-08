---
title: "The React demo: react.demo.exponential.earth"
audience: user, editor, website-creator, sales-marketing, non-technical
category: getting-started
order: 46
summary: The public demo of Exponential React - the Fit & Healthy site rendered by React at the root of react.demo.exponential.earth, the plain media design under /site/ for comparison, daily rebuilds from the site package, and demo mode.
keywords: demo, react.demo.exponential.earth, Fit & Healthy, try, compare, /site/, demo mode, rebuild, sevenx_multisite_react, SQLite, public demo
type: help
---
# The React demo: react.demo.exponential.earth

**https://react.demo.exponential.earth/** is the public demo of Exponential React: the Fit & Healthy demo site,
installed from the site package `sevenx_multisite_react` and rendered by React.

## What you can try

| Address | What it shows |
|---|---|
| `/` | the site rendered by React (the siteaccess `react` is the default) |
| `/site/` | the same site with the plain PHP media design, for comparison |
| `/recipes`, `/fitness/...` | a category and articles, drawn by React |

Look at the response header `X-Exp-Render` in your browser's developer tools: `react-ssr` for React,
`php-fallback` where the PHP design answers.

## Demo mode

The demo runs in demo mode: its administrator sign-in is published so that anyone can try the administration, and
nobody can change or reset the administrator password. See [Demo mode](../demo-mode.md). Because the demo is rebuilt
every day (below), whatever you change there is gone the next morning.

## Rebuilt every day

The demo is reinstalled every day from the site package, with the checked prebuilt SSR bundle of the current
extension release. Anything changed on the demo is gone the next morning, and new React pages appear there as soon as
a release switches them on.

## Related pages

- [What Exponential React is](what-exponential-react-is.md)
- [Install with the site package](install-with-the-site-package.md)
