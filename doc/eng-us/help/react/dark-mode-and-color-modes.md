---
title: Dark mode and color modes
audience: user, editor, designer
category: getting-started
order: 6
summary: The color mode button of the React site - light, dark, darker and follow system - where the choice is kept, why there is no flash of the wrong colors, and how it matches the media design.
keywords: dark mode, color mode, light, dark, darker, system, follow system, prefers-color-scheme, theme, exp-media-theme, exp_media_theme, data-exp-theme, no flash, toggle
type: help
---
# Dark mode and color modes

The header has a **color mode** button, the same as on the media design. Each press moves to the next mode:

| Mode | The button's label | What you see |
|---|---|---|
| Light | Color mode: Light | the light colors |
| Dark | Color mode: Dark | dark colors |
| Darker | Color mode: Darker | an even darker variant, for night reading and OLED screens |
| System | Color mode: Follow system | light or dark, as your device is set |

A screen reader hears the new mode: a polite live region (`#exp-theme-status`) announces it.

## Where your choice is kept

On this site and in this browser only:

- in the browser's local storage, under `exp-media-theme`;
- in a cookie, `exp_media_theme`, kept for a year (`SameSite=Lax`, `Secure` on https).

The same keys are used by the PHP media design, so the choice carries over between React pages and PHP pages of
the same site.

## No flash of the wrong colors

A small script in the page head, media's color mode guard, sets the mode before the page is painted. React pages
load it from media unchanged, so a dark-mode reader never sees a white page first.

## For site builders

The colors come from media's stylesheets; the React design adds none. The page's root element carries
`data-exp-theme` (`light`, `dark` or `darker`) and `data-exp-theme-choice` (the chosen mode, including `system`).
Check new pages in both light and dark modes, as the parity screenshots do
([Compare React and media](compare-react-and-media.md)).
